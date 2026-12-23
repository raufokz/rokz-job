<?php

namespace App\Livewire\Candidate;

use App\Actions\Resume\DownloadResume;
use App\Actions\Resume\RenderResumePdf;
use App\Actions\Resume\ResumeAllowance;
use App\Actions\Resume\SaveBuiltResume;
use App\Enums\LanguageLevel;
use App\Enums\ResumeTemplate;
use App\Enums\ResumeType;
use App\Models\Language;
use App\Models\Skill;
use App\Services\AtsScoreService;
use App\Support\ResumeContent;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * The CV builder: eight short steps, saved on every change. A new CV is only created
 * once something is saved, so opening the page and leaving keeps nothing.
 */
class ResumeBuilder extends Component
{
    #[Locked]
    public ?int $resumeId = null;

    /** @var array<string, mixed> */
    public array $content = [];

    public string $template = 'classic';

    #[Url(except: 0)]
    public int $step = 0;

    public string $skill = '';

    /** @var array{section: string, index: int}|null */
    #[Locked]
    public ?array $removing = null;

    public bool $attempted = false;

    public bool $saved = false;

    public function mount(?int $resume = null): void
    {
        if ($resume === null) {
            $this->content = ResumeContent::fromProfile(auth()->user());
            // Chosen on the public templates page.
            $this->template = (ResumeTemplate::tryFrom((string) request()->string('template')) ?? ResumeTemplate::CLASSIC)->value;
        } else {
            // Someone else's CV, or an uploaded one, is simply not found.
            $cv = auth()->user()->resumes()->where('type', ResumeType::BUILT)->findOrFail($resume);
            $this->resumeId = $cv->id;
            $this->content = ResumeContent::shape($cv->content);
            $this->template = $cv->template_key->value;
        }

        if (! array_key_exists($this->step, ResumeContent::steps())) {
            $this->step = $this->content['step'];
        }
    }

    public function updated(string $property): void
    {
        if ($property === 'template' || str_starts_with($property, 'content')) {
            $this->attempted = false;
            $this->store();
        }
    }

    /** False when a field on screen has a problem: the error shows and nothing is saved. */
    private function store(?int $step = null): bool
    {
        $this->saved = false;
        $this->content = ResumeContent::shape($this->content);
        $content = ['step' => $step ?? $this->step] + $this->content;

        try {
            $resume = app(SaveBuiltResume::class)->handle(
                auth()->user(), $this->resumeId, $content, ResumeTemplate::tryFrom($this->template) ?? ResumeTemplate::CLASSIC,
            );
        } catch (ValidationException $e) {
            $this->setErrorBag($e->validator->errors());

            return false;
        }

        $this->resetErrorBag();
        $this->saved = true;

        if ($this->resumeId === null) {
            $this->resumeId = $resume->id;
            // A reload now opens this CV instead of starting another.
            $url = route('candidate.resumes.edit', ['resume' => $resume->id, 'step' => $step ?? $this->step]);
            $this->js('window.history.replaceState(window.history.state, "", '.json_encode($url).')');
        }

        return true;
    }

    public function goTo(int $step): void
    {
        if (! array_key_exists($step, ResumeContent::steps())) {
            return;
        }

        $this->attempted = true;
        if (! $this->store($step)) {
            return;
        }

        $this->attempted = false;
        $this->step = $step;
        $this->dispatch('cv-step-changed');
    }

    public function next(): void
    {
        $this->goTo(min($this->step + 1, ResumeContent::REVIEW));
    }

    public function addEntry(string $section): void
    {
        $this->content = ResumeContent::shape($this->content);
        abort_unless(array_key_exists($section, ResumeContent::SECTIONS), 404);

        if (count($this->content[$section]) < ResumeContent::MAX_ENTRIES) {
            $this->content[$section][] = ResumeContent::blank($section);
        }
    }

