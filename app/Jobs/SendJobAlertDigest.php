<?php

namespace App\Jobs;

use App\Actions\Alert\SendDueJobAlerts;
use App\Models\Job as JobPost;
use App\Models\JobAlert;
use App\Models\User;
use App\Notifications\JobAlertDigest;
use App\Services\JobSearchService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;

/** One candidate's email: every alert that is due, in one message, or nothing if no job is new. */
class SendJobAlertDigest implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(public int $userId) {}

    public function handle(JobSearchService $search): void
    {
        $user = SendDueJobAlerts::recipients()->find($this->userId);
        if ($user === null) {
            return;
        }

        // Whole seconds, as the database keeps them: the next window starts exactly here.
        $now = SendDueJobAlerts::now()->startOfSecond();

        $groups = DB::transaction(function () use ($user, $search, $now): array {
            // Locked and re-checked: a second run waits here, then finds nothing due.
            User::query()->whereKey($user->id)->lockForUpdate()->first();
            $alerts = $user->jobAlerts()->due($now)->with(JobAlert::RELATIONS)->orderBy('id')->get();

            $groups = [];
            $shown = [];
            foreach ($alerts as $alert) {
                // A city or category that was since removed must not turn this into "every job".
                if ($alert->filters()->isEmpty()) {
                    continue;
                }

                // After a pause, only the last week or so: older jobs are on the site.
                $since = max($alert->last_sent_at ?? $alert->created_at, $now->copy()->subDays(8)->utc());
                $new = $search->newFor($user, $alert->filters(), $since, $now->copy()->utc(), $shown);
                $total = $new->clone()->count();
                if ($total === 0) {
                    continue;
                }

                $jobs = $new->limit((int) config('rokz.alerts.jobs_per_alert'))->get();
                array_push($shown, ...$jobs->modelKeys());
                $groups[] = [
                    'name' => $alert->name,
                    'total' => $total,
                    'url' => route('jobs.index', $alert->filters()->toQuery()),
                    'jobs' => $jobs->map(fn (JobPost $job) => [
                        'title' => $job->title,
                        'details' => implode(' · ', array_filter([$job->company?->name, $job->locationLabel(), $job->salaryLabel()])),
                        'url' => route('jobs.show', $job->slug),
                    ])->all(),
                ];
            }

            $user->jobAlerts()->whereKey($alerts->modelKeys())->update(['last_sent_at' => $now->copy()->utc()]);

            return $groups;
        });

        if ($groups !== []) {
            $user->notify(new JobAlertDigest($groups));
        }
    }
}
