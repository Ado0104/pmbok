<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class EnsureMongoIndexesTest extends TestCase
{
    public function test_command_creates_expected_mongodb_indexes(): void
    {
        $this->artisan('mongodb:ensure-indexes')
            ->assertSuccessful();

        $connection = DB::connection('mongodb');
        $this->assertTrue(method_exists($connection, 'getDatabase'));

        $database = $connection->getDatabase();
        $userIndexes = [];
        foreach ($database->selectCollection('users')->listIndexes() as $index) {
            $userIndexes[] = $index->getName();
        }

        $this->assertContains('email_unique', $userIndexes);
    }
}
