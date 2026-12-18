<?php

namespace App\Actions\Job;

use App\Enums\ApplyMethod;
use App\Enums\JobStatus;
use App\Enums\RemoteType;
use App\Enums\SalaryPeriod;
use App\Models\City;
use App\Models\Job;
use App\Models\User;
use App\Services\JobQualityService;
use App\Support\RichText;
use Closure;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use InvalidArgumentException;

/** Saves one wizard step. Creates the draft on the first save. */
class SaveJobDraft
{
    public const STEPS = 3;

    public function __construct(private JobQualityService $quality) {}

    /** @return array<string, mixed> */
    public static function rules(int $step): array
    {
        return match ($step) {
            1 => [
                'title' => ['required', 'string', 'min:5', 'max:120'],
                'job_category_id' => ['required', 'integer', Rule::exists('job_categories', 'id')],
                'job_type_id' => ['required', 'integer', Rule::exists('job_types', 'id')],
                'experience_level_id' => ['required', 'integer', Rule::exists('experience_levels', 'id')],
                'education_level_id' => ['required', 'integer', Rule::exists('education_levels', 'id')],
                'vacancies' => ['required', 'integer', 'min:1', 'max:500'],
                'min_experience_years' => ['required', 'integer', 'min:0', 'max:40'],
            ],
            2 => [
                'description' => ['required', 'string', 'max:20000', self::minText(150)],
                'responsibilities' => ['nullable', 'string', 'max:10000'],
                'requirements' => ['nullable', 'string', 'max:10000'],
                'benefits' => ['nullable', 'string', 'max:5000'],
            ],
            3 => [
                'city_id' => ['required', 'integer', Rule::exists('cities', 'id')],
                'remote_type' => ['required', Rule::enum(RemoteType::class)],
                'salary_min' => ['nullable', 'integer', 'min:0', 'max:100000000'],
                'salary_max' => ['nullable', 'integer', 'min:0', 'max:100000000', 'gte:salary_min'],
                'salary_currency' => ['required', Rule::in(['PKR', 'USD'])],
                'salary_period' => ['required', Rule::enum(SalaryPeriod::class)],
                'hide_salary' => ['boolean'],
                'apply_method' => ['required', Rule::enum(ApplyMethod::class)],
                'external_url' => ['nullable', 'required_if:apply_method,external_url', 'url:https', 'max:255'],
                'apply_email' => ['nullable', 'required_if:apply_method,email', 'email', 'max:255'],
            ],
            default => throw new InvalidArgumentException("No step {$step}."),
        };
    }

    /** Every step's rules, for the final submit. */
    public static function allRules(): array
    {
        return array_merge(...array_map(fn ($s) => self::rules($s), range(1, self::STEPS)));
    }

    /** Minimum visible characters, so a wall of whitespace or tags does not pass. */
    private static function minText(int $min): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($min) {
            if (mb_strlen(trim((string) $value)) < $min) {
                $fail(__('The :attribute must be at least :min characters.', ['min' => $min]));
            }
        };
    }

    /** @param  array<string, mixed>  $data  validated fields of one step */
    public function handle(?Job $job, User $actor, int $step, array $data): Job
    {
        if ($job === null) {
            Gate::forUser($actor)->authorize('create', Job::class);

            $job = new Job;
            $job->forceFill([
                'company_id' => $actor->primaryCompany()->id,
                'created_by' => $actor->id,
                'status' => JobStatus::DRAFT,
            ]);
        } else {
            Gate::forUser($actor)->authorize('update', $job);

            if (! $job->status->isEditable()) {
                throw new InvalidArgumentException("Job {$job->id} is {$job->status->value} and cannot be edited.");
            }
        }

        $job->fill($this->attributesFor($step, $data));

        // The slug follows the title until the job has been live once.
        if ($step === 1 && (blank($job->slug) || $job->published_at === null)) {
            $job->slug = Str::slug($data['title']).'-'.Str::lower(Str::random(6));
        }

        $job->quality_score = $this->quality->assess($job)['score'];
        $job->duplicate_hash = $this->duplicateHash($job);
        $job->save();

        return $job;
    }

    /** @param  array<string, mixed>  $data */
    private function attributesFor(int $step, array $data): array
    {
        return match ($step) {
            1 => $data,
            2 => [
                'description' => RichText::fromPlainText($data['description']),
                'responsibilities' => RichText::fromPlainText($data['responsibilities'] ?? null),
                'requirements' => RichText::fromPlainText($data['requirements'] ?? null),
                'benefits' => RichText::fromPlainText($data['benefits'] ?? null),
            ],
            3 => [
                ...$data,
                'country_id' => City::query()->whereKey($data['city_id'])->value('country_id'),
                'is_remote' => $data['remote_type'] === RemoteType::REMOTE->value,
                'hide_salary' => (bool) ($data['hide_salary'] ?? false),
                'external_url' => $data['apply_method'] === ApplyMethod::EXTERNAL_URL->value ? $data['external_url'] : null,
                'apply_email' => $data['apply_method'] === ApplyMethod::EMAIL->value ? $data['apply_email'] : null,
            ],
            default => throw new InvalidArgumentException("No step {$step}."),
        };
    }

    /** Same company, title, city and opening text = probably the same job posted twice. */
    private function duplicateHash(Job $job): ?string
    {
        if ($job->description === null) {
            return null;
        }

        $normalise = fn (?string $s) => Str::of(strip_tags((string) $s))->lower()->squish()->toString();

        return hash('sha256', implode('|', [
            $job->company_id,
            $normalise($job->title),
            $job->city_id,
            mb_substr($normalise($job->description), 0, 500),
        ]));
    }
}
