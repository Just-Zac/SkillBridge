<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProjectFileRequest;
use App\Models\Project;
use App\Models\ProjectFile;
use App\Services\ProjectFileService;
use DomainException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ProjectFileController extends Controller
{
    public function __construct(private ProjectFileService $service)
    {
    }

    /** The project's file library. Only the client and the accepted freelancer can see it. */
    public function index(Request $request, Project $project)
    {
        abort_unless($this->service->isMember($project, $request->user()), 403);

        $filters = [
            'q'         => $request->query('q'),
            'category'  => $request->query('category'),
            'milestone' => $request->query('milestone') ? (int) $request->query('milestone') : null,
        ];

        $files = $this->service->list($project, $filters['q'], $filters['category'], $filters['milestone']);
        $milestones = $project->milestones()->orderBy('due_date')->get();

        return view('files.index', [
            'project'    => $project,
            'files'      => $files,
            'milestones' => $milestones,
            'filters'    => $filters,
            'categories' => ProjectFile::CATEGORIES,
        ]);
    }

    public function store(ProjectFileRequest $request, Project $project)
    {
        try {
            $this->service->upload(
                $project,
                $request->user(),
                $request->file('file'),
                $request->safe()->only(['name', 'category', 'milestone_id'])
            );
        } catch (DomainException $e) {
            return back()->withInput()->withErrors(['file_error' => $e->getMessage()]);
        }

        return redirect()->route('projects.files.index', $project)->with('success', 'File uploaded.');
    }

    /** Download one file. Only people on the project can download. */
    public function download(Request $request, ProjectFile $file)
    {
        $file->load('project');

        abort_unless($this->service->isMember($file->project, $request->user()), 403);
        abort_unless(Storage::disk('local')->exists($file->path), 404);

        return Storage::disk('local')->download($file->path, $file->original_name);
    }

    public function destroy(Request $request, ProjectFile $file)
    {
        $file->load('project');
        $project = $file->project;

        try {
            $this->service->delete($file, $request->user());
        } catch (DomainException $e) {
            return back()->withErrors(['file_error' => $e->getMessage()]);
        }

        return redirect()->route('projects.files.index', $project)->with('success', 'File deleted.');
    }
}