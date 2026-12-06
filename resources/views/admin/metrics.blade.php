<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-xl font-semibold leading-tight text-gray-800">
                    Platform Reputation &amp; Reliability Metrics
                </h2>
                <p class="mt-1 text-sm text-gray-500">
                    System-wide overview of recency-weighted user scores
                </p>
            </div>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl space-y-6 sm:px-6 lg:px-8">

            {{-- Summary KPI Cards --}}
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <div class="rounded-lg bg-white p-5 shadow-sm border border-gray-200">
                    <p class="text-xs font-medium uppercase tracking-wider text-gray-500">Tracked Users</p>
                    <p class="mt-2 text-2xl font-semibold text-gray-900">{{ $summary['tracked_users'] }}</p>
                </div>

                <div class="rounded-lg bg-white p-5 shadow-sm border border-gray-200">
                    <p class="text-xs font-medium uppercase tracking-wider text-gray-500">Average Reputation</p>
                    <p class="mt-2 text-2xl font-semibold text-indigo-600">{{ number_format($summary['avg_reputation'], 2) }} / 100</p>
                </div>

                <div class="rounded-lg bg-white p-5 shadow-sm border border-gray-200">
                    <p class="text-xs font-medium uppercase tracking-wider text-gray-500">Average Reliability</p>
                    <p class="mt-2 text-2xl font-semibold text-emerald-600">{{ number_format($summary['avg_reliability'], 2) }} / 100</p>
                </div>

                <div class="rounded-lg bg-white p-5 shadow-sm border border-gray-200">
                    <p class="text-xs font-medium uppercase tracking-wider text-gray-500">Average On-Time Rate</p>
                    <p class="mt-2 text-2xl font-semibold text-gray-900">{{ number_format($summary['avg_on_time_rate'], 2) }}%</p>
                </div>

                <div class="rounded-lg bg-white p-5 shadow-sm border border-gray-200">
                    <p class="text-xs font-medium uppercase tracking-wider text-gray-500">Total Completed Work</p>
                    <p class="mt-2 text-2xl font-semibold text-gray-900">{{ $summary['total_completed'] }}</p>
                </div>

                <div class="rounded-lg bg-white p-5 shadow-sm border border-gray-200">
                    <p class="text-xs font-medium uppercase tracking-wider text-gray-500">Total Cancellations</p>
                    <p class="mt-2 text-2xl font-semibold text-rose-600">{{ $summary['total_cancellations'] }}</p>
                </div>
            </div>

            {{-- Ranked User Profiles Table --}}
            <div class="rounded-lg bg-white shadow-sm border border-gray-200 overflow-hidden">
                <div class="border-b border-gray-200 px-6 py-4">
                    <h3 class="text-lg font-medium text-gray-900">User Reputation Rankings</h3>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50 text-left text-xs font-medium uppercase tracking-wider text-gray-500">
                            <tr>
                                <th class="px-6 py-3">User</th>
                                <th class="px-6 py-3">Role</th>
                                <th class="px-6 py-3 text-right">Reputation</th>
                                <th class="px-6 py-3 text-right">Reliability</th>
                                <th class="px-6 py-3 text-right">On-Time %</th>
                                <th class="px-6 py-3 text-right">Avg Rating</th>
                                <th class="px-6 py-3 text-right">Completed</th>
                                <th class="px-6 py-3 text-right">Cancellations</th>
                                <th class="px-6 py-3 text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 bg-white">
                            @forelse ($profiles as $profile)
                                <tr>
                                    <td class="px-6 py-4 font-medium text-gray-900">
                                        {{ $profile->user?->name ?? 'User #' . $profile->user_id }}
                                    </td>
                                    <td class="px-6 py-4 capitalize text-gray-600">
                                        {{ $profile->user?->role ?? 'N/A' }}
                                    </td>
                                    <td class="px-6 py-4 text-right font-semibold text-indigo-600">
                                        {{ number_format((float) $profile->reputation_score, 2) }}
                                    </td>
                                    <td class="px-6 py-4 text-right font-semibold text-emerald-600">
                                        {{ number_format((float) $profile->reliability_score, 2) }}
                                    </td>
                                    <td class="px-6 py-4 text-right text-gray-700">
                                        {{ number_format((float) $profile->on_time_rate, 2) }}%
                                    </td>
                                    <td class="px-6 py-4 text-right text-gray-700">
                                        {{ number_format((float) $profile->average_rating, 2) }}
                                    </td>
                                    <td class="px-6 py-4 text-right text-gray-700">
                                        {{ $profile->completed_count }}
                                    </td>
                                    <td class="px-6 py-4 text-right text-rose-600">
                                        {{ $profile->cancellation_count }}
                                    </td>
                                    <td class="px-6 py-4 text-right">
                                        @if ($profile->user)
                                            <a href="{{ route('profile.reputation', $profile->user) }}"
                                               class="text-indigo-600 hover:text-indigo-500 font-medium">
                                                View
                                            </a>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="9" class="px-6 py-6 text-center text-gray-500">
                                        No user reputation profiles scored yet.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </div>
</x-app-layout>