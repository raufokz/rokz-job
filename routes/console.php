<?php

use App\Actions\Job\ExpireJobs;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('rokz:expire-jobs', function (ExpireJobs $expire) {
    $count = $expire->handle();
    $this->info(trans_choice('{0} No jobs expired.|{1} :count job expired.|[2,*] :count jobs expired.', $count, ['count' => $count]));
})->purpose('Expire live and paused jobs past their expiry date');

// Production needs one cron entry: * * * * * php artisan schedule:run
Schedule::command('rokz:expire-jobs')->dailyAt('00:10')->timezone('UTC')->withoutOverlapping()->onOneServer();
