<?php

namespace Tests\Feature;

use App\Models\ExpenseItem;
use App\Models\Invoice;
use App\Models\Project;
use App\Models\ProjectAccount;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjectFinanceTest extends TestCase
{
    use RefreshDatabase;

    private function createProjectWithUsers(): array
    {
        $client = User::factory()->create();
        $freelancer = User::factory()->create();
        $outsider = User::factory()->create();

        $project = Project::create([
            'title' => 'SkillBridge Finance Test Project',
            'description' => 'Testing R13 invoices and expenses.',
            'client_id' => $client->id,
            'freelancer_id' => $freelancer->id,
            'budget' => 1000.00,
            'status' => 'open',
        ]);

        return [$project, $client, $freelancer, $outsider];
    }

    public function test_outsider_cannot_access_project_invoices_or_expenses(): void
    {
        [$project, , , $outsider] = $this->createProjectWithUsers();

        $this->actingAs($outsider)
            ->get(route('projects.invoices.index', $project))
            ->assertForbidden();

        $this->actingAs($outsider)
            ->get(route('projects.expenses.index', $project))
            ->assertForbidden();
    }

    public function test_invoice_generation_and_partial_to_full_payment_updates_balances(): void
    {
        [$project, $client, $freelancer] = $this->createProjectWithUsers();

        $this->actingAs($freelancer)
            ->post(route('projects.invoices.store', $project), [
                'subtotal' => 400.00,
                'tax_amount' => 50.00,
                'notes' => 'Sprint 1 invoice',
            ])
            ->assertRedirect(route('projects.invoices.index', $project));

        $invoice = Invoice::where('project_id', $project->id)->firstOrFail();
        $this->assertEquals(450.00, (float) $invoice->total_amount);
        $this->assertEquals(Invoice::STATUS_ISSUED, $invoice->status);

        $account = ProjectAccount::where('project_id', $project->id)->firstOrFail();
        $this->assertEquals(450.00, (float) $account->total_invoiced);
        $this->assertEquals(450.00, (float) $account->outstanding_balance);

        // Partial payment by client
        $this->actingAs($client)
            ->post(route('invoices.pay', $invoice), [
                'amount' => 200.00,
            ])
            ->assertRedirect(route('projects.invoices.index', $project));

        $invoice->refresh();
        $account->refresh();
        $this->assertEquals(Invoice::STATUS_PARTIALLY_PAID, $invoice->status);
        $this->assertEquals(200.00, (float) $invoice->amount_paid);
        $this->assertEquals(200.00, (float) $account->total_paid);
        $this->assertEquals(250.00, (float) $account->outstanding_balance);

        // Remaining payment settles invoice
        $this->actingAs($client)
            ->post(route('invoices.pay', $invoice), [
                'amount' => 250.00,
            ])
            ->assertRedirect(route('projects.invoices.index', $project));

        $invoice->refresh();
        $account->refresh();
        $this->assertEquals(Invoice::STATUS_PAID, $invoice->status);
        $this->assertEquals(450.00, (float) $invoice->amount_paid);
        $this->assertEquals(0.00, (float) $account->outstanding_balance);
    }

    public function test_expense_submission_approval_and_rejection_recalculates_account(): void
    {
        [$project, $client, $freelancer] = $this->createProjectWithUsers();

        // Freelancer submits pending expense (should not add to approved total yet)
        $this->actingAs($freelancer)
            ->post(route('projects.expenses.store', $project), [
                'title' => 'Cloud Staging Server',
                'category' => 'Hosting',
                'amount' => 120.00,
                'receipt_note' => 'Monthly staging instance',
            ])
            ->assertRedirect(route('projects.expenses.index', $project));

        $approvedExpense = ExpenseItem::where('project_id', $project->id)->firstOrFail();
        $account = ProjectAccount::where('project_id', $project->id)->firstOrFail();
        $this->assertEquals(ExpenseItem::STATUS_PENDING, $approvedExpense->status);
        $this->assertEquals(0.00, (float) $account->approved_expenses_total);

        // Client approves the expense
        $this->actingAs($client)
            ->patch(route('expenses.review', $approvedExpense), [
                'status' => ExpenseItem::STATUS_APPROVED,
            ])
            ->assertRedirect(route('projects.expenses.index', $project));

        $account->refresh();
        $this->assertEquals(120.00, (float) $account->approved_expenses_total);
        $this->assertEquals(120.00, (float) $account->outstanding_balance);

        // Submit a second expense and reject it
        $this->actingAs($freelancer)
            ->post(route('projects.expenses.store', $project), [
                'title' => 'Unapproved Extra Tool',
                'category' => 'Software',
                'amount' => 75.00,
            ])
            ->assertRedirect(route('projects.expenses.index', $project));

        $rejectedExpense = ExpenseItem::latest('id')->firstOrFail();

        $this->actingAs($client)
            ->patch(route('expenses.review', $rejectedExpense), [
                'status' => ExpenseItem::STATUS_REJECTED,
            ])
            ->assertRedirect(route('projects.expenses.index', $project));

        $account->refresh();
        $this->assertEquals(120.00, (float) $account->approved_expenses_total);
        $this->assertEquals(120.00, (float) $account->outstanding_balance);
    }
}