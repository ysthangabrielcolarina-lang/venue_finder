<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    /**
     * Safety guard. Many tests wipe and rebuild the database (RefreshDatabase).
     * This runs before any of that, and stops everything unless the tests are
     * pointed at the separate test database. The real venue_finder data is never touched.
     */
    protected function refreshApplication()
    {
        parent::refreshApplication();

        $connection = config('database.default');
        $database = config("database.connections.{$connection}.database");

        if ($database !== 'venue_finder_test') {
            throw new RuntimeException(
                "Tests must use the venue_finder_test database, but they are pointed at '{$database}'. "
                .'Check the .env.testing file in the project root.'
            );
        }
    }
}