<?php

use App\Actions\Candidate\BlockCompany;
use App\Actions\Candidate\ProfileCompletion;
use App\Actions\Candidate\UpdateCandidateProfile;
use App\Enums\CompanyStatus;
use App\Enums\ProfileVisibility;
use App\Livewire\Candidate\ProfileEditor;
use App\Models\City;
use App\Models\Company;
use App\Models\JobCategory;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

beforeEach(function () {
    $this->candidate = User::factory()->candidate()->create(['name' => 'Ayesha Khan', 'phone' => null]);
    $this->candidate->candidateProfile()->create(['is_open_to_work' => true]);
});

it('saves one step at a time and leaves the other steps alone', function () {
    $lahore = City::factory()->create();
    $update = app(UpdateCandidateProfile::class);

    $update->handle($this->candidate, UpdateCandidateProfile::BASICS, [
        'name' => 'Ayesha K.', 'phone' => '+92 300 1234567', 'city_id' => $lahore->id, 'headline' => 'Laravel developer',
    ]);
    $update->handle($this->candidate, UpdateCandidateProfile::PRIVACY, ['visibility' => 'private']);

    $profile = $this->candidate->fresh()->candidateProfile;
    expect($this->candidate->fresh()->name)->toBe('Ayesha K.')
        ->and($profile->headline)->toBe('Laravel developer')
        ->and($profile->country_id)->toBe($lahore->country_id)
        ->and($profile->visibility)->toBe(ProfileVisibility::PRIVATE)
        ->and($profile->is_open_to_work)->toBeTrue()
        ->and($profile->profile_completion)->toBe(25); // 3 of 12 checks
});

it('rejects bad input with field errors', function (int $step, array $data, string $field) {
    try {
        app(UpdateCandidateProfile::class)->handle($this->candidate, $step, $data);
        $this->fail('Expected a validation error.');
    } catch (ValidationException $e) {
        expect($e->errors())->toHaveKey($field);
    }
})->with([
    'phone with letters' => [UpdateCandidateProfile::BASICS, ['name' => 'Ayesha', 'phone' => 'call me'], 'phone'],
    'LinkedIn over http' => [UpdateCandidateProfile::WORK, ['linkedin' => 'http://linkedin.com/in/x'], 'linkedin'],
    'unknown visibility' => [UpdateCandidateProfile::PRIVACY, ['visibility' => 'everyone'], 'visibility'],
]);

it('only lets candidates update a profile or block companies', function () {
    $employer = User::factory()->employer()->create();

    expect(fn () => app(UpdateCandidateProfile::class)->handle($employer, UpdateCandidateProfile::PRIVACY, ['visibility' => 'private']))
        ->toThrow(AuthorizationException::class)
        ->and(fn () => app(BlockCompany::class)->block($employer, Company::factory()->create()))
        ->toThrow(AuthorizationException::class);
});

it('points each missing item at the step that fixes it', function () {
    $missing = ProfileCompletion::for($this->candidate, $this->candidate->candidateProfile)->missing();

    expect(collect($missing)->pluck('step', 'key')->all())->toMatchArray([
        'phone' => UpdateCandidateProfile::BASICS,
        'summary' => UpdateCandidateProfile::WORK,
        'salary' => UpdateCandidateProfile::PREFERENCES,
        'cv' => null,
    ]);
});

it('prefills the editor, saves a step and moves on', function () {
    $category = JobCategory::factory()->create();

    Livewire::actingAs($this->candidate)->test(ProfileEditor::class)
        ->assertSet('name', 'Ayesha Khan')
        ->assertSet('step', 1)
        ->set('headline', 'Accountant with 4 years in audit')
        ->call('save')
        ->assertHasNoErrors()
        ->assertSet('step', 2)
        ->assertSet('saved', true)
        ->set('job_category_id', $category->id)
        ->set('linkedin', 'not a link')
        ->call('save')
        ->assertHasErrors(['linkedin'])
        ->assertSet('step', 2);

    expect($this->candidate->fresh()->candidateProfile->headline)->toBe('Accountant with 4 years in audit')
        ->and($this->candidate->fresh()->candidateProfile->job_category_id)->toBeNull();
});

it('opens the step named in the URL, within range', function () {
    $this->actingAs($this->candidate)->get('/candidate/profile?step=4')
        ->assertOk()
        ->assertSee(__('When can you start?'))
        ->assertSee('noindex', false);

    Livewire::actingAs($this->candidate)->withQueryParams(['step' => 99])->test(ProfileEditor::class)->assertSet('step', 5);
});

it('finds approved companies to block, blocks and unblocks them', function () {
    $acme = Company::factory()->create(['name' => 'Acme Traders']);
    Company::factory()->create(['name' => 'Acme Pending', 'status' => CompanyStatus::PENDING]);

    $editor = Livewire::actingAs($this->candidate)->withQueryParams(['step' => 5])->test(ProfileEditor::class)
        ->set('blockSearch', 'acme')
        ->assertSee('Acme Traders')
        ->assertDontSee('Acme Pending')
        ->call('block', $acme->id)
        ->assertSet('blockSearch', '')
        ->assertSee(__('Unblock :company', ['company' => 'Acme Traders']));

    expect(app(BlockCompany::class)->ids($this->candidate)->all())->toBe([$acme->id])
        ->and(DB::table('candidate_blocked_companies')->count())->toBe(1);

    $editor->set('blockSearch', 'acme')->assertDontSee(__('Block :company', ['company' => 'Acme Traders']));

    $editor->call('unblock', $acme->id);
    expect(app(BlockCompany::class)->ids($this->candidate))->toBeEmpty();
});

it('refuses to block a company that is not approved, or past the limit', function () {
    $pending = Company::factory()->create(['status' => CompanyStatus::PENDING]);

    Livewire::actingAs($this->candidate)->withQueryParams(['step' => 5])->test(ProfileEditor::class)
        ->call('block', $pending->id)
        ->assertHasErrors(['blockSearch']);

    foreach (Company::factory()->count(BlockCompany::MAX)->create() as $company) {
        app(BlockCompany::class)->block($this->candidate, $company);
    }

    expect(fn () => app(BlockCompany::class)->block($this->candidate, Company::factory()->create()))
        ->toThrow(ValidationException::class);
});

it('shows completion on the dashboard with a link to the next missing step', function () {
    $this->actingAs($this->candidate)->get('/candidate/dashboard')
        ->assertOk()
        ->assertSee(__('Your profile is :percent% complete', ['percent' => 0]))
        ->assertSee(__('Next: :step', ['step' => __('Add a phone number')]))
        ->assertSee(e(route('candidate.profile', ['step' => 1])), false);
});

it('shows the meter to a candidate who has no profile row yet', function () {
    $bare = User::factory()->candidate()->create();

    $this->actingAs($bare)->get('/candidate/dashboard')
        ->assertOk()
        ->assertSee(__('Your profile is :percent% complete', ['percent' => 0]));
});
