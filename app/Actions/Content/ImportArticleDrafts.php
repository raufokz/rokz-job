<?php

namespace App\Actions\Content;

use App\Models\Article;
use App\Models\ArticleCategory;
use App\Models\User;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Turns Markdown files into draft articles through SaveArticle (purified, logged, owned by
 * $author). Never publishes: staff review and publish each one in /admin. A file whose slug
 * already exists is skipped, so running it twice changes nothing.
 *
 * File shape:
 *   ---
 *   title: How to write a CV recruiters read
 *   slug: how-to-write-a-cv
 *   topic: cv-resume
 *   excerpt: One or two sentences for search results and the article list.
 *   ---
 *   Markdown body (## headings, lists, links, > quotes).
 */
class ImportArticleDrafts
{
    public function __construct(private SaveArticle $save) {}

    /** @return array{created: list<string>, skipped: list<string>, failed: array<string, string>} */
    public function handle(string $directory, User $author): array
    {
        $report = ['created' => [], 'skipped' => [], 'failed' => []];

        foreach (collect(File::files($directory))->filter(fn ($f) => $f->getExtension() === 'md')->sortBy(fn ($f) => $f->getFilename()) as $file) {
            $name = $file->getFilename();

            try {
                [$meta, $markdown] = $this->parse($file->getContents());
            } catch (\InvalidArgumentException $e) {
                $report['failed'][$name] = $e->getMessage();

                continue;
            }

            if (Article::query()->where('slug', $meta['slug'] ?? '')->exists()) {
                $report['skipped'][] = $name;

                continue;
            }

            $topic = ArticleCategory::query()->where('slug', $meta['topic'] ?? '')->value('id');
            if ($topic === null) {
                $report['failed'][$name] = 'Unknown topic "'.($meta['topic'] ?? '').'".';

                continue;
            }

            try {
                $this->save->handle(null, [
                    'article_category_id' => $topic,
                    'title' => $meta['title'] ?? '',
                    'slug' => $meta['slug'] ?? null,
                    'excerpt' => $meta['excerpt'] ?? '',
                    'body' => Str::markdown($markdown, ['html_input' => 'strip', 'allow_unsafe_links' => false]),
                ], $author);
                $report['created'][] = $name;
            } catch (ValidationException $e) {
                $report['failed'][$name] = collect($e->errors())->flatten()->implode(' ');
            }
        }

        return $report;
    }

    /** @return array{0: array<string, string>, 1: string} */
    private function parse(string $contents): array
    {
        $contents = str_replace(["\r\n", "\r"], "\n", $contents);

        if (! preg_match('/\A---\n(.*?)\n---\n(.*)\z/s', $contents, $m)) {
            throw new \InvalidArgumentException('Missing the --- front matter block.');
        }

        $meta = [];
        foreach (explode("\n", $m[1]) as $line) {
            if (preg_match('/^([a-z_]+):\s*(.*)$/', trim($line), $kv)) {
                $meta[$kv[1]] = trim($kv[2], " \t\"'");
            }
        }

        return [$meta, trim($m[2])];
    }
}
