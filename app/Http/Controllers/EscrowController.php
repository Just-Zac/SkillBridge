<?php

namespace App\Http\Controllers;

use App\Models\Milestone;
use App\Models\Project;
use App\Models\User;
use App\Services\EscrowService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Throwable;

class EscrowController extends Controller
{
    public function __construct(
        private readonly EscrowService $escrowService
    ) {}

    public function show(Request $request, Project $project): View
    {
        $this->authorizeViewer($request, $project);

        $project->load([
            'client',
            'freelancer',
            'milestones' => fn ($query) => $query->orderBy('position')->orderBy('id'),
            'milestones.milestonePayments',
            'escrowLedgers' => fn ($query) => $query->with(['milestone', 'payer', 'payee'])->latest('id'),
        ]);

        $freelancers = User::where('role', 'freelancer')
            ->orderBy('name')
            ->get(['id', 'name', 'email']);

        $totals = [
            'deposited' => $project->escrowLedgers->where('type', 'deposit')->sum('amount'),
            'held' => $project->milestones
                ->flatMap->milestonePayments
                ->where('status', 'escrow_held')
                ->sum('amount'),
            'released' => $project->escrowLedgers->where('type', 'release')->sum('amount'),
            'refunded' => $project->escrowLedgers->where('type', 'refund')->sum('amount'),
        ];

        $user = $request->user();
        $isClient = (int) $user->id === (int) $project->client_id;
        $isAssignedFreelancer = $project->freelancer_id !== null
            && (int) $user->id === (int) $project->freelancer_id
            && $user->role === 'freelancer';
        $canViewLedger = $isClient || $isAssignedFreelancer;

        return view('escrow.show', compact(
            'project',
            'freelancers',
            'totals',
            'isClient',
            'isAssignedFreelancer',
            'canViewLedger'
        ));
    }

    public function assignFreelancer(Request $request, Project $project): RedirectResponse
    {
        $this->authorizeClient($request, $project);

        $validated = $request->validate([
            'freelancer_id' => ['required', 'integer', 'exists:users,id'],
        ]);

        $freelancer = User::findOrFail((int) $validated['freelancer_id']);

        if ($freelancer->role !== 'freelancer') {
            return back()->withErrors(['escrow' => 'Only users with the freelancer role can be assigned.']);
        }

        if ((int) $freelancer->id === (int) $project->client_id) {
            return back()->withErrors(['escrow' => 'The project client cannot be assigned as the freelancer.']);
        }

        $project->update([
            'freelancer_id' => $freelancer->id,
        ]);

        return back()->with('status', "Assigned {$freelancer->name} as the freelancer for \"{$project->title}\".");
    }

    public function fund(Request $request, Project $project, Milestone $milestone): RedirectResponse
    {
        $this->authorizeClient($request, $project);
        $this->ensureMilestoneBelongsToProject($project, $milestone);

        if (! $project->freelancer_id) {
            return back()->withErrors(['escrow' => 'Please assign a freelancer to this project before funding escrow.']);
        }

        if ((int) $project->freelancer_id === (int) $project->client_id) {
            return back()->withErrors(['escrow' => 'Payer and payee cannot be the same user.']);
        }

        $validated = $request->validate([
            'amount' => ['nullable', 'numeric', 'min:0.01'],
        ]);

        try {
            $amount = isset($validated['amount']) ? (float) $validated['amount'] : null;
            $this->escrowService->fundMilestone(
                milestone: $milestone,
                amount: $amount,
                payerId: (int) $project->client_id,
                payeeId: (int) $project->freelancer_id
            );

            return back()->with('status', "Milestone \"{$milestone->title}\" funded into escrow.");
        } catch (Throwable $e) {
            return back()->withErrors(['escrow' => $e->getMessage()]);
        }
    }

    public function release(Request $request, Project $project, Milestone $milestone): RedirectResponse
    {
        $this->authorizeClient($request, $project);
        $this->ensureMilestoneBelongsToProject($project, $milestone);

        try {
            $this->escrowService->releaseMilestone(
                milestone: $milestone,
                payerId: (int) $project->client_id,
                payeeId: $project->freelancer_id ? (int) $project->freelancer_id : null
            );

            return back()->with('status', "Escrow funds released for milestone \"{$milestone->title}\".");
        } catch (Throwable $e) {
            return back()->withErrors(['escrow' => $e->getMessage()]);
        }
    }

    public function refund(Request $request, Project $project, Milestone $milestone): RedirectResponse
    {
        $this->authorizeClient($request, $project);
        $this->ensureMilestoneBelongsToProject($project, $milestone);

        try {
            $this->escrowService->refundMilestone(
                milestone: $milestone,
                payerId: (int) $project->client_id,
                payeeId: $project->freelancer_id ? (int) $project->freelancer_id : null
            );

            return back()->with('status', "Escrow funds refunded for milestone \"{$milestone->title}\".");
        } catch (Throwable $e) {
            return back()->withErrors(['escrow' => $e->getMessage()]);
        }
    }

    private function authorizeViewer(Request $request, Project $project): void
    {
        $user = $request->user();
        $userId = (int) $user->id;

        $isClient = $userId === (int) $project->client_id;
        $isAssignedFreelancer = $project->freelancer_id !== null
            && $userId === (int) $project->freelancer_id
            && $user->role === 'freelancer';

        if (! $isClient && ! $isAssignedFreelancer) {
            abort(403, 'You are not authorized to view this project\'s escrow.');
        }
    }

    private function authorizeClient(Request $request, Project $project): void
    {
        if ((int) $request->user()->id !== (int) $project->client_id) {
            abort(403, 'Only the project client can perform this escrow action.');
        }
    }

    private function ensureMilestoneBelongsToProject(Project $project, Milestone $milestone): void
    {
        if ((int) $milestone->project_id !== (int) $project->id) {
            abort(404);
        }
    }
}