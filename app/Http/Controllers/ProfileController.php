<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Models\User;
use App\Services\VerificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): View
    {
        return view('profile.edit', [
            'user' => $request->user(),
            'identityReviewRequired' => $request->user()->verificationRequests()
                ->where('kind', 'identity')->where('status', 'reverification_required')->exists(),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request, VerificationService $verification): RedirectResponse
    {
        DB::transaction(function () use ($request, $verification) {
            $user = User::whereKey($request->user()->id)->lockForUpdate()->firstOrFail();
            $user->fill($request->validated());
            if ($user->isDirty('name')) {
                $verification->requireNewIdentityReview($user);
            }
            if ($user->isDirty('email')) {
                $user->email_verified_at = null;
            }
            $user->save();
        });

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        Auth::logout();

        $user->delete();
        Storage::disk('verification')->deleteDirectory('verification/'.$user->id);

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
