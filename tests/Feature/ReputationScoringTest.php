<?php

namespace Tests\Feature;

use App\Models\DisputeOutcome;
use App\Models\Milestone;
use App\Models\Project;
use App\Models\Review;
use App\Models\User;
use App\Services\ScoringAlgorithm;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReputationScoringTest extends TestCase
{
    use RefreshDatabase;

    public function test_recency_weighting_prioritizes_recent_reviews_over_older_reviews(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $freelancer = User::factory()->create(['role' => 'freelancer']);

        // Old 1-star verified review from 1 year ago
        Review::create([
            'project_id' => null,
            'reviewer_id' => $client->id,
            'reviewee_id' => $freelancer->id,
            'rating' => 1,
            'is_verified' => true,
            'comment' => 'Old review',
            'reviewed_at' => now()->subDays(365),
        ]);

        // Recent 5-star verified review from today
        Review::create([
            'project_id' => null,
            'reviewer_id' => $client->id,
            'reviewee_id' => $freelancer->id,
            'rating' => 5,
            'is_verified' => true,
            'comment' => 'Recent review',
            'reviewed_at' => now(),
        ]);

        // Unverified 1-star review should be ignored
        Review::create([
            'project_id' => null,
            'reviewer_id' => $client->id,
            'reviewee_id' => $freelancer->id,
            'rating' => 1,
            'is_verified' => false,
            'comment' => 'Unverified review',
            'reviewed_at' => now(),
        ]);

        $algorithm = app(ScoringAlgorithm::class);
        $result = $algorithm->evaluateForUser($freelancer);

        // Because the 5-star review is much more recent than the 1-star review,
        // weighted average rating should be well above 3.00.
        $this->assertGreaterThan(3.0, (float) $result['breakdown']['average_rating']);
        $this->assertDatabaseHas('user_profiles', [
            'user_id' => $freelancer->id,
            'reputation_score' => $result['reputation_score'],
            'reliability_score' => $result['reliability_score'],
        ]);
    }

    public function test_dispute_outcomes_and_completed_milestones_update_scores(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $freelancer = User::factory()->create(['role' => 'freelancer']);

        $project = Project::create([
            'title' => 'Scoring Test Project',
            'client_id' => $client->id,
            'freelancer_id' => $freelancer->id,
            'budget' => 1000,
            'status' => 'completed',
        ]);

        Milestone::create([
            'project_id' => $project->id,
            'title' => 'Milestone 1',
            'acceptance_criteria' => 'All deliverables verified and accepted.',
            'amount' => 500,
            'status' => 'completed',
            'due_date' => now()->addDays(2),
            'completed_at' => now()->addDay(),
        ]);

        DisputeOutcome::create([
            'project_id' => $project->id,
            'user_id' => $freelancer->id,
            'outcome' => DisputeOutcome::OUTCOME_FAVORABLE,
            'notes' => 'Delivered on spec',
            'resolved_at' => now()->subDays(5),
        ]);

        $this->actingAs($freelancer)
            ->get(route('profile.reputation'))
            ->assertOk()
            ->assertSee('Reputation &amp; Reliability', false);

        $this->assertDatabaseHas('user_profiles', [
            'user_id' => $freelancer->id,
            'completed_count' => 2, // 1 milestone + 1 project
        ]);
    }

    public function test_non_admin_cannot_view_admin_metrics_and_cannot_view_other_users_reputation(): void
    {
        $userA = User::factory()->create(['role' => 'freelancer']);
        $userB = User::factory()->create(['role' => 'freelancer']);
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($userA)
            ->get(route('admin.metrics'))
            ->assertForbidden();

        $this->actingAs($userA)
            ->get(route('profile.reputation', $userB))
            ->assertForbidden();

        $this->actingAs($admin)
            ->get(route('admin.metrics'))
            ->assertOk();
    }
}