<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\RedirectResponse;

/** Handles the link in the "confirm your email" message. Works whether or not the person is signed in. */
class EmailConfirmationController extends Controller
{
    public function __invoke(int $id, string $hash): RedirectResponse
    {
        $user = User::find($id);
        if (! $user || ! hash_equals(sha1($user->getEmailForVerification()), $hash)) {
            return redirect()->route('login')->with('status', 'This confirmation link is not valid. Sign in to receive a new one.');
        }

        if (! $user->hasVerifiedEmail()) {
            $user->markEmailAsVerified();
            event(new Verified($user));
        }

        if ($user->isGuest()) {
            return auth()->id() === $user->id
                ? redirect()->route('booking.checkout')->with('success', 'Thank you — your email address is confirmed.')
                : redirect()->route('login')->with('status', 'Your email address is confirmed. You can now sign in.');
        }

        return redirect()->route('login')->with('status', $user->roleIsApproved()
            ? 'Your email address is confirmed. You can now sign in.'
            : 'Your email address is confirmed. You can sign in once the administrator assigns you a role.');
    }
}
