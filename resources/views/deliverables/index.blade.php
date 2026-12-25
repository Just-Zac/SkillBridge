@php
    $badge = [
        'submitted'          => 'bg-blue-100 text-blue-800',
        'revision_requested' => 'bg-yellow-100 text-yellow-800',
        'accepted'           => 'bg-green-100 text-green-800',
    ];
@endphp
<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Deliverables: {{ $milestone->title }}</h2>
            <a href="{{ route('projects.milestones.index', $milestone->project) }}" class="text-sm text-gray-600 hover:underline">Back to milestones</a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-6xl mx-auto sm:px-6 lg:px-8 space-y-4">
            @if (session('success'))
                <div class="rounded-md bg-green-50 p-3 text-sm text-green-800">{{ session('success') }}</div>
            @endif

            <div class="bg-white shadow-sm sm:rounded-lg p-6 flex items-center justify-between">
                <div class="text-sm text-gray-600">
                    <p>Project: <strong>{{ $milestone->project->title }}</strong></p>
                    <p>Milestone due: <strong>{{ $milestone->due_date->format('M j, Y') }}</strong> · Status: <strong>{{ str_replace('_', ' ', $milestone->status) }}</strong></p>
                    <p class="mt-1 text-gray-500">Acceptance criteria: {{ $milestone->acceptance_criteria }}</p>
                </div>
                @if ($canSubmit && $milestone->status !== 'completed')
                    <a href="{{ route('milestones.deliverables.create', $milestone) }}"
                       class="inline-flex items-center px-4 py-2 bg-gray-800 text-white text-xs font-semibold uppercase tracking-widest rounded-md hover:bg-gray-700">Submit deliverable</a>
                @endif
            </div>

            <div class="bg-white shadow-sm sm:rounded-lg overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50 text-left text-xs font-medium uppercase text-gray-500">
                        <tr>
                            <th class="px-4 py-3">Title</th>
                            <th class="px-4 py-3">Submitted by</th>
                            <th class="px-4 py-3">Latest version</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($deliverables as $d)
                            <tr>
                                <td class="px-4 py-3 font-medium text-gray-900">{{ $d->title }}</td>
                                <td class="px-4 py-3 text-gray-600">{{ $d->submitter->name }}</td>
                                <td class="px-4 py-3 text-gray-600">
                                    v{{ $d->latestVersion?->version_no }} · {{ $d->latestVersion?->created_at->format('M j, Y') }}
                                </td>
                                <td class="px-4 py-3">
                                    <span class="px-2 py-1 rounded-full text-xs {{ $badge[$d->status] }}">{{ str_replace('_', ' ', $d->status) }}</span>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <a href="{{ route('deliverables.show', $d) }}" class="text-indigo-600 hover:underline">Open</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-4 py-6 text-center text-gray-500">No deliverables submitted yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>