<?php

namespace App\Http\Controllers;

use App\Http\Requests\ReviewVerificationRequest;
use App\Models\VerificationRequest;
use App\Services\VerificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class VerificationReviewController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()->isAdmin(), 403);
        $status = $request->validate(['status' => ['sometimes', Rule::in(array_keys(VerificationRequest::STATUSES))]])['status'] ?? 'pending';
        $requests = VerificationRequest::with('user')->where('status', $status)->orderBy('submitted_at')->paginate(20)->withQueryString();

        return view('admin.verification.queue', compact('requests', 'status'));
    }

    public function store(ReviewVerificationRequest $request, VerificationRequest $verificationRequest, VerificationService $service): RedirectResponse
    {
        $service->review($request->user(), $verificationRequest, $request->validated());

        return redirect()->route('verification.show', $verificationRequest)->with('success', 'Review decision recorded.');
    }
}
