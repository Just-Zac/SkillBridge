<?php

namespace App\Services;

use App\Models\ArbitrationLog;
use App\Models\Dispute;
use App\Models\DisputeEvidence;
use App\Models\Project;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ArbitrationService
{
    public function openDispute(Project $project, User $raiser, array $data): Dispute
    {
        $clientId = (int) ($project->client_id ?? $project->user_id ?? 0);
        $freelancerId = (int) ($project->freelancer_id ?? 0);

        $respondentId = match (true) {
            (int) $raiser->id === $clientId => $freelancerId > 0 ? $freelancerId : null,
            $freelancerId > 0 && (int) $raiser->id === $freelancerId => $clientId > 0 ? $clientId : null,
            default => throw ValidationException::withMessages([
                'project' => 'Only project participants can raise a dispute for this project.',
            ]),
        };

        $reviewerType = ($data['reviewer_type'] ?? Dispute::REVIEWER_SYSTEM) === Dispute::REVIEWER_HUMAN
            ? Dispute::REVIEWER_HUMAN
            : Dispute::REVIEWER_SYSTEM;

        $assignedReviewerId = isset($data['assigned_reviewer_id']) && (int) $data['assigned_reviewer_id'] > 0
            ? (int) $data['assigned_reviewer_id']
            : null;

        if ($assignedReviewerId) {
            $this->ensureReviewerIsNotProjectParty($project, $assignedReviewerId);
            $reviewerType = Dispute::REVIEWER_HUMAN;
        }

        $initialStatus = $assignedReviewerId
            ? Dispute::STATUS_UNDER_REVIEW
            : Dispute::STATUS_OPEN;

        return DB::transaction(function () use (
            $project,
            $raiser,
            $respondentId,
            $assignedReviewerId,
            $reviewerType,
            $initialStatus,
            $data
        ) {
            $dispute = Dispute::create([
                'project_id' => $project->id,
                'milestone_id' => ! empty($data['milestone_id']) ? (int) $data['milestone_id'] : null,
                'raised_by' => $raiser->id,
                'respondent_id' => $respondentId,
                'assigned_reviewer_id' => $assignedReviewerId,
                'reviewer_type' => $reviewerType,
                'status' => $initialStatus,
                'outcome' => null,
                'reason' => trim((string) $data['reason']),
                'description' => trim((string) $data['description']),
                'resolution_summary' => null,
                'resolved_at' => null,
            ]);

            $this->recordLog(
                dispute: $dispute,
                actor: $raiser,
                actorType: ArbitrationLog::ACTOR_PARTICIPANT,
                action: ArbitrationLog::ACTION_OPENED,
                fromStatus: null,
                toStatus: $initialStatus,
                outcome: null,
                notes: 'Dispute opened: ' . $dispute->reason,
            );

            if ($assignedReviewerId) {
                $this->recordLog(
                    dispute: $dispute,
                    actor: $raiser,
                    actorType: ArbitrationLog::ACTOR_HUMAN,
                    action: ArbitrationLog::ACTION_REVIEWER_ASSIGNED,
                    fromStatus: Dispute::STATUS_OPEN,
                    toStatus: Dispute::STATUS_UNDER_REVIEW,
                    outcome: null,
                    notes: "Assigned human reviewer #{$assignedReviewerId}.",
                );
            }

            return $dispute->fresh(['milestone', 'raiser', 'respondent', 'assignedReviewer', 'evidences', 'logs']);
        });
    }

    public function assignReviewer(
        Dispute $dispute,
        User $actor,
        string $reviewerType,
        ?int $reviewerId = null,
        ?string $notes = null
    ): Dispute {
        if (in_array($dispute->status, [Dispute::STATUS_RESOLVED, Dispute::STATUS_DISMISSED], true)) {
            throw ValidationException::withMessages([
                'dispute' => 'Cannot reassign a reviewer after a dispute has been finalized.',
            ]);
        }

        $normalizedType = $reviewerType === Dispute::REVIEWER_HUMAN
            ? Dispute::REVIEWER_HUMAN
            : Dispute::REVIEWER_SYSTEM;

        if ($normalizedType === Dispute::REVIEWER_HUMAN && ! $reviewerId) {
            throw ValidationException::withMessages([
                'assigned_reviewer_id' => 'Please select a human reviewer when assigning human arbitration.',
            ]);
        }

        if ($normalizedType === Dispute::REVIEWER_HUMAN && $reviewerId) {
            $project = $dispute->project()->first();
            if ($project) {
                $this->ensureReviewerIsNotProjectParty($project, $reviewerId);
            }
        }

        $resolvedReviewerId = $normalizedType === Dispute::REVIEWER_HUMAN ? $reviewerId : null;

        return DB::transaction(function () use ($dispute, $actor, $normalizedType, $resolvedReviewerId, $notes) {
            $fromStatus = $dispute->status;
            $toStatus = $fromStatus === Dispute::STATUS_OPEN
                ? Dispute::STATUS_UNDER_REVIEW
                : $fromStatus;

            $dispute->update([
                'reviewer_type' => $normalizedType,
                'assigned_reviewer_id' => $resolvedReviewerId,
                'status' => $toStatus,
            ]);

            $detail = $normalizedType === Dispute::REVIEWER_HUMAN
                ? "Reviewer set to human reviewer #{$resolvedReviewerId}."
                : 'Reviewer set to automated/system arbitration.';

            if (! empty($notes)) {
                $detail .= ' ' . trim($notes);
            }

            $this->recordLog(
                dispute: $dispute,
                actor: $actor,
                actorType: $normalizedType === Dispute::REVIEWER_HUMAN
                    ? ArbitrationLog::ACTOR_HUMAN
                    : ArbitrationLog::ACTOR_SYSTEM,
                action: ArbitrationLog::ACTION_REVIEWER_ASSIGNED,
                fromStatus: $fromStatus,
                toStatus: $toStatus,
                outcome: null,
                notes: $detail,
            );

            return $dispute->fresh(['assignedReviewer', 'logs']);
        });
    }

    public function submitEvidence(
        Dispute $dispute,
        User $submitter,
        array $data,
        ?UploadedFile $attachment = null
    ): DisputeEvidence {
        if (in_array($dispute->status, [Dispute::STATUS_RESOLVED, Dispute::STATUS_DISMISSED], true)) {
            throw ValidationException::withMessages([
                'title' => 'Evidence cannot be added after a binding outcome has been recorded.',
            ]);
        }

        return DB::transaction(function () use ($dispute, $submitter, $data, $attachment) {
            $filePath = null;
            $originalName = null;

            if ($attachment) {
                $filePath = $attachment->store("disputes/{$dispute->id}", 'local');
                $originalName = $attachment->getClientOriginalName();
            }

            $evidence = DisputeEvidence::create([
                'dispute_id' => $dispute->id,
                'submitted_by' => $submitter->id,
                'title' => trim((string) $data['title']),
                'notes' => isset($data['notes']) ? trim((string) $data['notes']) : null,
                'reference_url' => ! empty($data['reference_url']) ? trim((string) $data['reference_url']) : null,
                'file_path' => $filePath,
                'original_name' => $originalName,
            ]);

            $fromStatus = $dispute->status;
            $toStatus = $fromStatus === Dispute::STATUS_OPEN
                ? Dispute::STATUS_UNDER_REVIEW
                : $fromStatus;

            if ($toStatus !== $fromStatus) {
                $dispute->update(['status' => $toStatus]);
            }

            $this->recordLog(
                dispute: $dispute,
                actor: $submitter,
                actorType: ArbitrationLog::ACTOR_PARTICIPANT,
                action: ArbitrationLog::ACTION_EVIDENCE_SUBMITTED,
                fromStatus: $fromStatus,
                toStatus: $toStatus,
                outcome: null,
                notes: "Submitted evidence: {$evidence->title}" . ($originalName ? " ({$originalName})" : ''),
            );

            return $evidence;
        });
    }

    public function recordOutcome(Dispute $dispute, User $actor, array $data): Dispute
    {
        if (in_array($dispute->status, [Dispute::STATUS_RESOLVED, Dispute::STATUS_DISMISSED], true)) {
            throw ValidationException::withMessages([
                'outcome' => 'A binding outcome has already been recorded for this dispute.',
            ]);
        }

        $isAdmin = method_exists($actor, 'isAdmin') && $actor->isAdmin();

        if (! $isAdmin) {
            if ($dispute->reviewer_type === Dispute::REVIEWER_HUMAN) {
                if ((int) $dispute->assigned_reviewer_id !== (int) $actor->id) {
                    throw ValidationException::withMessages([
                        'outcome' => 'Only the assigned human reviewer can record the binding outcome.',
                    ]);
                }
            } elseif ((int) $dispute->respondent_id === (int) $actor->id) {
                throw ValidationException::withMessages([
                    'outcome' => 'Respondents cannot record a binding outcome under system arbitration.',
                ]);
            }
        }

        $outcome = (string) $data['outcome'];
        $toStatus = $outcome === Dispute::OUTCOME_DISMISSED
            ? Dispute::STATUS_DISMISSED
            : Dispute::STATUS_RESOLVED;

        $actorType = $dispute->reviewer_type === Dispute::REVIEWER_HUMAN
            ? ArbitrationLog::ACTOR_HUMAN
            : ArbitrationLog::ACTOR_SYSTEM;

        return DB::transaction(function () use ($dispute, $actor, $outcome, $toStatus, $actorType, $data) {
            $fromStatus = $dispute->status;
            $now = now();
            $summary = trim((string) $data['resolution_summary']);

            $dispute->update([
                'status' => $toStatus,
                'outcome' => $outcome,
                'resolution_summary' => $summary,
                'resolved_at' => $now,
                'assigned_reviewer_id' => $dispute->assigned_reviewer_id
                    ?? ($actorType === ArbitrationLog::ACTOR_HUMAN ? $actor->id : null),
            ]);

            $this->recordLog(
                dispute: $dispute,
                actor: $actor,
                actorType: $actorType,
                action: ArbitrationLog::ACTION_OUTCOME_RECORDED,
                fromStatus: $fromStatus,
                toStatus: $toStatus,
                outcome: $outcome,
                notes: "Outcome [{$outcome}]: {$summary}",
            );

            return $dispute->fresh(['assignedReviewer', 'logs']);
        });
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

    private function recordLog(
        Dispute $dispute,
        ?User $actor,
        string $actorType,
        string $action,
        ?string $fromStatus,
        ?string $toStatus,
        ?string $outcome,
        ?string $notes
    ): ArbitrationLog {
        return ArbitrationLog::create([
            'dispute_id' => $dispute->id,
            'actor_id' => $actor?->id,
            'actor_type' => $actorType,
            'action' => $action,
            'from_status' => $fromStatus,
            'to_status' => $toStatus,
            'outcome' => $outcome,
            'notes' => $notes,
            'recorded_at' => now(),
        ]);
    }
}