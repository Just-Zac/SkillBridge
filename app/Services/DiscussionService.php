<?php

namespace App\Services;

use App\Models\Comment;
use App\Models\Discussion;
use App\Models\Project;
use App\Models\User;
use DomainException;

class DiscussionService
{
    /** Members of a project: its client and the freelancer accepted for it. */
    public function isMember(Project $project, User $user): bool
    {
        return $project->client_id === $user->id
            || ($project->freelancer_id !== null && $project->freelancer_id === $user->id);
    }

    public function createDiscussion(Project $project, User $actor, array $data): Discussion
    {
        $this->guardMember($project, $actor);

        return $project->discussions()->create([
            'user_id' => $actor->id,
            'title'   => $data['title'],
            'body'    => $data['body'],
        ]);
    }

    /** Only the author edits a discussion. */
    public function updateDiscussion(Discussion $discussion, User $actor, array $data): Discussion
    {
        $this->guardMember($discussion->project, $actor);

        if ($discussion->user_id !== $actor->id) {
            throw new DomainException('You can edit only your own discussions.');
        }

        $discussion->update(['title' => $data['title'], 'body' => $data['body']]);

        return $discussion->refresh();
    }

    /** The author may delete a discussion, and so may the project's client. */
    public function deleteDiscussion(Discussion $discussion, User $actor): void
    {
        $this->guardMember($discussion->project, $actor);

        if ($discussion->user_id !== $actor->id && $discussion->project->client_id !== $actor->id) {
            throw new DomainException('You can delete only your own discussions.');
        }

        $discussion->delete();
    }

    /**
     * Adds a comment, or a reply when $parentId is given. Replies stay one level deep:
     * replying to a reply attaches to the original comment.
     */
    public function addComment(Discussion $discussion, User $actor, string $body, ?int $parentId = null): Comment
    {
        $this->guardMember($discussion->project, $actor);

        if ($parentId !== null) {
            $parent = Comment::find($parentId);

            if ($parent === null || $parent->discussion_id !== $discussion->id) {
                throw new DomainException('That comment is not part of this discussion.');
            }

            $parentId = $parent->parent_id ?? $parent->id;
        }

        return $discussion->comments()->create([
            'user_id'   => $actor->id,
            'parent_id' => $parentId,
            'body'      => $body,
        ]);
    }

    public function updateComment(Comment $comment, User $actor, string $body): Comment
    {
        $this->guardMember($comment->discussion->project, $actor);

        if ($comment->user_id !== $actor->id) {
            throw new DomainException('You can edit only your own comments.');
        }

        $comment->update(['body' => $body]);

        return $comment->refresh();
    }

    public function deleteComment(Comment $comment, User $actor): void
    {
        $project = $comment->discussion->project;

        $this->guardMember($project, $actor);

        if ($comment->user_id !== $actor->id && $project->client_id !== $actor->id) {
            throw new DomainException('You can delete only your own comments.');
        }

        $comment->delete();
    }

    private function guardMember(Project $project, User $actor): void
    {
        if (! $this->isMember($project, $actor)) {
            throw new DomainException('Only the client and the freelancer on this project can use its discussions.');
        }
    }
}