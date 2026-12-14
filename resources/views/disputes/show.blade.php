<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                    {{ __('Dispute Resolution') }} — {{ $project->title }}
                </h2>
                <p class="text-sm text-gray-500 mt-1">
                    {{ __('Raise milestone disputes, submit supporting evidence, and inspect arbitration progress.') }}
                </p>
            </div>
            <div class="flex items-center gap-3">
                @if ($activeDispute)
                    <a href="{{ route('projects.disputes.arbitration', [$project, $activeDispute]) }}"
                       class="inline-flex items-center px-4 py-2 bg-amber-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-amber-700">
                        {{ __('Arbitration Console') }}
                    </a>
                @endif
                <a href="{{ route('projects.show', $project) }}"
                   class="inline-flex items-center px-4 py-2 bg-gray-800 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700">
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

            @if ($errors->any())
                <div class="p-4 rounded-md bg-red-50 border border-red-200 text-sm text-red-700 space-y-1">
                    @foreach ($errors->all() as $error)
                        <div>{{ $error }}</div>
                    @endforeach
                </div>
            @endif

            <!-- Open New Dispute Form -->
            <div class="bg-white p-6 rounded-lg shadow-sm border border-gray-100">
                <h3 class="text-base font-semibold text-gray-900 mb-1">{{ __('Open a Project Dispute') }}</h3>
                <p class="text-sm text-gray-500 mb-4">
                    {{ __('Link a specific milestone if applicable and choose system or human reviewer routing.') }}
                </p>

                <form method="POST" action="{{ route('projects.disputes.store', $project) }}" class="space-y-4">
                    @csrf

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div>
                            <label for="milestone_id" class="block text-sm font-medium text-gray-700">
                                {{ __('Disputed Milestone (Optional)') }}
                            </label>
                            <select id="milestone_id" name="milestone_id"
                                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm">
                                <option value="">{{ __('General / Whole Project') }}</option>
                                @foreach ($milestones as $milestone)
                                    <option value="{{ $milestone->id }}" @selected((int) old('milestone_id') === (int) $milestone->id)>
                                        #{{ $milestone->id }} — {{ $milestone->title ?? ('Milestone #' . $milestone->id) }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="reviewer_type" class="block text-sm font-medium text-gray-700">
                                {{ __('Reviewer Mode') }}
                            </label>
                            <select id="reviewer_type" name="reviewer_type"
                                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm">
                                <option value="system" @selected(old('reviewer_type', 'system') === 'system')>
                                    {{ __('System Arbitration') }}
                                </option>
                                <option value="human" @selected(old('reviewer_type') === 'human')>
                                    {{ __('Human Arbitrator') }}
                                </option>
                            </select>
                        </div>

                        <div>
                            <label for="assigned_reviewer_id" class="block text-sm font-medium text-gray-700">
                                {{ __('Human Reviewer (Optional)') }}
                            </label>
                            <select id="assigned_reviewer_id" name="assigned_reviewer_id"
                                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm">
                                <option value="">{{ __('— Unassigned —') }}</option>
                                @foreach ($reviewers as $reviewer)
                                    <option value="{{ $reviewer->id }}" @selected((int) old('assigned_reviewer_id') === (int) $reviewer->id)>
                                        {{ $reviewer->name }} ({{ $reviewer->email }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div>
                        <label for="reason" class="block text-sm font-medium text-gray-700">
                            {{ __('Dispute Reason') }} <span class="text-red-600">*</span>
                        </label>
                        <input id="reason" name="reason" type="text" required value="{{ old('reason') }}"
                               placeholder="{{ __('e.g., Missed milestone acceptance criteria or delayed escrow release') }}"
                               class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm">
                    </div>

                    <div>
                        <label for="description" class="block text-sm font-medium text-gray-700">
                            {{ __('Detailed Statement') }} <span class="text-red-600">*</span>
                        </label>
                        <textarea id="description" name="description" rows="3" required
                                  placeholder="{{ __('Describe the timeline, deliverables, and requested resolution...') }}"
                                  class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm">{{ old('description') }}</textarea>
                    </div>

                    <div class="flex justify-end">
                        <button type="submit"
                                class="px-4 py-2 bg-red-600 text-white text-xs font-semibold uppercase tracking-widest rounded-md hover:bg-red-700">
                            {{ __('Open Dispute') }}
                        </button>
                    </div>
                </form>
            </div>

            <!-- Dispute Selector List -->
            @if ($disputes->isNotEmpty())
                <div class="bg-white p-5 rounded-lg shadow-sm border border-gray-100">
                    <h3 class="text-sm font-semibold uppercase tracking-wider text-gray-500 mb-3">
                        {{ __('Project Disputes (:count)', ['count' => $disputes->count()]) }}
                    </h3>
                    <div class="space-y-2">
                        @foreach ($disputes as $item)
                            <div class="flex flex-wrap items-center justify-between gap-3 p-3 rounded-md border {{ $activeDispute && $activeDispute->id === $item->id ? 'border-indigo-300 bg-indigo-50/40' : 'border-gray-200' }}">
                                <div>
                                    <a href="{{ route('projects.disputes.show', [$project, $item]) }}"
                                       class="font-semibold text-sm text-gray-900 hover:text-indigo-600">
                                        #{{ $item->id }} — {{ $item->reason }}
                                    </a>
                                    <div class="text-xs text-gray-500">
                                        {{ __('Raised by :name', ['name' => $item->raiser?->name ?? ('User #' . $item->raised_by)]) }}
                                        @if ($item->milestone)
                                            • {{ __('Milestone:') }} {{ $item->milestone->title ?? ('#' . $item->milestone_id) }}
                                        @endif
                                        • {{ __('Reviewer:') }} {{ ucfirst($item->reviewer_type) }}
                                    </div>
                                </div>
                                <div class="flex items-center gap-2">
                                    <span class="px-2.5 py-1 rounded-full text-xs font-semibold
                                        {{ in_array($item->status, ['resolved', 'dismissed'], true) ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                                        {{ str_replace('_', ' ', ucfirst($item->status)) }}
                                    </span>
                                    <a href="{{ route('projects.disputes.arbitration', [$project, $item]) }}"
                                       class="px-3 py-1 bg-gray-800 text-white text-xs rounded hover:bg-gray-700">
                                        {{ __('Arbitration') }}
                                    </a>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            <!-- Active Dispute Details & Evidence -->
            @if ($activeDispute)
                <div class="bg-white p-6 rounded-lg shadow-sm border border-gray-100 space-y-5">
                    <div class="flex flex-wrap items-start justify-between gap-4 pb-4 border-b border-gray-100">
                        <div>
                            <div class="text-xs uppercase tracking-wider text-gray-500">
                                {{ __('Dispute #:id', ['id' => $activeDispute->id]) }}
                            </div>
                            <h3 class="text-lg font-bold text-gray-900 mt-0.5">{{ $activeDispute->reason }}</h3>
                            <p class="text-sm text-gray-700 mt-2 whitespace-pre-line">{{ $activeDispute->description }}</p>
                        </div>

                        <div class="text-right space-y-1 text-xs">
                            <div>
                                <span class="px-2.5 py-1 rounded-full font-semibold bg-amber-100 text-amber-800">
                                    {{ str_replace('_', ' ', ucfirst($activeDispute->status)) }}
                                </span>
                            </div>
                            <div class="text-gray-500">
                                {{ __('Reviewer:') }}
                                <strong>
                                    {{ $activeDispute->reviewer_type === 'human'
                                        ? ($activeDispute->assignedReviewer?->name ?? __('Human (Unassigned)'))
                                        : __('System Arbitrator') }}
                                </strong>
                            </div>
                            @if ($activeDispute->outcome)
                                <div class="text-emerald-700 font-semibold">
                                    {{ __('Binding Outcome:') }} {{ str_replace('_', ' ', ucfirst($activeDispute->outcome)) }}
                                </div>
                            @endif
                        </div>
                    </div>

                    @if ($activeDispute->resolution_summary)
                        <div class="p-4 rounded-md bg-emerald-50 border border-emerald-200 text-sm text-emerald-900">
                            <div class="font-semibold mb-1">{{ __('Final Binding Resolution') }}</div>
                            <p class="whitespace-pre-line">{{ $activeDispute->resolution_summary }}</p>
                        </div>
                    @endif

                    <!-- Evidence Submissions List -->
                    <div>
                        <h4 class="text-sm font-semibold text-gray-800 mb-3">
                            {{ __('Submitted Evidence (:count)', ['count' => $activeDispute->evidences->count()]) }}
                        </h4>

                        @if ($activeDispute->evidences->isEmpty())
                            <p class="text-sm text-gray-500">{{ __('No evidence items submitted yet.') }}</p>
                        @else
                            <div class="space-y-3">
                                @foreach ($activeDispute->evidences as $evidence)
                                    <div class="p-4 rounded-md border border-gray-200 bg-gray-50/50 space-y-1">
                                        <div class="flex flex-wrap items-center justify-between gap-2">
                                            <span class="font-semibold text-sm text-gray-900">{{ $evidence->title }}</span>
                                            <span class="text-xs text-gray-500">
                                                {{ __('By :name • :date', [
                                                    'name' => $evidence->submitter?->name ?? ('User #' . $evidence->submitted_by),
                                                    'date' => $evidence->created_at?->format('M j, Y H:i'),
                                                ]) }}
                                            </span>
                                        </div>
                                        @if ($evidence->notes)
                                            <p class="text-sm text-gray-700 whitespace-pre-line">{{ $evidence->notes }}</p>
                                        @endif
                                        <div class="flex flex-wrap gap-4 text-xs pt-1">
                                            @if ($evidence->reference_url)
                                                <a href="{{ $evidence->reference_url }}" target="_blank" rel="noopener"
                                                   class="text-indigo-600 hover:underline">
                                                    {{ __('Reference Link') }}
                                                </a>
                                            @endif
                                            @if ($evidence->original_name && $evidence->file_path)
                                                <span class="text-gray-600">
                                                    {{ __('Attachment:') }} <strong>{{ $evidence->original_name }}</strong>
                                                </span>
                                                <a href="{{ route('projects.disputes.evidence.file', [$project, $activeDispute, $evidence]) }}"
                                                   target="_blank" rel="noopener"
                                                   class="text-indigo-600 hover:underline">
                                                    {{ __('Open / View File') }}
                                                </a>
                                                <a href="{{ route('projects.disputes.evidence.file', [$project, $activeDispute, $evidence, 'download' => 1]) }}"
                                                   class="text-gray-700 hover:underline">
                                                    {{ __('Download') }}
                                                </a>
                                            @endif
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    <!-- Submit Evidence Form -->
                    @if (! in_array($activeDispute->status, ['resolved', 'dismissed'], true))
                        <div class="pt-4 border-t border-gray-100">
                            <h4 class="text-sm font-semibold text-gray-800 mb-3">{{ __('Submit Supporting Evidence') }}</h4>
                            <form method="POST"
                                  action="{{ route('projects.disputes.evidence.store', [$project, $activeDispute]) }}"
                                  enctype="multipart/form-data"
                                  class="space-y-4">
                                @csrf

                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <div>
                                        <label for="title" class="block text-sm font-medium text-gray-700">
                                            {{ __('Evidence Title') }} <span class="text-red-600">*</span>
                                        </label>
                                        <input id="title" name="title" type="text" required
                                               placeholder="{{ __('e.g., Milestone 2 Commit Log & Acceptance Thread') }}"
                                               class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm">
                                    </div>

                                    <div>
                                        <label for="reference_url" class="block text-sm font-medium text-gray-700">
                                            {{ __('Reference URL (Optional)') }}
                                        </label>
                                        <input id="reference_url" name="reference_url" type="url"
                                               placeholder="https://..."
                                               class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm">
                                    </div>
                                </div>

                                <div>
                                    <label for="notes" class="block text-sm font-medium text-gray-700">
                                        {{ __('Evidence Notes') }}
                                    </label>
                                    <textarea id="notes" name="notes" rows="2"
                                              class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm"></textarea>
                                </div>

                                <div>
                                    <label for="attachment" class="block text-sm font-medium text-gray-700">
                                        {{ __('File Attachment (Optional, max 10MB)') }}
                                    </label>
                                    <input id="attachment" name="attachment" type="file"
                                           class="mt-1 block w-full text-sm text-gray-600">
                                </div>

                                <div class="flex justify-end">
                                    <button type="submit"
                                            class="px-4 py-2 bg-indigo-600 text-white text-xs font-semibold uppercase tracking-widest rounded-md hover:bg-indigo-700">
                                        {{ __('Add Evidence') }}
                                    </button>
                                </div>
                            </form>
                        </div>
                    @endif
                </div>
            @endif
        </div>
    </div>
</x-app-layout>