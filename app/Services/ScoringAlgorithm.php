<?php

namespace App\Services;

use App\Models\DisputeOutcome;
use App\Models\Milestone;
use App\Models\Project;
use App\Models\Review;
use App\Models\User;
use App\Models\UserProfile;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

class ScoringAlgorithm
{
    /**
     * Half-life in days for exponential recency weighting.
     */
    private const HALF_LIFE_DAYS = 180.0;

    /**
     * Component weights summing to 1.00 for overall reputation_score.
     */
    private const WEIGHTS = [
        'completed_work' => 0.25,
        'on_time_delivery' => 0.25,
        'verified_reviews' => 0.25,
        'cancellations' => 0.10,
        'dispute_outcomes' => 0.15,
    ];

    /**
     * Recalculate and persist a user's reputation and reliability metrics.
     *
     * @return array{
     *     profile: UserProfile,
     *     breakdown: array<string, float|int>,
     *     reputation_score: float,
     *     reliability_score: float
     * }
     */
    public function evaluateForUser(User $user, ?CarbonInterface $asOf = null): array
    {
        $now = $asOf ?? now();

        $projects = Project::query()
            ->where(function ($query) use ($user) {
                $query->where('client_id', $user->id)
                    ->orWhere('freelancer_id', $user->id);
            })
            ->get();

        $projectIds = $projects->pluck('id');

        $milestones = $projectIds->isNotEmpty()
            ? Milestone::query()->whereIn('project_id', $projectIds)->get()
            : collect();

        $reviews = Review::query()
            ->where('reviewee_id', $user->id)
            ->where('is_verified', true)
            ->get();

        $disputes = DisputeOutcome::query()
            ->where('user_id', $user->id)
            ->get();

        [$completedScore, $completedCount, $cancelledCount] = $this->calculateCompletedAndCancellations($projects, $milestones, $now);
        $onTimeScore = $this->calculateOnTimeDelivery($milestones, $now);
        [$reviewScore, $averageRating] = $this->calculateVerifiedReviews($reviews, $now);
        [$disputeScore, $favorableRate] = $this->calculateDisputeOutcomes($disputes, $now);

        // Cancellations contribute positively to reliability when low/absent
        $cancellationHealthScore = $this->calculateCancellationScore($projects, $milestones, $cancelledCount, $now);

        $reputationScore = round(
            ($completedScore * self::WEIGHTS['completed_work'])
            + ($onTimeScore * self::WEIGHTS['on_time_delivery'])
            + ($reviewScore * self::WEIGHTS['verified_reviews'])
            + ($cancellationHealthScore * self::WEIGHTS['cancellations'])
            + ($disputeScore * self::WEIGHTS['dispute_outcomes']),
            2
        );

        $reliabilityScore = round(
            ($onTimeScore * 0.40)
            + ($completedScore * 0.25)
            + ($cancellationHealthScore * 0.20)
            + ($disputeScore * 0.15),
            2
        );

        $profile = UserProfile::query()->updateOrCreate(
            ['user_id' => $user->id],
            [
                'reputation_score' => $reputationScore,
                'reliability_score' => $reliabilityScore,
                'completed_count' => $completedCount,
                'on_time_rate' => round($onTimeScore, 2),
                'average_rating' => round($averageRating, 2),
                'cancellation_count' => $cancelledCount,
                'dispute_favorable_rate' => round($favorableRate, 2),
                'last_scored_at' => $now,
            ]
        );

        return [
            'profile' => $profile,
            'reputation_score' => $reputationScore,
            'reliability_score' => $reliabilityScore,
            'breakdown' => [
                'completed_work_score' => round($completedScore, 2),
                'on_time_delivery_score' => round($onTimeScore, 2),
                'verified_reviews_score' => round($reviewScore, 2),
                'cancellation_score' => round($cancellationHealthScore, 2),
                'dispute_outcomes_score' => round($disputeScore, 2),
                'completed_count' => $completedCount,
                'cancellation_count' => $cancelledCount,
                'average_rating' => round($averageRating, 2),
                'dispute_favorable_rate' => round($favorableRate, 2),
            ],
        ];
    }

    private function recencyWeight(?CarbonInterface $timestamp, CarbonInterface $now): float
    {
        if (! $timestamp) {
            return 0.5;
        }

        $ageInDays = max(0.0, $timestamp->diffInSeconds($now, false) / 86400.0);

        return exp(-$ageInDays / self::HALF_LIFE_DAYS);
    }

    /**
     * @param  Collection<int, Project>  $projects
     * @param  Collection<int, Milestone>  $milestones
     * @return array{0: float, 1: int, 2: int}
     */
    private function calculateCompletedAndCancellations(Collection $projects, Collection $milestones, CarbonInterface $now): array
    {
        $completedCount = 0;
        $cancelledCount = 0;
        $weightedCompleted = 0.0;
        $weightedTotal = 0.0;

        foreach ($milestones as $milestone) {
            $status = strtolower((string) ($milestone->status ?? ''));
            $timestamp = $milestone->completed_at ?? $milestone->updated_at ?? $milestone->created_at;
            $weight = $this->recencyWeight($timestamp, $now);

            if (in_array($status, ['completed', 'approved', 'released'], true)) {
                $completedCount++;
                $weightedCompleted += $weight;
                $weightedTotal += $weight;
            } elseif (in_array($status, ['cancelled', 'canceled', 'refunded'], true)) {
                $cancelledCount++;
                $weightedTotal += $weight;
            } else {
                $weightedTotal += $weight * 0.5;
            }
        }

        foreach ($projects as $project) {
            $status = strtolower((string) ($project->status ?? ''));
            $timestamp = $project->completed_at ?? $project->updated_at ?? $project->created_at;
            $weight = $this->recencyWeight($timestamp, $now);

            if (in_array($status, ['completed', 'closed'], true)) {
                $completedCount++;
                $weightedCompleted += $weight;
                $weightedTotal += $weight;
            } elseif (in_array($status, ['cancelled', 'canceled'], true)) {
                $cancelledCount++;
                $weightedTotal += $weight;
            }
        }

        if ($weightedTotal <= 0.0) {
            return [50.0, $completedCount, $cancelledCount];
        }

        $score = ($weightedCompleted / $weightedTotal) * 100.0;

        return [max(0.0, min(100.0, $score)), $completedCount, $cancelledCount];
    }

