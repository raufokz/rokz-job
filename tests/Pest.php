<?php

use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/*
| Pest-style tests in Feature/ and Unit/ get the app TestCase (which seeds roles)
| and a fresh database. Older class-based tests declare their own base class.
*/
pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature', 'Unit');

// InnoDB FULLTEXT only sees committed rows, so search tests cannot run inside the
// RefreshDatabase transaction: they truncate the tables instead.
pest()->extend(TestCase::class)
    ->use(DatabaseTruncation::class)
    ->in('Search');
