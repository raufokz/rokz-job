<?php

use App\Actions\Application\SubmitApplication;
use App\Actions\Resume\DownloadResume;
use App\Actions\Resume\RenderResumePdf;
use App\Actions\Resume\SaveBuiltResume;
use App\Enums\ResumeTemplate;
use App\Enums\ResumeType;
use App\Livewire\Candidate\ResumeBuilder;
use App\Livewire\Candidate\Resumes;
use App\Livewire\Employer\ApplicantDetail;
use App\Livewire\Public\ApplyToJob;
use App\Models\Application;
use App\Models\CandidateProfile;
use App\Models\Company;
use App\Models\Job;
use App\Models\Resume;
use App\Models\Skill;
use App\Models\User;
use App\Support\ResumeContent;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\HttpException;

beforeEach(function () {
    Notification::fake();
    $this->disk = Storage::fake(config('rokz.cvs.disk'));
    $this->sana = User::factory()->candidate()->create(['name' => 'Sana Khan', 'email' => 'sana@example.com']);
    $this->cv = fn (array $content = [], ?User $user = null) => Resume::factory()->built($content)->create(['user_id' => ($user ?? $this->sana)->id]);
    $this->edit = fn (Resume $cv) => Livewire::actingAs($this->sana)->test(ResumeBuilder::class, ['resume' => $cv->id]);
});

it('starts from the profile and keeps nothing until something is saved', function () {
    (CandidateProfile::query()->firstWhere('user_id', $this->sana->id) ?? new CandidateProfile)
        ->forceFill(['user_id' => $this->sana->id, 'headline' => 'Accounts Officer', 'summary' => 'میں اکاؤنٹس'])->save();

    $page = Livewire::actingAs($this->sana)->test(ResumeBuilder::class)
        ->assertSet('content.personal.name', 'Sana Khan')
        ->assertSet('content.personal.headline', 'Accounts Officer')
        ->assertSet('content.summary', ''); // Urdu cannot be printed, so it does not block the start.
    expect(Resume::query()->count())->toBe(0);

    $page->set('content.personal.phone', '+92 300 1234567')->assertHasNoErrors()->assertSee('Saved')
        ->set('content.personal.city', 'Lahore');

    $cv = $this->sana->resumes()->sole();
    expect($cv->type)->toBe(ResumeType::BUILT)
        ->and($cv->title)->toBe('Accounts Officer')
        ->and($cv->is_default)->toBeTrue()
        ->and($cv->content['personal']['city'])->toBe('Lahore')
        ->and($this->sana->fresh()->phone)->not->toBe('+92 300 1234567');
});

it('shows a bad value, saves nothing and stays on the step until it is fixed', function () {
    $cv = ($this->cv)();

    ($this->edit)($cv)
        ->set('content.personal.email', 'nope')->assertHasErrors('content.personal.email')->assertSee('Not saved yet')
        ->call('next')->assertSet('step', ResumeContent::PERSONAL)
        ->set('content.personal.email', 'new@example.com')->assertHasNoErrors()
        ->call('next')->assertSet('step', ResumeContent::SUMMARY);

    expect($cv->fresh()->content['personal']['email'])->toBe('new@example.com');
    // Coming back opens where they left.
    ($this->edit)($cv)->assertSet('step', ResumeContent::SUMMARY);
});

it('adds, orders and removes entries, and checks their dates', function () {
    $cv = ($this->cv)();

    ($this->edit)($cv)->call('goTo', ResumeContent::EXPERIENCE)
        ->call('addEntry', 'experience')
        ->set('content.experience.0.title', 'Clerk')
        ->set('content.experience.0.start_month', '2020-05')
        ->set('content.experience.0.end_month', '2019-01')->assertHasErrors('content.experience.0.end_month')
        ->set('content.experience.0.end_month', '')->assertHasNoErrors()
        ->call('addEntry', 'experience')
        ->set('content.experience.1.title', 'Manager')
        ->call('moveEntry', 'experience', 1, -1)
        ->assertSet('content.experience.0.title', 'Manager')
        ->call('askRemove', 'experience', 0)->assertSet('removing.index', 0)->assertCount('content.experience', 2)
        ->call('removeEntry')->assertCount('content.experience', 1)
        ->assertSet('content.experience.0.title', 'Clerk')
        ->call('addEntry', 'experience')->call('askRemove', 'experience', 1)->assertCount('content.experience', 1);

    expect($cv->fresh()->content['experience'])->toHaveCount(1);
});

