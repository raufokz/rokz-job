<?php

namespace App\Actions\Account;

use App\Actions\Company\VerifyCompanyDomain;
use App\Models\Company;
use App\Models\User;
use App\Notifications\EmailChangeNotice;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

/** Finishes an email change once the link sent to the new address is opened. */
class ConfirmEmailChange
{
    public function __construct(private VerifyCompanyDomain $verifyDomain) {}

    /** @return bool false when the link is no longer good: replaced, cancelled, or the address was taken since */
    public function handle(User $user, string $hash): bool
    {
        $old = $user->email;
        $new = $user->pending_email;

        if ($new === null || ! hash_equals(RequestEmailChange::hash($new), $hash)) {
            return false;
        }

        try {
            DB::transaction(function () use ($user, $old, $new) {
                $user->forceFill(['email' => $new, 'email_verified_at' => now(), 'pending_email' => null])->save();
                DB::table('password_reset_tokens')->whereIn('email', [$old, $new])->delete();

                // A company verified by its owner's work email is only as verified as that email.
                Company::query()->where('owner_id', $user->id)->get()
                    ->each(fn (Company $company) => $this->verifyDomain->handle($company, $user));
            });
        } catch (UniqueConstraintViolationException) {
            $user->refresh()->forceFill(['pending_email' => null])->save();

            return false;
        }

        Notification::route('mail', $old)->notify(new EmailChangeNotice(done: true));

        return true;
    }
}
