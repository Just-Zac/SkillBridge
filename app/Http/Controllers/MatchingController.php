<?php

namespace App\Http\Controllers;

use App\Http\Requests\MatchPreferencesRequest;
use App\Models\Project;
use App\Services\MatchingService;
use Illuminate\View\View;

/**
 * FEATURE: F1 | Skill-based freelancer matching | OWNER: Adiyat Shaik
 */
class MatchingController extends Controller
{
    public function __construct(private readonly MatchingService $matchingService)
    {
    }

    public function index(MatchPreferencesRequest $request, Project $project): View
    {
        $this->authorize('findMatches', $project);

        $project->load('skills');
        $preferences      = $request->validated();
        $matches          = $this->matchingService->rankForProject($project, $preferences);
        $weights          = config('skillbridge.matching_weights');
        $availabilityOpts = config('skillbridge.availability_options');
        $proficiencyOpts  = config('skillbridge.proficiency_levels');

        return view('matches.index', compact(
            'project',
            'matches',
            'preferences',
            'weights',
            'availabilityOpts',
            'proficiencyOpts',
        ));
    }
}
