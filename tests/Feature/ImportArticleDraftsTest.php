<?php

use App\Actions\Content\PublishArticle;
use App\Enums\ArticleStatus;
use App\Models\Article;
use App\Models\ArticleCategory;
use App\Models\User;
use Illuminate\Support\Facades\File;
use Illuminate\Validation\ValidationException;

beforeEach(function () {
    $this->topic = ArticleCategory::factory()->create(['name' => 'Interviews', 'slug' => 'interviews']);
    $this->dir = storage_path('framework/testing/drafts-'.uniqid());
    File::ensureDirectoryExists($this->dir);
    $this->staff = User::factory()->admin()->create()->assignRole('super_admin');
});

afterEach(fn () => File::deleteDirectory($this->dir));

function draftFile(string $dir, string $name, string $slug, string $topic = 'interviews', string $body = "## Start\n\nSome advice with a [link](/jobs).\n\n<script>alert(1)</script>"): void
{
    File::put("{$dir}/{$name}", "---\ntitle: A useful article about interviews\nslug: {$slug}\ntopic: {$topic}\nexcerpt: A short summary that is long enough to pass the excerpt rule on articles.\n---\n{$body}\n");
}

it('imports Markdown files as purified drafts owned by the staff author, and never publishes', function () {
    draftFile($this->dir, '01.md', 'useful-interview-article');

    $this->artisan('articles:import-drafts', ['--author' => $this->staff->email, '--path' => str_replace(base_path().DIRECTORY_SEPARATOR, '', $this->dir)])
        ->assertSuccessful();

    $article = Article::query()->where('slug', 'useful-interview-article')->firstOrFail();
    expect($article->status)->toBe(ArticleStatus::DRAFT)
        ->and($article->published_at)->toBeNull()
        ->and($article->author_id)->toBe($this->staff->id)
        ->and($article->article_category_id)->toBe($this->topic->id)
        ->and($article->body)->toContain('<h2>Start</h2>')
        ->and($article->body)->toContain('href="/jobs"')
        ->and($article->body)->not->toContain('<script');
});

it('skips files already imported and reports bad ones without stopping', function () {
    draftFile($this->dir, '01.md', 'first-article');
    draftFile($this->dir, '02.md', 'second-article', topic: 'no-such-topic');
    File::put("{$this->dir}/03.md", "no front matter here\n");
    File::put("{$this->dir}/notes.txt", 'ignored');

    $path = str_replace(base_path().DIRECTORY_SEPARATOR, '', $this->dir);
    $this->artisan('articles:import-drafts', ['--author' => $this->staff->email, '--path' => $path])->assertFailed();
    $this->artisan('articles:import-drafts', ['--author' => $this->staff->email, '--path' => $path])
        ->expectsOutputToContain('already exists')
        ->assertFailed();

    expect(Article::query()->count())->toBe(1);
});

it('refuses an author who is not staff', function () {
    $candidate = User::factory()->create();
    draftFile($this->dir, '01.md', 'some-article');

    $this->artisan('articles:import-drafts', ['--author' => $candidate->email, '--path' => str_replace(base_path().DIRECTORY_SEPARATOR, '', $this->dir)])
        ->assertFailed();

    expect(Article::query()->count())->toBe(0);
});

it('will not publish an article that still has a [CHECK] note', function () {
    $words = implode(' ', array_fill(0, 320, 'word'));
    $article = Article::factory()->create([
        'article_category_id' => $this->topic->id,
        'body' => "<p>{$words}</p><p>[CHECK: confirm the age limit.]</p>",
    ]);

    expect(fn () => app(PublishArticle::class)->publish($article, $this->staff))
        ->toThrow(ValidationException::class);
    expect($article->fresh()->status)->toBe(ArticleStatus::DRAFT);

    $article->update(['body' => "<p>{$words}</p>"]);
    app(PublishArticle::class)->publish($article->fresh(), $this->staff);
    expect($article->fresh()->status)->toBe(ArticleStatus::PUBLISHED);
});

it('ships drafts that all parse and use a real topic', function () {
    $topics = ['cv-resume', 'interviews', 'job-search', 'salary-pay', 'career-growth'];
    $files = File::files(base_path('content/articles/drafts'));

    expect($files)->toHaveCount(10);
    foreach ($files as $file) {
        expect($file->getContents())->toMatch('/\A---\r?\n.*?\r?\n---\r?\n/s');
        preg_match('/^topic:\s*(\S+)/m', $file->getContents(), $m);
        expect($topics)->toContain($m[1] ?? null);
    }
});
