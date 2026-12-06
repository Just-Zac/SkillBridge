<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h2 class="text-xl font-semibold leading-tight text-gray-800">
                    Reputation &amp; Reliability — {{ $user->name }}
                </h2>
                <p class="mt-1 text-sm text-gray-500">
                    Recency-weighted performance metrics
                    @if ($profile->last_scored_at)
                        &middot; Last updated {{ $profile->last_scored_at->diffForHumans() }}
                    @endif
                </p>
            </div>

            <form method="POST" action="{{ route('profile.reputation.recalculate', $user) }}">
                @csrf
                <button type="submit"
                        class="inline-flex items-center rounded-md bg-indigo-600 px-3 py-2 text-sm font-semibold text-white hover:bg-indigo-500">
                    Recalculate Score
                </button>
            </form>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl space-y-6 sm:px-6 lg:px-8">

            @if (session('status'))
                <div class="rounded-md bg-green-50 p-4 text-sm text-green-800 border border-green-200">
                    {{ session('status') }}
                </div>
            @endif

            {{-- Top Summary Cards --}}
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <div class="rounded-lg bg-white p-5 shadow-sm border border-gray-200">
                    <p class="text-xs font-medium uppercase tracking-wider text-gray-500">Reputation Score</p>
                    <p class="mt-2 text-3xl font-bold text-indigo-600">
                        {{ number_format((float) $reputationScore, 2) }}<span class="text-sm font-normal text-gray-400"> / 100</span>
                    </p>
                </div>

                <div class="rounded-lg bg-white p-5 shadow-sm border border-gray-200">
                    <p class="text-xs font-medium uppercase tracking-wider text-gray-500">Reliability Score</p>
                    <p class="mt-2 text-3xl font-bold text-emerald-600">
                        {{ number_format((float) $reliabilityScore, 2) }}<span class="text-sm font-normal text-gray-400"> / 100</span>
                    </p>
                </div>

                <div class="rounded-lg bg-white p-5 shadow-sm border border-gray-200">
                    <p class="text-xs font-medium uppercase tracking-wider text-gray-500">Verified Rating</p>
                    <p class="mt-2 text-3xl font-bold text-amber-500">
                        {{ number_format((float) $breakdown['average_rating'], 2) }}<span class="text-sm font-normal text-gray-400"> / 5.00</span>
                    </p>
                </div>

                <div class="rounded-lg bg-white p-5 shadow-sm border border-gray-200">
                    <p class="text-xs font-medium uppercase tracking-wider text-gray-500">Completed / Cancelled</p>
                    <p class="mt-2 text-3xl font-bold text-gray-900">
                        {{ $breakdown['completed_count'] }}
                        <span class="text-sm font-normal text-gray-400">/ {{ $breakdown['cancellation_count'] }} cancelled</span>
                    </p>
                </div>
            </div>

            {{-- Component Breakdown --}}
            <div class="rounded-lg bg-white p-6 shadow-sm border border-gray-200">
                <h3 class="text-lg font-medium text-gray-900">Score Breakdown (Recency-Weighted)</h3>
                <p class="mt-1 text-sm text-gray-500">
                    Recent completed work, on-time deliveries, verified reviews, cancellations, and dispute outcomes carry higher weight than older records.
                </p>

                @php
                    $metrics = [
                        ['label' => 'Completed Work (25%)', 'score' => $breakdown['completed_work_score'], 'color' => 'bg-indigo-600'],
                        ['label' => 'On-Time Delivery (25%)', 'score' => $breakdown['on_time_delivery_score'], 'color' => 'bg-emerald-600'],
                        ['label' => 'Verified Reviews (25%)', 'score' => $breakdown['verified_reviews_score'], 'color' => 'bg-amber-500'],
                        ['label' => 'Dispute Outcomes (15%)', 'score' => $breakdown['dispute_outcomes_score'], 'color' => 'bg-sky-600'],
                        ['label' => 'Cancellation Health (10%)', 'score' => $breakdown['cancellation_score'], 'color' => 'bg-rose-500'],
                    ];
                @endphp

                <div class="mt-6 space-y-4">
                    @foreach ($metrics as $metric)
                        <div>
                            <div class="flex items-center justify-between text-sm font-medium text-gray-700">
                                <span>{{ $metric['label'] }}</span>
                                <span>{{ number_format((float) $metric['score'], 2) }}%</span>
                            </div>
                            <div class="mt-1.5 h-2.5 w-full rounded-full bg-gray-100 overflow-hidden">
                                <div class="h-2.5 rounded-full {{ $metric['color'] }}"
                                     style="width: {{ max(0, min(100, (float) $metric['score'])) }}%">
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

        </div>
    </div>
</x-app-layout>