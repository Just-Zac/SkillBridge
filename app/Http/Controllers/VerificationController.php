<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreVerificationRequest;
use App\Models\VerificationEvidence;
use App\Models\VerificationRequest;
use App\Services\VerificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class VerificationController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()->isFreelancer(), 403);
        $requests = $request->user()->verificationRequests()->latest('updated_at')->get();

        return view('verification.index', compact('requests'));
    }

    public function create(Request $request): View
    {
        abort_unless($request->user()->isFreelancer(), 403);
        $data = $request->validate(['kind' => ['sometimes', 'in:identity,portfolio']]);
        $kind = $data['kind'] ?? 'identity';
        $verificationRequest = $request->user()->verificationRequests()->where('kind', $kind)->first();
        $portfolioItems = $request->user()->freelancerProfile?->portfolioItems ?? collect();

        return view('verification.form', compact('verificationRequest', 'kind', 'portfolioItems'));
    }

    public function store(StoreVerificationRequest $request, VerificationService $service): RedirectResponse
    {
        $verificationRequest = $service->submit($request->user(), $request->validated());

        return redirect()->route('verification.show', $verificationRequest)->with('success', 'Verification request submitted.');
    }

    public function show(VerificationRequest $verificationRequest): View
    {
        $this->authorize('view', $verificationRequest);
        $verificationRequest->load(['user', 'evidence', 'decisions.reviewer']);

        return view('verification.show', compact('verificationRequest'));
    }

    public function download(VerificationRequest $verificationRequest, VerificationEvidence $evidence): StreamedResponse
    {
        $this->authorize('view', $verificationRequest);
        abort_unless($evidence->verification_request_id === $verificationRequest->id && $evidence->file_path, 404);
        abort_unless(Storage::disk('verification')->exists($evidence->file_path), 404);

        return Storage::disk('verification')->download($evidence->file_path, 'evidence-'.$evidence->id.'.'.pathinfo($evidence->file_path, PATHINFO_EXTENSION), [
            'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
