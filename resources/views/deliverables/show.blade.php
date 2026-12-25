@php
    $badge = [
        'submitted'          => 'bg-blue-100 text-blue-800',
        'revision_requested' => 'bg-yellow-100 text-yellow-800',
        'accepted'           => 'bg-green-100 text-green-800',
    ];
    $input = 'mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500';
@endphp
<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ $deliverable->title }}</h2>
            <a href="{{ route('milestones.deliverables.index', $milestone) }}" class="text-sm text-gray-600 hover:underline">Back to deliverables</a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8 space-y-4">
            @if (session('success'))
                <div class="rounded-md bg-green-50 p-3 text-sm text-green-800">{{ session('success') }}</div>
            @endif
            @error('deliverable')
                <div class="rounded-md bg-red-50 p-3 text-sm text-red-800">{{ $message }}</div>
            @enderror

            {{-- Summary --}}
            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                <div class="flex items-center justify-between mb-3">
                    <span class="px-3 py-1 rounded-full text-sm font-medium {{ $badge[$deliverable->status] }}">
                        {{ str_replace('_', ' ', ucfirst($deliverable->status)) }}
                    </span>
                    <span class="text-sm text-gray-500">Milestone: {{ $milestone->title }} ({{ str_replace('_', ' ', $milestone->status) }})</span>
                </div>
                @if ($deliverable->description)
                    <p class="text-gray-700 whitespace-pre-line">{{ $deliverable->description }}</p>
                @endif
                <p class="mt-3 text-xs font-medium text-gray-500 uppercase">Acceptance criteria</p>
                <p class="text-gray-700">{{ $milestone->acceptance_criteria }}</p>
            </div>

            {{-- Client review --}}
            @if ($canReview && $deliverable->status === 'submitted')
                <form method="POST" action="{{ route('deliverables.review', $deliverable) }}"
                      class="bg-white shadow-sm sm:rounded-lg p-6 space-y-3">
                    @csrf
                    <h3 class="font-semibold text-gray-700">Review this deliverable</h3>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Feedback (required for a revision request)</label>
                        <textarea name="feedback" rows="3" class="{{ $input }}">{{ old('feedback') }}</textarea>
                        @error('feedback') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div class="flex gap-3">
                        <button name="decision" value="revision_requested"
                                class="px-4 py-2 bg-yellow-500 text-white text-sm rounded-md hover:bg-yellow-600">Request revision</button>
                        <button name="decision" value="accepted"
                                onclick="return confirm('Accept this work? This completes the milestone.')"
                                class="px-4 py-2 bg-green-600 text-white text-sm rounded-md hover:bg-green-700">Accept work</button>
                    </div>
                </form>
            @endif

            {{-- Freelancer resubmission --}}
            @if ($canSubmit && $deliverable->status === 'revision_requested')
                <form method="POST" action="{{ route('deliverables.resubmit', $deliverable) }}"
                      enctype="multipart/form-data"
                      class="bg-white shadow-sm sm:rounded-lg p-6 space-y-3">
                    @csrf
                    <h3 class="font-semibold text-gray-700">Upload a new version</h3>
                    <div>
                        <input type="file" name="file" class="block w-full text-sm text-gray-700">
                        @error('file') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Note (optional)</label>
                        <textarea name="note" rows="2" class="{{ $input }}">{{ old('note') }}</textarea>
                        @error('note') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <button class="px-4 py-2 bg-gray-800 text-white text-xs font-semibold uppercase tracking-widest rounded-md hover:bg-gray-700">Submit new version</button>
                </form>
            @endif

            {{-- Version history --}}
            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                <h3 class="font-semibold text-gray-700 mb-3">Versions</h3>
                <ul class="space-y-3 text-sm">
                    @foreach ($deliverable->versions as $v)
                        <li class="border-l-2 border-gray-200 pl-3">
                            <p class="text-gray-800">
                                <strong>Version {{ $v->version_no }}</strong> by {{ $v->uploader->name }}
                                · {{ $v->created_at->format('M j, Y g:i A') }}
                            </p>
                            <p>
                                <a href="{{ route('versions.download', $v) }}" class="text-indigo-600 hover:underline">{{ $v->original_name }}</a>
                                <span class="text-xs text-gray-400">({{ number_format($v->file_size / 1024, 1) }} KB)</span>
                            </p>
                            @if ($v->note) <p class="text-gray-600">"{{ $v->note }}"</p> @endif
                        </li>
                    @endforeach
                </ul>
            </div>

            {{-- Feedback history --}}
            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                <h3 class="font-semibold text-gray-700 mb-3">Feedback</h3>
                <ul class="space-y-3 text-sm">
                    @forelse ($deliverable->reviews as $r)
                        <li class="border-l-2 border-gray-200 pl-3">
                            <p class="text-gray-800">
                                <strong>{{ $r->reviewer->name }}</strong>
                                {{ $r->decision === 'accepted' ? 'accepted' : 'requested a revision of' }}
                                version {{ $r->version->version_no }}
                            </p>
                            @if ($r->feedback) <p class="text-gray-600">"{{ $r->feedback }}"</p> @endif
                            <p class="text-xs text-gray-400">{{ $r->created_at->format('M j, Y g:i A') }}</p>
                        </li>
                    @empty
                        <li class="text-gray-400">No feedback yet.</li>
                    @endforelse
                </ul>
            </div>
        </div>
    </div>
</x-app-layout>