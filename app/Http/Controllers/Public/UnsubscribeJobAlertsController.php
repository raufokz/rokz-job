<?php

namespace App\Http\Controllers\Public;

use App\Actions\Account\SetEmailPreference;
use App\Enums\EmailPreference;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Seo;
use Illuminate\View\View;

/**
 * The link in every job alert email. The signature stands in for a login. Opening the link
 * only shows a button, because mail scanners open links; the POST (from the button or from
 * the mail client's own Unsubscribe) turns the emails off.
 */
class UnsubscribeJobAlertsController extends Controller
{
    public function show(User $user): View
    {
        return $this->page(done: false);
    }

    public function store(User $user, SetEmailPreference $emails): View
    {
        $emails->handle($user, EmailPreference::JOB_ALERTS, false);

        return $this->page(done: true);
    }

    private function page(bool $done): View
    {
        return view('public.unsubscribe.job-alerts', [
            'done' => $done,
            'seo' => (new Seo(title: __('Unsubscribe from job alerts')))->noindex(),
        ]);
    }
}
