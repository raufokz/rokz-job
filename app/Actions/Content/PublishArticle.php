<?php

namespace App\Actions\Content;

use App\Enums\ArticleStatus;
use App\Models\Article;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/** Puts an article on /career-advice, or takes it off again. */
class PublishArticle
{
    public function publish(Article $article, User $actor): Article
    {
        Gate::forUser($actor)->authorize('publish', $article);

        $min = (int) config('rokz.articles.min_words_to_publish');
        if (self::wordCount($article->body) < $min) {
            throw ValidationException::withMessages(['body' => __('An article needs at least :min words before it can be published.', ['min' => $min])]);
        }

        // Republishing keeps the first publication date.
        $article->forceFill([
            'status' => ArticleStatus::PUBLISHED,
            'published_at' => $article->published_at ?? now(),
        ])->save();

        activity('articles')->performedOn($article)->causedBy($actor)->log('published');

        return $article;
    }

    public function unpublish(Article $article, User $actor): Article
    {
        Gate::forUser($actor)->authorize('publish', $article);

        $article->forceFill(['status' => ArticleStatus::DRAFT])->save();

        activity('articles')->performedOn($article)->causedBy($actor)->log('unpublished');

        return $article;
    }

    public static function wordCount(?string $html): int
    {
        return str_word_count(strip_tags(str_replace('<', ' <', (string) $html)));
    }
}
