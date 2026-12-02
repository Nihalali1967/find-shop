<?php

namespace App\Services\Account;

use App\Exceptions\MarketplaceException;
use App\Models\OtpChallenge;
use App\Models\User;
use App\Services\Otp\OtpService;
use App\Support\NameNormalizer;

/**
 * Token-less account deletion: the owner proves control of the phone number with an
 * OTP, then the account (and any shop it owns) is permanently erased.
 * Shared by the public API and the public "Delete account" web page.
 */
class AccountDeletionOtpFlow
{
    public const PURPOSE = 'account_deletion';

    public function __construct(
        private readonly OtpService $otp,
        private readonly AccountDeletionService $accounts,
    ) {}

    /**
     * Send (or resend) a deletion code to a registered phone number.
     */
    public function requestCode(string $phone, ?string $ip = null, ?string $userAgent = null): OtpChallenge
    {
        $phone = NameNormalizer::phone($phone);

        if (! User::query()->where('phone', $phone)->exists()) {
            throw new MarketplaceException('ACCOUNT_NOT_FOUND', 'No account is registered with this mobile number.', 404);
        }

        return $this->otp->request($phone, self::PURPOSE, $ip, $userAgent);
    }

    /**
     * Verify the code and permanently delete the account it was issued for.
     */
    public function confirm(string $challengeId, string $phone, string $code, ?string $reason = null, ?string $ip = null): void
    {
        $challenge = $this->otp->verify($challengeId, $code, self::PURPOSE);

        if ($challenge->phone !== NameNormalizer::phone($phone)) {
            throw new MarketplaceException('OTP_PHONE_MISMATCH', 'This code was not issued for that number.');
        }

        $user = User::query()->where('phone', $challenge->phone)->first();

        if (! $user) {
            throw new MarketplaceException('ACCOUNT_NOT_FOUND', 'No account is registered with this mobile number.', 404);
        }

        $this->accounts->deleteUser($user, $reason, $ip);
    }
}
