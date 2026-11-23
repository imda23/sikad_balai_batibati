<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DatabaseConnectionTest extends TestCase
{
    public function test_testing_connects_to_a_dedicated_mysql_database(): void
    {
        $this->assertTrue($this->app->environment('testing'));

        $connection = DB::connection();

        $this->assertSame('mysql', $connection->getDriverName());

        $metadata = $connection->selectOne('SELECT DATABASE() AS database_name, VERSION() AS server_version');

        $this->assertNotNull($metadata);
        $this->assertSame($connection->getDatabaseName(), $metadata->database_name);
        $this->assertStringEndsWith('_testing', $metadata->database_name);
        $this->assertStringNotContainsStringIgnoringCase('MariaDB', $metadata->server_version);
    }
}
