<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSavedSearchRequest;
use App\Http\Requests\UpdateSavedSearchRequest;
use App\Models\SavedSearch;
use App\Services\SavedSearchService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * FEATURE: F5 | Saved searches and opportunity alerts | OWNER: Adiyat Shaik
 */
class SavedSearchController extends Controller
{
    public function __construct(private readonly SavedSearchService $savedSearchService)
    {
    }

    public function index(Request $request): View
    {
        $this->authorize('viewAny', SavedSearch::class);

        $savedSearches = $request->user()
            ->savedSearches()
            ->latest()
            ->get();

        $summaries = $savedSearches->mapWithKeys(
            fn (SavedSearch $s) => [$s->id => $this->savedSearchService->criteriaSummary($s->criteria ?? [])]
        );

        return view('saved-searches.index', compact('savedSearches', 'summaries'));
    }

    public function store(StoreSavedSearchRequest $request): RedirectResponse
    {
        $this->authorize('create', SavedSearch::class);

        $criteria = $request->validated('criteria') ?? [];
        unset($criteria['page']);

        $request->user()->savedSearches()->create([
            'name'            => $request->validated('name'),
            'criteria'        => $criteria,
            'is_active'       => true,
            'last_checked_at' => now(),
        ]);

        return redirect()->route('saved-searches.index')
                         ->with('success', 'Saved search created. You will be alerted when matching projects are posted.');
    }

    public function update(UpdateSavedSearchRequest $request, SavedSearch $savedSearch): RedirectResponse
    {
        $this->authorize('update', $savedSearch);

        $savedSearch->update($request->validated());

        return redirect()->route('saved-searches.index')
                         ->with('success', 'Saved search updated.');
    }

    public function toggle(SavedSearch $savedSearch): RedirectResponse
    {
        $this->authorize('update', $savedSearch);

        $savedSearch->update(['is_active' => ! $savedSearch->is_active]);

        $state = $savedSearch->is_active ? 'enabled' : 'paused';

        return redirect()->route('saved-searches.index')
                         ->with('success', "Alerts {$state} for \"{$savedSearch->name}\".");
    }

    public function destroy(SavedSearch $savedSearch): RedirectResponse
    {
        $this->authorize('delete', $savedSearch);

        $savedSearch->delete();

        return redirect()->route('saved-searches.index')
                         ->with('success', 'Saved search deleted.');
    }
}
