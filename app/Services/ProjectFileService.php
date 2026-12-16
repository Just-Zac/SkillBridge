<?php

namespace App\Services;

use App\Models\Project;
use App\Models\ProjectFile;
use App\Models\User;
use DomainException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class ProjectFileService
{
    /** Members of a project: its client and the freelancer accepted for it. */
    public function isMember(Project $project, User $user): bool
    {
        return $project->client_id === $user->id
            || ($project->freelancer_id !== null && $project->freelancer_id === $user->id);
    }

    /** Files of a project, optionally filtered by search text, category or milestone. */
    public function list(Project $project, ?string $search, ?string $category, ?int $milestoneId): Collection
    {
        $query = $project->files()->with('uploader', 'milestone')->latest();

        if ($search !== null && trim($search) !== '') {
            $query->where('name', 'like', '%' . trim($search) . '%');
        }
        if ($category !== null && in_array($category, ProjectFile::CATEGORIES, true)) {
            $query->where('category', $category);
        }
        if ($milestoneId !== null) {
            $query->where('milestone_id', $milestoneId);
        }

        return $query->get();
    }

    public function upload(Project $project, User $actor, UploadedFile $file, array $data): ProjectFile
    {
        $this->guardMember($project, $actor);

        // A file may be tied to a milestone, but only one of this project's milestones.
        $milestoneId = $data['milestone_id'] ?? null;
        if ($milestoneId !== null && ! $project->milestones()->whereKey($milestoneId)->exists()) {
            throw new DomainException('That milestone does not belong to this project.');
        }

        $original = $file->getClientOriginalName();
        $safeName = preg_replace('/[^A-Za-z0-9._-]/', '_', $original);
        $path = $file->storeAs("project-files/{$project->id}", time() . '_' . $safeName, 'local');

        return $project->files()->create([
            'milestone_id'  => $milestoneId,
            'uploaded_by'   => $actor->id,
            'name'          => trim((string) ($data['name'] ?? '')) !== '' ? $data['name'] : $original,
            'original_name' => $original,
            'path'          => $path,
            'size'          => $file->getSize(),
            'category'      => $data['category'],
        ]);
    }

    /** The uploader may delete a file, and so may the project's client. */
    public function delete(ProjectFile $file, User $actor): void
    {
        $project = $file->project;

        $this->guardMember($project, $actor);

        if ($file->uploaded_by !== $actor->id && $project->client_id !== $actor->id) {
            throw new DomainException('You can delete only files you uploaded.');
        }

        Storage::disk('local')->delete($file->path);
        $file->delete();
    }

    private function guardMember(Project $project, User $actor): void
    {
        if (! $this->isMember($project, $actor)) {
            throw new DomainException('Only the client and the freelancer on this project can use its files.');
        }
    }
}