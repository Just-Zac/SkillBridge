<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                    {{ __('Submit Project Review') }} — {{ $project->title }}
                </h2>
                <p class="text-sm text-gray-500 mt-1">
                    {{ __('Share structured star ratings and post-project feedback.') }}
                </p>
            </div>
            <div class="flex items-center gap-3">
                <a href="{{ route('projects.reviews.display', $project) }}"
                   class="inline-flex items-center px-4 py-2 bg-white border border-gray-300 rounded-md font-semibold text-xs text-gray-700 uppercase tracking-widest shadow-sm hover:bg-gray-50">
                    {{ __('View Reviews') }}
                </a>
                <a href="{{ route('projects.show', $project) }}"
                   class="inline-flex items-center px-4 py-2 bg-gray-800 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700">
                    {{ __('Back to Project') }}
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if (session('status'))
                <div class="p-4 rounded-md bg-green-50 border border-green-200 text-sm text-green-800">
                    {{ session('status') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="p-4 rounded-md bg-red-50 border border-red-200 text-sm text-red-700 space-y-1">
                    @foreach ($errors->all() as $error)
                        <div>{{ $error }}</div>
                    @endforeach
                </div>
            @endif

            <div class="bg-white p-6 rounded-lg shadow-sm border border-gray-100">
                @if ($existingReview)
                    <div class="space-y-3">
                        <h3 class="text-base font-semibold text-gray-900">{{ __('Review Already Submitted') }}</h3>
                        <p class="text-sm text-gray-600">
                            {{ __('You have already submitted your evaluation for this project (:rating / 5 stars).', ['rating' => $existingReview->rating]) }}
                        </p>
                        <a href="{{ route('projects.reviews.display', $project) }}"
                           class="inline-flex items-center px-4 py-2 bg-indigo-600 text-white text-xs font-semibold uppercase tracking-widest rounded-md hover:bg-indigo-700">
                            {{ __('See Project Reviews') }}
                        </a>
                    </div>
                @elseif (! $isEligible)
                    <div class="space-y-2">
                        <h3 class="text-base font-semibold text-gray-900">{{ __('Project Not Yet Completed') }}</h3>
                        <p class="text-sm text-gray-600">
                            {{ __('Post-project reviews unlock once the project is marked completed.') }}
                        </p>
                    </div>
                @else
                    <div class="mb-6 pb-4 border-b border-gray-100">
                        <h3 class="text-base font-semibold text-gray-900">
                            {{ __('Rate :name', ['name' => $reviewee?->name ?? __('Project Partner')]) }}
                        </h3>
                        <p class="text-sm text-gray-500 mt-1">
                            {{ __('Overall rating is required (1–5 stars). Category ratings and written feedback are optional.') }}
                        </p>
                    </div>

                    <form method="POST" action="{{ route('projects.reviews.store', $project) }}" class="space-y-5">
                        @csrf

                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                            <div>
                                <label for="rating" class="block text-sm font-medium text-gray-700">
                                    {{ __('Overall Rating (1–5)') }} <span class="text-red-600">*</span>
                                </label>
                                <select id="rating" name="rating" required
                                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm">
                                    <option value="">{{ __('Select stars') }}</option>
                                    @for ($i = 5; $i >= 1; $i--)
                                        <option value="{{ $i }}" @selected((int) old('rating') === $i)>
                                            {{ $i }} {{ $i === 1 ? __('Star') : __('Stars') }}
                                        </option>
                                    @endfor
                                </select>
                            </div>

                            <div>
                                <label for="communication_rating" class="block text-sm font-medium text-gray-700">
                                    {{ __('Communication') }}
                                </label>
                                <select id="communication_rating" name="communication_rating"
                                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm">
                                    <option value="">{{ __('— Optional —') }}</option>
                                    @for ($i = 5; $i >= 1; $i--)
                                        <option value="{{ $i }}" @selected((int) old('communication_rating') === $i)>
                                            {{ $i }} / 5
                                        </option>
                                    @endfor
                                </select>
                            </div>

                            <div>
                                <label for="quality_rating" class="block text-sm font-medium text-gray-700">
                                    {{ __('Work Quality') }}
                                </label>
                                <select id="quality_rating" name="quality_rating"
                                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm">
                                    <option value="">{{ __('— Optional —') }}</option>
                                    @for ($i = 5; $i >= 1; $i--)
                                        <option value="{{ $i }}" @selected((int) old('quality_rating') === $i)>
                                            {{ $i }} / 5
                                        </option>
                                    @endfor
                                </select>
                            </div>

                            <div>
                                <label for="timeliness_rating" class="block text-sm font-medium text-gray-700">
                                    {{ __('Timeliness') }}
                                </label>
                                <select id="timeliness_rating" name="timeliness_rating"
                                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm">
                                    <option value="">{{ __('— Optional —') }}</option>
                                    @for ($i = 5; $i >= 1; $i--)
                                        <option value="{{ $i }}" @selected((int) old('timeliness_rating') === $i)>
                                            {{ $i }} / 5
                                        </option>
                                    @endfor
                                </select>
                            </div>
                        </div>

                        <div>
                            <label for="comment" class="block text-sm font-medium text-gray-700">
                                {{ __('Feedback & Comments') }}
                            </label>
                            <textarea id="comment" name="comment" rows="4"
                                      placeholder="{{ __('Share specific details about collaboration, deliverables, or expectations...') }}"
                                      class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm">{{ old('comment') }}</textarea>
                        </div>

                        <div class="flex items-center justify-end gap-3">
                            <a href="{{ route('projects.reviews.display', $project) }}"
                               class="px-4 py-2 border border-gray-300 rounded-md text-xs font-semibold uppercase tracking-widest text-gray-700 hover:bg-gray-50">
                                {{ __('Cancel') }}
                            </a>
                            <button type="submit"
                                    class="px-4 py-2 bg-indigo-600 text-white text-xs font-semibold uppercase tracking-widest rounded-md hover:bg-indigo-700">
                                {{ __('Submit Review') }}
                            </button>
                        </div>
                    </form>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>