<?php

use App\Actions\Resume\DeleteResume;
use App\Actions\Resume\DownloadResume;
use App\Actions\Resume\SetDefaultResume;
use App\Actions\Resume\UploadResume;
use App\Enums\ResumeType;
use App\Livewire\Candidate\Resumes;
use App\Models\Application;
use App\Models\Company;
use App\Models\Job;
use App\Models\Resume;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;

function pdfUpload(string $name = 'Sana CV.pdf'): UploadedFile
{
    return UploadedFile::fake()->createWithContent($name, "%PDF-1.4\n1 0 obj\n<<>>\nendobj\ntrailer\n<<>>\n%%EOF\n");
}

/** A CV with a real file on the fake private disk. */
function storedCv(User $candidate, array $with = []): Resume
{
    $path = $candidate->id.'/'.uniqid().'.pdf';
    Storage::disk('cvs-local')->put($path, '%PDF-1.4');

    return Resume::factory()->create([
        'user_id' => $candidate->id, 'type' => ResumeType::UPLOADED, 'file_path' => $path, 'file_size' => 8, ...$with,
    ]);
}

beforeEach(function () {
    config(['rokz.cvs.disk' => 'cvs-local']);
    Storage::fake('cvs-local');
    Storage::disk('cvs-local')->buildTemporaryUrlsUsing(fn ($path, $expires) => 'https://storage.test/'.$path.'?expires='.$expires->getTimestamp());
    $this->candidate = User::factory()->candidate()->create();
});

it('uploads a CV to the private disk under a random name; the first is the default', function () {
    Livewire::actingAs($this->candidate)->test(Resumes::class)
        ->assertSee('No CVs yet')
        ->set('file', pdfUpload('Sana_Khan CV.pdf'))
        ->assertHasNoErrors()
        ->assertSee('Sana Khan CV')
        ->assertSee('is your default CV');

    $cv = $this->candidate->resumes()->sole();
    expect($cv->type)->toBe(ResumeType::UPLOADED)
        ->and($cv->is_default)->toBeTrue()
        ->and($cv->file_path)->toStartWith($this->candidate->id.'/')->not->toContain('Sana')
        ->and($cv->mime_type)->toBe('application/pdf');
    Storage::disk('cvs-local')->assertExists($cv->file_path);

    app(UploadResume::class)->handle($this->candidate, pdfUpload('Second.pdf'));
    expect($this->candidate->resumes()->where('is_default', true)->pluck('id')->all())->toBe([$cv->id]);
});

it('refuses a fake PDF and stores nothing', function () {
    Livewire::actingAs($this->candidate)->test(Resumes::class)
        ->set('file', UploadedFile::fake()->createWithContent('cv.pdf', '<?php echo 1;'))
        ->assertHasErrors('file')
        ->assertSee('not a real PDF file');

    expect(Resume::query()->count())->toBe(0)
        ->and(Storage::disk('cvs-local')->allFiles())->toBe([]);
});

it('stops at the CV limit', function () {
    config(['rokz.cvs.max_per_candidate' => 2]);
    storedCv($this->candidate);
    storedCv($this->candidate);

    expect(fn () => app(UploadResume::class)->handle($this->candidate, pdfUpload()))->toThrow(ValidationException::class);
    expect($this->candidate->resumes()->count())->toBe(2);

    Livewire::actingAs($this->candidate)->test(Resumes::class)
        ->assertSee('the most you can keep')
        ->assertDontSeeHtml('id="cv-file"');
});

it('lets only candidates upload', function () {
    app(UploadResume::class)->handle(User::factory()->employer()->create(), pdfUpload());
})->throws(AuthorizationException::class);

it('renames a CV and changes the default', function () {
    $first = storedCv($this->candidate, ['title' => 'First', 'is_default' => true]);
    $second = storedCv($this->candidate, ['title' => 'Second']);

    Livewire::actingAs($this->candidate)->test(Resumes::class)
        ->call('makeDefault', $second->id)
        ->assertSee('is now your default CV')
        ->call('startRename', $second->id)
        ->assertSet('title', 'Second')
        ->set('title', '')
        ->assertHasErrors('title')
        ->set('title', 'Finance CV')
        ->call('rename')
        ->assertHasNoErrors()
        ->assertSee('Finance CV');

    expect($first->fresh()->is_default)->toBeFalse()
        ->and($second->fresh()->is_default)->toBeTrue()
        ->and($second->fresh()->title)->toBe('Finance CV');
});

it('hides other candidates CVs from every page action and refuses them in the actions', function (string $method) {
    $theirs = storedCv(User::factory()->candidate()->create(), ['title' => 'Private CV']);

    $page = Livewire::actingAs($this->candidate)->test(Resumes::class)->assertDontSee('Private CV');

    // Laravel answers this exception with a 404.
    expect(fn () => $page->call($method, $theirs->id))->toThrow(ModelNotFoundException::class);
})->with(['makeDefault', 'startRename', 'download', 'confirmDelete']);

