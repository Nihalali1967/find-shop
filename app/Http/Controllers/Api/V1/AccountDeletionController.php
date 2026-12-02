<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\Account\AccountDeletionOtpFlow;
use App\Services\Sms\FakeSmsGateway;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Delete an account without a login token, using phone number + OTP.
 */
class AccountDeletionController extends Controller
{
    /**
     * Send account deletion OTP
     *
     * Sends a one-time code to a registered mobile number. Call it again to resend
     * (allowed after `resend_available_in` seconds); only the newest code is valid.
     *
     * @bodyParam phone string required Registered mobile number (max 20 chars). Example: +919876543210
     * @response 200 {
     *   "data": {
     *     "challenge_id": "uuid",
     *     "phone": "+919876543210",
     *     "expires_at": "2026-12-02T12:05:00+00:00",
     *     "resend_available_in": 60
     *   }
     * }
     * @response 404 {"message": "No account is registered with this mobile number.", "code": "ACCOUNT_NOT_FOUND"}
     * @response 429 {"message": "Please wait before requesting another code.", "code": "OTP_THROTTLED", "retry_after": 42}
     */
    public function requestOtp(Request $request, AccountDeletionOtpFlow $flow): JsonResponse
    {
        $data = $request->validate([
            'phone' => ['required', 'string', 'max:20'],
        ]);

        $challenge = $flow->requestCode($data['phone'], $request->ip(), (string) $request->userAgent());

        $payload = [
            'challenge_id' => $challenge->challenge_id,
            'phone' => $challenge->phone,
            'expires_at' => $challenge->expires_at->toIso8601String(),
            'resend_available_in' => $challenge->resendSecondsRemaining(),
        ];

        // The fake gateway is strictly local/testing; it never leaks into production.
        if (config('services.sms.driver') === 'fake' && app()->environment(['local', 'testing'])) {
            $payload['dev_code'] = FakeSmsGateway::last()['code'] ?? null;
        }

        return response()->json(['data' => $payload]);
    }

    /**
     * Confirm OTP and delete account
     *
     * Verifies the code and permanently deletes the account: profile, chats,
     * notifications, login tokens and — if the user owns a shop — the shop with all
     * its products and images. This cannot be undone.
     *
     * @bodyParam challenge_id string required Challenge ID from the send OTP call. Example: uuid
     * @bodyParam phone string required The same mobile number. Example: +919876543210
     * @bodyParam code string required The OTP code. Example: 123456
     * @bodyParam reason string optional Why the account is being deleted (max 500 chars). Example: Not using the app anymore
     * @response 200 {"data": {"deleted": true}}
     * @response 422 {"message": "The code is invalid or has expired.", "code": "OTP_INVALID"}
     */
    public function confirm(Request $request, AccountDeletionOtpFlow $flow): JsonResponse
    {
        $data = $request->validate([
            'challenge_id' => ['required', 'string', 'max:64'],
            'phone' => ['required', 'string', 'max:20'],
            'code' => ['required', 'string', 'max:10'],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $flow->confirm($data['challenge_id'], $data['phone'], $data['code'], $data['reason'] ?? null, $request->ip());

        return response()->json(['data' => ['deleted' => true]]);
    }
}
