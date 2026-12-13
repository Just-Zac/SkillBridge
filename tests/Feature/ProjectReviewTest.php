<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\ProjectCompletion;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjectReviewTest extends TestCase
{
    use RefreshDatabase;

    private function createProjectParticipants(): array
    {
        $client = User::factory()->create();
        $freelancer = User::factory()->create();
        $outsider = User::factory()->create();

        return [$client, $freelancer, $outsider];
    }

    public function test_outsider_cannot_view_or_submit_project_reviews(): void
    {
        [$client, $freelancer, $outsider] = $this->createProjectParticipants();

        $project = Project::create([
            'title' => 'Closed SkillBridge Project',
            'description' => 'Ready for review.',
            'client_id' => $client->id,
            'freelancer_id' => $freelancer->id,
            'budget' => 500.00,
            'status' => 'closed',
        ]);

        $this->actingAs($outsider)
            ->get(route('projects.reviews.display', $project))
            ->assertForbidden();

        $this->actingAs($outsider)
            ->get(route('projects.reviews.create', $project))
            ->assertForbidden();

        $this->actingAs($outsider)
            ->post(route('projects.reviews.store', $project), [
                'rating' => 5,
                'comment' => 'Unauthorized review attempt.',
            ])
            ->assertForbidden();
    }

    public function test_incomplete_project_blocks_review_submission(): void
    {
        [$client, $freelancer] = $this->createProjectParticipants();

        $project = Project::create([
            'title' => 'Active SkillBridge Project',
            'description' => 'Still open.',
            'client_id' => $client->id,
            'freelancer_id' => $freelancer->id,
            'budget' => 800.00,
            'status' => 'open',
        ]);

        $this->actingAs($client)
            ->post(route('projects.reviews.store', $project), [
                'rating' => 5,
                'comment' => 'Too early.',
            ])
            ->assertSessionHasErrors('project');

        $this->assertDatabaseCount('reviews', 0);
    }

    public function test_client_and_freelancer_can_submit_reviews_and_prevent_duplicates(): void
    {
        [$client, $freelancer] = $this->createProjectParticipants();

        $project = Project::create([
            'title' => 'Finished Milestone Project',
            'description' => 'Completed cleanly.',
            'client_id' => $client->id,
            'freelancer_id' => $freelancer->id,
            'budget' => 1200.00,
            'status' => 'closed',
        ]);

        // Client submits review with detailed comment
        $this->actingAs($client)
            ->post(route('projects.reviews.store', $project), [
                'rating' => 5,
                'communication_rating' => 5,
                'quality_rating' => 5,
                'timeliness_rating' => 4,
                'comment' => 'Delivered every milestone ahead of schedule.',
            ])
            ->assertRedirect(route('projects.reviews.display', $project));

        // Duplicate review by same client is rejected
        $this->actingAs($client)
            ->post(route('projects.reviews.store', $project), [
                'rating' => 4,
                'comment' => 'Second attempt.',
            ])
            ->assertSessionHasErrors('rating');

        // Freelancer reviews the client
        $this->actingAs($freelancer)
            ->post(route('projects.reviews.store', $project), [
                'rating' => 4,
                'communication_rating' => 5,
                'quality_rating' => 4,
                'timeliness_rating' => 5,
                'comment' => 'Clear requirements and prompt approvals.',
            ])
            ->assertRedirect(route('projects.reviews.display', $project));

        $this->assertDatabaseCount('reviews', 2);
        $this->assertDatabaseHas('project_completions', [
            'project_id' => $project->id,
            'completion_status' => ProjectCompletion::STATUS_COMPLETED,
        ]);

        // Display view renders weighted summary and both reviews
        $response = $this->actingAs($client)
            ->get(route('projects.reviews.display', $project))
            ->assertOk();

        $response->assertSee('Delivered every milestone ahead of schedule.');
        $response->assertSee('Clear requirements and prompt approvals.');

        // Weighted average check:
        // Client review: rating 5, weight 1.25 (1.10 client + 0.15 comment) -> 6.25
        // Freelancer review: rating 4, weight 1.15 (1.00 freelancer + 0.15 comment) -> 4.60
        // Weighted avg = 10.85 / 2.40 = 4.5208... -> 4.52
        $reviews = Review::where('project_id', $project->id)->get();
        $this->assertCount(2, $reviews);
        $response->assertSee('4.52 / 5.00');
    }
}