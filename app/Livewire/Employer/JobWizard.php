<?php

namespace App\Livewire\Employer;

use App\Actions\Job\PublishJob;
use App\Actions\Job\SaveJobDraft;
use App\Enums\ApplyMethod;
use App\Enums\JobStatus;
use App\Enums\RemoteType;
use App\Enums\SalaryPeriod;
use App\Models\City;
use App\Models\EducationLevel;
use App\Models\ExperienceLevel;
use App\Models\Job;
use App\Models\JobCategory;
use App\Models\JobType;
use App\Services\JobQualityService;
use App\Support\RichText;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Four steps: basics, details, location / pay / applying, preview.
 * Each "Continue" saves a draft through SaveJobDraft; Submit goes through PublishJob.
 */
class JobWizard extends Component
{
    public const LAST_STEP = 4;

    #[Locked]
    public ?int $jobId = null;

    public int $step = 1;

    /** Highest step the employer has reached, so the step list only links backwards. */
    #[Locked]
    public int $reached = 1;

    public bool $attempted = false;

    public bool $draftSaved = false;

    // Step 1
    public string $title = '';

    public ?int $job_category_id = null;

    public ?int $job_type_id = null;

    public ?int $experience_level_id = null;

    public ?int $education_level_id = null;

    public ?int $vacancies = 1;

    public ?int $min_experience_years = 0;

    // Step 2 (plain text; stored as purified HTML)
    public string $description = '';

    public string $responsibilities = '';

    public string $requirements = '';

    public string $benefits = '';

    // Step 3
    public ?int $city_id = null;

    public string $remote_type = 'onsite';

    public ?int $salary_min = null;

    public ?int $salary_max = null;

    public string $salary_currency = 'PKR';

    public string $salary_period = 'month';

    public bool $hide_salary = false;

    public string $apply_method = 'internal';

    public string $external_url = '';

    public string $apply_email = '';

    public function mount(?Job $job = null): void
    {
        if (! $job?->exists) {
            return;
        }

        Gate::authorize('update', $job);

        $this->jobId = $job->id;
        $this->fill([
            'title' => $job->title,
            'job_category_id' => $job->job_category_id,
            'job_type_id' => $job->job_type_id,
            'experience_level_id' => $job->experience_level_id,
            'education_level_id' => $job->education_level_id,
            'vacancies' => $job->vacancies,
            'min_experience_years' => $job->min_experience_years,
            'description' => RichText::toPlainText($job->description),
            'responsibilities' => RichText::toPlainText($job->responsibilities),
            'requirements' => RichText::toPlainText($job->requirements),
            'benefits' => RichText::toPlainText($job->benefits),
            'city_id' => $job->city_id,
            'remote_type' => $job->remote_type->value,
            'salary_min' => $job->salary_min === null ? null : (int) $job->salary_min,
            'salary_max' => $job->salary_max === null ? null : (int) $job->salary_max,
            'salary_currency' => $job->salary_currency ?? 'PKR',
            'salary_period' => $job->salary_period->value,
            'hide_salary' => $job->hide_salary,
            'apply_method' => $job->apply_method->value,
            'external_url' => (string) $job->external_url,
            'apply_email' => (string) $job->apply_email,
        ]);

        // A saved draft has been through every step it has data for.
        $this->reached = $job->city_id ? self::LAST_STEP : ($job->description ? 3 : 2);
    }

    /** @return array<string, mixed> */
    protected function rules(): array
    {
        return $this->step < self::LAST_STEP ? SaveJobDraft::rules($this->step) : SaveJobDraft::allRules();
    }

    /** @return array<string, string> */
    protected function validationAttributes(): array
    {
        return [
            'title' => __('job title'),
            'job_category_id' => __('category'),
            'job_type_id' => __('job type'),
            'experience_level_id' => __('experience level'),
            'education_level_id' => __('education'),
            'vacancies' => __('number of openings'),
            'min_experience_years' => __('minimum years of experience'),
            'description' => __('description'),
            'responsibilities' => __('responsibilities'),
            'requirements' => __('requirements'),
            'benefits' => __('benefits'),
            'city_id' => __('city'),
            'remote_type' => __('workplace'),
            'salary_min' => __('minimum salary'),
            'salary_max' => __('maximum salary'),
            'salary_currency' => __('currency'),
            'salary_period' => __('pay period'),
            'apply_method' => __('how to apply'),
            'external_url' => __('application link'),
            'apply_email' => __('application email'),
        ];
    }

