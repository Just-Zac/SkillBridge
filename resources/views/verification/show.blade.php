<x-app-layout>
<x-slot name="header"><h2 class="font-semibold text-xl text-gray-800">{{ \App\Models\VerificationRequest::KINDS[$verificationRequest->kind] }} verification — {{ $verificationRequest->user->name }}</h2></x-slot>
<div class="max-w-4xl mx-auto py-8 px-4 space-y-6">
    @if(session('success'))<div role="status" class="bg-green-100 text-green-800 p-4 rounded">{{ session('success') }}</div>@endif
    @if($errors->any())<div role="alert" class="bg-red-50 text-red-800 p-4 rounded"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    <section class="bg-white p-6 rounded-lg shadow space-y-3">
        <h3 class="text-lg font-semibold">{{ \App\Models\VerificationRequest::STATUSES[$verificationRequest->status] }}</h3>
        <p class="text-sm text-gray-600">Submission {{ $verificationRequest->submission }} · {{ $verificationRequest->submitted_at->format('M j, Y H:i') }}</p>
        <p class="whitespace-pre-line">{{ $verificationRequest->notes }}</p>
        @if(auth()->id() === $verificationRequest->user_id && in_array($verificationRequest->status, ['rejected', 'more_information', 'reverification_required']))
            <a class="inline-block bg-indigo-600 text-white px-4 py-2 rounded" href="{{ route('verification.create', ['kind' => $verificationRequest->kind]) }}">Add information and resubmit</a>
        @endif
    </section>
    <section class="bg-white p-6 rounded-lg shadow space-y-4">
        <h3 class="font-semibold text-lg">Supporting evidence</h3>
        <p class="text-sm text-gray-600">Portfolio details and attachments are saved as submitted, so later edits do not change reviewed evidence.</p>
        @foreach($verificationRequest->evidence as $evidence)
            <article class="border rounded p-4 space-y-2">
                <h4 class="font-medium">{{ $evidence->label }}</h4>
                <p class="text-sm text-gray-600">Submission {{ $evidence->submission }} · {{ ucfirst($evidence->kind) }}</p>
                @if($evidence->snapshot)
                    <p class="whitespace-pre-line">{{ $evidence->snapshot['description'] ?? '' }}</p>
                    @if(!empty($evidence->snapshot['url']) && preg_match('/^https?:\/\//i', $evidence->snapshot['url']))
                        <a class="text-indigo-700 underline break-all" href="{{ $evidence->snapshot['url'] }}" target="_blank" rel="noopener noreferrer">Open submitted work link</a>
                    @endif
                @endif
                @if($evidence->file_path)<a class="block text-indigo-700 underline" href="{{ route('verification.evidence', [$verificationRequest, $evidence]) }}">Download evidence</a>@endif
            </article>
        @endforeach
    </section>
    <section class="bg-white p-6 rounded-lg shadow space-y-4">
        <h3 class="font-semibold text-lg">Decision history</h3>
        @forelse($verificationRequest->decisions as $decision)
            <article class="border-b pb-4 space-y-2">
                <h4 class="font-medium">{{ \App\Models\VerificationRequest::STATUSES[$decision->decision] }} · Submission {{ $decision->submission }}</h4>
                <p class="text-sm text-gray-600">{{ $decision->reviewer?->name ?? 'Former administrator' }} · {{ $decision->created_at->format('M j, Y H:i') }}</p>
                <p class="whitespace-pre-line">{{ $decision->reason }}</p>
                <details><summary class="cursor-pointer text-sm text-indigo-700">Explanation submitted for this review</summary><p class="whitespace-pre-line mt-2">{{ $decision->submission_notes }}</p></details>
            </article>
        @empty<p class="text-gray-600">No decision yet.</p>@endforelse
    </section>
    @can('review', $verificationRequest)
        @if($verificationRequest->status === 'pending')
            <section class="bg-white p-6 rounded-lg shadow">
                <h3 class="font-semibold text-lg mb-4">Review evidence</h3>
                <form method="POST" action="{{ route('verification.review', $verificationRequest) }}" class="space-y-4">
                    @csrf
                    <input type="hidden" name="submission" value="{{ $verificationRequest->submission }}">
                    <div><label for="decision" class="block font-medium">Decision</label><select id="decision" name="decision" required class="w-full rounded border-gray-300">
                        <option value="">Choose a decision</option>
                        @foreach(['approved', 'rejected', 'more_information'] as $status)<option value="{{ $status }}" @selected(old('decision') === $status)>{{ \App\Models\VerificationRequest::STATUSES[$status] }}</option>@endforeach
                    </select></div>
                    <div><label for="reason" class="block font-medium">Reason for this decision</label><textarea id="reason" name="reason" required minlength="10" maxlength="3000" rows="4" class="w-full rounded border-gray-300">{{ is_string(old('reason')) ? old('reason') : '' }}</textarea></div>
                    <button class="bg-indigo-600 text-white px-4 py-2 rounded">Record decision</button>
                </form>
            </section>
        @endif
        <a href="{{ route('admin.verification.index') }}" class="text-indigo-700 underline">Back to review queue</a>
    @else
        <a href="{{ route('verification.index') }}" class="text-indigo-700 underline">Back to verification</a>
    @endcan
</div>
</x-app-layout>