it('refuses to change or delete another candidate CV', function () {
    $theirs = storedCv(User::factory()->candidate()->create());

    expect(fn () => app(DeleteResume::class)->handle($theirs, $this->candidate))->toThrow(AuthorizationException::class)
        ->and(fn () => app(SetDefaultResume::class)->handle($theirs, $this->candidate))->toThrow(AuthorizationException::class);
});

it('never takes the owner, default flag or file path from input', function () {
    $cv = new Resume(['title' => 'CV', 'user_id' => 9, 'is_default' => true, 'file_path' => '1/other.pdf', 'rendered_pdf_path' => 'x']);

    expect($cv->getAttributes())->toBe(['title' => 'CV']);
});

it('erases an unsent CV with its file and hands the default to the newest one left', function () {
    $cv = storedCv($this->candidate, ['is_default' => true]);
    $other = storedCv($this->candidate);

    Livewire::actingAs($this->candidate)->test(Resumes::class)
        ->call('confirmDelete', $cv->id)
        ->assertSee('cannot be recovered')
        ->call('delete')
        ->assertSee('was deleted');

    expect(Resume::withTrashed()->find($cv->id))->toBeNull()
        ->and($other->fresh()->is_default)->toBeTrue();
    Storage::disk('cvs-local')->assertMissing($cv->file_path);
});

it('keeps a sent CV for the employer who got it', function () {
    $cv = storedCv($this->candidate, ['title' => 'Sent CV']);
    $application = Application::factory()->create(['resume_id' => $cv->id]);
    $owner = User::find(Company::find($application->company_id)->owner_id);

    Livewire::actingAs($this->candidate)->test(Resumes::class)
        ->call('confirmDelete', $cv->id)
        ->assertSee('That employer keeps the copy you sent')
        ->call('delete')
        ->assertSee('No CVs yet');

    Storage::disk('cvs-local')->assertExists($cv->file_path);
    $this->actingAs($owner);
    expect($application->fresh()->resume->id)->toBe($cv->id);
    $this->get(app(DownloadResume::class)->link($cv->fresh(), $owner))->assertRedirectContains($cv->file_path);
});

it('downloads through a signed five-minute link and logs who, where and what', function () {
    $this->freezeSecond();
    $cv = storedCv($this->candidate);

    $link = app(DownloadResume::class)->link($cv, $this->candidate);
    $this->actingAs($this->candidate)->get($link)
        ->assertRedirect('https://storage.test/'.$cv->file_path.'?expires='.now()->addMinutes(5)->getTimestamp())
        ->assertHeader('X-Robots-Tag');

    $log = Activity::query()->where('log_name', 'cvs')->sole();
    expect($log->description)->toBe('downloaded')
        ->and($log->causer_id)->toBe($this->candidate->id)
        ->and($log->subject_id)->toBe($cv->id)
        ->and($log->properties['ip'])->toBe('127.0.0.1');

    $this->get(route('cv.download', $cv))->assertForbidden();
    $this->travel(6)->minutes();
    $this->get($link)->assertForbidden();
});

it('refuses a leaked link to guests, other candidates, other companies and moderators', function () {
    $cv = storedCv($this->candidate);
    Application::factory()->create(['resume_id' => $cv->id]);
    $link = app(DownloadResume::class)->link($cv, $this->candidate);

    $this->get($link)->assertRedirect(route('login'));

    $otherOwner = User::find(Company::factory()->create()->owner_id);
    $moderator = User::factory()->admin()->create()->assignRole('moderator');
    foreach ([User::factory()->candidate()->create(), $otherOwner, $moderator] as $user) {
        $this->actingAs($user)->get($link)->assertForbidden();
    }
    expect(Activity::query()->where('log_name', 'cvs')->count())->toBe(0);
});

it('closes the CV to a company the candidate blocked', function () {
    $cv = storedCv($this->candidate);
    $job = Job::factory()->approved()->create();
    Application::factory()->create(['resume_id' => $cv->id, 'job_id' => $job->id]);
    $owner = User::find(Company::find($job->company_id)->owner_id);
    expect($owner->can('download', $cv))->toBeTrue();

    DB::table('candidate_blocked_companies')->insert(['user_id' => $this->candidate->id, 'company_id' => $job->company_id, 'created_at' => now()]);
    expect($owner->can('download', $cv))->toBeFalse();
});

it('runs a fixed number of queries for the list', function () {
    $count = function () {
        DB::flushQueryLog();
        DB::enableQueryLog();
        Livewire::actingAs($this->candidate->fresh())->test(Resumes::class);

        return count(DB::getQueryLog());
    };
    storedCv($this->candidate);
    $one = $count();
    foreach (range(1, 5) as $i) {
        storedCv($this->candidate);
    }

    expect($count())->toBe($one);
});
