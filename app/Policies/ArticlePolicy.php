<?php

namespace App\Policies;

use App\Models\Article;
use App\Models\User;

/** Career advice is written and published by ROKZ staff in /admin. */
class ArticlePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function view(User $user, Article $article): bool
    {
        return $user->isAdmin();
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, Article $article): bool
    {
        return $user->isAdmin();
    }

    public function publish(User $user, Article $article): bool
    {
        return $user->isAdmin();
    }

    /** Only a draft that was never public: a published URL is unpublished instead, never deleted. */
    public function delete(User $user, Article $article): bool
    {
        return $user->isAdmin() && $article->published_at === null;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
