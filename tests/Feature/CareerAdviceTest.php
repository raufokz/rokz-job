<?php

use App\Actions\Content\PublishArticle;
use App\Actions\Content\SaveArticle;
use App\Actions\Seo\GenerateSitemap;
use App\Enums\ArticleStatus;
use App\Filament\Resources\Articles\Pages\CreateArticle;
use App\Filament\Resources\Articles\Pages\EditArticle;
use App\Models\Article;
use App\Models\ArticleCategory;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

function staff(): User
{
    return User::factory()->admin()->create()->assignRole('super_admin');
}

function longBody(int $words = 320): string
{
    return '<h2>Start here</h2><p>'.implode(' ', array_fill(0, $words, 'word')).'</p>';
}

beforeEach(function () {
    $this->topic = ArticleCategory::factory()->create(['name' => 'Interviews', 'slug' => 'interviews']);
});

it('shows a published article with Article schema, and 404s drafts and future dates to the public', function () {
    $live = Article::factory()->published()->create(['article_category_id' => $this->topic->id, 'title' => 'How to answer salary questions']);
    $draft = Article::factory()->create(['article_category_id' => $this->topic->id]);
    $future = Article::factory()->published()->create(['article_category_id' => $this->topic->id, 'published_at' => now()->addDay()]);

    $this->get('/career-advice/'.$live->slug)
        ->assertOk()
        ->assertSee('How to answer salary questions')
        ->assertSee('"@type":"Article"', false)
        ->assertSee('<meta name="robots" content="index, follow">', false)
        ->assertSee('<link rel="canonical" href="'.route('articles.show', $live->slug).'">', false)
        ->assertSee(route('articles.topic', 'interviews'), false);

    $this->get('/career-advice/'.$draft->slug)->assertNotFound();
    $this->get('/career-advice/'.$future->slug)->assertNotFound();
    $this->actingAs(User::factory()->candidate()->create())->get('/career-advice/'.$draft->slug)->assertNotFound();
});

it('lets staff preview a draft, never indexed', function () {
    $draft = Article::factory()->create(['article_category_id' => $this->topic->id]);

    $this->actingAs(staff())->get('/career-advice/'.$draft->slug)
        ->assertOk()
        ->assertSee(__('Preview'))
        ->assertSee('noindex, follow', false);
});

it('lists published articles only, newest first, and filters by topic', function () {
    $other = ArticleCategory::factory()->create(['name' => 'Job search', 'slug' => 'job-search']);
    Article::factory()->published()->create(['article_category_id' => $this->topic->id, 'title' => 'Older interview tips', 'published_at' => now()->subDays(5)]);
    Article::factory()->published()->create(['article_category_id' => $this->topic->id, 'title' => 'Newer interview tips', 'published_at' => now()->subDay()]);
    Article::factory()->published()->create(['article_category_id' => $other->id, 'title' => 'Where to find openings']);
    Article::factory()->create(['article_category_id' => $this->topic->id, 'title' => 'Unfinished draft']);

    $this->get('/career-advice')
        ->assertOk()
        ->assertSeeInOrder(['Newer interview tips', 'Older interview tips'])
        ->assertSee('Where to find openings')
        ->assertDontSee('Unfinished draft')
        ->assertSee('index, follow', false);

    $this->get('/career-advice/topic/interviews')
        ->assertOk()
        ->assertSee('Newer interview tips')
        ->assertDontSee('Where to find openings');

    $this->get('/career-advice/topic/nothing')->assertNotFound();
});

it('has an empty state and stays out of the index with nothing published', function () {
    $this->get('/career-advice')
        ->assertOk()
        ->assertSee(__('No articles yet'))
        ->assertSee('noindex, follow', false);
});

it('runs a fixed number of queries for the article list', function () {
    $count = function (): int {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->get('/career-advice')->assertOk();

        return count(DB::getQueryLog());
    };

    Article::factory()->published()->create(['article_category_id' => $this->topic->id]);
    $few = $count();
    Article::factory()->count(8)->published()->create();

    expect($count())->toBe($few);
});

