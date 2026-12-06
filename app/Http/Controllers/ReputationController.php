<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\UserProfile;
use App\Services\ScoringAlgorithm;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReputationController extends Controller
{
    public function __construct(
        private readonly ScoringAlgorithm $scoringAlgorithm
    ) {}

    public function show(Request $request, ?User $user = null): View
    {
        $viewer = $request->user();
        $targetUser = $user ?? $viewer;

        if ((int) $viewer->id !== (int) $targetUser->id && $viewer->role !== 'admin') {
            abort(403, 'You are not authorized to view another user\'s reputation profile.');
        }

        $result = $this->scoringAlgorithm->evaluateForUser($targetUser);

        return view('profile.reputation', [
            'user' => $targetUser,
            'profile' => $result['profile'],
            'reputationScore' => $result['reputation_score'],
            'reliabilityScore' => $result['reliability_score'],
            'breakdown' => $result['breakdown'],
        ]);
    }

    public function recalculate(Request $request, ?User $user = null): RedirectResponse
    {
        $viewer = $request->user();
        $targetUser = $user ?? $viewer;

        if ((int) $viewer->id !== (int) $targetUser->id && $viewer->role !== 'admin') {
            abort(403, 'You are not authorized to recalculate another user\'s reputation score.');
        }

        $this->scoringAlgorithm->evaluateForUser($targetUser);

        return back()->with('status', 'Reputation and reliability scores recalculated with recency weighting.');
    }

    public function adminMetrics(Request $request): View
    {
        if ($request->user()->role !== 'admin') {
            abort(403, 'Only administrators can view platform reputation metrics.');
        }

        $profiles = UserProfile::query()
            ->with('user')
            ->orderByDesc('reputation_score')
            ->get();

        $summary = [
            'tracked_users' => $profiles->count(),
            'avg_reputation' => round((float) $profiles->avg('reputation_score'), 2),
            'avg_reliability' => round((float) $profiles->avg('reliability_score'), 2),
            'avg_on_time_rate' => round((float) $profiles->avg('on_time_rate'), 2),
            'total_completed' => (int) $profiles->sum('completed_count'),
            'total_cancellations' => (int) $profiles->sum('cancellation_count'),
        ];

        return view('admin.metrics', compact('profiles', 'summary'));
    }
}