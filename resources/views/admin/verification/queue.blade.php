<x-app-layout>
<x-slot name="header"><h2 class="font-semibold text-xl text-gray-800">Verification review queue</h2></x-slot>
<div class="max-w-5xl mx-auto py-8 px-4 space-y-5">
    <form method="GET" class="flex flex-wrap items-end gap-3">
        <div><label for="status" class="block font-medium">Request status</label><select id="status" name="status" class="rounded border-gray-300">
            @foreach(\App\Models\VerificationRequest::STATUSES as $key => $label)<option value="{{ $key }}" @selected($status === $key)>{{ $label }}</option>@endforeach
        </select></div><button class="bg-indigo-600 text-white rounded px-4 py-2">Filter requests</button>
    </form>
    <div class="bg-white shadow rounded-lg divide-y">
        @forelse($requests as $item)
            <article class="p-5 flex flex-wrap justify-between gap-3">
                <div><h3 class="font-semibold">{{ $item->user->name }} — {{ \App\Models\VerificationRequest::KINDS[$item->kind] }}</h3>
                    <p class="text-sm text-gray-600">Submission {{ $item->submission }} · {{ $item->submitted_at->format('M j, Y H:i') }}</p></div>
                <a class="text-indigo-700 underline" href="{{ route('verification.show', $item) }}">Review request</a>
            </article>
        @empty<p class="p-6 text-gray-600">No requests in this status.</p>@endforelse
    </div>
    {{ $requests->links() }}
</div>
</x-app-layout>
