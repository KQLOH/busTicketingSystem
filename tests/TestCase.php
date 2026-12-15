<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /** Hard stop: tests must never run against the dev database. */
    protected function refreshApplication(): void
    {
        parent::refreshApplication();

        $conn = config('database.default');
        $db   = config("database.connections.{$conn}.database");
        if ($conn !== 'sqlite' || $db !== ':memory:') {
            throw new \RuntimeException("Refusing to run tests against {$conn}/{$db} (expected in-memory sqlite).");
        }
    }
}
