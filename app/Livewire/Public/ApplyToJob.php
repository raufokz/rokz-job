<?php

namespace App\Livewire\Public;

use App\Actions\Application\SubmitApplication;
use App\Livewire\Concerns\UploadsResume;
use App\Models\Application;
use App\Models\Job;
use App\Models\Resume;
use App\Models\Scopes\CompanyScope;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

/** The Apply button and sheet on a job page. */
class ApplyToJob extends Component
{
    use UploadsResume;

    #[Locked]
    public int $jobId;

    /** Set when a guest comes back from signing in: the sheet opens by itself. */
    #[Locked]
    public bool $openSheet = false;

    #[Locked]
    public bool $sent = false;

    public bool $attempted = false;

    public ?int $resume_id = null;

    public string $cover_letter_text = '';

    public string $expected_salary = '';

    public function mount(Job $job): void
    {
        $this->jobId = $job->id;
        $user = auth()->user();

        if ($user?->isCandidate()) {
            $this->openSheet = request()->boolean('apply');
            $this->resume_id = $this->sendable($user)->first()?->id;

            $profile = $user->candidateProfile;
            // Only when it means the same money as the job's.
            if ($profile?->expected_salary !== null && $profile->salary_currency === $job->salary_currency) {
                $this->expected_salary = (string) (int) $profile->expected_salary;
            }
        }
    }

    /**
     * Finished CVs, the default first.
     *
     * @return Collection<int, Resume>
     */
    private function sendable(User $candidate): Collection
    {
        return $candidate->resumes()->orderByDesc('is_default')->latest()->get()
            ->filter(fn (Resume $resume) => $resume->isReady())->values();
    }

    protected function resumeUploaded(Resume $resume): void
    {
        $this->resume_id = $resume->id;
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['cover_letter_text', 'expected_salary'], true)) {
            $this->validateOnly($property, SubmitApplication::rules(auth()->user()), SubmitApplication::messages());
        }
    }

    public function submit(SubmitApplication $submit): void
    {
        abort_if(auth()->user() === null, 403);
        $this->attempted = true;

        $submit->handle(auth()->user(), $this->jobId, [
            'resume_id' => $this->resume_id,
            'cover_letter_text' => $this->cover_letter_text,
            'expected_salary' => $this->expected_salary === '' ? null : $this->expected_salary,
        ]);

        $this->resetErrorBag();
        $this->sent = true;
    }

    public function render(SubmitApplication $submit): View
    {
        $user = auth()->user();
        $candidate = $user?->isCandidate() ? $user : null;
        $job = Job::query()->withoutGlobalScope(CompanyScope::class)->with('company')->findOrFail($this->jobId);

        $application = $candidate === null ? null : Application::query()
            ->where('user_id', $candidate->id)->where('job_id', $job->id)->first();

        return view('livewire.public.apply-to-job', [
            'job' => $job,
            'candidate' => $candidate,
            'application' => $application,
            'verified' => $candidate?->hasVerifiedEmail() ?? false,
            'problem' => $candidate !== null && $application === null ? $submit->problem($candidate, $job) : null,
            'resumes' => $candidate === null ? collect() : $this->sendable($candidate),
        ]);
    }
}
