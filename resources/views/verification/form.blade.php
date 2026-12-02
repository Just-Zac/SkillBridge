<x-app-layout>
<x-slot name="header"><h2 class="font-semibold text-xl text-gray-800">{{ \App\Models\VerificationRequest::KINDS[$kind] }} verification request</h2></x-slot>
<div class="max-w-3xl mx-auto py-8 px-4">
<div class="bg-white p-6 rounded-lg shadow space-y-5">
    @if($errors->any())<div role="alert" class="bg-red-50 text-red-800 p-4 rounded"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    @if($verificationRequest && in_array($verificationRequest->status, ['pending', 'approved']))
        <p>This request is already {{ $verificationRequest->status }}.</p>
        <a href="{{ route('verification.show', $verificationRequest) }}" class="text-indigo-700 underline">View request</a>
    @else
        <p class="text-gray-600">Evidence is private. Upload PDF, JPG or PNG documents, up to 5 files of 2 MB each and 7 MB in total. {{ $kind === 'identity' ? 'Include a government ID or other identity document.' : 'Include certificates or select your portfolio work below.' }}</p>
        @if($verificationRequest)<p>Earlier evidence and decisions remain in your history. Add evidence or explain the requested corrections below.</p>@endif
        <form method="POST" action="{{ route('verification.store') }}" enctype="multipart/form-data" class="space-y-5">
            @csrf
            <input type="hidden" name="kind" value="{{ $kind }}">
            <input type="hidden" name="submission" value="{{ $verificationRequest?->submission ?? 0 }}">
            <div><label for="notes" class="block font-medium">Supporting explanation</label>
                <textarea id="notes" name="notes" rows="5" required minlength="10" maxlength="3000" class="w-full border-gray-300 rounded">{{ is_string(old('notes')) ? old('notes') : '' }}</textarea>
            </div>
            <div><label for="documents" class="block font-medium">Supporting documents</label>
                <input id="documents" type="file" name="documents[]" multiple accept=".pdf,.jpg,.jpeg,.png" class="block w-full mt-2">
            </div>
            @if($kind === 'portfolio')
                <fieldset class="space-y-2"><legend class="font-medium">Link your portfolio items</legend>
                    @forelse($portfolioItems as $item)
                        <label class="flex items-center gap-2"><input type="checkbox" name="portfolio_item_ids[]" value="{{ $item->id }}" @checked(in_array($item->id, (array) old('portfolio_item_ids', [])))>{{ $item->title }}</label>
                    @empty
                        <p class="text-gray-600">No portfolio items yet. <a href="{{ route('portfolio.create') }}" class="text-indigo-700 underline">Add portfolio work</a> or upload a certificate.</p>
                    @endforelse
                </fieldset>
            @endif
            <button class="bg-indigo-600 text-white px-4 py-2 rounded">{{ $verificationRequest ? 'Resubmit for review' : 'Submit for review' }}</button>
        </form>
    @endif
    <a href="{{ route('verification.index') }}" class="block text-indigo-700 underline">Back to verification</a>
</div>
</div>
</x-app-layout>
