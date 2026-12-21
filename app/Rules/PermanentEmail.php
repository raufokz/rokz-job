<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Rejects throwaway inboxes (rokz.companies.disposable_email_domains), including their
 * subdomains. Free providers such as gmail.com are allowed: they only never verify a company.
 */
class PermanentEmail implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! str_contains($value, '@')) {
            return; // the email rule reports the format
        }

        $domain = mb_strtolower(trim(substr($value, strrpos($value, '@') + 1)), 'UTF-8');

        foreach (config('rokz.companies.disposable_email_domains') as $blocked) {
            if ($domain === $blocked || str_ends_with($domain, '.'.$blocked)) {
                $fail(__('Use a permanent email address. Temporary inboxes cannot own a company account.'));

                return;
            }
        }
    }
}
