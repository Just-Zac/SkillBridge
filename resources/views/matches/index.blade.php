{{-- FEATURE: F1 | Skill-based freelancer matching | OWNER: Adiyat Shaik --}}
<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-4 flex-wrap">
            <div>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                    Matching Freelancers: {{ $project->title }}
                </h2>
                <p class="text-xs text-gray-500 mt-0.5">
                    Ranked 0–100 using weighted skill coverage, experience, portfolio relevance, availability, budget fit &amp; preferences.
                </p>
            </div>
            <a href="{{ route('projects.show', $project) }}"
               class="px-4 py-2 text-sm border border-gray-300 rounded-md hover:bg-gray-50">
                ← Back to Project
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-5xl mx-auto sm:px-6 lg:px-8 space-y-6">

            @if($project->skills->isEmpty())
                <div class="bg-white rounded-lg shadow p-8 text-center space-y-3">
                    <p class="text-gray-700 font-medium">This project has no required skills yet.</p>
                    <p class="text-sm text-gray-500">
                        Add at least one required skill so we can rank matching freelancers accurately.
                    </p>
                    <a href="{{ route('projects.edit', $project) }}"
                       class="inline-block px-4 py-2 bg-indigo-600 text-white text-sm rounded-md hover:bg-indigo-700">
                        Edit Project Skills
                    </a>
                </div>
            @else

                {{-- ── Client Preferences Form ──────────────────────────────── --}}
                <form method="GET" action="{{ route('projects.matches.index', $project) }}"
                      class="bg-white rounded-lg shadow p-5">
                    <h3 class="text-sm font-semibold text-gray-700 uppercase tracking-wide mb-3">
                        Client Preferences
                    </h3>

                    <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-4">
                        <div>
                            <label for="min_score" class="block text-xs font-medium text-gray-600 mb-1">Min Score (0–100)</label>
                            <input id="min_score" type="number" name="min_score" min="0" max="100" step="1"
                                   value="{{ $preferences['min_score'] ?? '' }}"
                                   placeholder="e.g. 50"
                                   class="w-full border-gray-300 rounded-md shadow-sm text-sm">
                        </div>

                        <div>
                            <label for="max_hourly_rate" class="block text-xs font-medium text-gray-600 mb-1">Max Hourly Rate (৳)</label>
                            <input id="max_hourly_rate" type="number" name="max_hourly_rate" min="0" step="50"
                                   value="{{ $preferences['max_hourly_rate'] ?? '' }}"
                                   placeholder="e.g. 1500"
                                   class="w-full border-gray-300 rounded-md shadow-sm text-sm">
                        </div>

                        <div>
                            <label for="availability" class="block text-xs font-medium text-gray-600 mb-1">Availability</label>
                            <select id="availability" name="availability"
                                    class="w-full border-gray-300 rounded-md shadow-sm text-sm">
                                <option value="">Any availability</option>
                                @foreach($availabilityOpts as $key => $label)
                                    <option value="{{ $key }}" @selected(($preferences['availability'] ?? '') === $key)>
                                        {{ $label }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="flex items-end pb-1">
                            <label class="inline-flex items-center gap-2 text-sm text-gray-700 cursor-pointer">
                                <input type="checkbox" name="verified_only" value="1"
                                       @checked(! empty($preferences['verified_only']))
                                       class="rounded border-gray-300 text-indigo-600 shadow-sm">
                                Verified freelancers only
                            </label>
                        </div>
                    </div>

                    <div class="mt-4 flex gap-2">
                        <button type="submit"
                                class="px-4 py-2 bg-indigo-600 text-white text-sm font-medium rounded-md hover:bg-indigo-700">
                            Apply Preferences
                        </button>
                        <a href="{{ route('projects.matches.index', $project) }}"
                           class="px-4 py-2 bg-gray-100 text-gray-700 text-sm rounded-md hover:bg-gray-200">
                            Reset
                        </a>
                    </div>
                </form>

                {{-- ── Ranked Freelancer Results ────────────────────────────── --}}
                @if($matches->isEmpty())
                    <div class="bg-white rounded-lg shadow p-8 text-center text-gray-500">
                        No freelancers match the project's required skills and your current preferences.
                    </div>
                @else
                    <div class="space-y-4">
                        @foreach($matches as $rank => $entry)
                            @php
                                $freelancer = $entry['user'];
                                $profile    = $entry['profile'];
                                $breakdown  = $entry['breakdown'];
                            @endphp
                            <div class="bg-white rounded-lg shadow p-6 space-y-4">
                                <div class="flex flex-wrap items-start justify-between gap-4">
                                    <div>
                                        <div class="flex items-center gap-2 flex-wrap">
                                            <span class="text-xs font-bold text-gray-400">#{{ $rank + 1 }}</span>
                                            <a href="{{ route('freelancers.show', $freelancer) }}"
                                               class="text-lg font-semibold text-gray-800 hover:text-indigo-600">
                                                {{ $freelancer->name }}
                                            </a>
                                            @if($entry['is_verified'])
                                                <span class="text-xs bg-green-100 text-green-800 px-2.5 py-0.5 rounded-full font-semibold">
                                                    Identity Verified
                                                </span>
                                            @endif
                                        </div>

                                        @if($profile?->headline)
                                            <p class="text-sm text-indigo-600 mt-0.5">{{ $profile->headline }}</p>
                                        @endif

                                        <div class="mt-2 flex flex-wrap gap-4 text-xs text-gray-500">
                                            @if($profile?->hourly_rate !== null)
                                                <span>৳{{ number_format((float) $profile->hourly_rate, 0) }}/hr</span>
                                            @endif
                                            @if($profile?->availability)
                                                <span>{{ $availabilityOpts[$profile->availability] ?? $profile->availability }}</span>
                                            @endif
                                            <span>{{ $profile?->years_experience ?? 0 }} yr(s) experience</span>
                                        </div>
                                    </div>

                                    {{-- Total score badge --}}
                                    <div class="text-right shrink-0">
                                        <div class="inline-flex items-baseline gap-1 px-3 py-1.5 rounded-lg bg-indigo-50 text-indigo-800">
                                            <span class="text-2xl font-bold">{{ number_format($entry['total_score'], 1) }}</span>
                                            <span class="text-xs text-indigo-600">/ 100</span>
                                        </div>
                                        <div class="mt-2">
                                            <a href="{{ route('freelancers.show', $freelancer) }}"
                                               class="text-xs text-indigo-600 hover:underline font-medium">
                                                View Profile →
                                            </a>
                                        </div>
                                    </div>
                                </div>

                                {{-- Matched skills --}}
                                <div class="flex flex-wrap gap-2">
                                    @foreach($entry['matched_skills'] as $us)
                                        <span class="text-xs bg-gray-100 text-gray-700 px-2.5 py-1 rounded">
                                            {{ $us->skill->name }}
                                            ({{ $proficiencyOpts[$us->proficiency] ?? $us->proficiency }})
                                        </span>
                                    @endforeach
                                </div>

                                {{-- Factor score breakdown --}}
                                <div class="grid sm:grid-cols-3 lg:grid-cols-6 gap-3 pt-3 border-t border-gray-100">
                                    @foreach($weights as $factor => $maxWeight)
                                        @php
                                            $pts = $breakdown[$factor] ?? 0;
                                            $pct = $maxWeight > 0 ? min(100, round(($pts / $maxWeight) * 100)) : 0;
                                        @endphp
                                        <div>
                                            <div class="flex justify-between text-xs text-gray-600 mb-1">
                                                <span class="capitalize">{{ $factor }}</span>
                                                <span class="font-medium">{{ $pts }}/{{ $maxWeight }}</span>
                                            </div>
                                            <div class="w-full bg-gray-100 rounded-full h-1.5">
                                                <div class="bg-indigo-600 h-1.5 rounded-full" style="width: {{ $pct }}%"></div>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif

            @endif
        </div>
    </div>
</x-app-layout>
