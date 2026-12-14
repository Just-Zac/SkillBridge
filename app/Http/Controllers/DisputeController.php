<?php

namespace App\Http\Controllers;

use App\Http\Requests\AssignDisputeReviewerRequest;
use App\Http\Requests\ResolveDisputeRequest;
use App\Http\Requests\StoreDisputeEvidenceRequest;
use App\Http\Requests\StoreDisputeRequest;
use App\Models\Dispute;
use App\Models\DisputeEvidence;
use App\Models\Milestone;
use App\Models\Project;
use App\Models\User;
use App\Services\ArbitrationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DisputeController extends Controller
{
    public function __construct(private readonly ArbitrationService $arbitrationService) {}

    public function index(Request $request, Project $project): View
    {
        $user = $request->user();
        $this->authorizeIndexAccess($project, $user);

        $disputes = Dispute::where('project_id', $project->id)
            ->with(['milestone', 'raiser', 'respondent', 'assignedReviewer', 'evidences'])
            ->latest()
            ->get();

        $milestones = class_exists(Milestone::class)
            ? Milestone::where('project_id', $project->id)->orderBy('id')->get()
            : collect();

        return view('disputes.show', [
            'project' => $project,
            'disputes' => $disputes,
            'activeDispute' => $disputes->first(),
            'milestones' => $milestones,
            'reviewers' => $this->eligibleReviewers($project),
        ]);
    }

    public function show(Request $request, Project $project, Dispute $dispute): View
    {
        $this->ensureDisputeBelongsToProject($project, $dispute);
        $user = $request->user();
        $this->authorizeDisputeAccess($project, $dispute, $user);

        $disputes = Dispute::where('project_id', $project->id)
            ->with(['milestone', 'raiser', 'respondent', 'assignedReviewer', 'evidences'])
            ->latest()
            ->get();

        $dispute->load(['milestone', 'raiser', 'respondent', 'assignedReviewer', 'evidences.submitter', 'logs.actor']);

        $milestones = class_exists(Milestone::class)
            ? Milestone::where('project_id', $project->id)->orderBy('id')->get()
            : collect();

        return view('disputes.show', [
            'project' => $project,
            'disputes' => $disputes,
            'activeDispute' => $dispute,
            'milestones' => $milestones,
            'reviewers' => $this->eligibleReviewers($project),
        ]);
    }

    public function store(StoreDisputeRequest $request, Project $project): RedirectResponse
    {
        $user = $request->user();
        $this->authorizeParticipantAccess($project, $user);

        $dispute = $this->arbitrationService->openDispute(
            project: $project,
            raiser: $user,
            data: $request->validated(),
        );

        return redirect()
            ->route('projects.disputes.show', [$project, $dispute])
            ->with('status', 'Dispute opened and logged for arbitration.');
    }

    public function storeEvidence(
        StoreDisputeEvidenceRequest $request,
        Project $project,
        Dispute $dispute
    ): RedirectResponse {
        $this->ensureDisputeBelongsToProject($project, $dispute);
        $user = $request->user();
        $this->authorizeDisputeAccess($project, $dispute, $user);

        $this->arbitrationService->submitEvidence(
            dispute: $dispute,
            submitter: $user,
            data: $request->validated(),
            attachment: $request->file('attachment'),
        );

        return redirect()
            ->route('projects.disputes.show', [$project, $dispute])
            ->with('status', 'Evidence submitted to the dispute record.');
    }

    public function downloadEvidence(
        Request $request,
        Project $project,
        Dispute $dispute,
        DisputeEvidence $evidence
    ): StreamedResponse {
        $this->ensureDisputeBelongsToProject($project, $dispute);

        if ((int) $evidence->dispute_id !== (int) $dispute->id) {
            abort(404);
        }

        $user = $request->user();
        $this->authorizeDisputeAccess($project, $dispute, $user);

        if (! $evidence->file_path || ! Storage::disk('local')->exists($evidence->file_path)) {
            abort(404, 'Evidence file not found.');
        }

        $downloadName = $evidence->original_name ?: basename($evidence->file_path);

        if ($request->boolean('download')) {
            return Storage::disk('local')->download($evidence->file_path, $downloadName);
        }

        return Storage::disk('local')->response($evidence->file_path, $downloadName, [
            'Content-Disposition' => 'inline; filename="' . addslashes($downloadName) . '"',
        ]);
    }

    public function arbitration(Request $request, Project $project, Dispute $dispute): View
    {
        $this->ensureDisputeBelongsToProject($project, $dispute);
        $user = $request->user();
        $this->authorizeDisputeAccess($project, $dispute, $user);

        $dispute->load(['milestone', 'raiser', 'respondent', 'assignedReviewer', 'evidences.submitter', 'logs.actor']);

        return view('disputes.arbitration', [
            'project' => $project,
            'dispute' => $dispute,
            'reviewers' => $this->eligibleReviewers($project),
        ]);
    }

    public function assignReviewer(
        AssignDisputeReviewerRequest $request,
        Project $project,
        Dispute $dispute
    ): RedirectResponse {
        $this->ensureDisputeBelongsToProject($project, $dispute);
        $user = $request->user();
        $this->authorizeDisputeAccess($project, $dispute, $user);

        $validated = $request->validated();
        $reviewerId = isset($validated['assigned_reviewer_id']) && (int) $validated['assigned_reviewer_id'] > 0
            ? (int) $validated['assigned_reviewer_id']
            : null;

        if (($validated['reviewer_type'] ?? null) === Dispute::REVIEWER_HUMAN && $reviewerId) {
            $this->ensureReviewerIsNotProjectParty($project, $reviewerId);
        }

        $this->arbitrationService->assignReviewer(
            dispute: $dispute,
            actor: $user,
            reviewerType: $validated['reviewer_type'],
            reviewerId: $reviewerId,
            notes: $validated['notes'] ?? null,
        );

        return redirect()
            ->route('projects.disputes.arbitration', [$project, $dispute])
            ->with('status', 'Arbitration reviewer assignment updated.');
    }

    public function resolve(
        ResolveDisputeRequest $request,
        Project $project,
        Dispute $dispute
    ): RedirectResponse {
        $this->ensureDisputeBelongsToProject($project, $dispute);
        $user = $request->user();
        $this->authorizeDisputeAccess($project, $dispute, $user);
        $this->authorizeOutcomeResolution($dispute, $user);

        $this->arbitrationService->recordOutcome(
            dispute: $dispute,
            actor: $user,
            data: $request->validated(),
        );

        return redirect()
            ->route('projects.disputes.arbitration', [$project, $dispute])
            ->with('status', 'Binding arbitration outcome recorded.');
    }

    private function eligibleReviewers(Project $project)
    {
        $excludedIds = array_filter([
            (int) ($project->client_id ?? $project->user_id ?? 0),
            (int) ($project->freelancer_id ?? 0),
        ]);

        return User::query()
            ->when(! empty($excludedIds), fn ($query) => $query->whereNotIn('id', $excludedIds))
            ->orderBy('name')
            ->get();
    }

    private function ensureReviewerIsNotProjectParty(Project $project, int $reviewerId): void
    {
        $clientId = (int) ($project->client_id ?? $project->user_id ?? 0);
        $freelancerId = (int) ($project->freelancer_id ?? 0);

        if ($reviewerId === $clientId || ($freelancerId > 0 && $reviewerId === $freelancerId)) {
            throw ValidationException::withMessages([
                'assigned_reviewer_id' => 'The project client and project freelancer cannot be assigned as dispute reviewers.',
            ]);
        }
    }

    private function ensureDisputeBelongsToProject(Project $project, Dispute $dispute): void
    {
        if ((int) $dispute->project_id !== (int) $project->id) {
            abort(404);
        }
    }

    private function authorizeParticipantAccess(Project $project, ?User $user): void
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

    private function authorizeIndexAccess(Project $project, ?User $user): void
    {
        if (! $user) {
            abort(403);
        }

        $clientId = (int) ($project->client_id ?? $project->user_id ?? 0);
        $freelancerId = (int) ($project->freelancer_id ?? 0);
        $isParticipant = (int) $user->id === $clientId
            || ($freelancerId > 0 && (int) $user->id === $freelancerId)
            || (method_exists($user, 'isAdmin') && $user->isAdmin());

        if ($isParticipant) {
            return;
        }

        $isAssignedReviewerOnProject = Dispute::where('project_id', $project->id)
            ->where('assigned_reviewer_id', $user->id)
            ->exists();

        if (! $isAssignedReviewerOnProject) {
            abort(403);
        }
    }

    private function authorizeDisputeAccess(Project $project, Dispute $dispute, ?User $user): void
    {
        if (! $user) {
            abort(403);
        }

        $clientId = (int) ($project->client_id ?? $project->user_id ?? 0);
        $freelancerId = (int) ($project->freelancer_id ?? 0);
        $isAllowed = (int) $user->id === $clientId
            || ($freelancerId > 0 && (int) $user->id === $freelancerId)
            || ((int) $dispute->assigned_reviewer_id > 0 && (int) $user->id === (int) $dispute->assigned_reviewer_id)
            || (method_exists($user, 'isAdmin') && $user->isAdmin());

        if (! $isAllowed) {
            abort(403);
        }
    }

    private function authorizeOutcomeResolution(Dispute $dispute, User $user): void
    {
        $isAdmin = method_exists($user, 'isAdmin') && $user->isAdmin();

        if ($isAdmin) {
            return;
        }

        if ($dispute->reviewer_type === Dispute::REVIEWER_HUMAN) {
            $isAssignedHumanReviewer = (int) $dispute->assigned_reviewer_id > 0
                && (int) $dispute->assigned_reviewer_id === (int) $user->id;

            if (! $isAssignedHumanReviewer) {
                abort(403, 'Only the assigned human reviewer can record the binding outcome.');
            }

            return;
        }

        $isRespondent = (int) $dispute->respondent_id > 0
            && (int) $dispute->respondent_id === (int) $user->id;

        if ($isRespondent) {
            abort(403, 'Respondents cannot record a binding outcome under system arbitration.');
        }
    }
}