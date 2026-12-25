<?php

namespace App\Services;

use App\Models\Deliverable;
use App\Models\DeliverableReview;
use App\Models\DeliverableVersion;
use App\Models\Milestone;
use App\Models\User;
use DomainException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class DeliverableService
{
    /** The freelancer accepted for the project submits the work. */
    public function canSubmit(Milestone $milestone, User $user): bool
    {
        return $milestone->project->freelancer_id !== null
            && $milestone->project->freelancer_id === $user->id;
    }

    /** The client who owns the project reviews the work. */
    public function canReview(Milestone $milestone, User $user): bool
    {
        return $milestone->project->client_id === $user->id;
    }

    public function canView(Milestone $milestone, User $user): bool
    {
        return $this->canSubmit($milestone, $user) || $this->canReview($milestone, $user);
    }

    /** First submission: creates the deliverable and its version 1. */
    public function submit(Milestone $milestone, User $actor, array $data, UploadedFile $file): Deliverable
    {
        if (! $this->canSubmit($milestone, $actor)) {
            throw new DomainException('Only the freelancer working on this project can submit deliverables.');
        }
        if ($milestone->status === 'completed') {
            throw new DomainException('This milestone is already completed.');
        }

        return DB::transaction(function () use ($milestone, $actor, $data, $file) {
            $deliverable = $milestone->deliverables()->create([
                'submitted_by' => $actor->id,
                'title'        => $data['title'],
                'description'  => $data['description'] ?? null,
                'status'       => 'submitted',
            ]);

            $this->addVersion($deliverable, $actor, $file, $data['note'] ?? null);
            $milestone->update(['status' => 'submitted']);

            return $deliverable;
        });
    }

    /** Resubmission: allowed only after the client asked for a revision. Each one is a new version. */
    public function resubmit(Deliverable $deliverable, User $actor, UploadedFile $file, ?string $note = null): Deliverable
    {
        $milestone = $deliverable->milestone;

        if (! $this->canSubmit($milestone, $actor)) {
            throw new DomainException('Only the freelancer working on this project can submit new versions.');
        }
        if ($deliverable->status !== 'revision_requested') {
            throw new DomainException('A new version can be submitted only after the client requests a revision.');
        }

        return DB::transaction(function () use ($deliverable, $milestone, $actor, $file, $note) {
            $this->addVersion($deliverable, $actor, $file, $note);
            $deliverable->update(['status' => 'submitted']);
            $milestone->update(['status' => 'submitted']);

            return $deliverable->refresh();
        });
    }

    /** The client gives feedback and either requests a revision or accepts the work. */
    public function review(Deliverable $deliverable, User $actor, string $decision, ?string $feedback = null): Deliverable
    {
        $milestone = $deliverable->milestone;

        if (! $this->canReview($milestone, $actor)) {
            throw new DomainException('Only the client who owns this project can review deliverables.');
        }
        if ($deliverable->status !== 'submitted') {
            throw new DomainException('This deliverable is not waiting for a review.');
        }
        if (! in_array($decision, DeliverableReview::DECISIONS, true)) {
            throw new DomainException('Unknown decision.');
        }
        if ($decision === 'revision_requested' && trim((string) $feedback) === '') {
            throw new DomainException('Please explain what needs to change when requesting a revision.');
        }

        return DB::transaction(function () use ($deliverable, $milestone, $actor, $decision, $feedback) {
            $version = $deliverable->latestVersion;

            DeliverableReview::create([
                'deliverable_id'         => $deliverable->id,
                'deliverable_version_id' => $version->id,
                'reviewer_id'            => $actor->id,
                'decision'               => $decision,
                'feedback'               => $feedback,
            ]);

            $deliverable->update(['status' => $decision]);

            // Final acceptance completes the milestone, a revision request reopens it.
            $milestone->update([
                'status' => $decision === 'accepted' ? 'completed' : 'in_progress',
            ]);

            return $deliverable->refresh();
        });
    }

    /** Saves the file privately and records it as the next version number. */
    private function addVersion(Deliverable $deliverable, User $actor, UploadedFile $file, ?string $note): DeliverableVersion
    {
        $next = ((int) $deliverable->versions()->max('version_no')) + 1;

        $original = $file->getClientOriginalName();
        $safeName = preg_replace('/[^A-Za-z0-9._-]/', '_', $original);
        $path = $file->storeAs("deliverables/{$deliverable->id}", "v{$next}_{$safeName}", 'local');

        return $deliverable->versions()->create([
            'version_no'    => $next,
            'file_path'     => $path,
            'original_name' => $original,
            'file_size'     => $file->getSize(),
            'note'          => $note,
            'uploaded_by'   => $actor->id,
        ]);
    }
}