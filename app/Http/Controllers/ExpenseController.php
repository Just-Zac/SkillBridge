<?php

namespace App\Http\Controllers;

use App\Http\Requests\ReviewExpenseRequest;
use App\Http\Requests\StoreExpenseRequest;
use App\Models\ExpenseItem;
use App\Models\Project;
use App\Models\User;
use App\Services\FinanceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ExpenseController extends Controller
{
    public function __construct(private readonly FinanceService $financeService) {}

    public function index(Project $project): View
    {
        $this->authorizeProjectAccess($project, auth()->user());

        $account = $this->financeService->getOrCreateAccount($project);
        $expenses = ExpenseItem::where('project_id', $project->id)
            ->with(['submitter', 'reviewer'])
            ->latest()
            ->get();

        return view('finances.expenses', [
            'project' => $project,
            'account' => $account->fresh(),
            'expenses' => $expenses,
        ]);
    }

    public function store(StoreExpenseRequest $request, Project $project): RedirectResponse
    {
        $user = $request->user();
        $this->authorizeProjectAccess($project, $user);

        $validated = $request->validated();

        $this->financeService->createExpense(
            project: $project,
            submitter: $user,
            title: $validated['title'],
            category: $validated['category'],
            amount: (float) $validated['amount'],
            receiptNote: $validated['receipt_note'] ?? null,
        );

        return redirect()
            ->route('projects.expenses.index', $project)
            ->with('status', 'Expense submitted for review.');
    }

    public function review(ReviewExpenseRequest $request, ExpenseItem $expense): RedirectResponse
    {
        $user = $request->user();
        $project = $expense->project;
        $this->authorizeProjectClientOrAdmin($project, $user);

        $this->financeService->reviewExpense(
            expense: $expense,
            reviewer: $user,
            decision: $request->validated()['status'],
        );

        return redirect()
            ->route('projects.expenses.index', $project)
            ->with('status', 'Expense review status updated.');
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
        $canReview = (int) $user->id === (int) $clientId
            || (method_exists($user, 'isAdmin') && $user->isAdmin());

        if (! $canReview) {
            abort(403);
        }
    }
}