it('adds skills once each, several at a time, up to the limit', function () {
    Skill::query()->firstOrCreate(['slug' => 'payroll'], ['name' => 'Payroll'])->forceFill(['is_approved' => true, 'usage_count' => 9999])->save();
    $cv = ($this->cv)(['skills' => []]);

    ($this->edit)($cv)->call('goTo', ResumeContent::SKILLS)
        ->assertSee('Payroll')
        ->set('skill', 'Excel, excel , Tally')->call('addSkill')
        ->assertSet('content.skills', ['Excel', 'Tally'])->assertSet('skill', '')
        ->call('addSkill', 'Payroll')->assertSet('content.skills', ['Excel', 'Tally', 'Payroll'])
        ->set('skill', 'اکاؤنٹس')->call('addSkill')->assertHasErrors('skill')->assertCount('content.skills', 3)
        ->call('removeSkill', 0)->assertSet('content.skills', ['Tally', 'Payroll'])
        ->set('skill', implode(',', range(1, 30)))->call('addSkill')->assertHasErrors('skill')->assertCount('content.skills', 2);
});

it('never opens, saves or downloads another candidate CV', function () {
    $other = ($this->cv)([], User::factory()->candidate()->create());

    $this->actingAs($this->sana)->get(route('candidate.resumes.edit', $other->id))->assertNotFound();
    expect(fn () => app(SaveBuiltResume::class)->handle($this->sana, $other->id, $other->content, ResumeTemplate::MODERN))->toThrow(ModelNotFoundException::class);
    $this->get(URL::temporarySignedRoute('cv.download', now()->addMinute(), ['resume' => $other->id]))->assertForbidden();

    // An uploaded CV has nothing to edit.
    $uploaded = Resume::factory()->create(['user_id' => $this->sana->id, 'file_path' => '1/a.pdf']);
    $this->get(route('candidate.resumes.edit', $uploaded->id))->assertNotFound();
});

it('counts built and uploaded CVs in one limit', function () {
    config(['rokz.cvs.max_per_candidate' => 1]);
    ($this->cv)();

    Livewire::actingAs($this->sana)->test(ResumeBuilder::class)->assertSee('No room for another CV');
    expect(fn () => app(SaveBuiltResume::class)->handle($this->sana, null, [], ResumeTemplate::CLASSIC))->toThrow(ValidationException::class);
});

it('drops anything that is not part of a CV', function () {
    $cv = app(SaveBuiltResume::class)->handle($this->sana, null, ['personal' => ['name' => ['x'], 'evil' => 1], 'experience' => 'no', 'skills' => [['a']], 'other' => 1], ResumeTemplate::CLASSIC);

    expect($cv->content)->toBe(ResumeContent::shape([]));
});

it('says what is missing and only then offers the PDF', function () {
    $cv = ($this->cv)(['personal' => ['name' => 'Sana'], 'skills' => [], 'experience' => [['title' => 'Clerk']]]);

    ($this->edit)($cv)->call('goTo', ResumeContent::REVIEW)
        ->assertSee('Add an email address or phone number.')->assertSee('Every job needs a title')
        ->call('download')->assertNoRedirect();
    expect(fn () => app(RenderResumePdf::class)->handle($cv))->toThrow(ValidationException::class);
    Livewire::actingAs($this->sana)->test(Resumes::class)->assertSee('Not finished')->assertSee('Finish it')->assertDontSee('Download CV');
});

it('prints every section as escaped text in each template', function (ResumeTemplate $template) {
    $html = RenderResumePdf::html(ResumeContent::shape([
        'personal' => ['name' => '<script>x</script>Sana', 'linkedin' => 'https://linkedin.com/in/sana'],
        'summary' => 'Careful accountant.',
        'experience' => [
            ['title' => 'Officer', 'company' => 'Acme', 'start_month' => '2021-03', 'description' => "- Cut closing to 6 days\n• Trained 4 people"],
            [],
        ],
        'education' => [['degree' => 'BCom', 'institute' => 'Punjab University', 'start_year' => '2015', 'end_year' => '2019']],
        'skills' => ['Excel', 'Tally'],
        'projects' => [['name' => 'Ledger app']],
        'certifications' => [['name' => 'CA Inter', 'issued_month' => '2020-01']],
        'languages' => [['name' => 'Urdu', 'level' => 'native']],
    ]), $template);

    expect($html)->not->toContain('<script>')->not->toContain('<img')->not->toContain('<table')
        ->toContain('Officer, Acme')->toContain('Mar 2021 – Present')->toContain('• Cut closing to 6 days</p>')->toContain('• Trained 4 people</p>')
        ->toContain('BCom')->toContain('2015 – 2019')->toContain('Excel, Tally')->toContain('Ledger app')->toContain('CA Inter | Jan 2020')->toContain('Urdu (Native)');
})->with(ResumeTemplate::cases());

