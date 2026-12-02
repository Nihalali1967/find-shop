<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\Account\AccountDeletionOtpFlow;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Public "Delete your account" page: phone number -> OTP -> permanent deletion.
 * No login needed, so it can be linked from app stores and the privacy policy.
 */
class AccountDeletionController extends Controller
{
    private const SESSION_KEY = 'account_deletion';

    public function show(Request $request): View
    {
        return view('account.delete', [
            'state' => $request->session()->get(self::SESSION_KEY),
            'resendIn' => (int) config('marketplace.otp.resend_seconds'),
        ]);
    }

    public function requestOtp(Request $request, AccountDeletionOtpFlow $flow): RedirectResponse
    {
        $data = $request->validate([
            'phone' => ['required', 'string', 'max:20'],
        ]);

        $challenge = $flow->requestCode($data['phone'], $request->ip(), (string) $request->userAgent());

        $request->session()->put(self::SESSION_KEY, [
            'challenge_id' => $challenge->challenge_id,
            'phone' => $challenge->phone,
        ]);

        return redirect()->route('account.delete')->with('status', 'We sent a code to '.$challenge->phone.'.');
    }

    public function resendOtp(Request $request, AccountDeletionOtpFlow $flow): RedirectResponse
    {
        $state = $request->session()->get(self::SESSION_KEY);

        if (! $state) {
            return redirect()->route('account.delete');
        }

        $challenge = $flow->requestCode($state['phone'], $request->ip(), (string) $request->userAgent());

        $request->session()->put(self::SESSION_KEY, [
            'challenge_id' => $challenge->challenge_id,
            'phone' => $challenge->phone,
        ]);

        return redirect()->route('account.delete')->with('status', 'A new code has been sent.');
    }

    public function confirm(Request $request, AccountDeletionOtpFlow $flow): RedirectResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:10'],
            'reason' => ['nullable', 'string', 'max:500'],
            'confirm' => ['accepted'],
        ], [
            'confirm.accepted' => 'Please tick the box to confirm you understand this cannot be undone.',
        ]);

        $state = $request->session()->get(self::SESSION_KEY);

        if (! $state) {
            return redirect()->route('account.delete')->with('error', 'Your session expired. Please enter your number again.');
        }

        $flow->confirm($state['challenge_id'], $state['phone'], $data['code'], $data['reason'] ?? null, $request->ip());

        // If the deleted user was signed in on this browser, end that session too.
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('account.delete.done');
    }

    public function cancel(Request $request): RedirectResponse
    {
        $request->session()->forget(self::SESSION_KEY);

        return redirect()->route('account.delete');
    }

    public function done(): View
    {
        return view('account.deleted');
    }
}
