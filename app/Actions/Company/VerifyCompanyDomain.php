<?php

namespace App\Actions\Company;

use App\Enums\CompanyTrustTier;
use App\Models\Company;
use App\Models\User;
use Illuminate\Support\Str;

/**
 * Tier 1 = the owner's verified work email sits on the company website's domain.
 * Free mail providers (gmail.com etc.) never count. Tiers 2 and 3 are given by a moderator only.
 */
class VerifyCompanyDomain
{
    public function handle(Company $company, User $owner): void
    {
        $matches = $this->domainsMatch($owner, $company->website);

        if ($matches && $company->trust_tier === CompanyTrustTier::TIER_0) {
            $company->forceFill([
                'trust_tier' => CompanyTrustTier::TIER_1,
                'is_verified' => true,
                'verified_at' => now(),
                'verification_method' => 'domain',
            ])->save();

            activity('companies')->performedOn($company)->causedBy($owner)->log('domain verified');

            return;
        }

        // The proof no longer holds (website or email changed): drop back to unverified.
        if (! $matches && $company->trust_tier === CompanyTrustTier::TIER_1 && $company->verification_method === 'domain') {
            $company->forceFill([
                'trust_tier' => CompanyTrustTier::TIER_0,
                'is_verified' => false,
                'verified_at' => null,
                'verification_method' => null,
            ])->save();

            activity('companies')->performedOn($company)->causedBy($owner)->log('domain verification removed');
        }
    }

    public function domainsMatch(User $owner, ?string $website): bool
    {
        if (! $owner->hasVerifiedEmail() || blank($website)) {
            return false;
        }

        $emailDomain = Str::lower(Str::after($owner->email, '@'));
        $host = Str::lower((string) parse_url($website, PHP_URL_HOST));
        $host = Str::startsWith($host, 'www.') ? Str::after($host, 'www.') : $host;

        if ($host === '' || $emailDomain === '' || in_array($emailDomain, config('rokz.companies.free_email_domains'), true)) {
            return false;
        }

        return $emailDomain === $host
            || Str::endsWith($emailDomain, '.'.$host)
            || Str::endsWith($host, '.'.$emailDomain);
    }
}