it('makes the PDF once and again only after a change', function () {
    $cv = ($this->cv)();
    $render = app(RenderResumePdf::class);

    $first = $render->handle($cv);
    expect($this->disk->get($first))->toStartWith('%PDF')
        ->and($render->handle($cv->fresh()))->toBe($first);

    // Moving between steps is not a change.
    app(SaveBuiltResume::class)->handle($this->sana, $cv->id, ['step' => 5] + $cv->content, ResumeTemplate::CLASSIC);
    expect($cv->fresh()->rendered_pdf_path)->toBe($first);

    app(SaveBuiltResume::class)->handle($this->sana, $cv->id, $cv->content, ResumeTemplate::MODERN);
    expect($cv->fresh()->rendered_pdf_path)->toBeNull();
    $this->disk->assertMissing($first);
});

it('downloads through the signed link, with a log entry', function () {
    $cv = ($this->cv)();

    ($this->edit)($cv)->call('goTo', ResumeContent::REVIEW)->call('download')->assertRedirectContains("/cv/{$cv->id}/download?expires=");
    $this->actingAs($this->sana)->get(app(DownloadResume::class)->link($cv, $this->sana))->assertRedirect();
    $this->assertDatabaseHas('activity_log', ['log_name' => 'cvs', 'description' => 'downloaded', 'causer_id' => $this->sana->id]);
});

it('gives the employer the CV as it was sent, whatever changes later', function () {
    $company = Company::factory()->create();
    $owner = User::find($company->owner_id);
    $job = Job::factory()->approved()->create(['company_id' => $company->id]);
    $cv = ($this->cv)();

    Livewire::actingAs($this->sana)->test(ApplyToJob::class, ['job' => $job])->assertSet('resume_id', $cv->id)->call('submit')->assertHasNoErrors();
    $application = Application::withoutGlobalScopes()->sole();
    $sent = $application->resume_file_path;
    $this->disk->assertExists($sent);

    app(SaveBuiltResume::class)->handle($this->sana, $cv->id, ['summary' => 'Changed'] + $cv->content, ResumeTemplate::CLASSIC);
    $this->disk->assertExists($sent);

    $url = Livewire::actingAs($owner)->test(ApplicantDetail::class, ['application' => $application->id])->call('download')->effects['redirect'];
    expect($url)->toContain('application='.$application->id);
    expect($this->actingAs($owner)->get($url)->assertRedirect()->headers->get('Location'))->toContain(basename($sent));

    // Without the application there is no version an employer may see.
    expect(fn () => app(DownloadResume::class)->handle($cv->fresh(), $owner, null))->toThrow(HttpException::class);
});

it('will not send an unfinished CV', function () {
    $job = Job::factory()->approved()->create();
    $cv = ($this->cv)(['skills' => []]);

    Livewire::actingAs($this->sana)->test(ApplyToJob::class, ['job' => $job])->assertSet('resume_id', null)->assertSee('Build one free');
    expect(fn () => app(SubmitApplication::class)->handle($this->sana, $job->id, ['resume_id' => $cv->id]))->toThrow(ValidationException::class)
        ->and($this->disk->allFiles())->toBe([]);
});

it('keeps no stray copy when the job was already applied for', function () {
    $job = Job::factory()->approved()->create();
    $cv = ($this->cv)();
    app(SubmitApplication::class)->handle($this->sana, $job->id, ['resume_id' => $cv->id]);
    $files = count($this->disk->allFiles());

    expect(fn () => app(SubmitApplication::class)->handle($this->sana, $job->id, ['resume_id' => $cv->id]))->toThrow(ValidationException::class)
        ->and($this->disk->allFiles())->toHaveCount($files);
});
