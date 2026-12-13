<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreReviewRequest;
use App\Models\Project;
use App\Models\Review;
use App\Models\User;
use App\Services\ReviewService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReviewController extends Controller
{
    public function __construct(private readonly ReviewService $reviewService) {}

    public function create(Request $request, Project $project): View
    {
        $user = $request->user();
        $this->authorizeProjectParticipant($project, $user);

        $isEligible = $this->reviewService->isProjectEligibleForReview($project);
        $completion = $this->reviewService->ensureProjectCompletion(
            project: $project,
            actor: $user,
            markCompleted: $isEligible
        );

        $existingReview = Review::where('project_id', $project->id)
            ->where('reviewer_id', $user->id)
            ->first();

        $reviewee = null;
        if ($isEligible && ! $existingReview) {
            $reviewee = $this->reviewService->resolveReviewee($project, $user);
        }

        return view('reviews.create', [
            'project' => $project,
            'completion' => $completion,
            'isEligible' => $isEligible,
            'existingReview' => $existingReview,
            'reviewee' => $reviewee,
        ]);
    }

    public function store(StoreReviewRequest $request, Project $project): RedirectResponse
    {
        $user = $request->user();
        $this->authorizeProjectParticipant($project, $user);

        $this->reviewService->submitReview(
            project: $project,
            reviewer: $user,
            data: $request->validated(),
        );

        return redirect()
            ->route('projects.reviews.display', $project)
            ->with('status', 'Review submitted successfully.');
    }

    public function display(Request $request, Project $project): View
    {
        $user = $request->user();
        $this->authorizeProjectParticipant($project, $user);

        $reviews = Review::where('project_id', $project->id)
            ->with(['reviewer', 'reviewee'])
            ->latest('submitted_at')
            ->latest('id')
            ->get();

        $summary = $this->reviewService->computeWeightedSummary($reviews);
        $isEligible = $this->reviewService->isProjectEligibleForReview($project);
        $hasReviewed = $reviews->contains(fn (Review $review) => (int) $review->reviewer_id === (int) $user->id);

        return view('reviews.display', [
            'project' => $project,
            'reviews' => $reviews,
            'summary' => $summary,
            'isEligible' => $isEligible,
            'canSubmitReview' => $isEligible && ! $hasReviewed,
        ]);
    }

    private function authorizeProjectParticipant(Project $project, ?User $user): void
    {
        if (! $user) {
            abort(403);
        }

        $clientId = (int) ($project->client_id ?? $project->user_id ?? 0);
        $freelancerId = (int) ($project->freelancer_id ?? 0);
        $isParticipant = (int) $user->id === $clientId
            || ($freelancerId > 0 && (int) $user->id === $freelancerId)
            || (method_exists($user, 'isAdmin') && $user->isAdmin());

        if (! $isParticipant) {
            abort(403);
        }
    }
}