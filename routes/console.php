<?php

use App\Actions\Alert\SendDueJobAlerts;
use App\Actions\Job\ExpireJobs;
use App\Actions\Seo\GenerateSitemap;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('rokz:expire-jobs', function (ExpireJobs $expire) {
    $count = $expire->handle();
    $this->info(trans_choice('{0} No jobs expired.|{1} :count job expired.|[2,*] :count jobs expired.', $count, ['count' => $count]));
})->purpose('Expire live and paused jobs past their expiry date');

Artisan::command('rokz:sitemap', function (GenerateSitemap $sitemap) {
    $count = $sitemap->handle();
    $this->info(__('Sitemap written with :count URLs.', ['count' => $count]));
})->purpose('Rebuild public/sitemap.xml from the pages that are indexable today');

Artisan::command('rokz:job-alerts', function (SendDueJobAlerts $send) {
    $count = $send->handle();
    $this->info(trans_choice('{0} No job alerts are due.|{1} Job alerts queued for :count candidate.|[2,*] Job alerts queued for :count candidates.', $count, ['count' => $count]));
})->purpose('Email candidates the new jobs that match their alerts');

// Production needs one cron entry: * * * * * php artisan schedule:run
Schedule::command('rokz:expire-jobs')->dailyAt('00:10')->timezone('UTC')->withoutOverlapping()->onOneServer();
// After expiry, so jobs that just ended are already out.
Schedule::command('rokz:sitemap')->dailyAt('00:30')->timezone('UTC')->withoutOverlapping()->onOneServer();
Schedule::command('rokz:job-alerts')->dailyAt((string) config('rokz.alerts.send_at'))->timezone((string) config('rokz.alerts.timezone'))->withoutOverlapping()->onOneServer();
