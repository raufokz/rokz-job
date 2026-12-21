<?php

use App\Actions\Candidate\CandidateSkills;
use App\Actions\Candidate\ProfileEntries;
use App\Enums\LanguageLevel;
use App\Livewire\Candidate\ProfileEditor;
use App\Livewire\Candidate\ProfileSections;
use App\Models\CandidateExperience;
use App\Models\Language;
use App\Models\Skill;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

function experience(array $overrides = []): array
{
    return array_merge(['title' => 'Accounts Officer', 'company' => 'Acme Traders', 'start_month' => '2021-03', 'end_month' => '', 'description' => ''], $overrides);
}

beforeEach(function () {
    $this->candidate = User::factory()->candidate()->create();
    $this->candidate->candidateProfile()->create(['is_open_to_work' => true]);
    $this->entries = app(ProfileEntries::class);
});

it('saves an experience with month dates and an open end', function () {
    $entry = $this->entries->save($this->candidate, 'experience', null, experience(['city' => '  Lahore ']));

    expect($entry->user_id)->toBe($this->candidate->id)
        ->and($entry->start_date->format('Y-m-d'))->toBe('2021-03-01')
        ->and($entry->end_date)->toBeNull()
        ->and($entry->city)->toBe('Lahore')
        ->and($entry->sort_order)->toBe(1);
});

it('rejects impossible dates and years', function (string $section, array $data, string $field) {
    try {
        $this->entries->save($this->candidate, $section, null, $data);
        $this->fail('Expected a validation error.');
    } catch (ValidationException $e) {
        expect($e->errors())->toHaveKey($field);
    }
})->with([
    'end before start' => ['experience', experience(['start_month' => '2022-05', 'end_month' => '2021-01']), 'end_month'],
    'start in the future' => ['experience', experience(['start_month' => now()->addMonths(2)->format('Y-m')]), 'start_month'],
    'education ends before it starts' => ['education', ['degree' => 'BS', 'institute' => 'PU', 'start_year' => 2020, 'end_year' => 2018], 'end_year'],
    'project link without scheme' => ['project', ['name' => 'Inventory app', 'url' => 'example.com'], 'url'],
]);

it('allows an education with only an end year', function () {
    $entry = $this->entries->save($this->candidate, 'education', null, ['degree' => 'Intermediate (FSc)', 'institute' => 'Govt College', 'end_year' => 2019]);

    expect($entry->start_year)->toBeNull()->and($entry->end_year)->toBe(2019);
});

it('never lets one candidate reach another candidate\'s entries', function () {
    $other = User::factory()->candidate()->create();
    $theirs = $this->entries->save($other, 'experience', null, experience());

    expect(fn () => $this->entries->save($this->candidate, 'experience', $theirs->id, experience(['title' => 'Hacked'])))->toThrow(ModelNotFoundException::class)
        ->and(fn () => $this->entries->delete($this->candidate, 'experience', $theirs->id))->toThrow(ModelNotFoundException::class)
        ->and(fn () => $this->entries->move($this->candidate, 'experience', $theirs->id, -1))->toThrow(ModelNotFoundException::class)
        ->and($theirs->fresh()->title)->toBe('Accounts Officer');

    expect(fn () => Livewire::actingAs($this->candidate)->test(ProfileSections::class)->call('edit', 'experience', $theirs->id))
        ->toThrow(ModelNotFoundException::class);
});

it('refuses employers', function () {
    expect(fn () => $this->entries->save(User::factory()->employer()->create(), 'experience', null, experience()))
        ->toThrow(AuthorizationException::class);
});

it('caps each section', function () {
    foreach (range(1, ProfileEntries::MAX) as $i) {
        $this->entries->save($this->candidate, 'project', null, ['name' => "Project {$i}"]);
    }

    expect(fn () => $this->entries->save($this->candidate, 'project', null, ['name' => 'One too many']))->toThrow(ValidationException::class);
});

it('reorders entries and keeps a clean sequence', function () {
    $a = $this->entries->save($this->candidate, 'experience', null, experience(['title' => 'First']));
    $b = $this->entries->save($this->candidate, 'experience', null, experience(['title' => 'Second']));
    $c = $this->entries->save($this->candidate, 'experience', null, experience(['title' => 'Third']));

    $this->entries->move($this->candidate, 'experience', $c->id, -1);
    $this->entries->move($this->candidate, 'experience', $a->id, -1); // already first: no change

    expect($this->candidate->experiences()->pluck('title')->all())->toBe(['First', 'Third', 'Second'])
        ->and($this->candidate->experiences()->pluck('sort_order')->all())->toBe([1, 2, 3]);
});

