<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/*
| Pest-style tests in Feature/ and Unit/ get the app TestCase (which seeds roles)
| and a fresh database. Older class-based tests declare their own base class.
*/
pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature', 'Unit');
