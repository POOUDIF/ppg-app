<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

/**
 * Base test case for tests that need the Laravel app
 * but do NOT need database migrations (e.g., mocking, facades).
 *
 * Use this instead of Tests\TestCase when your tests don't
 * interact with the database to avoid SQLite migration errors.
 */
abstract class NoDatabaseTestCase extends BaseTestCase
{
    use CreatesApplication;
}
