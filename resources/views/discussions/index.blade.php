@php
    $input = 'mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500';
@endphp
<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Discussions: {{ $project->title }}</h2>
            <a href="{{ route('projects.show', $project) }}" class="text-sm text-gray-600 hover:underline">Back to project</a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8 space-y-4">
            @if (session('success'))
                <div class="rounded-md bg-green-50 p-3 text-sm text-green-800">{{ session('success') }}</div>
            @endif
            @error('discussion')
                <div class="rounded-md bg-red-50 p-3 text-sm text-red-800">{{ $message }}</div>
            @enderror

            {{-- Start a new thread --}}
            <form method="POST" action="{{ route('projects.discussions.store', $project) }}"
                  class="bg-white shadow-sm sm:rounded-lg p-6 space-y-3">
                @csrf
                <h3 class="font-semibold text-gray-700">Start a discussion</h3>

                <div>
                    <label class="block text-sm font-medium text-gray-700">Title</label>
                    <input name="title" class="{{ $input }}" value="{{ old('title') }}">
                    @error('title') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700">Message</label>
                    <textarea name="body" rows="3" class="{{ $input }}">{{ old('body') }}</textarea>
                    @error('body') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>

                <button class="inline-flex items-center px-4 py-2 bg-gray-800 text-white text-xs font-semibold uppercase tracking-widest rounded-md hover:bg-gray-700">Post discussion</button>
            </form>

            {{-- Existing threads --}}
            <div class="bg-white shadow-sm sm:rounded-lg divide-y divide-gray-100">
                @forelse ($discussions as $d)
                    <a href="{{ route('discussions.show', $d) }}" class="block px-6 py-4 hover:bg-gray-50">
                        <p class="font-medium text-gray-900">{{ $d->title }}</p>
                        <p class="text-sm text-gray-500">
                            Started by {{ $d->author->name }} · {{ $d->created_at->format('M j, Y g:i A') }}
                            · {{ $d->comments_count }} {{ \Illuminate\Support\Str::plural('comment', $d->comments_count) }}
                        </p>
                    </a>
                @empty
                    <p class="px-6 py-6 text-center text-gray-500">No discussions yet.</p>
                @endforelse
            </div>
        </div>
    </div>
</x-app-layout>