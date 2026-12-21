<?php

namespace App\Http\Controllers\Public;

use App\Actions\Content\PublishArticle;
use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\ArticleCategory;
use App\Support\Seo;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** /career-advice: staff-written articles for job seekers. */
class ArticleController extends Controller
{
    /** Average adult reading speed, for the "min read" label. */
    private const WORDS_PER_MINUTE = 200;

    public function index(Request $request): View
    {
        $articles = $this->listing($request, null, route('articles.index'));

        return $this->listView($articles, __('Career advice'),
            __('Practical advice for job seekers in Pakistan: CVs, interviews, job search, pay and growing your career.'),
            route('articles.index'), null);
    }

    public function topic(Request $request, string $slug): View
    {
        $topic = ArticleCategory::query()->where('slug', $slug)->firstOrFail(['id', 'name', 'slug', 'description']);
        $articles = $this->listing($request, $topic, route('articles.topic', $topic->slug));

        return $this->listView($articles, __(':topic advice', ['topic' => $topic->name]),
            $topic->description ?: __('Career advice about :topic.', ['topic' => $topic->name]),
            route('articles.topic', $topic->slug), $topic);
    }

    public function show(Request $request, string $slug): View
    {
        $article = Article::query()->with(['category:id,name,slug'])->where('slug', $slug)->firstOrFail();

        // Drafts are visible only to staff, as a preview that is never indexed.
        $preview = ! $article->isPublished();
        abort_if($preview && ! $request->user()?->isAdmin(), 404);

        $url = route('articles.show', $article->slug);
        $topicUrl = route('articles.topic', $article->category->slug);

        $seo = (new Seo(title: $article->title, description: $article->excerpt, canonical: $url, type: 'article'))
            ->withSchema(array_filter([
                '@type' => 'Article',
                'headline' => $article->title,
                'description' => $article->excerpt,
                'datePublished' => $article->published_at?->toAtomString(),
                'dateModified' => $article->updated_at?->toAtomString(),
                'author' => ['@type' => 'Organization', 'name' => 'ROKZ', 'url' => route('home')],
                'publisher' => ['@type' => 'Organization', 'name' => 'ROKZ', 'url' => route('home')],
                'mainEntityOfPage' => $url,
                'articleSection' => $article->category->name,
            ]))
            ->withSchema($this->breadcrumbs([
                ['name' => __('Career advice'), 'url' => route('articles.index')],
                ['name' => $article->category->name, 'url' => $topicUrl],
                ['name' => $article->title, 'url' => $url],
            ]));

        if ($preview) {
            $seo->noindex();
        }

        $related = Article::query()->published()
            ->where('article_category_id', $article->article_category_id)
            ->whereKeyNot($article->id)
            ->latest('published_at')->limit(3)
            ->get(['id', 'title', 'slug', 'excerpt', 'published_at']);

        return view('public.articles.show', [
            'seo' => $seo,
            'article' => $article,
            'preview' => $preview,
            'topicUrl' => $topicUrl,
            'minutes' => max(1, (int) round(PublishArticle::wordCount($article->body) / self::WORDS_PER_MINUTE)),
            'related' => $related,
        ]);
    }

    /** @return LengthAwarePaginator<int, Article> */
    private function listing(Request $request, ?ArticleCategory $topic, string $path): LengthAwarePaginator
    {
        return Article::query()->published()
            ->with('category:id,name,slug')
            ->when($topic, fn ($q) => $q->where('article_category_id', $topic?->id))
            ->latest('published_at')->orderByDesc('id')
            ->paginate((int) config('rokz.articles.per_page'), ['id', 'article_category_id', 'title', 'slug', 'excerpt', 'published_at'], 'page', max(1, (int) $request->query('page', 1)))
            ->withPath($path);
    }

    /** @param  LengthAwarePaginator<int, Article>  $articles */
    private function listView(LengthAwarePaginator $articles, string $heading, string $intro, string $url, ?ArticleCategory $topic): View
    {
        $page = $articles->currentPage();

        $seo = new Seo(
            title: $heading.($page > 1 ? ' — '.__('Page :page', ['page' => $page]) : ''),
            description: $intro,
            canonical: $page > 1 ? $url.'?page='.$page : $url,
        );

        // A list with nothing on it is thin content.
        if ($articles->total() === 0) {
            $seo->noindex();
        }

        $trail = [['name' => __('Career advice'), 'url' => route('articles.index')]];
        if ($topic) {
            $trail[] = ['name' => $topic->name, 'url' => $url];
        }
        $seo->withSchema($this->breadcrumbs($trail));

        return view('public.articles.index', [
            'seo' => $seo,
            'heading' => $heading,
            'intro' => $intro,
            'articles' => $articles,
            'topic' => $topic,
            'topics' => ArticleCategory::query()->whereHas('publishedArticles')->orderBy('sort_order')->get(['id', 'name', 'slug']),
        ]);
    }

    /**
     * @param  list<array{name: string, url: string}>  $trail
     * @return array<string, mixed>
     */
    private function breadcrumbs(array $trail): array
    {
        return [
            '@type' => 'BreadcrumbList',
            'itemListElement' => array_map(fn (array $c, int $i) => ['@type' => 'ListItem', 'position' => $i + 1, 'name' => $c['name'], 'item' => $c['url']], $trail, array_keys($trail)),
        ];
    }
}
