<?php

namespace App\Livewire\Candidate;

use App\Actions\Candidate\CandidateSkills;
use App\Actions\Candidate\ProfileEntries;
use App\Enums\LanguageLevel;
use App\Models\Language;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * The "Experience & skills" step of the profile editor. Entries are edited in a sheet;
 * every change goes through ProfileEntries or CandidateSkills.
 */
class ProfileSections extends Component
{
    /** The section open in the sheet, and the entry being edited (null: a new one). */
    #[Locked]
    public ?string $section = null;

    #[Locked]
    public ?int $editingId = null;

    /** @var array<string, mixed> */
    public array $form = [];

    public bool $attempted = false;

    /** @var array{section: string, id: int, label: string}|null */
    #[Locked]
    public ?array $deleting = null;

    public string $skillSearch = '';

    public ?string $status = null;

    public function add(string $section): void
    {
        $this->open($section, null);
    }

    public function edit(string $section, int $id, ProfileEntries $entries): void
    {
        $this->open($section, $entries->find($this->user(), $section, $id));
    }

    /** Inline validation on blur: check the whole form, show only this field's message. */
    public function updated(string $property): void
    {
        if (! str_starts_with($property, 'form.') || $this->section === null) {
            return;
        }

        $field = substr($property, 5);
        $validator = Validator::make($this->form, ProfileEntries::rules($this->section, $this->user(), $this->editingId), ProfileEntries::messages());
        $validator->passes();

        $this->resetErrorBag($property);
        if ($validator->errors()->has($field)) {
            $this->addError($property, $validator->errors()->first($field));
        }
    }

    public function save(ProfileEntries $entries): void
    {
        $this->attempted = true;
        $this->resetErrorBag();

        try {
            $entries->save($this->user(), (string) $this->section, $this->editingId, $this->form);
        } catch (ValidationException $e) {
            foreach ($e->errors() as $field => $messages) {
                $this->addError($field === 'entry' ? 'form' : 'form.'.$field, $messages[0]);
            }

            return;
        }

        $this->status = $this->editingId ? __('Changes saved.') : __('Added to your profile.');
        $this->close();
    }

    public function askDelete(string $section, int $id, ProfileEntries $entries): void
    {
        $entry = $entries->find($this->user(), $section, $id);
        $this->deleting = ['section' => $section, 'id' => $id, 'label' => $this->label($section, $entry)];
    }

    public function delete(ProfileEntries $entries): void
    {
        if ($this->deleting === null) {
            return;
        }

        $entries->delete($this->user(), $this->deleting['section'], $this->deleting['id']);
        $this->status = __('":entry" was removed from your profile.', ['entry' => $this->deleting['label']]);
        $this->deleting = null;
    }

    public function move(string $section, int $id, int $direction, ProfileEntries $entries): void
    {
        $entries->move($this->user(), $section, $id, $direction);
    }

    public function addSkill(int $skillId, CandidateSkills $skills): void
    {
        $skills->add($this->user(), $skillId);
        $this->skillSearch = '';
    }

    public function removeSkill(int $skillId, CandidateSkills $skills): void
    {
        $skills->remove($this->user(), $skillId);
    }

    private function open(string $section, ?object $entry): void
    {
        if (! in_array($section, ProfileEntries::SECTIONS, true)) {
            return;
        }

        $this->section = $section;
        $this->editingId = $entry?->getKey();
        $this->form = ProfileEntries::toForm($section, $entry);
        $this->attempted = false;
        $this->status = null;
        $this->resetErrorBag();
    }

    private function close(): void
    {
        $this->section = null;
        $this->editingId = null;
        $this->form = [];
        $this->attempted = false;
        $this->js("window.dispatchEvent(new CustomEvent('close-sheet', { detail: 'profile-entry' }))");
    }

    /** A short name for an entry, used in confirmations and messages. */
    private function label(string $section, object $entry): string
    {
        return match ($section) {
            'experience' => __(':title at :company', ['title' => $entry->title, 'company' => $entry->company]),
            'education' => __(':degree, :institute', ['degree' => $entry->degree, 'institute' => $entry->institute]),
            'language' => (string) $entry->language?->name,
            default => (string) $entry->name,
        };
    }

    private function user(): User
    {
        /** @var User $user */
        $user = auth()->user();

        return $user;
    }

    public function render(CandidateSkills $skills): View
    {
        $user = $this->user()->load(['experiences', 'educations', 'projects', 'certifications', 'candidateLanguages.language', 'skills']);

        return view('livewire.candidate.profile-sections', [
            'user' => $user,
            'max' => ProfileEntries::MAX,
            'maxSkills' => CandidateSkills::MAX,
            'suggestions' => $user->skills->count() < CandidateSkills::MAX ? $skills->suggest($user, $this->skillSearch) : collect(),
            'languages' => $this->section === 'language' ? Language::query()->orderBy('name')->pluck('name', 'id') : collect(),
            'levels' => LanguageLevel::options(),
            'titles' => [
                'experience' => $this->editingId ? __('Edit experience') : __('Add experience'),
                'education' => $this->editingId ? __('Edit education') : __('Add education'),
                'project' => $this->editingId ? __('Edit project') : __('Add a project'),
                'certification' => $this->editingId ? __('Edit certification') : __('Add a certification'),
                'language' => $this->editingId ? __('Edit language') : __('Add a language'),
            ],
        ]);
    }
}
