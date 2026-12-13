<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                    {{ __('Project Reviews') }} — {{ $project->title }}
                </h2>
                <p class="text-sm text-gray-500 mt-1">
                    {{ __('Weighted rating summary, category averages, and submitted evaluations.') }}
                </p>
            </div>
            <div class="flex items-center gap-3">
                @if ($canSubmitReview)
                    <a href="{{ route('projects.reviews.create', $project) }}"
                       class="inline-flex items-center px-4 py-2 bg-indigo-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-700">
                        {{ __('Write Review') }}
                    </a>
                @endif
                <a href="{{ route('projects.show', $project) }}"
                   class="inline-flex items-center px-4 py-2 bg-white border border-gray-300 rounded-md font-semibold text-xs text-gray-700 uppercase tracking-widest shadow-sm hover:bg-gray-50">
                    {{ __('Back to Project') }}
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-5xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if (session('status'))
                <div class="p-4 rounded-md bg-green-50 border border-green-200 text-sm text-green-800">
                    {{ session('status') }}
                </div>
            @endif

            <!-- Rating Summary Cards -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="bg-white p-5 rounded-lg shadow-sm border border-gray-100">
                    <div class="text-xs font-medium uppercase text-gray-500">{{ __('Weighted Rating') }}</div>
                    <div class="mt-2 text-2xl font-bold text-indigo-700">
                        {{ number_format((float) $summary['weighted_average'], 2) }} / 5.00
                    </div>
                </div>

                <div class="bg-white p-5 rounded-lg shadow-sm border border-gray-100">
                    <div class="text-xs font-medium uppercase text-gray-500">{{ __('Simple Average') }}</div>
                    <div class="mt-2 text-2xl font-bold text-gray-900">
                        {{ number_format((float) $summary['simple_average'], 2) }} / 5.00
                    </div>
                </div>

                <div class="bg-white p-5 rounded-lg shadow-sm border border-gray-100">
                    <div class="text-xs font-medium uppercase text-gray-500">{{ __('Total Reviews') }}</div>
                    <div class="mt-2 text-2xl font-bold text-emerald-700">
                        {{ $summary['total_reviews'] }}
                    </div>
                </div>
            </div>

            <!-- Dimension Averages -->
            <div class="bg-white p-5 rounded-lg shadow-sm border border-gray-100 grid grid-cols-1 sm:grid-cols-3 gap-4 text-sm">
                <div>
                    <span class="text-gray-500">{{ __('Communication Avg:') }}</span>
                    <span class="font-semibold text-gray-800 ml-1">
                        {{ ! is_null($summary['breakdown']['communication']) ? number_format($summary['breakdown']['communication'], 2) . ' / 5' : '—' }}
                    </span>
                </div>
                <div>
                    <span class="text-gray-500">{{ __('Work Quality Avg:') }}</span>
                    <span class="font-semibold text-gray-800 ml-1">
                        {{ ! is_null($summary['breakdown']['quality']) ? number_format($summary['breakdown']['quality'], 2) . ' / 5' : '—' }}
                    </span>
                </div>
                <div>
                    <span class="text-gray-500">{{ __('Timeliness Avg:') }}</span>
                    <span class="font-semibold text-gray-800 ml-1">
                        {{ ! is_null($summary['breakdown']['timeliness']) ? number_format($summary['breakdown']['timeliness'], 2) . ' / 5' : '—' }}
                    </span>
                </div>
            </div>

            <!-- Reviews List -->
            <div class="space-y-4">
                @forelse ($reviews as $review)
                    <div class="bg-white p-6 rounded-lg shadow-sm border border-gray-100 space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <div class="font-semibold text-gray-900">
                                    {{ $review->reviewer?->name ?? __('User #:id', ['id' => $review->reviewer_id]) }}
                                    <span class="text-xs font-normal text-gray-500">
                                        ({{ ucfirst($review->reviewer_role ?? 'participant') }})
                                    </span>
                                </div>
                                <div class="text-xs text-gray-500">
                                    {{ __('Reviewing') }} {{ $review->reviewee?->name ?? __('User #:id', ['id' => $review->reviewee_id]) }}
                                    @if ($review->submitted_at)
                                        • {{ $review->submitted_at->format('M j, Y') }}
                                    @endif
                                </div>
                            </div>

                            <div class="flex items-center gap-2">
                                <span class="px-3 py-1 rounded-full text-xs font-semibold bg-amber-100 text-amber-800">
                                    {{ $review->rating }} / 5 ★
                                </span>
                                <span class="px-2.5 py-1 rounded-full text-xs font-medium bg-gray-100 text-gray-700">
                                    {{ __('Weight: :w', ['w' => number_format((float) $review->weight, 2)]) }}
                                </span>
                            </div>
                        </div>

                        @if ($review->communication_rating || $review->quality_rating || $review->timeliness_rating)
                            <div class="flex flex-wrap gap-4 text-xs text-gray-600">
                                @if ($review->communication_rating)
                                    <span>{{ __('Communication:') }} <strong>{{ $review->communication_rating }}/5</strong></span>
                                @endif
                                @if ($review->quality_rating)
                                    <span>{{ __('Quality:') }} <strong>{{ $review->quality_rating }}/5</strong></span>
                                @endif
                                @if ($review->timeliness_rating)
                                    <span>{{ __('Timeliness:') }} <strong>{{ $review->timeliness_rating }}/5</strong></span>
                                @endif
                            </div>
                        @endif

                        @if ($review->comment)
                            <p class="text-sm text-gray-700 whitespace-pre-line">{{ $review->comment }}</p>
                        @endif
                    </div>
                @empty
                    <div class="bg-white p-8 rounded-lg shadow-sm border border-gray-100 text-center text-gray-500 text-sm">
                        {{ __('No reviews have been submitted for this project yet.') }}
                    </div>
                @endforelse
            </div>
        </div>
    </div>
</x-app-layout>