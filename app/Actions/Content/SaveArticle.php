<?php

namespace App\Actions\Content;

use App\Enums\ArticleStatus;
use App\Models\Article;
use App\Models\User;
use App\Support\RichText;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Creates or edits a career advice article. The body is purified before it is stored. */
class SaveArticle
{
    /** @return array<string, mixed> */
    public static function rules(?Article $article = null): array
    {
        return [
            'article_category_id' => ['required', 'integer', Rule::exists('article_categories', 'id')],
            'title' => ['required', 'string', 'min:10', 'max:160'],
            'slug' => ['nullable', 'string', 'max:180', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::unique('articles', 'slug')->ignore($article?->id)],
            'excerpt' => ['required', 'string', 'min:50', 'max:300'],
            'body' => ['required', 'string', 'max:200000'],
        ];
    }

    /** @param  array<string, mixed>  $data */
    public function handle(?Article $article, array $data, User $actor): Article
    {
        $article
            ? Gate::forUser($actor)->authorize('update', $article)
            : Gate::forUser($actor)->authorize('create', Article::class);

        $data = Validator::make($data, self::rules($article))->validate();

        $body = RichText::clean($data['body'], 'article');
        if ($body === null) {
            throw ValidationException::withMessages(['body' => __('The article needs some text.')]);
        }

        $isNew = $article === null;
        $article ??= new Article;

        // A URL that has been public stays the same: links to it must keep working.
        $slug = $article->published_at !== null ? $article->slug : ($data['slug'] ?? null);

        $article->fill([
            'article_category_id' => $data['article_category_id'],
            'title' => trim($data['title']),
            'slug' => filled($slug) ? $slug : $this->uniqueSlug($data['title'], $article),
            'excerpt' => trim($data['excerpt']),
            'body' => $body,
        ]);

        if ($isNew) {
            $article->forceFill(['status' => ArticleStatus::DRAFT, 'author_id' => $actor->id]);
        }

        $article->save();

        activity('articles')->performedOn($article)->causedBy($actor)->log($isNew ? 'created' : 'updated');

        return $article;
    }

    private function uniqueSlug(string $title, Article $article): string
    {
        $base = Str::limit(Str::slug($title), 170, '');
        $slug = $base;

        for ($i = 2; Article::query()->where('slug', $slug)->whereKeyNot($article->id ?? 0)->exists(); $i++) {
            $slug = $base.'-'.$i;
        }

        return $slug;
    }
}
