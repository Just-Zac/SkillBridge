<?php

namespace App\Http\Controllers;

use App\Http\Requests\DiscussionRequest;
use App\Models\Comment;
use App\Models\Discussion;
use App\Models\Project;
use App\Services\DiscussionService;
use DomainException;
use Illuminate\Http\Request;

class DiscussionController extends Controller
{
    public function __construct(private DiscussionService $service)
    {
    }

    /** All threads of a project. Only the client and the accepted freelancer can see them. */
    public function index(Request $request, Project $project)
    {
        abort_unless($this->service->isMember($project, $request->user()), 403);

        $discussions = $project->discussions()
            ->with('author')
            ->withCount('comments')
            ->latest()
            ->get();

        return view('discussions.index', compact('project', 'discussions'));
    }

    public function store(DiscussionRequest $request, Project $project)
    {
        try {
            $discussion = $this->service->createDiscussion($project, $request->user(), $request->validated());
        } catch (DomainException $e) {
            return back()->withInput()->withErrors(['discussion' => $e->getMessage()]);
        }

        return redirect()->route('discussions.show', $discussion)->with('success', 'Discussion started.');
    }

    /** One thread with its comments and replies. */
    public function show(Request $request, Discussion $discussion)
    {
        $discussion->load('project', 'author', 'comments.author', 'comments.replies.author');

        abort_unless($this->service->isMember($discussion->project, $request->user()), 403);

        // Top-level comments only; replies are loaded under each one.
        $comments = $discussion->comments->whereNull('parent_id');

        return view('discussions.show', [
            'discussion' => $discussion,
            'project'    => $discussion->project,
            'comments'   => $comments,
        ]);
    }

    public function update(DiscussionRequest $request, Discussion $discussion)
    {
        $discussion->load('project');

        try {
            $this->service->updateDiscussion($discussion, $request->user(), $request->validated());
        } catch (DomainException $e) {
            return back()->withInput()->withErrors(['discussion' => $e->getMessage()]);
        }

        return redirect()->route('discussions.show', $discussion)->with('success', 'Discussion updated.');
    }

    public function destroy(Request $request, Discussion $discussion)
    {
        $discussion->load('project');
        $project = $discussion->project;

        try {
            $this->service->deleteDiscussion($discussion, $request->user());
        } catch (DomainException $e) {
            return back()->withErrors(['discussion' => $e->getMessage()]);
        }

        return redirect()->route('projects.discussions.index', $project)->with('success', 'Discussion deleted.');
    }

    /** New comment, or a reply when parent_id is sent. */
    public function comment(DiscussionRequest $request, Discussion $discussion)
    {
        $discussion->load('project');

        try {
            $this->service->addComment(
                $discussion,
                $request->user(),
                $request->input('body'),
                $request->input('parent_id') ? (int) $request->input('parent_id') : null
            );
        } catch (DomainException $e) {
            return back()->withInput()->withErrors(['discussion' => $e->getMessage()]);
        }

        return redirect()->route('discussions.show', $discussion)->with('success', 'Comment posted.');
    }

    public function updateComment(DiscussionRequest $request, Comment $comment)
    {
        $comment->load('discussion.project');

        try {
            $this->service->updateComment($comment, $request->user(), $request->input('body'));
        } catch (DomainException $e) {
            return back()->withInput()->withErrors(['discussion' => $e->getMessage()]);
        }

        return redirect()->route('discussions.show', $comment->discussion_id)->with('success', 'Comment updated.');
    }

    public function destroyComment(Request $request, Comment $comment)
    {
        $comment->load('discussion.project');
        $discussionId = $comment->discussion_id;

        try {
            $this->service->deleteComment($comment, $request->user());
        } catch (DomainException $e) {
            return back()->withErrors(['discussion' => $e->getMessage()]);
        }

        return redirect()->route('discussions.show', $discussionId)->with('success', 'Comment deleted.');
    }
}