it('purifies the body, makes a unique slug and starts as a draft by its author', function () {
    $admin = staff();
    $data = [
        'article_category_id' => $this->topic->id,
        'title' => 'Ten questions interviewers ask',
        'excerpt' => str_repeat('A short summary of the article. ', 3),
        'body' => '<h2 onclick="x()">Heading</h2><script>alert(1)</script><p style="color:red">Text <a href="https://example.com">link</a></p><img src="x.png">',
    ];

    $first = app(SaveArticle::class)->handle(null, $data, $admin);
    $second = app(SaveArticle::class)->handle(null, $data, $admin);

    expect($first->status)->toBe(ArticleStatus::DRAFT)
        ->and($first->author_id)->toBe($admin->id)
        ->and($first->slug)->toBe('ten-questions-interviewers-ask')
        ->and($second->slug)->toBe('ten-questions-interviewers-ask-2')
        ->and($first->body)->toContain('<h2>Heading</h2>')
        ->not->toContain('script')->not->toContain('onclick')->not->toContain('style=')->not->toContain('<img')
        ->toContain('rel="nofollow');
});

it('refuses anyone but staff', function () {
    app(SaveArticle::class)->handle(null, [
        'article_category_id' => $this->topic->id, 'title' => 'Ten questions interviewers ask',
        'excerpt' => str_repeat('A short summary. ', 5), 'body' => '<p>Text</p>',
    ], User::factory()->employer()->create());
})->throws(AuthorizationException::class);

it('publishes only long enough articles, keeps the first date and the URL', function () {
    $admin = staff();
    $article = Article::factory()->create(['article_category_id' => $this->topic->id, 'body' => longBody(50)]);

    expect(fn () => app(PublishArticle::class)->publish($article, $admin))->toThrow(ValidationException::class);

    $article->update(['body' => longBody()]);
    app(PublishArticle::class)->publish($article, $admin);
    $first = $article->fresh()->published_at;
    expect($article->fresh()->isPublished())->toBeTrue();

    $this->travel(2)->days();
    app(PublishArticle::class)->unpublish($article, $admin);
    $this->get('/career-advice/'.$article->slug)->assertNotFound();

    app(PublishArticle::class)->publish($article->fresh(), $admin);
    expect($article->fresh()->published_at->equalTo($first))->toBeTrue();

    $saved = app(SaveArticle::class)->handle($article->fresh(), [
        'article_category_id' => $this->topic->id, 'title' => 'A completely new title here', 'slug' => 'new-url',
        'excerpt' => str_repeat('A short summary. ', 5), 'body' => longBody(),
    ], $admin);
    expect($saved->slug)->toBe($article->slug);
});

it('puts published articles and their topics in the sitemap, never drafts', function () {
    $path = storage_path('framework/testing/sitemap-'.uniqid().'.xml');
    config(['rokz.seo.sitemap_path' => $path]);
    $empty = ArticleCategory::factory()->create(['slug' => 'empty-topic']);
    $live = Article::factory()->published()->create(['article_category_id' => $this->topic->id]);
    $draft = Article::factory()->create(['article_category_id' => $empty->id]);

    app(GenerateSitemap::class)->handle();
    $xml = File::get($path);
    File::delete($path);

    expect($xml)->toContain(route('articles.index'))
        ->toContain(route('articles.show', $live->slug))
        ->toContain(route('articles.topic', 'interviews'))
        ->not->toContain(route('articles.show', $draft->slug))
        ->not->toContain(route('articles.topic', 'empty-topic'));
});

it('lets staff write and publish from /admin, and keeps others out', function () {
    $admin = staff();
    $this->actingAs($admin)->get('/admin/articles')->assertOk();
    $this->actingAs($admin)->get('/admin/articles/create')->assertOk();

    Livewire::actingAs($admin)->test(CreateArticle::class)
        ->fillForm([
            'article_category_id' => $this->topic->id,
            'title' => 'Preparing for your first interview',
            'excerpt' => str_repeat('What to do the day before an interview. ', 2),
            'body' => longBody(),
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $article = Article::query()->where('title', 'Preparing for your first interview')->sole();
    expect($article->status)->toBe(ArticleStatus::DRAFT);

    Livewire::actingAs($admin)->test(EditArticle::class, ['record' => $article->getRouteKey()])
        ->callAction('publish');
    expect($article->fresh()->isPublished())->toBeTrue();

    $this->actingAs(User::factory()->candidate()->create())->get('/admin/articles')->assertForbidden();
});

it('links career advice from the footer', function () {
    $this->get('/')->assertSee(route('articles.index'), false);
});
