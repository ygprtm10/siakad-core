<?php

namespace App\Services\Admission;

use App\Models\Reference\RefAdmissionReferrer;
use App\Models\Reference\RefReferralWebsite;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Captures and resolves public PMB referral sources (?ref= query parameters) across session state
 * for both Referral Websites (ref_referral_websites) and Admission Referrers (ref_admission_referrers).
 */
class PmbReferralTrackingService
{
    public const SESSION_WEBSITE_CODE_KEY = 'pmb.website_referral_code';

    public const SESSION_REFERRER_CODE_KEY = 'pmb.referrer_code';

    /**
     * Inspect the incoming request's ?ref= query parameter and persist matching source codes in session.
     */
    public function captureFromRequest(Request $request): void
    {
        $rawRef = $request->query('ref');

        if (! is_string($rawRef) || trim($rawRef) === '') {
            return;
        }

        $this->captureCode($rawRef);
    }

    /**
     * Match a raw referral code against configured referral websites and active admission referrers.
     */
    public function captureCode(?string $rawCode): void
    {
        $normalized = trim((string) ($rawCode ?? ''));

        if ($normalized === '') {
            return;
        }

        $website = RefReferralWebsite::query()
            ->whereRaw('LOWER(code) = ?', [Str::lower($normalized)])
            ->first();

        if ($website !== null) {
            session()->put(self::SESSION_WEBSITE_CODE_KEY, $website->code);
        }

        $referrer = $this->resolveActiveReferrer($normalized);

        if ($referrer !== null) {
            session()->put(self::SESSION_REFERRER_CODE_KEY, $referrer->referral_code);
        }
    }

    /**
     * Retrieve the tracked referral website code stored in the current session, if any.
     */
    public function getWebsiteReferralCode(): ?string
    {
        $value = session()->get(self::SESSION_WEBSITE_CODE_KEY);

        return is_string($value) && trim($value) !== '' ? trim($value) : null;
    }

    /**
     * Retrieve the pre-filled admission referrer code stored in the current session, if any.
     */
    public function getPrefilledReferrerCode(): ?string
    {
        $value = session()->get(self::SESSION_REFERRER_CODE_KEY);

        return is_string($value) && trim($value) !== '' ? trim($value) : null;
    }

    /**
     * Resolve an active Admission Referrer matching the provided code (case-insensitive).
     */
    public function resolveActiveReferrer(?string $code): ?RefAdmissionReferrer
    {
        $normalized = trim((string) ($code ?? ''));

        if ($normalized === '') {
            return null;
        }

        return RefAdmissionReferrer::query()
            ->active()
            ->whereRaw('UPPER(referral_code) = ?', [Str::upper($normalized)])
            ->first();
    }

    /**
     * Clear tracked referral codes from the active session after registration completes.
     */
    public function clearTrackedReferrals(): void
    {
        session()->forget([
            self::SESSION_WEBSITE_CODE_KEY,
            self::SESSION_REFERRER_CODE_KEY,
        ]);
    }
}
