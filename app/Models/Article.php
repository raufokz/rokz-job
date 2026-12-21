<?php

namespace App\Models;

use App\Enums\ArticleStatus;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property ArticleStatus $status
 * @property Carbon|null $published_at
 */
class Article extends Model
{
    use HasFactory;

    /** status, author_id and published_at change only through SaveArticle and PublishArticle. */
    protected $fillable = ['article_category_id', 'title', 'slug', 'excerpt', 'body'];

    protected function casts(): array
    {
        return [
            'status' => ArticleStatus::class,
            'published_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<ArticleCategory, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(ArticleCategory::class, 'article_category_id');
    }

    /** @return BelongsTo<User, $this> */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    /**
     * What the public may read: published, and not dated in the future.
     *
     * @param  Builder<Article>  $query
     */
    #[Scope]
    protected function published(Builder $query): void
    {
        $query->where('articles.status', ArticleStatus::PUBLISHED)->where('articles.published_at', '<=', now());
    }

    public function isPublished(): bool
    {
        return $this->status === ArticleStatus::PUBLISHED && $this->published_at !== null && ! $this->published_at->isFuture();
    }
}
