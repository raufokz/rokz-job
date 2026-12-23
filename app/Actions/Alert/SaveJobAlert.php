<?php

namespace App\Actions\Alert;

use App\Enums\AlertFrequency;
use App\Models\City;
use App\Models\ExperienceLevel;
use App\Models\JobAlert;
use App\Models\JobCategory;
use App\Models\JobType;
use App\Models\User;
use App\Services\Search\JobFilters;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Validation\Validator as ValidatorContract;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Creates or changes one of the candidate's own job alerts. */
class SaveJobAlert
{
    /** What an alert can search by. At least one is needed: an alert for every job is spam. */
    private const CRITERIA = ['keywords', 'job_category_id', 'city_id', 'job_type_id', 'experience_level_id', 'is_remote', 'salary_min'];

    /** @param  array<string, mixed>  $input */
    public function handle(User $user, ?int $alertId, array $input): JobAlert
    {
        if (! $user->isCandidate()) {
            throw new AuthorizationException(__('Only candidates can have job alerts.'));
        }

        $data = Arr::undot(self::validator($input)->validate())['form'];
        $data['keywords'] = JobFilters::fromArray(['q' => $data['keywords'] ?? null])->q;
        $data['is_remote'] = ! empty($data['is_remote']) ?: null;
        $data = array_map(fn (mixed $value) => $value === '' ? null : $value, $data);
        $criteria = array_replace(array_fill_keys(self::CRITERIA, null), Arr::only($data, self::CRITERIA));

        if (array_filter($criteria, fn (mixed $value) => $value !== null) === []) {
            throw ValidationException::withMessages(['form.keywords' => __('Choose at least one thing to search by, such as a job title or a city.')]);
        }

        return DB::transaction(function () use ($user, $alertId, $data, $criteria): JobAlert {
            // One save at a time per candidate, so the limit and the duplicate check hold.
            User::query()->whereKey($user->id)->lockForUpdate()->first();
            $alert = $alertId === null ? new JobAlert : $user->jobAlerts()->findOrFail($alertId);

            if ($alertId === null && self::full($user)) {
                throw ValidationException::withMessages(['form.keywords' => __('You can have up to :max job alerts. Delete one to add another.', ['max' => self::max()])]);
            }
            if ($user->jobAlerts()->where($criteria)->when($alertId, fn ($q) => $q->whereKeyNot($alertId))->exists()) {
                throw ValidationException::withMessages(['form.keywords' => __('You already have an alert for this search.')]);
            }

            $alert->fill([...$criteria, 'frequency' => $data['frequency'], 'name' => self::name($criteria)]);
            $alert->user_id = $user->id;
            $alert->save();

            return $alert;
        });
    }

    public static function max(): int
    {
        return (int) config('rokz.alerts.max_per_candidate');
    }

    public static function full(User $user): bool
    {
        return $user->jobAlerts()->count() >= self::max();
    }

    /**
     * Keys are prefixed with "form." so messages land on the form's fields.
     *
     * @param  array<string, mixed>  $input
     */
    public static function validator(array $input): ValidatorContract
    {
        $id = fn (string $model) => ['bail', 'nullable', 'integer', Rule::exists($model, 'id')];

        return Validator::make(['form' => $input], [
            'form.keywords' => ['bail', 'nullable', 'string', 'max:100'],
            'form.job_category_id' => $id(JobCategory::class),
            'form.city_id' => $id(City::class),
            'form.job_type_id' => $id(JobType::class),
            'form.experience_level_id' => $id(ExperienceLevel::class),
            'form.is_remote' => ['nullable', 'boolean'],
            'form.salary_min' => ['bail', 'nullable', 'integer', 'min:1', 'max:100000000'],
            'form.frequency' => ['required', Rule::enum(AlertFrequency::class)],
        ], [
            'form.keywords.*' => __('Use up to 100 characters.'),
            'form.salary_min.*' => __('Enter the amount in rupees using digits only, for example 60000.'),
            'form.frequency.*' => __('Choose how often to email you.'),
            '*' => __('Choose an option from the list.'),
        ]);
    }

    /**
     * "Accountant, Lahore, Full-time": what the candidate and the email call this alert.
     *
     * @param  array<string, mixed>  $c
     */
    private static function name(array $c): string
    {
        $parts = [
            $c['keywords'],
            JobCategory::query()->whereKey($c['job_category_id'])->value('name'),
            City::query()->whereKey($c['city_id'])->value('name'),
            JobType::query()->whereKey($c['job_type_id'])->value('name'),
            ExperienceLevel::query()->whereKey($c['experience_level_id'])->value('name'),
            $c['is_remote'] ? __('Remote') : null,
            $c['salary_min'] !== null ? __('From PKR :amount a month', ['amount' => number_format((int) $c['salary_min'])]) : null,
        ];

        return mb_substr(implode(', ', array_filter($parts)), 0, 255);
    }
}
