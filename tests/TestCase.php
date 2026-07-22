<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        // Safety net: this suite uses RefreshDatabase (migrate:fresh). Running it
        // against anything but the sqlite test database would wipe real data.
        // Check the resolved connection BEFORE Laravel boots — i.e. before any
        // migration can run. Run the suite with the sqlite env pinned, e.g.
        //   composer test    (see composer.json "test" script)
        $connection = $_SERVER['DB_CONNECTION'] ?? $_ENV['DB_CONNECTION'] ?? getenv('DB_CONNECTION') ?: null;

        if ($connection !== 'sqlite') {
            throw new RuntimeException(
                "Refusing to run tests: DB_CONNECTION is '".($connection ?? 'null')."', not 'sqlite'. ".
                'Run `composer test` (pins the sqlite test database).'
            );
        }

        parent::setUp();
    }
}
