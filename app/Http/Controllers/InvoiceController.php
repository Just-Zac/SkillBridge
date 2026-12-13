<?php

namespace App\Http\Controllers;

use App\Http\Requests\RecordInvoicePaymentRequest;
use App\Http\Requests\StoreInvoiceRequest;
use App\Models\Invoice;
use App\Models\Milestone;
use App\Models\Project;
use App\Models\User;
use App\Services\FinanceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class InvoiceController extends Controller
{
    public function __construct(private readonly FinanceService $financeService) {}

    public function index(Project $project): View
    {
        $this->authorizeProjectAccess($project, auth()->user());

        $account = $this->financeService->getOrCreateAccount($project);
        $invoices = Invoice::where('project_id', $project->id)
            ->with(['issuer', 'milestone'])
            ->latest()
            ->get();

        $milestones = Milestone::where('project_id', $project->id)
            ->orderBy('id')
            ->get();

        return view('finances.invoice', [
            'project' => $project,
            'account' => $account->fresh(),
            'invoices' => $invoices,
            'milestones' => $milestones,
        ]);
    }

    public function store(StoreInvoiceRequest $request, Project $project): RedirectResponse
    {
        $user = $request->user();
        $this->authorizeProjectAccess($project, $user);

        $validated = $request->validated();
        $milestone = null;

        if (! empty($validated['milestone_id'])) {
            $milestone = Milestone::where('id', $validated['milestone_id'])
                ->where('project_id', $project->id)
                ->firstOrFail();
        }

        $this->financeService->generateInvoice(
            project: $project,
            issuer: $user,
            subtotal: (float) $validated['subtotal'],
            taxAmount: (float) ($validated['tax_amount'] ?? 0),
            dueDate: $validated['due_date'] ?? null,
            notes: $validated['notes'] ?? null,
            milestone: $milestone,
        );

        return redirect()
            ->route('projects.invoices.index', $project)
            ->with('status', 'Invoice generated successfully.');
    }

    public function pay(RecordInvoicePaymentRequest $request, Invoice $invoice): RedirectResponse
    {
        $user = $request->user();
        $project = $invoice->project;
        $this->authorizeProjectClientOrAdmin($project, $user);

        $this->financeService->recordPayment(
            invoice: $invoice,
            paymentAmount: (float) $request->validated()['amount'],
        );

        return redirect()
            ->route('projects.invoices.index', $project)
            ->with('status', 'Invoice payment recorded.');
    }

    private function authorizeProjectAccess(Project $project, ?User $user): void
    {
        if (! $user) {
            abort(403);
        }

        $clientId = $project->client_id ?? $project->user_id;
        $isParticipant = (int) $user->id === (int) $clientId
            || ((int) ($project->freelancer_id ?? 0) > 0 && (int) $user->id === (int) $project->freelancer_id)
            || (method_exists($user, 'isAdmin') && $user->isAdmin());

        if (! $isParticipant) {
            abort(403);
        }
    }

    private function authorizeProjectClientOrAdmin(Project $project, ?User $user): void
    {
        if (! $user) {
            abort(403);
        }

        $clientId = $project->client_id ?? $project->user_id;
        $canPay = (int) $user->id === (int) $clientId
            || (method_exists($user, 'isAdmin') && $user->isAdmin());

        if (! $canPay) {
            abort(403);
        }
    }
}