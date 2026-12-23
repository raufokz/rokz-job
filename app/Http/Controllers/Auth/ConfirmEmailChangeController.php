<?php

namespace App\Http\Controllers\Auth;

use App\Actions\Account\ConfirmEmailChange;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ConfirmEmailChangeController extends Controller
{
    /** The signed link sent to the new address. Only the account that asked can use it. */
    public function __invoke(Request $request, int $user, string $hash, ConfirmEmailChange $confirm): RedirectResponse
    {
        $account = $request->user();
        abort_unless($account->id === $user, 403);

        return redirect()
            ->route($account->isEmployer() ? 'employer.settings' : 'candidate.settings')
            ->with('email-change', $confirm->handle($account, $hash) ? 'done' : 'failed');
    }
}