it('keeps each language once per candidate', function () {
    $urdu = Language::create(['name' => 'Urdu', 'code' => 'ur']);
    $this->entries->save($this->candidate, 'language', null, ['language_id' => $urdu->id, 'level' => 'native']);

    expect(fn () => $this->entries->save($this->candidate, 'language', null, ['language_id' => $urdu->id, 'level' => 'basic']))->toThrow(ValidationException::class)
        ->and($this->candidate->candidateLanguages()->sole()->level)->toBe(LanguageLevel::NATIVE);
});

it('adds approved skills only, once each, up to the limit', function () {
    $skills = app(CandidateSkills::class);
    $laravel = Skill::create(['name' => 'Laravel', 'slug' => 'laravel', 'is_approved' => true]);
    $hidden = Skill::create(['name' => 'Unreviewed', 'slug' => 'unreviewed', 'is_approved' => false]);

    $skills->add($this->candidate, $laravel->id);
    $skills->add($this->candidate, $laravel->id);
    expect($this->candidate->skills()->count())->toBe(1)
        ->and(fn () => $skills->add($this->candidate, $hidden->id))->toThrow(ValidationException::class)
        ->and($skills->suggest($this->candidate, 'lar')->pluck('name'))->not->toContain('Laravel');

    foreach (range(2, CandidateSkills::MAX) as $i) {
        $skills->add($this->candidate, Skill::create(['name' => "Skill {$i}", 'slug' => "skill-{$i}", 'is_approved' => true])->id);
    }
    $extra = Skill::create(['name' => 'Extra', 'slug' => 'extra', 'is_approved' => true]);

    expect(fn () => $skills->add($this->candidate, $extra->id))->toThrow(ValidationException::class);
});

it('adds, edits and removes an entry through the sheet', function () {
    $sections = Livewire::actingAs($this->candidate)->test(ProfileSections::class)
        ->call('add', 'experience')
        ->set('form.title', 'Accounts Officer')
        ->set('form.company', 'Acme Traders')
        ->set('form.start_month', '2021-03')
        ->call('save')
        ->assertHasNoErrors()
        ->assertSet('section', null)
        ->assertSee('Accounts Officer at Acme Traders');

    $entry = CandidateExperience::query()->sole();

    $sections->call('edit', 'experience', $entry->id)
        ->assertSet('form.start_month', '2021-03')
        ->set('form.end_month', '2020-01')
        ->call('save')
        ->assertHasErrors(['form.end_month'])
        ->set('form.end_month', '2023-06')
        ->call('save')
        ->assertHasNoErrors();
    expect($entry->fresh()->end_date->format('Y-m'))->toBe('2023-06');

    $sections->call('askDelete', 'experience', $entry->id)
        ->assertSee(__('Remove ":entry" from your profile? This cannot be undone.', ['entry' => 'Accounts Officer at Acme Traders']))
        ->call('delete');
    expect(CandidateExperience::query()->count())->toBe(0);
});

it('validates a sheet field on blur', function () {
    Livewire::actingAs($this->candidate)->test(ProfileSections::class)
        ->call('add', 'project')
        ->set('form.url', 'not a link')
        ->assertHasErrors(['form.url'])
        ->set('form.url', 'https://example.com')
        ->assertHasNoErrors(['form.url']);
});

it('shows the sections step in the editor, and counts it towards completion', function () {
    $this->actingAs($this->candidate)->get('/candidate/profile?step=3')
        ->assertOk()
        ->assertSee(__('Experience'))
        ->assertSee(__('Skills'))
        ->assertSeeLivewire(ProfileSections::class);

    Livewire::actingAs($this->candidate)->withQueryParams(['step' => 3])->test(ProfileEditor::class)
        ->call('save')
        ->assertSet('step', 4);

    $before = $this->candidate->candidateProfile->fresh()->profile_completion;
    $this->entries->save($this->candidate, 'education', null, ['degree' => 'BCom', 'institute' => 'Hailey College']);
    expect($this->candidate->candidateProfile->fresh()->profile_completion)->toBeGreaterThan($before);
});

it('loads the sections step in a fixed number of queries', function () {
    $count = function (): int {
        DB::flushQueryLog();
        DB::enableQueryLog();
        Livewire::actingAs($this->candidate)->test(ProfileSections::class);

        return count(DB::getQueryLog());
    };

    // One of each first, so every eager load runs in the baseline too.
    $urdu = Language::create(['name' => 'Urdu', 'code' => 'ur']);
    $english = Language::create(['name' => 'English', 'code' => 'en']);
    $this->entries->save($this->candidate, 'experience', null, experience());
    $this->entries->save($this->candidate, 'language', null, ['language_id' => $urdu->id, 'level' => 'native']);
    $few = $count();

    $this->entries->save($this->candidate, 'language', null, ['language_id' => $english->id, 'level' => 'fluent']);
    foreach (range(1, 5) as $i) {
        $this->entries->save($this->candidate, 'experience', null, experience(['title' => "Role {$i}"]));
    }

    expect($count())->toBe($few);
});
