<?php

namespace App\Services\Search;

use Illuminate\Database\Eloquent\Builder;

/**
 * MVP driver: MySQL/MariaDB FULLTEXT in boolean mode over title, description and requirements.
 * Every word must match (as a prefix), results ordered by relevance.
 * Words under the server's minimum token size (3) cannot be in the index, so those
 * fall back to a title LIKE: "QA" and "UI" still find something.
 */
class MysqlFulltextDriver implements SearchDriver
{
    private const COLUMNS = 'jobs.title, jobs.description, jobs.requirements';

    private const MIN_TOKEN = 3;

    public function matchKeyword(Builder $query, string $keyword): Builder
    {
        $words = $this->words($keyword);
        $long = array_values(array_filter($words, fn (string $w) => mb_strlen($w) >= self::MIN_TOKEN));
        $short = array_values(array_filter($words, fn (string $w) => mb_strlen($w) < self::MIN_TOKEN));

        foreach ($short as $word) {
            $query->where('jobs.title', 'like', '%'.$this->escapeLike($word).'%');
        }

        if ($long === []) {
            return $query;
        }

        $boolean = implode(' ', array_map(fn (string $w) => '+'.$w.'*', $long));

        return $query
            ->whereRaw('MATCH ('.self::COLUMNS.') AGAINST (? IN BOOLEAN MODE)', [$boolean])
            ->orderByRaw('MATCH ('.self::COLUMNS.') AGAINST (? IN BOOLEAN MODE) DESC', [$boolean]);
    }

    /**
     * Letters and digits only: boolean-mode operators typed by a visitor are dropped.
     *
     * @return list<string>
     */
    private function words(string $keyword): array
    {
        $clean = preg_replace('/[^\p{L}\p{N}]+/u', ' ', mb_strtolower($keyword)) ?? '';

        return array_slice(array_values(array_unique(array_filter(explode(' ', $clean)))), 0, 8);
    }

    private function escapeLike(string $value): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $value);
    }
}