    public function updated(string $property): void
    {
        $this->draftSaved = false;

        if (array_key_exists($property, $this->rules())) {
            $this->validateOnly($property);
        }
    }

    public function continue(SaveJobDraft $save): void
    {
        $this->saveStep($save);
        $this->goTo($this->step + 1);
    }

    public function saveDraft(SaveJobDraft $save): void
    {
        $this->saveStep($save);
        $this->draftSaved = true;
    }

    public function back(): void
    {
        $this->goTo($this->step - 1);
    }

    public function goTo(int $step): void
    {
        if ($step < 1 || $step > $this->reached + 1 || $step > self::LAST_STEP) {
            return;
        }

        $this->step = $step;
        $this->reached = max($this->reached, $step);
        $this->attempted = false;
        $this->resetErrorBag();
        $this->dispatch('wizard-step-changed');
    }

    public function submit(SaveJobDraft $save, PublishJob $publish): mixed
    {
        $this->attempted = true;

        try {
            $this->validate(SaveJobDraft::allRules());
        } catch (ValidationException $e) {
            // Send the employer to the step that holds the first problem.
            $first = array_key_first($e->errors());
            $this->step = collect(range(1, SaveJobDraft::STEPS))
                ->first(fn (int $s) => array_key_exists($first, SaveJobDraft::rules($s)), $this->step);

            throw $e;
        }

        // Persist every step from the current form state, then submit.
        foreach (range(1, SaveJobDraft::STEPS) as $step) {
            $this->persist($save, $step);
        }

        $job = $publish->handle($this->job(), auth()->user());

        session()->flash('status', $job->status === JobStatus::APPROVED
            ? __('":title" is live.', ['title' => $job->title])
            : __('":title" needs a quick check by a moderator before it goes live. We will email you when they decide.', ['title' => $job->title]));

        return $this->redirectRoute('employer.jobs', navigate: false);
    }

    private function saveStep(SaveJobDraft $save): void
    {
        $this->attempted = true;

        if ($this->step < self::LAST_STEP) {
            $this->validate(SaveJobDraft::rules($this->step));
            $this->persist($save, $this->step);
        }

        $this->attempted = false;
    }

    private function persist(SaveJobDraft $save, int $step): void
    {
        $data = $this->only(array_keys(SaveJobDraft::rules($step)));
        $isNew = $this->jobId === null;
        $job = $save->handle($isNew ? null : $this->job(), auth()->user(), $step, $data);
        $this->jobId = $job->id;

        // A reload after the first save should reopen this draft, not a blank form.
        if ($isNew) {
            $this->js('history.replaceState(null, "", '.json_encode(route('employer.jobs.edit', $job)).')');
        }
    }

    private function job(): Job
    {
        return Job::query()->findOrFail($this->jobId);
    }

    public function render(JobQualityService $quality): View
    {
        $job = $this->jobId
            ? Job::query()->with(['company', 'category', 'jobType', 'experienceLevel', 'educationLevel', 'city'])->find($this->jobId)
            : null;

        $canCreate = auth()->user()->can('create', Job::class);

        return view('livewire.employer.job-wizard', [
            'job' => $job,
            'locked' => $job && ! $job->status->isEditable(),
            'blocked' => ! $job && ! $canCreate,
            'quality' => $job ? $quality->assess($job) : null,
            'steps' => [1 => __('Basics'), 2 => __('Details'), 3 => __('Pay and applying'), 4 => __('Preview')],
            'categories' => JobCategory::query()->orderBy('sort_order')->orderBy('name')->pluck('name', 'id'),
            'jobTypes' => JobType::query()->orderBy('id')->pluck('name', 'id'),
            'experienceLevels' => ExperienceLevel::query()->orderBy('min_years')->pluck('name', 'id'),
            'educationLevels' => EducationLevel::query()->orderBy('rank')->pluck('name', 'id'),
            'cities' => $this->step === 3 ? City::query()->orderBy('name')->pluck('name', 'id') : collect(),
            'remoteTypes' => RemoteType::cases(),
            'periods' => SalaryPeriod::cases(),
            'applyMethods' => ApplyMethod::cases(),
        ])->layout('layouts.app', ['title' => $job ? __('Edit job') : __('Post a job')]);
    }
}
