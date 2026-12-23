<?php

namespace App\Actions\Seo;

use App\Enums\CompanyStatus;
use App\Models\Article;
use App\Models\ArticleCategory;
use App\Models\Company;
use App\Models\Job;
use App\Models\Scopes\CompanyScope;
use App\Services\LandingPageService;
use App\Services\SalaryGuideService;
use Illuminate\Support\Facades\File;
use Spatie\Sitemap\Sitemap;
use Spatie\Sitemap\Tags\Url;

/**
 * Writes the public sitemap: only pages that are indexable today.
 * Live jobs, approved companies, the static hubs, the landing pages that pass
 * the spec §13 three-job gate, the salary guide once it has figures, and
 * published career advice. Never anything behind a login.
 */
class GenerateSitemap
{
    /** The protocol limit per file; past this the sitemap must be split into an index. */
    public const MAX_URLS = 50_000;

    public function __construct(private LandingPageService $landing, private SalaryGuideService $salaryGuide) {}

    /** @return int the number of URLs written */
    public function handle(?string $path = null): int
    {
        $path ??= (string) config('rokz.seo.sitemap_path');
        $sitemap = Sitemap::create();

        foreach (['home', 'jobs.index', 'companies.index', 'categories.index'] as $name) {
            $sitemap->add(Url::create(route($name))->setChangeFrequency(Url::CHANGE_FREQUENCY_DAILY));
        }

        foreach (['cv.builder', 'cv.templates', 'cv.checker', 'for-employers'] as $name) {
            $sitemap->add(Url::create(route($name))->setChangeFrequency(Url::CHANGE_FREQUENCY_MONTHLY));
        }

        if ($this->landing->governmentJobCount() >= $this->landing->minJobs()) {
            $sitemap->add(Url::create(route('government-jobs'))->setChangeFrequency(Url::CHANGE_FREQUENCY_DAILY));
        }

        // Same gate as the page's own robots tag: no figures, not indexed.
        if ($this->salaryGuide->rows()->isNotEmpty()) {
            $sitemap->add(Url::create(route('salary-guide'))->setChangeFrequency(Url::CHANGE_FREQUENCY_WEEKLY));
        }

        Job::query()->withoutGlobalScope(CompanyScope::class)->live()->reorder()
            ->select(['id', 'slug', 'updated_at'])
            ->orderBy('id')
            ->chunk(1000, function ($jobs) use ($sitemap) {
                foreach ($jobs as $job) {
                    $sitemap->add(Url::create(route('jobs.show', $job->slug))->setLastModificationDate($job->updated_at));
                }
            });

        Company::query()->where('status', CompanyStatus::APPROVED)
            ->select(['id', 'slug', 'updated_at'])
            ->orderBy('id')
            ->chunk(1000, function ($companies) use ($sitemap) {
                foreach ($companies as $company) {
                    $sitemap->add(Url::create(route('companies.show', $company->slug))->setLastModificationDate($company->updated_at));
                }
            });

        // Career advice: published articles, and the list and topic pages once they have any.
        if (Article::query()->published()->exists()) {
            $sitemap->add(Url::create(route('articles.index'))->setChangeFrequency(Url::CHANGE_FREQUENCY_WEEKLY));
        }

        ArticleCategory::query()->whereHas('publishedArticles')->orderBy('id')->get(['id', 'slug'])
            ->each(fn (ArticleCategory $topic) => $sitemap->add(Url::create(route('articles.topic', $topic->slug))->setChangeFrequency(Url::CHANGE_FREQUENCY_WEEKLY)));

        Article::query()->published()->select(['id', 'slug', 'updated_at'])->orderBy('id')
            ->chunk(1000, function ($articles) use ($sitemap) {
                foreach ($articles as $article) {
                    $sitemap->add(Url::create(route('articles.show', $article->slug))->setLastModificationDate($article->updated_at));
                }
            });

        foreach ($this->landing->indexableCities() as $city) {
            $sitemap->add(Url::create($this->landing->cityUrl($city))->setChangeFrequency(Url::CHANGE_FREQUENCY_DAILY));
        }

        foreach ($this->landing->indexableCategoryCities() as $page) {
            $sitemap->add(Url::create($this->landing->categoryCityUrl($page['category'], $page['city']))->setChangeFrequency(Url::CHANGE_FREQUENCY_DAILY));
        }

        $count = count($sitemap->getTags());
        if ($count > self::MAX_URLS) {
            throw new \OverflowException(__('The sitemap has :count URLs, over the :max limit. Split it into a sitemap index.', ['count' => $count, 'max' => self::MAX_URLS]));
        }

        // Write next to the target and rename, so crawlers never read a half-written file.
        $tmp = $path.'.tmp';
        File::ensureDirectoryExists(dirname($path));
        $sitemap->writeToFile($tmp);
        File::move($tmp, $path);

        return $count;
    }
}
