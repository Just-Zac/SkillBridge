<?php

namespace App\Services;

use App\Models\Project;
use App\Models\ProjectCompletion;
use App\Models\Review;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReviewService
{
    public function isProjectEligibleForReview(Project $project): bool
    {
        $status = strtolower((string) $project->status);

        if (in_array($status, ['closed', 'completed'], true)) {
            return true;
        }

        return ProjectCompletion::where('project_id', $project->id)
            ->where('completion_status', ProjectCompletion::STATUS_COMPLETED)
            ->exists();
    }

    public function ensureProjectCompletion(
        Project $project,
        ?User $actor = null,
        ?string $notes = null,
        bool $markCompleted = false
    ): ProjectCompletion {
        $existing = ProjectCompletion::where('project_id', $project->id)->first();
        $status = strtolower((string) $project->status);
        $shouldBeCompleted = $markCompleted || in_array($status, ['closed', 'completed'], true);

        if (! $existing) {
            return ProjectCompletion::create([
                'project_id' => $project->id,
                'completed_by' => $actor?->id,
                'completion_status' => $shouldBeCompleted
                    ? ProjectCompletion::STATUS_COMPLETED
                    : ProjectCompletion::STATUS_IN_PROGRESS,
                'completion_notes' => $notes,
                'completed_at' => $shouldBeCompleted ? now() : null,
            ]);
        }

        if ($shouldBeCompleted && $existing->completion_status !== ProjectCompletion::STATUS_COMPLETED) {
            $existing->update([
                'completion_status' => ProjectCompletion::STATUS_COMPLETED,
                'completed_by' => $existing->completed_by ?? $actor?->id,
                'completion_notes' => $notes ?? $existing->completion_notes,
                'completed_at' => $existing->completed_at ?? now(),
            ]);
        }

        return $existing->fresh();
    }

    public function resolveReviewee(Project $project, User $reviewer): User
    {
        $clientId = (int) ($project->client_id ?? $project->user_id ?? 0);
        $freelancerId = (int) ($project->freelancer_id ?? 0);

        if ((int) $reviewer->id === $clientId) {
            if ($freelancerId <= 0) {
                throw ValidationException::withMessages([
                    'project' => 'No assigned freelancer was found for this project to review.',
                ]);
            }

            return User::findOrFail($freelancerId);
        }

        if ($freelancerId > 0 && (int) $reviewer->id === $freelancerId) {
            if ($clientId <= 0) {
                throw ValidationException::withMessages([
                    'project' => 'No client was found for this project to review.',
                ]);
            }

            return User::findOrFail($clientId);
        }

        throw ValidationException::withMessages([
            'project' => 'Only project participants can submit reviews for this project.',
        ]);
    }

    public function submitReview(Project $project, User $reviewer, array $data): Review
    {
        if (! $this->isProjectEligibleForReview($project)) {
            throw ValidationException::withMessages([
                'project' => 'Reviews can only be submitted after the project is completed.',
            ]);
        }

        $alreadyReviewed = Review::where('project_id', $project->id)
            ->where('reviewer_id', $reviewer->id)
            ->exists();

        if ($alreadyReviewed) {
            throw ValidationException::withMessages([
                'rating' => 'You have already submitted a review for this project.',
            ]);
        }

        $reviewee = $this->resolveReviewee($project, $reviewer);
        $clientId = (int) ($project->client_id ?? $project->user_id ?? 0);
        $reviewerRole = (int) $reviewer->id === $clientId
            ? Review::ROLE_CLIENT
            : Review::ROLE_FREELANCER;

        return DB::transaction(function () use ($project, $reviewer, $reviewee, $reviewerRole, $data) {
            $completion = $this->ensureProjectCompletion(
                project: $project,
                actor: $reviewer,
                markCompleted: true
            );

            $weight = $this->calculateReviewWeight($reviewerRole, ! empty($data['comment']));
            $now = now();

            return Review::create([
                'project_id' => $project->id,
                'project_completion_id' => $completion->id,
                'reviewer_id' => $reviewer->id,
                'reviewee_id' => $reviewee->id,
                'reviewer_role' => $reviewerRole,
                'rating' => (int) $data['rating'],
                'communication_rating' => isset($data['communication_rating']) ? (int) $data['communication_rating'] : null,
                'quality_rating' => isset($data['quality_rating']) ? (int) $data['quality_rating'] : null,
                'timeliness_rating' => isset($data['timeliness_rating']) ? (int) $data['timeliness_rating'] : null,
                'is_verified' => true,
                'comment' => $data['comment'] ?? null,
                'weight' => $weight,
                'reviewed_at' => $now,
                'submitted_at' => $now,
            ]);
        });
    }

    public function calculateReviewWeight(string $reviewerRole, bool $hasDetailedFeedback): float
    {
        $baseWeight = $reviewerRole === Review::ROLE_CLIENT ? 1.10 : 1.00;
        $feedbackBonus = $hasDetailedFeedback ? 0.15 : 0.00;

        return round($baseWeight + $feedbackBonus, 2);
    }

    /**
     * @param  Collection<int, Review>  $reviews
     * @return array{weighted_average: float, simple_average: float, total_reviews: int, breakdown: array<string, ?float>}
     */
    public function computeWeightedSummary(Collection $reviews): array
    {
        if ($reviews->isEmpty()) {
            return [
                'weighted_average' => 0.0,
                'simple_average' => 0.0,
                'total_reviews' => 0,
                'breakdown' => [
                    'communication' => null,
                    'quality' => null,
                    'timeliness' => null,
                ],
            ];
        }

        $totalWeight = 0.0;
        $weightedRatingSum = 0.0;
        $simpleRatingSum = 0.0;

        foreach ($reviews as $review) {
            $weight = max(0.01, (float) ($review->weight ?? 1.0));
            $rating = (float) $review->rating;

            $totalWeight += $weight;
            $weightedRatingSum += ($rating * $weight);
            $simpleRatingSum += $rating;
        }

        return [
            'weighted_average' => round($weightedRatingSum / $totalWeight, 2),
            'simple_average' => round($simpleRatingSum / $reviews->count(), 2),
            'total_reviews' => $reviews->count(),
            'breakdown' => [
                'communication' => $this->averageDimension($reviews, 'communication_rating'),
                'quality' => $this->averageDimension($reviews, 'quality_rating'),
                'timeliness' => $this->averageDimension($reviews, 'timeliness_rating'),
            ],
        ];
    }

    private function averageDimension(Collection $reviews, string $field): ?float
    {
        $values = $reviews->pluck($field)->filter(fn ($val) => ! is_null($val))->map(fn ($val) => (float) $val);

        if ($values->isEmpty()) {
            return null;
        }

        return round($values->avg(), 2);
    }
}