<x-app-layout>
<x-slot name="header"><h2 class="font-semibold text-xl text-gray-800">Identity and portfolio verification</h2></x-slot>
<div class="max-w-4xl mx-auto py-8 px-4 space-y-6">
    <p class="text-gray-600">Verify your identity and portfolio separately. Evidence is private to you and platform administrators. Only approved badges appear on your profile.</p>
    <a href="{{ route('freelancers.show', auth()->user()) }}" class="inline-block text-indigo-700 underline">View your public profile and badges</a>
    @foreach(\App\Models\VerificationRequest::KINDS as $kind => $label)
        @php($item = $requests->firstWhere('kind', $kind))
        <section class="bg-white shadow rounded-lg p-6 space-y-3">
            <h3 class="font-semibold text-lg">{{ $label }} verification</h3>
            <p>{{ $item ? \App\Models\VerificationRequest::STATUSES[$item->status] : 'Not submitted' }}</p>
            @if($item)
                <a class="text-indigo-700 underline" href="{{ route('verification.show', $item) }}">View request and decisions</a>
            @else
                <a class="inline-block bg-indigo-600 text-white px-4 py-2 rounded" href="{{ route('verification.create', ['kind' => $kind]) }}">Request {{ strtolower($label) }} verification</a>
            @endif
        </section>
    @endforeach
</div>
</x-app-layout>
