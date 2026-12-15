<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /** Hard stop: tests must never run against the dev database. */
    protected function refreshApplication(): void
    {
        parent::refreshApplication();

        $db = config('database.connections.'.config('database.default').'.database');
        if ($db !== 'ticket_api_test') {
            throw new \RuntimeException("Refusing to run tests against database '{$db}' (expected ticket_api_test).");
        }
    }
}
