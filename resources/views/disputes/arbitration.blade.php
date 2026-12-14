<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                    {{ __('Arbitration & Binding Outcome') }} — {{ __('Dispute #:id', ['id' => $dispute->id]) }}
                </h2>
                <p class="text-sm text-gray-500 mt-1">
                    {{ $project->title }} • {{ $dispute->reason }}
                </p>
            </div>
            <div class="flex items-center gap-3">
                <a href="{{ route('projects.disputes.show', [$project, $dispute]) }}"
                   class="inline-flex items-center px-4 py-2 bg-white border border-gray-300 rounded-md font-semibold text-xs text-gray-700 uppercase tracking-widest shadow-sm hover:bg-gray-50">
                    {{ __('Dispute & Evidence') }}
                </a>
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

            <!-- Summary Cards -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="bg-white p-5 rounded-lg shadow-sm border border-gray-100">
                    <div class="text-xs font-medium uppercase text-gray-500">{{ __('Status') }}</div>
                    <div class="mt-2 text-lg font-bold text-gray-900">
                        {{ str_replace('_', ' ', ucfirst($dispute->status)) }}
                    </div>
                </div>

                <div class="bg-white p-5 rounded-lg shadow-sm border border-gray-100">
                    <div class="text-xs font-medium uppercase text-gray-500">{{ __('Assigned Reviewer') }}</div>
                    <div class="mt-2 text-lg font-bold text-indigo-700">
                        {{ $dispute->reviewer_type === 'human'
                            ? ($dispute->assignedReviewer?->name ?? __('Human (Pending Selection)'))
                            : __('System Arbitrator') }}
                    </div>
                </div>

                <div class="bg-white p-5 rounded-lg shadow-sm border border-gray-100">
                    <div class="text-xs font-medium uppercase text-gray-500">{{ __('Binding Outcome') }}</div>
                    <div class="mt-2 text-lg font-bold text-emerald-700">
                        {{ $dispute->outcome ? str_replace('_', ' ', ucfirst($dispute->outcome)) : __('Pending Decision') }}
                    </div>
                </div>
            </div>

            @if (! in_array($dispute->status, ['resolved', 'dismissed'], true))
                <!-- Assign System or Human Reviewer -->
                <div class="bg-white p-6 rounded-lg shadow-sm border border-gray-100">
                    <h3 class="text-base font-semibold text-gray-900 mb-3">
                        {{ __('Assign System or Human Reviewer') }}
                    </h3>
                    <form method="POST"
                          action="{{ route('projects.disputes.reviewer.assign', [$project, $dispute]) }}"
                          class="space-y-4">
                        @csrf

                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <div>
                                <label for="reviewer_type" class="block text-sm font-medium text-gray-700">
                                    {{ __('Reviewer Type') }}
                                </label>
                                <select id="reviewer_type" name="reviewer_type"
                                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm">
                                    <option value="system" @selected($dispute->reviewer_type === 'system')>
                                        {{ __('System Reviewer') }}
                                    </option>
                                    <option value="human" @selected($dispute->reviewer_type === 'human')>
                                        {{ __('Human Reviewer') }}
                                    </option>
                                </select>
                            </div>

                            <div>
                                <label for="assigned_reviewer_id" class="block text-sm font-medium text-gray-700">
                                    {{ __('Human Arbitrator Account') }}
                                </label>
                                <select id="assigned_reviewer_id" name="assigned_reviewer_id"
                                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm">
                                    <option value="">{{ __('— Select User —') }}</option>
                                    @foreach ($reviewers as $reviewer)
                                        <option value="{{ $reviewer->id }}" @selected((int) $dispute->assigned_reviewer_id === (int) $reviewer->id)>
                                            {{ $reviewer->name }} ({{ $reviewer->email }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div>
                                <label for="notes" class="block text-sm font-medium text-gray-700">
                                    {{ __('Assignment Note') }}
                                </label>
                                <input id="notes" name="notes" type="text"
                                       placeholder="{{ __('Optional routing note...') }}"
                                       class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm">
                            </div>
                        </div>

                        <div class="flex justify-end">
                            <button type="submit"
                                    class="px-4 py-2 bg-indigo-600 text-white text-xs font-semibold uppercase tracking-widest rounded-md hover:bg-indigo-700">
                                {{ __('Update Reviewer') }}
                            </button>
                        </div>
                    </form>
                </div>

                @php
                    $currentUser = auth()->user();
                    $isAdmin = $currentUser && method_exists($currentUser, 'isAdmin') && $currentUser->isAdmin();
                    $canRecordOutcome = $currentUser && (
                        $isAdmin
                        || ($dispute->reviewer_type === 'human' && (int) $dispute->assigned_reviewer_id === (int) $currentUser->id)
                        || ($dispute->reviewer_type !== 'human' && (int) $dispute->respondent_id !== (int) $currentUser->id)
                    );
                @endphp

                @if ($canRecordOutcome)
                    <!-- Record Binding Outcome -->
                    <div class="bg-white p-6 rounded-lg shadow-sm border border-gray-100">
                        <h3 class="text-base font-semibold text-gray-900 mb-1">
                            {{ __('Record Final Binding Outcome') }}
                        </h3>
                        <p class="text-sm text-gray-500 mb-4">
                            {{ __('Finalizing locks evidence submissions and writes an immutable entry to the arbitration log.') }}
                        </p>

                        <form method="POST"
                              action="{{ route('projects.disputes.resolve', [$project, $dispute]) }}"
                              class="space-y-4">
                            @csrf

                            <div>
                                <label for="outcome" class="block text-sm font-medium text-gray-700">
                                    {{ __('Binding Decision') }} <span class="text-red-600">*</span>
                                </label>
                                <select id="outcome" name="outcome" required
                                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm">
                                    <option value="">{{ __('Select binding outcome') }}</option>
                                    <option value="favor_client">{{ __('Favor Client (Refund / Rework)') }}</option>
                                    <option value="favor_freelancer">{{ __('Favor Freelancer (Release Milestone Funds)') }}</option>
                                    <option value="split">{{ __('Split Settlement') }}</option>
                                    <option value="dismissed">{{ __('Dismiss Dispute') }}</option>
                                </select>
                            </div>

                            <div>
                                <label for="resolution_summary" class="block text-sm font-medium text-gray-700">
                                    {{ __('Binding Resolution Rationale') }} <span class="text-red-600">*</span>
                                </label>
                                <textarea id="resolution_summary" name="resolution_summary" rows="4" required
                                          placeholder="{{ __('Document the findings based on submitted evidence and milestone terms...') }}"
                                          class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm"></textarea>
                            </div>

                            <div class="flex justify-end">
                                <button type="submit"
                                        class="px-4 py-2 bg-emerald-600 text-white text-xs font-semibold uppercase tracking-widest rounded-md hover:bg-emerald-700">
                                    {{ __('Record Binding Outcome') }}
                                </button>
                            </div>
                        </form>
                    </div>
                @else
                    <div class="p-4 rounded-md bg-gray-50 border border-gray-200 text-sm text-gray-600">
                        {{ __('Binding outcome recording is restricted to the assigned human reviewer or system arbitration authority.') }}
                    </div>
                @endif
            @else
                <div class="p-5 rounded-lg bg-emerald-50 border border-emerald-200 text-sm text-emerald-900 space-y-1">
                    <div class="font-semibold">
                        {{ __('Final Binding Outcome:') }} {{ str_replace('_', ' ', ucfirst($dispute->outcome)) }}
                    </div>
                    <p class="whitespace-pre-line">{{ $dispute->resolution_summary }}</p>
                </div>
            @endif

            <!-- Arbitration Audit Log -->
            <div class="bg-white p-6 rounded-lg shadow-sm border border-gray-100">
                <h3 class="text-base font-semibold text-gray-900 mb-3">{{ __('Arbitration Log') }}</h3>

                <div class="space-y-3">
                    @forelse ($dispute->logs as $log)
                        <div class="p-3 rounded-md border border-gray-200 flex flex-wrap items-start justify-between gap-2 text-sm">
                            <div>
                                <div class="font-semibold text-gray-900">
                                    {{ str_replace('_', ' ', ucfirst($log->action)) }}
                                    <span class="text-xs font-normal text-gray-500">
                                        ({{ ucfirst($log->actor_type) }}{{ $log->actor ? ' • ' . $log->actor->name : '' }})
                                    </span>
                                </div>
                                @if ($log->notes)
                                    <p class="text-gray-700 mt-0.5">{{ $log->notes }}</p>
                                @endif
                            </div>
                            <div class="text-xs text-gray-500 text-right">
                                @if ($log->to_status)
                                    <div>{{ __('Status:') }} <strong>{{ $log->to_status }}</strong></div>
                                @endif
                                <div>{{ $log->recorded_at?->format('M j, Y H:i') }}</div>
                            </div>
                        </div>
                    @empty
                        <p class="text-sm text-gray-500">{{ __('No arbitration events logged yet.') }}</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</x-app-layout>