    public function moveEntry(string $section, int $index, int $direction): void
    {
        $target = $index + ($direction < 0 ? -1 : 1);
        if ($this->entry($section, $index) === null || $this->entry($section, $target) === null) {
            return;
        }

        [$this->content[$section][$index], $this->content[$section][$target]] = [$this->content[$section][$target], $this->content[$section][$index]];
        $this->store();
    }

    /** An empty entry goes at once; one with text in it is confirmed first. */
    public function askRemove(string $section, int $index): void
    {
        $entry = $this->entry($section, $index);
        if ($entry === null) {
            return;
        }

        $this->removing = ['section' => $section, 'index' => $index];
        ResumeContent::isBlank($entry) ? $this->removeEntry() : $this->dispatch('open-modal', name: 'cv-entry-remove');
    }

    public function removeEntry(): void
    {
        if ($this->removing === null || $this->entry($this->removing['section'], $this->removing['index']) === null) {
            return;
        }

        unset($this->content[$this->removing['section']][$this->removing['index']]);
        $this->removing = null;
        $this->store();
    }

    /** @return array<string, string>|null */
    private function entry(string $section, int $index): ?array
    {
        return array_key_exists($section, ResumeContent::SECTIONS)
            ? ResumeContent::shape($this->content)[$section][$index] ?? null
            : null;
    }

    /** One skill, or several pasted with commas between them. */
    public function addSkill(?string $name = null): void
    {
        $new = array_filter(array_map(trim(...), explode(',', $name ?? $this->skill)));
        if ($new === []) {
            return;
        }

        $before = $this->content['skills'] ?? [];
        $this->content['skills'] = [...$before, ...$new];

        if ($this->store()) {
            $this->skill = '';

            return;
        }

        // Nothing on screen edits a skill in place, so a refused one goes back to the box.
        $message = $this->getErrorBag()->first();
        $this->content['skills'] = $before;
        $this->resetErrorBag();
        $this->addError('skill', $message);
    }

    public function removeSkill(int $index): void
    {
        unset($this->content['skills'][$index]);
        $this->store();
    }

    public function download(DownloadResume $download): void
    {
        $this->attempted = true;
        if ($this->store() && ResumeContent::missing($this->content) === []) {
            $this->redirect($download->link(auth()->user()->resumes()->findOrFail($this->resumeId), auth()->user()));
        }
    }

    /** @return Collection<int, string> */
    private function suggestions(): Collection
    {
        $term = trim($this->skill);

        return Skill::query()->where('is_approved', true)
            ->whereNotIn('name', $this->content['skills'])
            ->when($term !== '', fn ($q) => $q->where('name', 'like', addcslashes($term, '%_\\').'%'))
            ->orderByDesc('usage_count')->orderBy('name')->limit(8)->pluck('name');
    }

    public function render(AtsScoreService $ats): View
    {
        $this->content = ResumeContent::shape($this->content);
        $report = $this->step === ResumeContent::REVIEW ? $ats->report($this->content) : null;
        $template = ResumeTemplate::tryFrom($this->template) ?? ResumeTemplate::CLASSIC;

        return view('livewire.candidate.resume-builder', [
            'steps' => ResumeContent::steps(),
            'full' => $this->resumeId === null && ResumeAllowance::full(auth()->user()),
            'suggestions' => $this->step === ResumeContent::SKILLS ? $this->suggestions() : collect(),
            'languageNames' => $this->step === ResumeContent::EXTRAS ? Language::query()->orderBy('name')->pluck('name') : collect(),
            'levels' => LanguageLevel::options(),
            'templates' => ResumeTemplate::cases(),
            'preview' => $this->step >= ResumeContent::TEMPLATE ? RenderResumePdf::html($this->content, $template, screen: true) : null,
            'report' => $report,
            'score' => $report === null ? null : $ats->total($report),
            'missing' => $this->step === ResumeContent::REVIEW ? ResumeContent::missing($this->content) : [],
        ])->layout('layouts.app', ['title' => __('CV builder')]);
    }
}
