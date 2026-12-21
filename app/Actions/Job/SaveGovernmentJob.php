<?php

namespace App\Actions\Job;

use App\Enums\ApplyMethod;
use App\Enums\CompanyStatus;
use App\Enums\CompanyTrustTier;
use App\Enums\JobStatus;
use App\Enums\SalaryPeriod;
use App\Models\City;
use App\Models\Company;
use App\Models\Job;
use App\Models\User;
use App\Support\RichText;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

/**
 * Government jobs (spec §3.17). A moderator copies each one from an official advertisement,
 * which the job must name. They go live at once, expire at the end of the last date
 * (Pakistan time), and skip the employer allowance and review queue: staff are the source.
 */
class SaveGovernmentJob
{
    /** Last dates are given in Pakistan time; stored in UTC. */
    public const TIMEZONE = 'Asia/Karachi';

    /** @return array<string, mixed> */
    public static function rules(): array
    {
        return [
            'company_id' => ['required', 'integer', Rule::exists('companies', 'id')->where('is_government', true)],
            'title' => ['required', 'string', 'min:3', 'max:120'],
            'vacancies' => ['required', 'integer', 'min:1', 'max:10000'],
            'job_category_id' => ['required', 'integer', Rule::exists('job_categories', 'id')],
            'job_type_id' => ['required', 'integer', Rule::exists('job_types', 'id')],
            'experience_level_id' => ['required', 'integer', Rule::exists('experience_levels', 'id')],
            'education_level_id' => ['required', 'integer', Rule::exists('education_levels', 'id')],
            'city_id' => ['required', 'integer', Rule::exists('cities', 'id')],
            'description' => ['required', 'string', 'max:30000'],
            'requirements' => ['nullable', 'string', 'max:20000'],
            'salary_min' => ['nullable', 'integer', 'min:1', 'max:100000000'],
            'salary_max' => ['nullable', 'integer', 'min:1', 'max:100000000', 'gte:salary_min'],
            'last_date' => ['required', 'date_format:Y-m-d'],
            'apply_url' => ['nullable', 'url:https', 'max:500'],
            'source_url' => ['required', 'url:http,https', 'max:500'],
            'source_reference' => ['required', 'string', 'min:5', 'max:200'],
        ];
    }

    /** @return array<string, string> */
    public static function messages(): array
    {
        return [
            'company_id.exists' => __('Choose a government department.'),
            'source_url.required' => __('Link the official advertisement or portal this job comes from.'),
            'source_reference.required' => __('Say where the advertisement appeared, for example: Daily Jang, 20 Dec 2026.'),
            'apply_url.url' => __('The apply link must start with https://'),
        ];
    }

    /** @param  array<string, mixed>  $data */
    public function handle(?Job $job, array $data, User $moderator): Job
    {
        if ($job !== null) {
            Gate::forUser($moderator)->authorize('moderate', $job);
            $this->ensureGovernment($job);
        } elseif (! $moderator->isAdmin()) {
            throw new AuthorizationException(__('Only staff can add government jobs.'));
        }

        $data = Validator::make($data, self::rules(), self::messages())
            ->after(function ($validator) use ($data, $job) {
                // A new job must still be open; an edit may keep a past date to correct a typo elsewhere.
                if (RichText::textLength(is_string($data['description'] ?? null) ? $data['description'] : null) < 30) {
                    $validator->errors()->add('description', __('Describe the post in at least 30 characters, including how to apply.'));
                }

                $last = $this->lastMoment($data['last_date'] ?? null);
                if ($job === null && $last !== null && $last->isPast()) {
                    $validator->errors()->add('last_date', __('The last date has already passed.'));
                }
            })
            ->validate();

        return DB::transaction(function () use ($job, $data, $moderator) {
            $creating = $job === null;
            $job ??= new Job;
            $now = now();

            $job->fill([
                'title' => trim($data['title']),
                'vacancies' => (int) $data['vacancies'],
                'job_category_id' => (int) $data['job_category_id'],
                'job_type_id' => (int) $data['job_type_id'],
                'experience_level_id' => (int) $data['experience_level_id'],
                'education_level_id' => (int) $data['education_level_id'],
                'city_id' => (int) $data['city_id'],
                'country_id' => City::query()->whereKey($data['city_id'])->value('country_id'),
                'description' => RichText::clean($data['description']),
                'requirements' => RichText::clean($data['requirements'] ?? null),
                'salary_min' => $data['salary_min'] ?? null,
                'salary_max' => $data['salary_max'] ?? null,
                'salary_currency' => 'PKR',
                'salary_period' => SalaryPeriod::MONTH,
                'hide_salary' => false,
                'apply_method' => ApplyMethod::EXTERNAL_URL,
                'external_url' => $data['apply_url'] ?? null,
                'requires_resume' => false,
            ]);

            if ($creating) {
                $job->slug = Str::slug($data['title']).'-'.Str::lower(Str::random(6));
            }

            $job->forceFill([
                'company_id' => (int) $data['company_id'],
                'created_by' => $job->created_by ?? $moderator->id,
                'source_url' => $data['source_url'],
                'source_reference' => trim($data['source_reference']),
                'expires_at' => $this->lastMoment($data['last_date'])?->utc(),
            ]);

            if ($creating) {
                $job->forceFill([
                    'status' => JobStatus::APPROVED,
                    'approved_by' => $moderator->id,
                    'approved_at' => $now,
                    'submitted_at' => $now,
                    'published_at' => $now,
                ]);
            }

            $job->save();

            activity('jobs')->performedOn($job)->causedBy($moderator)
                ->withProperties(['government' => true, 'source' => $job->source_reference])
                ->log($creating ? 'government job added' : 'government job edited');

            return $job;
        });
    }

