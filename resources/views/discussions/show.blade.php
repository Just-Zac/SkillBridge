@php
    $input = 'mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500';
    $me = auth()->id();
    $isClient = $project->client_id === $me;
@endphp
<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ $discussion->title }}</h2>
            <a href="{{ route('projects.discussions.index', $project) }}" class="text-sm text-gray-600 hover:underline">Back to discussions</a>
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

            {{-- The thread --}}
            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                <p class="text-sm text-gray-500">{{ $discussion->author->name }} · {{ $discussion->created_at->format('M j, Y g:i A') }}</p>
                <p class="mt-2 text-gray-800 whitespace-pre-line">{{ $discussion->body }}</p>

                <div class="mt-3 flex items-center gap-4 text-sm">
                    @if ($discussion->user_id === $me)
                        <details>
                            <summary class="cursor-pointer text-indigo-600">Edit</summary>
                            <form method="POST" action="{{ route('discussions.update', $discussion) }}" class="mt-2 space-y-2">
                                @csrf @method('PUT')
                                <input name="title" class="{{ $input }}" value="{{ old('title', $discussion->title) }}">
                                <textarea name="body" rows="3" class="{{ $input }}">{{ old('body', $discussion->body) }}</textarea>
                                <button class="px-3 py-1 bg-gray-800 text-white text-xs rounded-md">Save</button>
                            </form>
                        </details>
                    @endif
                    @if ($discussion->user_id === $me || $isClient)
                        <form method="POST" action="{{ route('discussions.destroy', $discussion) }}"
                              onsubmit="return confirm('Delete this discussion and all its comments?')">
                            @csrf @method('DELETE')
                            <button class="text-red-600 hover:underline">Delete</button>
                        </form>
                    @endif
                </div>
            </div>

            {{-- Comments and replies --}}
            <div class="space-y-3">
                @forelse ($comments as $c)
                    <div class="bg-white shadow-sm sm:rounded-lg p-4">
                        <p class="text-sm text-gray-500">{{ $c->author->name }} · {{ $c->created_at->format('M j, Y g:i A') }}</p>
                        <p class="mt-1 text-gray-800 whitespace-pre-line">{{ $c->body }}</p>

                        <div class="mt-2 flex flex-wrap items-start gap-4 text-sm">
                            <details>
                                <summary class="cursor-pointer text-indigo-600">Reply</summary>
                                <form method="POST" action="{{ route('discussions.comments.store', $discussion) }}" class="mt-2 space-y-2">
                                    @csrf
                                    <input type="hidden" name="parent_id" value="{{ $c->id }}">
                                    <textarea name="body" rows="2" class="{{ $input }}"></textarea>
                                    <button class="px-3 py-1 bg-gray-800 text-white text-xs rounded-md">Post reply</button>
                                </form>
                            </details>

                            @if ($c->user_id === $me)
                                <details>
                                    <summary class="cursor-pointer text-indigo-600">Edit</summary>
                                    <form method="POST" action="{{ route('comments.update', $c) }}" class="mt-2 space-y-2">
                                        @csrf @method('PUT')
                                        <textarea name="body" rows="2" class="{{ $input }}">{{ $c->body }}</textarea>
                                        <button class="px-3 py-1 bg-gray-800 text-white text-xs rounded-md">Save</button>
                                    </form>
                                </details>
                            @endif

                            @if ($c->user_id === $me || $isClient)
                                <form method="POST" action="{{ route('comments.destroy', $c) }}" onsubmit="return confirm('Delete this comment?')">
                                    @csrf @method('DELETE')
                                    <button class="text-red-600 hover:underline">Delete</button>
                                </form>
                            @endif
                        </div>

                        @foreach ($c->replies as $r)
                            <div class="mt-3 ml-6 border-l-2 border-gray-200 pl-3">
                                <p class="text-sm text-gray-500">{{ $r->author->name }} · {{ $r->created_at->format('M j, Y g:i A') }}</p>
                                <p class="text-gray-800 whitespace-pre-line">{{ $r->body }}</p>
                                <div class="mt-1 flex items-start gap-4 text-sm">
                                    @if ($r->user_id === $me)
                                        <details>
                                            <summary class="cursor-pointer text-indigo-600">Edit</summary>
                                            <form method="POST" action="{{ route('comments.update', $r) }}" class="mt-2 space-y-2">
                                                @csrf @method('PUT')
                                                <textarea name="body" rows="2" class="{{ $input }}">{{ $r->body }}</textarea>
                                                <button class="px-3 py-1 bg-gray-800 text-white text-xs rounded-md">Save</button>
                                            </form>
                                        </details>
                                    @endif
                                    @if ($r->user_id === $me || $isClient)
                                        <form method="POST" action="{{ route('comments.destroy', $r) }}" onsubmit="return confirm('Delete this reply?')">
                                            @csrf @method('DELETE')
                                            <button class="text-red-600 hover:underline">Delete</button>
                                        </form>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                @empty
                    <p class="text-center text-gray-500">No comments yet. Be the first to reply.</p>
                @endforelse
            </div>

            {{-- New comment --}}
            <form method="POST" action="{{ route('discussions.comments.store', $discussion) }}"
                  class="bg-white shadow-sm sm:rounded-lg p-6 space-y-3">
                @csrf
                <h3 class="font-semibold text-gray-700">Add a comment</h3>
                <textarea name="body" rows="3" class="{{ $input }}">{{ old('body') }}</textarea>
                @error('body') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                <button class="inline-flex items-center px-4 py-2 bg-gray-800 text-white text-xs font-semibold uppercase tracking-widest rounded-md hover:bg-gray-700">Post comment</button>
            </form>
        </div>
    </div>
</x-app-layout>