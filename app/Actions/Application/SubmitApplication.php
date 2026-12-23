<?php

namespace App\Actions\Application;

use App\Actions\Candidate\BlockCompany;
use App\Actions\Resume\RenderResumePdf;
use App\Enums\ApplicationStatus;
use App\Enums\ApplyMethod;
use App\Enums\ResumeType;
use App\Models\Application;
use App\Models\ApplicationStatusHistory;
use App\Models\Job;
use App\Models\Scopes\CompanyScope;
use App\Models\User;
use App\Notifications\ApplicationReceived;
use App\Notifications\ApplicationSent;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** A candidate applies to a live job on ROKZ with one of their CVs. One application per job, ever. */
class SubmitApplication
{
    public const MAX_LETTER = 3000;

    public function __construct(private BlockCompany $blocks, private RenderResumePdf $render) {}

    /** @return array<string, mixed> */
    public static function rules(User $candidate): array
    {
        return [
            'resume_id' => ['bail', 'required', 'integer', Rule::exists('resumes', 'id')
                ->where('user_id', $candidate->id)->whereNull('deleted_at'),
                // Only a finished CV: the employer has to be able to open it.
                function (string $attribute, mixed $value, \Closure $fail) use ($candidate): void {
                    if (! $candidate->resumes()->find($value)?->isReady()) {
                        $fail(__('Choose the CV to send.'));
                    }
                }],
            'cover_letter_text' => ['nullable', 'string', 'max:'.self::MAX_LETTER],
            'expected_salary' => ['nullable', 'integer', 'min:0', 'max:100000000'],
        ];
    }

    /** @return array<string, string> */
    public static function messages(): array
    {
        return [
            'resume_id.*' => __('Choose the CV to send.'),
            'cover_letter_text.max' => __('Keep the cover letter under :max characters.', ['max' => self::MAX_LETTER]),
            'expected_salary.*' => __('Enter the amount as a whole number, or leave it empty.'),
        ];
    }

    /** Can this job be applied to on ROKZ at all? Government jobs always apply at the source. */
    public static function takesApplications(Job $job): bool
    {
        return $job->isLive() && $job->apply_method === ApplyMethod::INTERNAL && ! $job->company?->is_government;
    }

    /** What stops this candidate applying, in words for them; null when nothing does. */
    public function problem(User $candidate, Job $job): ?string
    {
        return match (true) {
            ! self::takesApplications($job) => __('This job is no longer taking applications.'),
            ! $candidate->hasVerifiedEmail() => __('Verify your email address before you apply.'),
            // A blocked company cannot open the CV, so the application would be useless to both.
            $this->blocks->ids($candidate)->contains($job->company_id) => __('You blocked this company. Unblock it in your privacy settings to apply.'),
            default => null,
        };
    }

    /** @param  array<string, mixed>  $data */
    public function handle(User $candidate, int $jobId, array $data): Application
    {
        if (! $candidate->isCandidate()) {
            throw new AuthorizationException(__('Only candidates can apply for jobs.'));
        }

        $job = Job::query()->withoutGlobalScope(CompanyScope::class)->with('company')->findOrFail($jobId);

        if (($problem = $this->problem($candidate, $job)) !== null) {
            throw ValidationException::withMessages(['apply' => $problem]);
        }

        $this->ensureWithinLimits($candidate);
        $sentCopy = null;

        try {
            $application = DB::transaction(function () use ($candidate, $job, $data, &$sentCopy) {
                // Same lock as the CV actions, so the chosen CV cannot be deleted halfway.
                User::query()->whereKey($candidate->id)->lockForUpdate()->first();
                $data = Validator::make($data, self::rules($candidate), self::messages())->validate();

                $letter = trim((string) ($data['cover_letter_text'] ?? ''));
                $application = new Application([
                    'resume_id' => $data['resume_id'],
                    'cover_letter_text' => $letter === '' ? null : $letter,
                    'expected_salary' => $data['expected_salary'] ?? null,
                    'source' => 'easy_apply',
                ]);
                $application->forceFill([
                    'user_id' => $candidate->id,
                    'job_id' => $job->id,
                    'company_id' => $job->company_id,
                    'status' => ApplicationStatus::APPLIED,
                    'status_updated_at' => now(),
                    'applied_at' => now(),
                ])->save();

                ApplicationStatusHistory::create([
                    'application_id' => $application->id,
                    'from_status' => null,
                    'to_status' => ApplicationStatus::APPLIED->value,
                    'changed_by' => $candidate->id,
                ]);

                Job::query()->withoutGlobalScope(CompanyScope::class)->whereKey($job->id)->toBase()->increment('applications_count');

                $sentCopy = $this->copyBuiltCv($candidate, (int) $data['resume_id']);
                if ($sentCopy !== null) {
                    $application->forceFill(['resume_file_path' => $sentCopy])->save();
                }

                return $application;
            });
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['apply' => __('You have already applied for this job.')]);
        } catch (\Throwable $e) {
            if ($sentCopy !== null) {
                Storage::disk((string) config('rokz.cvs.disk'))->delete($sentCopy);
            }

            throw $e;
        }

        // Counted only once accepted, so a refused submit costs no attempt.
        RateLimiter::hit($this->key($candidate, 'hour'), 3600);
        RateLimiter::hit($this->key($candidate, 'day'), 86400);

        $candidate->notify(new ApplicationSent($application));
        Notification::send(
            $job->company->users()->wherePivotIn('role', ['owner', 'recruiter'])->get(),
            new ApplicationReceived($application),
        );

        return $application;
    }

    /** A built CV can still be edited, so the application keeps its own PDF. An uploaded one never changes. */
    private function copyBuiltCv(User $candidate, int $resumeId): ?string
    {
        $resume = $candidate->resumes()->findOrFail($resumeId);
        if ($resume->type !== ResumeType::BUILT) {
            return null;
        }

        $copy = $candidate->id.'/sent/'.Str::uuid().'.pdf';
        Storage::disk((string) config('rokz.cvs.disk'))->copy($this->render->handle($resume), $copy);

        return $copy;
    }

    private function ensureWithinLimits(User $candidate): void
    {
        if (RateLimiter::tooManyAttempts($this->key($candidate, 'hour'), (int) config('rokz.applications.per_hour'))) {
            throw ValidationException::withMessages(['apply' => __('You have sent many applications this hour. Take a short break and try again later.')]);
        }

        if (RateLimiter::tooManyAttempts($this->key($candidate, 'day'), (int) config('rokz.applications.per_day'))) {
            throw ValidationException::withMessages(['apply' => __('You have reached the daily limit of :max applications. Try again tomorrow.', ['max' => config('rokz.applications.per_day')])]);
        }
    }

    private function key(User $candidate, string $window): string
    {
        return "apply:{$window}:user:{$candidate->id}";
    }
}
