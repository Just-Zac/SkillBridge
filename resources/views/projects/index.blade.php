{{-- FEATURE: F4 | Advanced project discovery | OWNER: Adiyat Shaik --}}
<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Browse Open Projects
        </h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 flex flex-col lg:flex-row gap-6">

            {{-- ── Filters sidebar ──────────────────────────────────────────── --}}
            <aside class="w-full lg:w-64 shrink-0 space-y-4">
                @include('projects._filters')

                @if(auth()->user()->isFreelancer())
                    <div class="bg-white rounded-lg shadow p-4 space-y-3" x-data="{ open: false }">
                        <button type="button" @click="open = !open"
                                class="w-full text-center text-sm font-semibold bg-emerald-600 text-white py-2 px-3 rounded-md hover:bg-emerald-700 transition">
                            Save this search
                        </button>

                        <form method="POST" action="{{ route('saved-searches.store') }}" x-show="open" x-cloak class="space-y-2 pt-1">
                            @csrf
                            @foreach(\Illuminate\Support\Arr::except($criteria, ['page']) as $key => $value)
                                @if($value !== null && $value !== '')
                                    <input type="hidden" name="criteria[{{ $key }}]" value="{{ $value }}">
                                @endif
                            @endforeach
                            <label for="saved_search_name" class="block text-xs font-medium text-gray-600">Search name</label>
                            <input id="saved_search_name" type="text" name="name" required maxlength="100"
                                   placeholder="e.g. Remote Laravel Jobs"
                                   class="w-full border-gray-300 rounded-md shadow-sm text-sm">
                            <button type="submit"
                                    class="w-full bg-indigo-600 text-white text-xs font-semibold py-2 rounded-md hover:bg-indigo-700 transition">
                                Save &amp; Enable Alerts
                            </button>
                        </form>

                        @if($errors->has('name') || $errors->has('criteria.*'))
                            <div class="text-xs text-red-600">
                                {{ $errors->first('name') ?: $errors->first('criteria.*') }}
                            </div>
                        @endif
                    </div>
                @endif
            </aside>

            {{-- ── Project cards ────────────────────────────────────────────── --}}
            <main class="flex-1">
                @if(session('success'))
                    <div class="mb-4 p-3 bg-green-100 text-green-800 rounded">{{ session('success') }}</div>
                @endif

                @if($projects->isEmpty())
                    <div class="bg-white rounded-lg shadow p-8 text-center text-gray-500">
                        No open projects match your filters.
                    </div>
                @else
                    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                        @foreach($projects as $project)
                            @include('projects._project-card', ['project' => $project])
                        @endforeach
                    </div>

                    <div class="mt-6">
                        {{ $projects->links() }}
                    </div>
                @endif
            </main>

        </div>
    </div>
</x-app-layout>

