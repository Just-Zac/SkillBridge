<?php

namespace App\Http\Controllers;

use App\Http\Requests\DeliverableRequest;
use App\Http\Requests\DeliverableReviewRequest;
use App\Models\Deliverable;
use App\Models\DeliverableVersion;
use App\Models\Milestone;
use App\Services\DeliverableService;
use DomainException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class DeliverableController extends Controller
{
    public function __construct(private DeliverableService $service)
    {
    }

    /** All deliverables of one milestone. Client and accepted freelancer can view. */
    public function index(Request $request, Milestone $milestone)
    {
        $milestone->load('project');

        abort_unless($this->service->canView($milestone, $request->user()), 403);

        $deliverables = $milestone->deliverables()->with('latestVersion', 'submitter')->latest()->get();

        return view('deliverables.index', [
            'milestone'    => $milestone,
            'deliverables' => $deliverables,
            'canSubmit'    => $this->service->canSubmit($milestone, $request->user()),
        ]);
    }

    public function create(Request $request, Milestone $milestone)
    {
        $milestone->load('project');

        abort_unless($this->service->canSubmit($milestone, $request->user()), 403);

        return view('deliverables.form', compact('milestone'));
    }

    public function store(DeliverableRequest $request, Milestone $milestone)
    {
        $milestone->load('project');

        try {
            $deliverable = $this->service->submit(
                $milestone,
                $request->user(),
                $request->safe()->only(['title', 'description', 'note']),
                $request->file('file')
            );
        } catch (DomainException $e) {
            return back()->withInput()->withErrors(['deliverable' => $e->getMessage()]);
        }

        return redirect()->route('deliverables.show', $deliverable)->with('success', 'Deliverable submitted.');
    }

    /** One deliverable with its version history, feedback and the actions this user has. */
    public function show(Request $request, Deliverable $deliverable)
    {
        $deliverable->load('milestone.project', 'versions.uploader', 'reviews.reviewer', 'reviews.version');

        $milestone = $deliverable->milestone;

        abort_unless($this->service->canView($milestone, $request->user()), 403);

        return view('deliverables.show', [
            'deliverable' => $deliverable,
            'milestone'   => $milestone,
            'canSubmit'   => $this->service->canSubmit($milestone, $request->user()),
            'canReview'   => $this->service->canReview($milestone, $request->user()),
        ]);
    }

    /** Freelancer uploads a new version after a revision request. */
    public function resubmit(DeliverableRequest $request, Deliverable $deliverable)
    {
        $deliverable->load('milestone.project');

        try {
            $this->service->resubmit($deliverable, $request->user(), $request->file('file'), $request->input('note'));
        } catch (DomainException $e) {
            return back()->withErrors(['deliverable' => $e->getMessage()]);
        }

        return redirect()->route('deliverables.show', $deliverable)->with('success', 'New version submitted.');
    }

    /** Client: feedback, revision request or final acceptance. */
    public function review(DeliverableReviewRequest $request, Deliverable $deliverable)
    {
        $deliverable->load('milestone.project');

        try {
            $this->service->review(
                $deliverable,
                $request->user(),
                $request->input('decision'),
                $request->input('feedback')
            );
        } catch (DomainException $e) {
            return back()->withInput()->withErrors(['deliverable' => $e->getMessage()]);
        }

        $message = $request->input('decision') === 'accepted'
            ? 'Deliverable accepted. The milestone is now completed.'
            : 'Revision requested.';

        return redirect()->route('deliverables.show', $deliverable)->with('success', $message);
    }

    /** Download one stored version. Only people on the project can download. */
    public function download(Request $request, DeliverableVersion $version)
    {
        $version->load('deliverable.milestone.project');

        abort_unless($this->service->canView($version->deliverable->milestone, $request->user()), 403);

        abort_unless(Storage::disk('local')->exists($version->file_path), 404);

        return Storage::disk('local')->download($version->file_path, $version->original_name);
    }
}