    /** Ends a government job early, for example when the department withdraws the advertisement. */
    public function close(Job $job, User $moderator): Job
    {
        Gate::forUser($moderator)->authorize('moderate', $job);
        $this->ensureGovernment($job);

        if (! in_array($job->status, [JobStatus::APPROVED, JobStatus::PAUSED], true)) {
            throw new InvalidArgumentException("Job {$job->id} is {$job->status->value} and cannot be closed.");
        }

        $job->forceFill(['status' => JobStatus::CLOSED, 'closed_at' => now()])->save();
        activity('jobs')->performedOn($job)->causedBy($moderator)->log('government job closed');

        return $job;
    }

    /**
     * A government department: approved and verified by hand, since staff create it.
     *
     * @param  array<string, mixed>  $data
     */
    public function department(array $data, User $moderator): Company
    {
        if (! $moderator->isAdmin()) {
            throw new AuthorizationException(__('Only staff can add government departments.'));
        }

        $data = Validator::make($data, [
            'name' => ['required', 'string', 'min:3', 'max:150', Rule::unique('companies', 'name')->where('is_government', true)],
            'website' => ['nullable', 'url:https,http', 'max:255'],
        ], ['name.unique' => __('That department already exists.')])->validate();

        return DB::transaction(function () use ($data, $moderator) {
            $company = new Company([
                'name' => trim($data['name']),
                'slug' => Str::slug($data['name']).'-'.Str::lower(Str::random(5)),
                'website' => $data['website'] ?? null,
            ]);
            $company->forceFill([
                // Staff own departments; no employer account can manage them.
                'owner_id' => $moderator->id,
                'status' => CompanyStatus::APPROVED,
                'trust_tier' => CompanyTrustTier::TIER_1,
                'is_verified' => true,
                'is_government' => true,
                'verified_at' => now(),
                'verification_method' => 'manual',
            ])->save();

            activity('companies')->performedOn($company)->causedBy($moderator)->log('government department added');

            return $company;
        });
    }

    /**
     * Form values for editing an existing government job.
     *
     * @return array<string, mixed>
     */
    public static function toForm(Job $job): array
    {
        return [
            'company_id' => $job->company_id,
            'title' => $job->title,
            'vacancies' => $job->vacancies,
            'job_category_id' => $job->job_category_id,
            'job_type_id' => $job->job_type_id,
            'experience_level_id' => $job->experience_level_id,
            'education_level_id' => $job->education_level_id,
            'city_id' => $job->city_id,
            'description' => $job->description,
            'requirements' => $job->requirements,
            'salary_min' => $job->salary_min !== null ? (int) $job->salary_min : null,
            'salary_max' => $job->salary_max !== null ? (int) $job->salary_max : null,
            'last_date' => $job->expires_at?->copy()->setTimezone(self::TIMEZONE)->format('Y-m-d'),
            'apply_url' => $job->external_url,
            'source_url' => $job->source_url,
            'source_reference' => $job->source_reference,
        ];
    }

    /** The end of the last date in Pakistan time. */
    private function lastMoment(mixed $date): ?Carbon
    {
        if (! is_string($date) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return null;
        }

        return Carbon::createFromFormat('Y-m-d', $date, self::TIMEZONE)?->endOfDay();
    }

    private function ensureGovernment(Job $job): void
    {
        if (! $job->company()->withoutGlobalScopes()->value('is_government')) {
            throw ValidationException::withMessages(['company_id' => __('Only government jobs can be changed here.')]);
        }
    }
}
