<?php

namespace App\Services;

use App\Models\Project;
use App\Models\User;
use App\Models\VerificationRequest;
use Illuminate\Support\Collection;

/**
 * FEATURE: F1 | Skill-based freelancer matching | OWNER: Adiyat Shaik
 */
class MatchingService
{
    /**
     * Rank freelancers for a project using weighted scoring (0–100).
     *
     * Verification rule (Jawad's R19):
     *   A freelancer is considered verified when they have a VerificationRequest
     *   with kind = 'identity' and status = 'approved'. All verified user IDs are
     *   fetched in a single query.
     *
     * Portfolio relevance rule:
     *   Counts portfolio items whose title or description mentions any required
     *   skill name or the project's category label/key (case-insensitive), plus
     *   skill endorsements on the project's required skills. The combined evidence
     *   count is capped at 5 so portfolio volume cannot dominate the total score.
     *
     * @param  array<string, mixed>  $preferences
     * @return Collection<int, array<string, mixed>>
     */
    public function rankForProject(Project $project, array $preferences = []): Collection
    {
        $project->loadMissing('skills');

        if ($project->skills->isEmpty()) {
            return collect();
        }

        $weights          = config('skillbridge.matching_weights');
        $requiredSkills   = $project->skills->keyBy('id');
        $requiredSkillIds = $requiredSkills->keys()->all();

        // Single query for all verified freelancer IDs (approved identity verification).
        $verifiedUserIds = VerificationRequest::query()
            ->where('kind', 'identity')
            ->where('status', 'approved')
            ->pluck('user_id')
            ->flip()
            ->all();

        // Candidates: role = 'freelancer' with at least one required skill; eager-load relations.
        $candidates = User::query()
            ->where('role', 'freelancer')
            ->whereHas('userSkills', fn ($q) => $q->whereIn('skill_id', $requiredSkillIds))
            ->with([
                'freelancerProfile.portfolioItems',
                'userSkills.skill',
                'userSkills.endorsements',
            ])
            ->get();

        $results = $candidates->map(function (User $freelancer) use ($project, $requiredSkills, $weights, $verifiedUserIds, $preferences) {
            $profile    = $freelancer->freelancerProfile;
            $isVerified = isset($verifiedUserIds[$freelancer->id]);

            // 1. Skills factor (coverage scaled by proficiency vs min_proficiency)
            $skillsRatio = $this->scoreSkills($freelancer, $requiredSkills);

            // 2. Experience factor (years_experience vs project experience_level)
            $experienceRatio = $this->scoreExperience($profile?->years_experience ?? 0, $project->experience_level);

            // 3. Portfolio relevance factor (relevant items + endorsements on required skills, capped at 5)
            $portfolioRatio = $this->scorePortfolio($freelancer, $project, $requiredSkills);

            // 4. Availability factor
            $availabilityRatio = $this->scoreAvailability($profile?->availability);

            // 5. Budget fit factor (hourly_rate in ৳ vs client max_hourly_rate preference)
            $budgetRatio = $this->scoreBudget(
                $profile?->hourly_rate !== null ? (float) $profile->hourly_rate : null,
                isset($preferences['max_hourly_rate']) && $preferences['max_hourly_rate'] !== '' ? (float) $preferences['max_hourly_rate'] : null,
            );

            // 6. Client preferences factor (how well candidate satisfies active preference filters)
            $preferencesRatio = $this->scorePreferences($profile?->availability, $profile?->hourly_rate !== null ? (float) $profile->hourly_rate : null, $isVerified, $preferences);

            $breakdown = [
                'skills'       => round($skillsRatio * $weights['skills'], 1),
                'experience'   => round($experienceRatio * $weights['experience'], 1),
                'portfolio'    => round($portfolioRatio * $weights['portfolio'], 1),
                'availability' => round($availabilityRatio * $weights['availability'], 1),
                'budget'       => round($budgetRatio * $weights['budget'], 1),
                'preferences'  => round($preferencesRatio * $weights['preferences'], 1),
            ];

            $totalScore = round(array_sum($breakdown), 1);

            $matchedSkills = $freelancer->userSkills
                ->filter(fn ($us) => $requiredSkills->has($us->skill_id))
                ->values();

            return [
                'user'           => $freelancer,
                'profile'        => $profile,
                'is_verified'    => $isVerified,
                'total_score'    => $totalScore,
                'breakdown'      => $breakdown,
                'matched_skills' => $matchedSkills,
            ];
        });

        // Apply hard preference filters when specified by the client.
        $results = $results->filter(function (array $entry) use ($preferences) {
            if (! empty($preferences['verified_only']) && ! $entry['is_verified']) {
                return false;
            }

            if (! empty($preferences['availability']) && ($entry['profile']?->availability !== $preferences['availability'])) {
                return false;
            }

            if (isset($preferences['max_hourly_rate']) && $preferences['max_hourly_rate'] !== '') {
                $rate = $entry['profile']?->hourly_rate;
                if ($rate === null || (float) $rate > (float) $preferences['max_hourly_rate']) {
                    return false;
                }
            }

            if (isset($preferences['min_score']) && $preferences['min_score'] !== '') {
                if ($entry['total_score'] < (float) $preferences['min_score']) {
                    return false;
                }
            }

            return true;
        });

        return $results->sort(function (array $a, array $b) {
            if ($a['total_score'] !== $b['total_score']) {
                return $b['total_score'] <=> $a['total_score'];
            }
            if ($a['breakdown']['skills'] !== $b['breakdown']['skills']) {
                return $b['breakdown']['skills'] <=> $a['breakdown']['skills'];
            }

            return $a['user']->id <=> $b['user']->id;
        })->values();
    }

