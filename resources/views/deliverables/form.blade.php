@php
    $input = 'mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500';
@endphp
<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Submit deliverable: {{ $milestone->title }}</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-2xl mx-auto sm:px-6 lg:px-8 space-y-4">
            @error('deliverable')
                <div class="rounded-md bg-red-50 p-3 text-sm text-red-800">{{ $message }}</div>
            @enderror

            <div class="bg-white shadow-sm sm:rounded-lg p-6 text-sm text-gray-600">
                <p class="font-medium text-gray-700">Acceptance criteria</p>
                <p>{{ $milestone->acceptance_criteria }}</p>
            </div>

            <form method="POST" action="{{ route('milestones.deliverables.store', $milestone) }}"
                  enctype="multipart/form-data"
                  class="bg-white shadow-sm sm:rounded-lg p-6 space-y-4">
                @csrf

                <div>
                    <label class="block text-sm font-medium text-gray-700">Title</label>
                    <input name="title" class="{{ $input }}" value="{{ old('title') }}">
                    @error('title') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700">Description</label>
                    <textarea name="description" rows="3" class="{{ $input }}">{{ old('description') }}</textarea>
                    @error('description') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700">File (max 10 MB)</label>
                    <input type="file" name="file" class="mt-1 block w-full text-sm text-gray-700">
                    <p class="mt-1 text-xs text-gray-500">Allowed: pdf, doc, docx, zip, png, jpg, jpeg, txt, xlsx, pptx</p>
                    @error('file') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700">Note for the client (optional)</label>
                    <textarea name="note" rows="2" class="{{ $input }}">{{ old('note') }}</textarea>
                    @error('note') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>

                <div class="flex items-center gap-4">
                    <button type="submit" class="inline-flex items-center px-4 py-2 bg-gray-800 text-white text-xs font-semibold uppercase tracking-widest rounded-md hover:bg-gray-700">Submit</button>
                    <a href="{{ route('milestones.deliverables.index', $milestone) }}" class="text-sm text-gray-600 hover:underline">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>