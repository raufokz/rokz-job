<?php

namespace App\Livewire\Candidate;

use App\Actions\Account\SetEmailPreference;
use App\Actions\Alert\ManageJobAlert;
use App\Actions\Alert\SaveJobAlert;
use App\Enums\AlertFrequency;
use App\Enums\EmailPreference;
use App\Enums\RemoteType;
use App\Models\City;
use App\Models\ExperienceLevel;
use App\Models\JobAlert;
use App\Models\JobCategory;
use App\Models\JobType;
use App\Services\JobSearchService;
use App\Services\Search\JobFilters;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;

/** The candidate's job alerts. A link from the job search opens the form with that search filled in. */
class JobAlerts extends Component
{
    /** @var array<string, mixed> */
    public array $form = [];

    public bool $open = false;

    #[Locked]
    public ?int $editing = null;

    #[Locked]
    public ?int $deleting = null;

    public bool $attempted = false;

    /** Some filters of the search it came from cannot be part of an alert. */
    #[Locked]
    public bool $dropped = false;

    public ?string $status = null;

    public function mount(): void
    {
        $this->form = $this->blank();

        $filters = JobFilters::fromArray(request()->query());
        if (! $filters->isEmpty() && ! SaveJobAlert::full(auth()->user())) {
            $this->fromSearch($filters);
        }
    }

    private function fromSearch(JobFilters $filters): void
    {
        $id = fn (string $model, ?string $slug) => $slug === null ? '' : (string) $model::query()->where('slug', $slug)->value('id');

        $this->form = [
            'keywords' => (string) $filters->q,
            'job_category_id' => $id(JobCategory::class, $filters->category),
            'city_id' => $id(City::class, $filters->city),
            'job_type_id' => $id(JobType::class, $filters->type),
            'experience_level_id' => $id(ExperienceLevel::class, $filters->level),
            'is_remote' => $filters->mode === RemoteType::REMOTE,
            'salary_min' => (string) $filters->salaryMin,
        ] + $this->blank();
        $this->dropped = count($filters->toQuery()) > count($filters->forAlert()->toQuery());
        $this->open = true;
    }

    /** @return array<string, mixed> */
    private function blank(): array
    {
        return [
            'keywords' => '', 'job_category_id' => '', 'city_id' => '', 'job_type_id' => '',
            'experience_level_id' => '', 'is_remote' => false, 'salary_min' => '', 'frequency' => AlertFrequency::DAILY->value,
        ];
    }

    public function updated(string $property): void
    {
        if (str_starts_with($property, 'form.')) {
            $this->resetErrorBag($property);
            $message = SaveJobAlert::validator($this->form)->errors()->first($property);
            if ($message !== '') {
                $this->addError($property, $message);
            }
        }
    }

    public function add(): void
    {
        $this->showForm(null, $this->blank());
    }

    public function edit(int $id): void
    {
        $alert = auth()->user()->jobAlerts()->findOrFail($id);
        $this->showForm($alert->id, [
            'keywords' => (string) $alert->keywords,
            'job_category_id' => (string) $alert->job_category_id,
            'city_id' => (string) $alert->city_id,
            'job_type_id' => (string) $alert->job_type_id,
            'experience_level_id' => (string) $alert->experience_level_id,
            'is_remote' => (bool) $alert->is_remote,
            'salary_min' => (string) $alert->salary_min,
            'frequency' => $alert->frequency->value,
        ]);
    }

    /** @param  array<string, mixed>  $form */
    private function showForm(?int $editing, array $form): void
    {
        $this->reset('attempted', 'dropped', 'status');
        $this->resetErrorBag();
        $this->editing = $editing;
        $this->form = $form;
        $this->open = true;
        $this->dispatch('alert-form-opened');
    }

    public function cancel(): void
    {
        $this->reset('open', 'editing', 'attempted', 'dropped');
        $this->resetErrorBag();
        $this->dispatch('alert-form-closed');
    }

    public function save(SaveJobAlert $save): void
    {
        $this->attempted = true;

        try {
            $alert = $save->handle(auth()->user(), $this->editing, $this->form);
        } catch (ValidationException $e) {
            $this->setErrorBag($e->validator->errors());

            return;
        }

        $this->status = $this->editing === null
            ? __('Alert saved. We will email you when there are new jobs for ":name".', ['name' => $alert->name])
            : __('Alert updated: ":name".', ['name' => $alert->name]);
        $this->cancel();
    }

    public function setActive(int $id, bool $active, ManageJobAlert $alerts): void
    {
        $alert = $alerts->setActive(auth()->user(), $id, $active);
        $this->status = $active ? __('":name" is on again.', ['name' => $alert->name]) : __('":name" is paused.', ['name' => $alert->name]);
    }

    public function askDelete(int $id): void
    {
        $this->deleting = $id;
        $this->dispatch('open-modal', name: 'alert-delete');
    }

    public function delete(ManageJobAlert $alerts): void
    {
        if ($this->deleting !== null) {
            $alert = $alerts->delete(auth()->user(), $this->deleting);
            $this->status = __('":name" was deleted.', ['name' => $alert->name]);
            $this->deleting = null;
            $this->cancel();
        }
    }

    public function turnOnEmails(SetEmailPreference $emails): void
    {
        $emails->handle(auth()->user(), EmailPreference::JOB_ALERTS, true);
        $this->status = __('Job alert emails are on again.');
    }

    public function render(JobSearchService $search): View
    {
        $user = auth()->user();
        $alerts = $user->jobAlerts()->with(JobAlert::RELATIONS)->latest('id')->get();
        $names = fn (string $model, string $order = 'name') => $this->open ? $model::query()->orderBy($order)->pluck('name', 'id') : collect();

        return view('livewire.candidate.job-alerts', [
            'alerts' => $alerts,
            'counts' => $search->counts($alerts->mapWithKeys(fn (JobAlert $alert) => [$alert->id => $alert->filters()])->all()),
            'full' => $alerts->count() >= SaveJobAlert::max(),
            'emailsOn' => $user->wantsEmail(EmailPreference::JOB_ALERTS),
            'verified' => $user->hasVerifiedEmail(),
            'deletingName' => $alerts->firstWhere('id', $this->deleting)?->name,
            'categories' => $this->open ? JobCategory::query()->whereNull('parent_id')->orderBy('sort_order')->orderBy('name')->pluck('name', 'id') : collect(),
            'cities' => $names(City::class),
            'types' => $names(JobType::class, 'id'),
            'levels' => $names(ExperienceLevel::class, 'id'),
            'frequencies' => AlertFrequency::cases(),
        ])->layout('layouts.app', ['title' => __('Job alerts')]);
    }
}
