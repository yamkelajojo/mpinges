<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The base test case provides everything Pest needs. Database transactions
| keep each test isolated. Uses an in-memory SQLite database.
|
*/

uses(TestCase::class, RefreshDatabase::class)->in('Feature', 'Unit');
