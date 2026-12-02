{{-- FEATURE: F5 | Saved searches and opportunity alerts | OWNER: Adiyat Shaik --}}
<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                Saved Searches &amp; Opportunity Alerts
            </h2>
            <a href="{{ route('projects.index') }}"
               class="px-4 py-2 bg-indigo-600 text-white text-sm rounded-md hover:bg-indigo-700">
                Browse Projects
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-5xl mx-auto sm:px-6 lg:px-8 space-y-6">

            @if(session('success'))
                <div class="p-3 bg-green-100 text-green-800 rounded">{{ session('success') }}</div>
            @endif

            @if($errors->any())
                <div class="p-3 bg-red-50 text-red-700 rounded text-sm">
                    <ul class="list-disc list-inside">
                        @foreach($errors->all() as $e) <li>{{ $e }}</li> @endforeach
                    </ul>
                </div>
            @endif

            <div class="text-sm text-gray-500">
                You have <strong>{{ $savedSearches->count() }}</strong> of {{ \App\Models\SavedSearch::MAX_PER_USER }} saved searches.
            </div>

            @if($savedSearches->isEmpty())
                <div class="bg-white rounded-lg shadow p-8 text-center text-gray-500">
                    You have no saved searches yet. Go to
                    <a href="{{ route('projects.index') }}" class="text-indigo-600 hover:underline">Browse Projects</a>,
                    apply your filters, and click <strong>Save this search</strong>.
                </div>
            @else
                <div class="space-y-4">
                    @foreach($savedSearches as $search)
                        <div class="bg-white rounded-lg shadow p-5 space-y-3" x-data="{ editing: false }">
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div>
                                    <div class="flex items-center gap-2">
                                        <h3 class="font-semibold text-gray-800 text-base">{{ $search->name }}</h3>
                                        <span class="text-xs px-2 py-0.5 rounded-full {{ $search->is_active ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-600' }}">
                                            {{ $search->is_active ? 'Alerts On' : 'Paused' }}
                                        </span>
                                    </div>
                                    <p class="text-xs text-gray-400 mt-0.5">
                                        Last checked: {{ $search->last_checked_at ? $search->last_checked_at->diffForHumans() : 'Not checked yet' }}
                                    </p>
                                </div>

                                <div class="flex flex-wrap items-center gap-2">
                                    <a href="{{ route('projects.index', $search->criteria ?? []) }}"
                                       class="px-3 py-1 text-xs bg-indigo-50 text-indigo-700 rounded hover:bg-indigo-100">
                                        Run search
                                    </a>

                                    <button type="button" @click="editing = !editing"
                                            class="px-3 py-1 text-xs border border-gray-300 rounded hover:bg-gray-50">
                                        Rename
                                    </button>

                                    <form method="POST" action="{{ route('saved-searches.toggle', $search) }}">
                                        @csrf @method('PATCH')
                                        <button type="submit"
                                                class="px-3 py-1 text-xs border border-gray-300 rounded hover:bg-gray-50">
                                            {{ $search->is_active ? 'Turn off' : 'Turn on' }}
                                        </button>
                                    </form>

                                    <form method="POST" action="{{ route('saved-searches.destroy', $search) }}"
                                          onsubmit="return confirm('Delete this saved search?')">
                                        @csrf @method('DELETE')
                                        <button type="submit"
                                                class="px-3 py-1 text-xs text-red-600 border border-red-200 rounded hover:bg-red-50">
                                            Delete
                                        </button>
                                    </form>
                                </div>
                            </div>

                            {{-- Readable criteria badges --}}
                            <div class="flex flex-wrap gap-2">
                                @foreach($summaries[$search->id] ?? [] as $label)
                                    <span class="text-xs bg-gray-100 text-gray-700 px-2.5 py-1 rounded">
                                        {{ $label }}
                                    </span>
                                @endforeach
                            </div>

                            {{-- Inline rename form --}}
                            <form method="POST" action="{{ route('saved-searches.update', $search) }}"
                                  x-show="editing" x-cloak class="pt-2 border-t border-gray-100 flex gap-2 items-center">
                                @csrf @method('PATCH')
                                <input type="text" name="name" value="{{ $search->name }}" required maxlength="100"
                                       class="flex-1 border-gray-300 rounded-md shadow-sm text-sm">
                                <x-primary-button>Save</x-primary-button>
                                <button type="button" @click="editing = false" class="text-xs text-gray-500 hover:underline">Cancel</button>
                            </form>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
