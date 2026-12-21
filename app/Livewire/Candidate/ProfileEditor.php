<?php

namespace App\Livewire\Candidate;

use App\Actions\Candidate\BlockCompany;
use App\Actions\Candidate\ProfileCompletion;
use App\Actions\Candidate\UpdateCandidateProfile;
use App\Enums\Availability;
use App\Enums\ProfileVisibility;
use App\Models\City;
use App\Models\EducationLevel;
use App\Models\ExperienceLevel;
use App\Models\JobCategory;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Five optional steps: basics, work, experience & skills, preferences, privacy.
 * Form steps save through UpdateCandidateProfile; the sections step is the nested
 * ProfileSections component; blocking goes through BlockCompany.
 */
class ProfileEditor extends Component
{
    #[Url(as: 'step')]
    public int $step = UpdateCandidateProfile::BASICS;

    public bool $attempted = false;

    public bool $saved = false;

    // Basics
    public string $name = '';

    public string $phone = '';

    public ?int $city_id = null;

    public string $headline = '';

    // Work
    public string $summary = '';

    public ?int $job_category_id = null;

    public ?int $experience_level_id = null;

    public ?int $education_level_id = null;

    public ?int $total_experience_years = 0;

    public string $linkedin = '';

    public string $github = '';

    public string $portfolio_url = '';

    // Preferences
    public ?int $expected_salary = null;

    public string $salary_currency = 'PKR';

    public ?int $notice_period_days = 0;

    public string $availability = 'immediate';

    public bool $is_open_to_work = true;

    // Privacy
    public string $visibility = 'employers_applied';

    public string $blockSearch = '';

    public function mount(): void
    {
        $this->step = max(1, min(UpdateCandidateProfile::STEPS, $this->step));

        $user = $this->user();
        $profile = $user->candidateProfile;

        $this->fill([
            'name' => $user->name,
            'phone' => (string) $user->phone,
        ]);

        if ($profile === null) {
            return;
        }

        $this->fill([
            'city_id' => $profile->city_id,
            'headline' => (string) $profile->headline,
            'summary' => (string) $profile->summary,
            'job_category_id' => $profile->job_category_id,
            'experience_level_id' => $profile->experience_level_id,
            'education_level_id' => $profile->education_level_id,
            'total_experience_years' => (int) $profile->total_experience_years,
            'linkedin' => (string) $profile->linkedin,
            'github' => (string) $profile->github,
            'portfolio_url' => (string) $profile->portfolio_url,
            'expected_salary' => $profile->expected_salary === null ? null : (int) $profile->expected_salary,
            'salary_currency' => (string) ($profile->salary_currency ?: 'PKR'),
            'notice_period_days' => (int) $profile->notice_period_days,
            'availability' => $profile->availability->value,
            'is_open_to_work' => $profile->is_open_to_work,
            'visibility' => $profile->visibility->value,
        ]);
    }

    /** @return array<string, mixed> */
    protected function rules(): array
    {
        return UpdateCandidateProfile::rules($this->step);
    }

    /** @return array<string, string> */
    protected function messages(): array
    {
        return UpdateCandidateProfile::messages();
    }

    /** @return array<string, string> */
    protected function validationAttributes(): array
    {
        return [
            'name' => __('full name'),
            'phone' => __('phone number'),
            'city_id' => __('city'),
            'headline' => __('headline'),
            'summary' => __('summary'),
            'job_category_id' => __('kind of work'),
            'experience_level_id' => __('experience level'),
            'education_level_id' => __('education'),
            'total_experience_years' => __('years of experience'),
            'linkedin' => __('LinkedIn link'),
            'github' => __('GitHub link'),
            'portfolio_url' => __('portfolio link'),
            'expected_salary' => __('expected salary'),
            'salary_currency' => __('currency'),
            'notice_period_days' => __('notice period'),
            'availability' => __('availability'),
            'visibility' => __('who can see your profile'),
        ];
    }

    public function updated(string $property): void
    {
        if ($property === 'blockSearch') {
            return;
        }

        $this->saved = false;

        if (array_key_exists($property, $this->rules())) {
            $this->validateOnly($property);
        }
    }

    /** Save this step, then open the next one (or stay on the last). */
    public function save(UpdateCandidateProfile $update): void
    {
        // The sections step saves each entry as it is made: "Continue" only moves on.
        if ($this->step === UpdateCandidateProfile::BACKGROUND) {
            $this->goTo($this->step + 1);

            return;
        }

        $this->attempted = true;
        $this->validate();

        $update->handle($this->user(), $this->step, $this->only(array_keys($this->rules())));

        $this->attempted = false;
        $this->saved = true;

        if ($this->step < UpdateCandidateProfile::STEPS) {
            $this->goTo($this->step + 1, keepSaved: true);
        }
    }

    public function goTo(int $step, bool $keepSaved = false): void
    {
        if ($step < 1 || $step > UpdateCandidateProfile::STEPS) {
            return;
        }

        $this->step = $step;
        $this->attempted = false;
        $this->saved = $keepSaved && $this->saved;
        $this->resetErrorBag();
        $this->dispatch('profile-step-changed');
    }

    public function block(int $companyId, BlockCompany $blocks): void
    {
        $blocks->blockById($this->user(), $companyId);
        $this->blockSearch = '';
    }

    public function unblock(int $companyId, BlockCompany $blocks): void
    {
        $blocks->unblock($this->user(), $companyId);
    }

    private function user(): User
    {
        /** @var User $user */
        $user = auth()->user();

        return $user;
    }

    public function render(BlockCompany $blocks): View
    {
        $user = $this->user()->load('candidateProfile');
        $privacy = $this->step === UpdateCandidateProfile::PRIVACY;

        return view('livewire.candidate.profile-editor', [
            'steps' => [
                UpdateCandidateProfile::BASICS => __('Basics'),
                UpdateCandidateProfile::WORK => __('Work'),
                UpdateCandidateProfile::BACKGROUND => __('Experience & skills'),
                UpdateCandidateProfile::PREFERENCES => __('Preferences'),
                UpdateCandidateProfile::PRIVACY => __('Privacy'),
            ],
            'completion' => ProfileCompletion::for($user, $user->candidateProfile),
            'cities' => $this->step === UpdateCandidateProfile::BASICS ? City::query()->orderBy('name')->pluck('name', 'id') : collect(),
            'categories' => $this->step === UpdateCandidateProfile::WORK ? JobCategory::query()->orderBy('sort_order')->orderBy('name')->pluck('name', 'id') : collect(),
            'experienceLevels' => $this->step === UpdateCandidateProfile::WORK ? ExperienceLevel::query()->orderBy('min_years')->pluck('name', 'id') : collect(),
            'educationLevels' => $this->step === UpdateCandidateProfile::WORK ? EducationLevel::query()->orderBy('rank')->pluck('name', 'id') : collect(),
            'availabilities' => Availability::options(),
            'visibilities' => ProfileVisibility::cases(),
            'blocked' => $privacy ? $blocks->blocked($user) : collect(),
            'matches' => $privacy ? $blocks->search($user, $this->blockSearch) : collect(),
            'blockLimit' => BlockCompany::MAX,
        ])->layout('layouts.app', ['title' => __('Your profile')]);
    }
}