    /**
     * @param  Collection<int, Milestone>  $milestones
     */
    private function calculateOnTimeDelivery(Collection $milestones, CarbonInterface $now): float
    {
        $weightedOnTime = 0.0;
        $weightedEvaluated = 0.0;

        foreach ($milestones as $milestone) {
            $status = strtolower((string) ($milestone->status ?? ''));
            $isCompleted = in_array($status, ['completed', 'approved', 'released'], true);

            if (! $isCompleted) {
                continue;
            }

            $completedAt = $milestone->completed_at ?? $milestone->updated_at;
            $dueAt = $milestone->due_date ?? $milestone->deadline ?? $milestone->due_at;
            $weight = $this->recencyWeight($completedAt, $now);

            $weightedEvaluated += $weight;

            if (! $dueAt || ! $completedAt || $completedAt->lessThanOrEqualTo($dueAt)) {
                $weightedOnTime += $weight;
            }
        }

        if ($weightedEvaluated <= 0.0) {
            return 50.0;
        }

        return max(0.0, min(100.0, ($weightedOnTime / $weightedEvaluated) * 100.0));
    }

    /**
     * @param  Collection<int, Review>  $reviews
     * @return array{0: float, 1: float}
     */
    private function calculateVerifiedReviews(Collection $reviews, CarbonInterface $now): array
    {
        if ($reviews->isEmpty()) {
            return [50.0, 0.0];
        }

        $weightedRatingSum = 0.0;
        $totalWeight = 0.0;

        foreach ($reviews as $review) {
            $timestamp = $review->reviewed_at ?? $review->created_at;
            $weight = $this->recencyWeight($timestamp, $now);
            $rating = max(1.0, min(5.0, (float) $review->rating));

            $weightedRatingSum += $rating * $weight;
            $totalWeight += $weight;
        }

        if ($totalWeight <= 0.0) {
            return [50.0, 0.0];
        }

        $weightedAverageStar = $weightedRatingSum / $totalWeight;
        $normalizedScore = (($weightedAverageStar - 1.0) / 4.0) * 100.0;

        return [
            max(0.0, min(100.0, $normalizedScore)),
            $weightedAverageStar,
        ];
    }

    /**
     * @param  Collection<int, DisputeOutcome>  $disputes
     * @return array{0: float, 1: float}
     */
    private function calculateDisputeOutcomes(Collection $disputes, CarbonInterface $now): array
    {
        if ($disputes->isEmpty()) {
            return [75.0, 100.0];
        }

        $weightedPoints = 0.0;
        $weightedFavorable = 0.0;
        $totalWeight = 0.0;

        foreach ($disputes as $dispute) {
            $timestamp = $dispute->resolved_at ?? $dispute->created_at;
            $weight = $this->recencyWeight($timestamp, $now);
            $outcome = strtolower((string) $dispute->outcome);

            $credit = match ($outcome) {
                DisputeOutcome::OUTCOME_FAVORABLE => 1.0,
                DisputeOutcome::OUTCOME_SPLIT => 0.5,
                DisputeOutcome::OUTCOME_CANCELLED => 0.5,
                DisputeOutcome::OUTCOME_UNFAVORABLE => 0.0,
                default => 0.5,
            };

            $weightedPoints += $credit * $weight;
            if ($outcome === DisputeOutcome::OUTCOME_FAVORABLE) {
                $weightedFavorable += $weight;
            }
            $totalWeight += $weight;
        }

        if ($totalWeight <= 0.0) {
            return [75.0, 100.0];
        }

        $score = ($weightedPoints / $totalWeight) * 100.0;
        $favorableRate = ($weightedFavorable / $totalWeight) * 100.0;

        return [
            max(0.0, min(100.0, $score)),
            max(0.0, min(100.0, $favorableRate)),
        ];
    }

    /**
     * @param  Collection<int, Project>  $projects
     * @param  Collection<int, Milestone>  $milestones
     */
    private function calculateCancellationScore(Collection $projects, Collection $milestones, int $cancelledCount, CarbonInterface $now): float
    {
        $totalEngagements = max(1, $projects->count() + $milestones->count());
        $cancellationRatio = min(1.0, $cancelledCount / $totalEngagements);

        // Recency-weighted penalty factor so recent cancellations hurt more
        $recentFactor = $cancelledCount > 0 ? (0.75 + (0.25 * $this->recencyWeight($now, $now))) : 1.0;

        return max(0.0, min(100.0, (1.0 - ($cancellationRatio * $recentFactor)) * 100.0));
    }
}