    /**
     * Skills: for each required skill, credit = min(1.0, proficiency / target_proficiency).
     * Averaged across all required skills so missing skills pull the ratio down.
     */
    private function scoreSkills(User $freelancer, Collection $requiredSkills): float
    {
        $bySkillId = $freelancer->userSkills->keyBy('skill_id');
        $sum       = 0.0;

        foreach ($requiredSkills as $skillId => $skill) {
            $userSkill = $bySkillId->get($skillId);
            if (! $userSkill) {
                continue;
            }
            $target = (int) ($skill->pivot->min_proficiency ?? 3);
            $target = max(1, $target);
            $sum += min(1.0, $userSkill->proficiency / $target);
        }

        return $sum / $requiredSkills->count();
    }

    /**
     * Experience: compare years_experience against target years for the project's experience_level.
     */
    private function scoreExperience(int $yearsExperience, ?string $experienceLevel): float
    {
        $targetYears = match ($experienceLevel) {
            'junior' => 1,
            'mid'    => 3,
            'senior' => 5,
            default  => 2,
        };

        return min(1.0, $yearsExperience / $targetYears);
    }

    /**
     * Portfolio relevance: count portfolio items mentioning required skills or category,
     * plus endorsements on required skills, capped at 5.
     */
    private function scorePortfolio(User $freelancer, Project $project, Collection $requiredSkills): float
    {
        $keywords = $requiredSkills->pluck('name')->map(fn (string $n) => mb_strtolower($n))->all();

        if ($project->category) {
            $keywords[] = mb_strtolower($project->category);
            $label      = config('skillbridge.categories')[$project->category] ?? null;
            if ($label) {
                $keywords[] = mb_strtolower($label);
            }
        }

        $relevantItems = 0;
        foreach ($freelancer->freelancerProfile?->portfolioItems ?? [] as $item) {
            $haystack = mb_strtolower(($item->title ?? '') . ' ' . ($item->description ?? ''));
            foreach ($keywords as $kw) {
                if ($kw !== '' && str_contains($haystack, $kw)) {
                    $relevantItems++;
                    break;
                }
            }
        }

        $relevantEndorsements = $freelancer->userSkills
            ->filter(fn ($us) => $requiredSkills->has($us->skill_id))
            ->sum(fn ($us) => $us->endorsements->count());

        $evidenceCount = $relevantItems + $relevantEndorsements;

        return min(1.0, $evidenceCount / 5);
    }

    /**
     * Availability: full_time = 1.0, contract = 0.8, part_time = 0.6, unset = 0.4.
     */
    private function scoreAvailability(?string $availability): float
    {
        return match ($availability) {
            'full_time' => 1.0,
            'contract'  => 0.8,
            'part_time' => 0.6,
            default     => 0.4,
        };
    }

    /**
     * Budget fit: compare Taka hourly rate against client's max_hourly_rate if given;
     * neutral 0.5 when no max rate is provided or freelancer rate is unset.
     */
    private function scoreBudget(?float $hourlyRate, ?float $maxRate): float
    {
        if ($maxRate === null || $maxRate <= 0 || $hourlyRate === null) {
            return 0.5;
        }

        if ($hourlyRate <= $maxRate) {
            return 1.0;
        }

        return max(0.0, 1.0 - (($hourlyRate - $maxRate) / $maxRate));
    }

    /**
     * Client preferences: fraction of active preference criteria satisfied;
     * when no preferences are active, verified freelancers receive 1.0 and others 0.5.
     *
     * @param  array<string, mixed>  $preferences
     */
    private function scorePreferences(?string $availability, ?float $hourlyRate, bool $isVerified, array $preferences): float
    {
        $checks = [];

        if (! empty($preferences['verified_only'])) {
            $checks[] = $isVerified ? 1.0 : 0.0;
        }

        if (! empty($preferences['availability'])) {
            $checks[] = ($availability === $preferences['availability']) ? 1.0 : 0.0;
        }

        if (isset($preferences['max_hourly_rate']) && $preferences['max_hourly_rate'] !== '') {
            $max      = (float) $preferences['max_hourly_rate'];
            $checks[] = ($hourlyRate !== null && $hourlyRate <= $max) ? 1.0 : 0.0;
        }

        if ($checks === []) {
            return $isVerified ? 1.0 : 0.5;
        }

        return array_sum($checks) / count($checks);
    }
}
