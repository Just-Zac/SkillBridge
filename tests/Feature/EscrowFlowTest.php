<?php

namespace Tests\Feature;

use App\Models\EscrowLedger;
use App\Models\Milestone;
use App\Models\MilestonePayment;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class EscrowFlowTest extends TestCase
{
    use RefreshDatabase;

    private function createProjectWithMilestone(): array
    {
        $client = User::factory()->create(['role' => 'client']);
        $freelancer = User::factory()->create(['role' => 'freelancer']);

        $project = Project::create([
            'client_id' => $client->id,
            'freelancer_id' => $freelancer->id,
            'title' => 'Escrow Test Project',
            'description' => 'Testing R11 milestone escrow flow',
            'budget' => 5000.00,
            'status' => 'open',
        ]);

        $milestone = Milestone::create([
            'project_id' => $project->id,
            'title' => 'Milestone 1',
            'description' => 'Initial deliverable',
            'acceptance_criteria' => 'Deliverable reviewed and approved',
            'amount' => 1500.00,
            'due_date' => now()->addWeek(),
            'status' => 'in_progress',
            'position' => 1,
        ]);

        return [$client, $freelancer, $project, $milestone];
    }

    public function test_client_can_fund_and_release_milestone_escrow(): void
    {
        [$client, $freelancer, $project, $milestone] = $this->createProjectWithMilestone();

        $this->actingAs($client)
            ->post(route('projects.milestones.escrow.fund', [$project, $milestone]), [
                'amount' => 1500.00,
            ])
            ->assertRedirect();

        $payment = MilestonePayment::where('milestone_id', $milestone->id)->first();
        $this->assertNotNull($payment);
        $this->assertSame('escrow_held', $payment->status);
        $this->assertEquals(1500.00, (float) $payment->amount);
        $this->assertNotNull($payment->funded_at);
        $this->assertNull($payment->released_at);

        $this->assertDatabaseHas('escrow_ledgers', [
            'project_id' => $project->id,
            'milestone_id' => $milestone->id,
            'payer_id' => $client->id,
            'payee_id' => $freelancer->id,
            'type' => 'deposit',
            'status' => 'completed',
        ]);

        $this->assertDatabaseHas('escrow_ledgers', [
            'project_id' => $project->id,
            'milestone_id' => $milestone->id,
            'payer_id' => $client->id,
            'payee_id' => $freelancer->id,
            'type' => 'hold',
            'status' => 'held',
        ]);

        $this->actingAs($client)
            ->post(route('projects.milestones.escrow.release', [$project, $milestone]))
            ->assertRedirect();

        $payment->refresh();
        $this->assertSame('released', $payment->status);
        $this->assertNotNull($payment->released_at);

        $this->assertDatabaseHas('escrow_ledgers', [
            'project_id' => $project->id,
            'milestone_id' => $milestone->id,
            'payer_id' => $client->id,
            'payee_id' => $freelancer->id,
            'type' => 'release',
            'status' => 'completed',
        ]);
    }

    public function test_client_can_refund_held_milestone_escrow(): void
    {
        [$client, $freelancer, $project, $milestone] = $this->createProjectWithMilestone();

        $this->actingAs($client)
            ->post(route('projects.milestones.escrow.fund', [$project, $milestone]), [
                'amount' => 1500.00,
            ])
            ->assertRedirect();

        $this->actingAs($client)
            ->post(route('projects.milestones.escrow.refund', [$project, $milestone]))
            ->assertRedirect();

        $payment = MilestonePayment::where('milestone_id', $milestone->id)->first();
        $this->assertNotNull($payment);
        $this->assertSame('refunded', $payment->status);

        $this->assertDatabaseHas('escrow_ledgers', [
            'project_id' => $project->id,
            'milestone_id' => $milestone->id,
            'payer_id' => $client->id,
            'payee_id' => $freelancer->id,
            'type' => 'refund',
            'status' => 'completed',
        ]);
    }

    public function test_cannot_release_unfunded_milestone(): void
    {
        [$client, , $project, $milestone] = $this->createProjectWithMilestone();

        $this->actingAs($client)
            ->post(route('projects.milestones.escrow.release', [$project, $milestone]))
            ->assertRedirect()
            ->assertSessionHasErrors('escrow');

        $this->assertDatabaseCount('milestone_payments', 0);
        $this->assertDatabaseCount('escrow_ledgers', 0);
    }

    public function test_escrow_ledger_entries_are_immutable(): void
    {
        [$client, $freelancer, $project, $milestone] = $this->createProjectWithMilestone();

        $this->actingAs($client)
            ->post(route('projects.milestones.escrow.fund', [$project, $milestone]), [
                'amount' => 1500.00,
            ])
            ->assertRedirect();

        $ledger = EscrowLedger::firstOrFail();

        try {
            $ledger->update(['amount' => 9999.00]);
            $this->fail('Expected RuntimeException when updating an EscrowLedger entry.');
        } catch (RuntimeException) {
            $this->assertTrue(true);
        }

        try {
            $ledger->delete();
            $this->fail('Expected RuntimeException when deleting an EscrowLedger entry.');
        } catch (RuntimeException) {
            $this->assertTrue(true);
        }

        $this->assertEquals(1500.00, (float) $ledger->fresh()->amount);
    }
}