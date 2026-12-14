<?php

namespace Tests\Feature;

use App\Models\ArbitrationLog;
use App\Models\Dispute;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjectDisputeTest extends TestCase
{
    use RefreshDatabase;

    private function createDisputeActors(): array
    {
        $client = User::factory()->create();
        $freelancer = User::factory()->create();
        $reviewer = User::factory()->create();
        $outsider = User::factory()->create();

        return [$client, $freelancer, $reviewer, $outsider];
    }

    public function test_outsider_cannot_access_dispute_or_arbitration_routes(): void
    {
        [$client, $freelancer, , $outsider] = $this->createDisputeActors();

        $project = Project::create([
            'title' => 'Disputed SkillBridge Project',
            'description' => 'Testing dispute guard.',
            'client_id' => $client->id,
            'freelancer_id' => $freelancer->id,
            'budget' => 1000.00,
            'status' => 'open',
        ]);

        $dispute = Dispute::create([
            'project_id' => $project->id,
            'raised_by' => $client->id,
            'respondent_id' => $freelancer->id,
            'reviewer_type' => Dispute::REVIEWER_SYSTEM,
            'status' => Dispute::STATUS_OPEN,
            'reason' => 'Deliverable mismatch',
            'description' => 'Scope discrepancy on initial build.',
        ]);

        $this->actingAs($outsider)
            ->get(route('projects.disputes.index', $project))
            ->assertForbidden();

        $this->actingAs($outsider)
            ->get(route('projects.disputes.show', [$project, $dispute]))
            ->assertForbidden();

        $this->actingAs($outsider)
            ->get(route('projects.disputes.arbitration', [$project, $dispute]))
            ->assertForbidden();

        $this->actingAs($outsider)
            ->post(route('projects.disputes.store', $project), [
                'reason' => 'Unauthorized',
                'description' => 'Should fail with 403.',
            ])
            ->assertForbidden();
    }

    public function test_full_dispute_evidence_reviewer_and_binding_outcome_workflow(): void
    {
        [$client, $freelancer, $reviewer] = $this->createDisputeActors();

        $project = Project::create([
            'title' => 'Arbitration Workflow Project',
            'description' => 'End-to-end R15 verification.',
            'client_id' => $client->id,
            'freelancer_id' => $freelancer->id,
            'budget' => 2500.00,
            'status' => 'open',
        ]);

        // 1. Client opens a dispute
        $this->actingAs($client)
            ->post(route('projects.disputes.store', $project), [
                'reason' => 'Milestone scope disagreement',
                'description' => 'Requested revisions exceed original milestone spec.',
                'reviewer_type' => Dispute::REVIEWER_SYSTEM,
            ])
            ->assertRedirect();

        $dispute = Dispute::where('project_id', $project->id)->firstOrFail();
        $this->assertSame(Dispute::STATUS_OPEN, $dispute->status);
        $this->assertSame(Dispute::REVIEWER_SYSTEM, $dispute->reviewer_type);

        // 2. Assign a human reviewer
        $this->actingAs($client)
            ->post(route('projects.disputes.reviewer.assign', [$project, $dispute]), [
                'reviewer_type' => Dispute::REVIEWER_HUMAN,
                'assigned_reviewer_id' => $reviewer->id,
                'notes' => 'Escalating to designated arbitrator.',
            ])
            ->assertRedirect(route('projects.disputes.arbitration', [$project, $dispute]));

        $dispute->refresh();
        $this->assertSame(Dispute::STATUS_UNDER_REVIEW, $dispute->status);
        $this->assertSame(Dispute::REVIEWER_HUMAN, $dispute->reviewer_type);
        $this->assertSame($reviewer->id, $dispute->assigned_reviewer_id);

        // 3. Freelancer submits supporting evidence
        $this->actingAs($freelancer)
            ->post(route('projects.disputes.evidence.store', [$project, $dispute]), [
                'title' => 'Signed Specification & Delivery Commit',
                'notes' => 'Matches agreed milestone acceptance criteria.',
                'reference_url' => 'https://example.com/evidence-log',
            ])
            ->assertRedirect(route('projects.disputes.show', [$project, $dispute]));

        $this->assertDatabaseHas('dispute_evidences', [
            'dispute_id' => $dispute->id,
            'submitted_by' => $freelancer->id,
            'title' => 'Signed Specification & Delivery Commit',
        ]);

        // 4. Record final binding outcome
        $this->actingAs($reviewer)
            ->post(route('projects.disputes.resolve', [$project, $dispute]), [
                'outcome' => Dispute::OUTCOME_FAVOR_FREELANCER,
                'resolution_summary' => 'Deliverables satisfy the written milestone specification.',
            ])
            ->assertRedirect(route('projects.disputes.arbitration', [$project, $dispute]));

        $dispute->refresh();
        $this->assertSame(Dispute::STATUS_RESOLVED, $dispute->status);
        $this->assertSame(Dispute::OUTCOME_FAVOR_FREELANCER, $dispute->outcome);
        $this->assertNotNull($dispute->resolved_at);

        // 5. Verify arbitration audit log entries and views
        $this->assertGreaterThanOrEqual(4, ArbitrationLog::where('dispute_id', $dispute->id)->count());

        $this->actingAs($client)
            ->get(route('projects.disputes.show', [$project, $dispute]))
            ->assertOk()
            ->assertSee('Signed Specification & Delivery Commit')
            ->assertSee('Favor freelancer');

        $this->actingAs($freelancer)
            ->get(route('projects.disputes.arbitration', [$project, $dispute]))
            ->assertOk()
            ->assertSee('Deliverables satisfy the written milestone specification.');
    }

    public function test_freelancer_or_unassigned_user_cannot_resolve_dispute_assigned_to_specific_human_reviewer(): void
    {
        [$client, $freelancer, $reviewer] = $this->createDisputeActors();
        $otherUser = User::factory()->create();

        $project = Project::create([
            'title' => 'Strict Reviewer Guard Project',
            'description' => 'Ensures only assigned reviewer can resolve.',
            'client_id' => $client->id,
            'freelancer_id' => $freelancer->id,
            'budget' => 1500.00,
            'status' => 'open',
        ]);

        $dispute = Dispute::create([
            'project_id' => $project->id,
            'raised_by' => $client->id,
            'respondent_id' => $freelancer->id,
            'assigned_reviewer_id' => $reviewer->id,
            'reviewer_type' => Dispute::REVIEWER_HUMAN,
            'status' => Dispute::STATUS_UNDER_REVIEW,
            'reason' => 'Incomplete milestone delivery',
            'description' => 'Disputed deliverable.',
        ]);

        // Freelancer attempts to favor themselves -> 403
        $this->actingAs($freelancer)
            ->post(route('projects.disputes.resolve', [$project, $dispute]), [
                'outcome' => Dispute::OUTCOME_FAVOR_FREELANCER,
                'resolution_summary' => 'Self-approved outcome.',
            ])
            ->assertForbidden();

        // Client and unrelated user also cannot resolve when a specific human reviewer is assigned -> 403
        $this->actingAs($client)
            ->post(route('projects.disputes.resolve', [$project, $dispute]), [
                'outcome' => Dispute::OUTCOME_FAVOR_CLIENT,
                'resolution_summary' => 'Client attempt.',
            ])
            ->assertForbidden();

        $this->actingAs($otherUser)
            ->post(route('projects.disputes.resolve', [$project, $dispute]), [
                'outcome' => Dispute::OUTCOME_DISMISSED,
                'resolution_summary' => 'Other user attempt.',
            ])
            ->assertForbidden();

        // Assigned human reviewer CAN resolve -> 302
        $this->actingAs($reviewer)
            ->post(route('projects.disputes.resolve', [$project, $dispute]), [
                'outcome' => Dispute::OUTCOME_FAVOR_CLIENT,
                'resolution_summary' => 'Verified incomplete delivery against milestone terms.',
            ])
            ->assertRedirect(route('projects.disputes.arbitration', [$project, $dispute]));

        $this->assertSame(Dispute::STATUS_RESOLVED, $dispute->fresh()->status);
        $this->assertSame(Dispute::OUTCOME_FAVOR_CLIENT, $dispute->fresh()->outcome);
    }
}