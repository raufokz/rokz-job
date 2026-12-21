<?php

namespace App\Policies;

use App\Models\ArticleCategory;
use App\Models\User;

/** Topics are a fixed list (TaxonomySeeder): staff may rename and reorder them, not add or remove. */
class ArticleCategoryPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function view(User $user, ArticleCategory $category): bool
    {
        return $user->isAdmin();
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, ArticleCategory $category): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, ArticleCategory $category): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
