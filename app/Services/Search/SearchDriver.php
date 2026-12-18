<?php

namespace App\Services\Search;

use App\Models\Job;
use Illuminate\Database\Eloquent\Builder;

/** How a keyword narrows and orders a job query. Swappable without touching callers. */
interface SearchDriver
{
    /**
     * @param  Builder<Job>  $query
     * @return Builder<Job>
     */
    public function matchKeyword(Builder $query, string $keyword): Builder;
}
