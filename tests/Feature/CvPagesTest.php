<?php

use App\Actions\Seo\GenerateSitemap;
use App\Livewire\Auth\Login;
use App\Livewire\Auth\RegisterCandidate;
use App\Livewire\Candidate\ResumeBuilder;
use App\Models\Resume;
use App\Models\User;
use App\Services\AtsScoreService;
use Illuminate\Support\Facades\File;
use Livewire\Livewire;

it('serves each CV page, indexable, with schema that matches the page', function (string $path, string $heading) {
    $page = $this->get($path)->assertOk()
        ->assertSee($heading)
        ->assertSee('<meta name="robots" content="index, follow">', false)
        ->assertSee('<link rel="canonical" href="'.url($path).'">', false)
        ->assertSee(route('candidate.resumes.create'), false);

    preg_match('#<script type="application/ld\+json">(.*?)</script>#s', $page->getContent(), $json);
    $schema = json_decode($json[1], true);
    expect($schema['@type'])->toBe('FAQPage')->and($schema['mainEntity'])->not->toBeEmpty();
    foreach ($schema['mainEntity'] as $question) {
        $page->assertSee($question['name'])->assertSee($question['acceptedAnswer']['text']);
    }
})->with([
    ['/cv-builder', 'Free CV maker for an ATS-friendly CV'],
    ['/cv-templates', 'Free CV templates in an ATS-friendly format'],
    ['/ats-resume-checker', 'Free ATS resume checker'],
]);

it('previews every template with placeholder text only', function () {
    $this->get('/cv-templates')
        ->assertSee('Classic CV template')->assertSee('Modern CV template')->assertSee('Compact CV template')
        ->assertSee('placeholder text')->assertSee('you@example.com')
        ->assertSee(route('candidate.resumes.create', ['template' => 'modern']), false);
});

it('shows what each part is worth and does not promise to score uploads', function () {
    $page = $this->get('/ats-resume-checker')->assertSee('not uploaded files');
    foreach (AtsScoreService::MAX as $category => $points) {
        $page->assertSee(AtsScoreService::label($category))->assertSee($points.' points');
    }
});

it('opens the builder in the chosen template after login or signup', function () {
    $url = route('candidate.resumes.create', ['template' => 'modern']);
    $sana = User::factory()->candidate()->create();

    $this->get($url)->assertRedirect(route('login'));
    Livewire::test(Login::class)->set('email', $sana->email)->set('password', 'password')->call('login')->assertRedirect($url);
    auth()->logout();

    $this->get($url)->assertRedirect(route('login'));
    Livewire::test(RegisterCandidate::class)
        ->set('name', 'New Person')->set('email', 'new@example.com')->set('password', 'A-long-passw0rd!')->set('password_confirmation', 'A-long-passw0rd!')->set('terms', true)
        ->call('register')->assertHasNoErrors()->assertRedirect($url);
});

it('starts in the template from the link and ignores an unknown one', function () {
    $this->actingAs(User::factory()->candidate()->create());

    Livewire::withQueryParams(['template' => 'modern'])->test(ResumeBuilder::class)->assertSet('template', 'modern');
    Livewire::withQueryParams(['template' => 'nope'])->test(ResumeBuilder::class)->assertSet('template', 'classic');
    expect(Resume::query()->count())->toBe(0);
});

it('lists the pages in the sitemap, header and footer, and lets crawlers in', function () {
    $path = storage_path('framework/testing/cv-pages-sitemap.xml');
    app(GenerateSitemap::class)->handle($path);
    $xml = File::get($path);
    File::delete($path);

    $home = $this->get('/');
    foreach (['cv.builder', 'cv.templates', 'cv.checker'] as $name) {
        expect($xml)->toContain('<loc>'.route($name).'</loc>');
        $home->assertSee('href="'.route($name).'"', false);
    }

    // Everything is closed to crawlers except in production.
    app()->detectEnvironment(fn () => 'production');
    foreach (explode("\n", $this->get('/robots.txt')->getContent()) as $line) {
        if (preg_match('/^Disallow:\s*(\S+)/', trim($line), $rule)) {
            foreach (['/cv-builder', '/cv-templates', '/ats-resume-checker'] as $page) {
                expect(str_starts_with($page, $rule[1]))->toBeFalse();
            }
        }
    }
});
