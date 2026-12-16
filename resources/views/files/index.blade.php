@php
    $input = 'mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500';
    $me = auth()->id();
    $isClient = $project->client_id === $me;
    $categoryBadge = [
        'document' => 'bg-blue-100 text-blue-800',
        'design'   => 'bg-purple-100 text-purple-800',
        'code'     => 'bg-green-100 text-green-800',
        'other'    => 'bg-gray-100 text-gray-700',
    ];
@endphp
<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Files: {{ $project->title }}</h2>
            <a href="{{ route('projects.show', $project) }}" class="text-sm text-gray-600 hover:underline">Back to project</a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-5xl mx-auto sm:px-6 lg:px-8 space-y-4">
            @if (session('success'))
                <div class="rounded-md bg-green-50 p-3 text-sm text-green-800">{{ session('success') }}</div>
            @endif
            @error('file_error')
                <div class="rounded-md bg-red-50 p-3 text-sm text-red-800">{{ $message }}</div>
            @enderror

            {{-- Upload --}}
            <form method="POST" action="{{ route('projects.files.store', $project) }}" enctype="multipart/form-data"
                  class="bg-white shadow-sm sm:rounded-lg p-6 space-y-3">
                @csrf
                <h3 class="font-semibold text-gray-700">Upload a file</h3>

                <div>
                    <label class="block text-sm font-medium text-gray-700">File (max 10 MB)</label>
                    <input type="file" name="file" class="mt-1 block w-full text-sm text-gray-700">
                    @error('file') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>

                <div class="grid sm:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Display name (optional)</label>
                        <input name="name" class="{{ $input }}" value="{{ old('name') }}">
                        @error('name') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Category</label>
                        <select name="category" class="{{ $input }}">
                            @foreach ($categories as $cat)
                                <option value="{{ $cat }}" @selected(old('category', 'document') === $cat)>{{ ucfirst($cat) }}</option>
                            @endforeach
                        </select>
                        @error('category') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Milestone (optional)</label>
                        <select name="milestone_id" class="{{ $input }}">
                            <option value="">None</option>
                            @foreach ($milestones as $m)
                                <option value="{{ $m->id }}" @selected((string) old('milestone_id') === (string) $m->id)>{{ $m->title }}</option>
                            @endforeach
                        </select>
                        @error('milestone_id') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>
                </div>

                <button class="inline-flex items-center px-4 py-2 bg-gray-800 text-white text-xs font-semibold uppercase tracking-widest rounded-md hover:bg-gray-700">Upload</button>
            </form>

            {{-- Search and filters --}}
            <form method="GET" action="{{ route('projects.files.index', $project) }}"
                  class="bg-white shadow-sm sm:rounded-lg p-4 flex flex-wrap items-end gap-3">
                <div>
                    <label class="block text-xs font-medium text-gray-500 uppercase">Search</label>
                    <input name="q" value="{{ $filters['q'] }}" class="{{ $input }}" placeholder="File name">
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-500 uppercase">Category</label>
                    <select name="category" class="{{ $input }}">
                        <option value="">All</option>
                        @foreach ($categories as $cat)
                            <option value="{{ $cat }}" @selected($filters['category'] === $cat)>{{ ucfirst($cat) }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-500 uppercase">Milestone</label>
                    <select name="milestone" class="{{ $input }}">
                        <option value="">All</option>
                        @foreach ($milestones as $m)
                            <option value="{{ $m->id }}" @selected($filters['milestone'] === $m->id)>{{ $m->title }}</option>
                        @endforeach
                    </select>
                </div>
                <button class="px-4 py-2 bg-indigo-600 text-white text-sm rounded-md hover:bg-indigo-700">Filter</button>
                <a href="{{ route('projects.files.index', $project) }}" class="text-sm text-gray-600 hover:underline py-2">Reset</a>
            </form>

            {{-- File list --}}
            <div class="bg-white shadow-sm sm:rounded-lg overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50 text-left text-xs font-medium uppercase text-gray-500">
                        <tr>
                            <th class="px-4 py-3">Name</th>
                            <th class="px-4 py-3">Category</th>
                            <th class="px-4 py-3">Milestone</th>
                            <th class="px-4 py-3">Uploaded by</th>
                            <th class="px-4 py-3">Size</th>
                            <th class="px-4 py-3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($files as $f)
                            <tr>
                                <td class="px-4 py-3">
                                    <a href="{{ route('files.download', $f) }}" class="font-medium text-indigo-600 hover:underline">{{ $f->name }}</a>
                                    <p class="text-xs text-gray-400">{{ $f->created_at->format('M j, Y g:i A') }}</p>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="px-2 py-1 rounded-full text-xs {{ $categoryBadge[$f->category] ?? $categoryBadge['other'] }}">{{ $f->category }}</span>
                                </td>
                                <td class="px-4 py-3 text-gray-600">{{ $f->milestone?->title ?? '-' }}</td>
                                <td class="px-4 py-3 text-gray-600">{{ $f->uploader->name }}</td>
                                <td class="px-4 py-3 text-gray-600">{{ number_format($f->size / 1024, 1) }} KB</td>
                                <td class="px-4 py-3 text-right whitespace-nowrap">
                                    <a href="{{ route('files.download', $f) }}" class="text-indigo-600 hover:underline">Download</a>
                                    @if ($f->uploaded_by === $me || $isClient)
                                        <form method="POST" action="{{ route('files.destroy', $f) }}" class="inline"
                                              onsubmit="return confirm('Delete this file?')">
                                            @csrf @method('DELETE')
                                            <button class="ml-3 text-red-600 hover:underline">Delete</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-4 py-6 text-center text-gray-500">No files found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>