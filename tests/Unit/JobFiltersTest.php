<?php

use App\Enums\RemoteType;
use App\Services\Search\JobFilters;

it('reads valid filters and writes them back in a fixed order', function () {
    $filters = JobFilters::fromArray([
        'with_salary' => '1', 'city' => 'lahore', 'q' => '  laravel   developer ', 'mode' => 'remote',
        'salary_min' => '80000', 'posted' => '7d', 'verified' => 'on', 'type' => 'full-time',
    ]);

    expect($filters->mode)->toBe(RemoteType::REMOTE)
        ->and($filters->toQuery())->toBe([
            'q' => 'laravel developer', 'city' => 'lahore', 'type' => 'full-time', 'mode' => 'remote',
            'salary_min' => 80000, 'posted' => '7d', 'verified' => 1, 'with_salary' => 1,
        ])
        ->and($filters->activeFilterCount())->toBe(7);
});

it('drops malformed values instead of failing', function () {
    $filters = JobFilters::fromArray([
        'q' => ['array'], 'city' => 'Lahore!', 'mode' => 'moon', 'salary_min' => '-5',
        'posted' => '1y', 'verified' => 'yes please', 'category' => str_repeat('a', 101),
    ]);

    expect($filters->isEmpty())->toBeTrue();
});

it('caps the keyword length', function () {
    expect(mb_strlen(JobFilters::fromArray(['q' => str_repeat('x', 300)])->q))->toBe(100);
});
