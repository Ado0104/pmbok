<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Services\HealthCheckService;
use Illuminate\Database\DatabaseManager;
use Mockery;
use RuntimeException;
use Tests\TestCase;

class HealthCheckServiceTest extends TestCase
{
    public function test_check_returns_ok_when_mongodb_ping_succeeds(): void
    {
        $mongoDatabase = new class
        {
            /** @var array<int, array<string, int>> */
            public array $commands = [];

            /** @param array<string, int> $command */
            public function command(array $command): array
            {
                $this->commands[] = $command;

                return ['ok' => 1.0];
            }
        };

        $connection = new class($mongoDatabase)
        {
            public function __construct(private readonly object $database) {}

            public function getDatabase(): object
            {
                return $this->database;
            }
        };

        $dbManager = Mockery::mock(DatabaseManager::class);
        $dbManager->shouldReceive('connection')
            ->once()
            ->with('mongodb')
            ->andReturn($connection);

        $service = new HealthCheckService($dbManager);
        $result = $service->check();

        $this->assertSame('ok', $result['status']);
        $this->assertSame('ok', $result['checks']['app']['status']);
        $this->assertSame('ok', $result['checks']['database']['status']);
        $this->assertSame('mongodb', $result['checks']['database']['driver']);
        $this->assertSame([['ping' => 1]], $mongoDatabase->commands);
        $this->assertNotEmpty($result['checked_at']);
    }

    public function test_check_returns_degraded_without_leaking_credentials_when_mongodb_fails(): void
    {
        $dbManager = Mockery::mock(DatabaseManager::class);
        $dbManager->shouldReceive('connection')
            ->once()
            ->with('mongodb')
            ->andThrow(new RuntimeException('Failed to connect to mongodb://admin:supersecret@mongo:27017'));

        $service = new HealthCheckService($dbManager);
        $result = $service->check();

        $this->assertSame('degraded', $result['status']);
        $this->assertSame('ok', $result['checks']['app']['status']);
        $this->assertSame('error', $result['checks']['database']['status']);
        $this->assertSame('mongodb', $result['checks']['database']['driver']);
        $this->assertStringNotContainsString('supersecret', $result['checks']['database']['message']);
        $this->assertStringNotContainsString('mongodb://', $result['checks']['database']['message']);
        $this->assertSame('No fue posible conectar con MongoDB.', $result['checks']['database']['message']);
    }

    public function test_check_returns_degraded_when_ping_response_is_not_ok(): void
    {
        $mongoDatabase = new class
        {
            /** @param array<string, int> $command */
            public function command(array $command): array
            {
                return ['ok' => 0.0];
            }
        };

        $connection = new class($mongoDatabase)
        {
            public function __construct(private readonly object $database) {}

            public function getDatabase(): object
            {
                return $this->database;
            }
        };

        $dbManager = Mockery::mock(DatabaseManager::class);
        $dbManager->shouldReceive('connection')
            ->once()
            ->with('mongodb')
            ->andReturn($connection);

        $service = new HealthCheckService($dbManager);
        $result = $service->check();

        $this->assertSame('degraded', $result['status']);
        $this->assertSame('error', $result['checks']['database']['status']);
    }

    public function test_check_handles_traversable_cursor_with_bson_like_object(): void
    {
        $bsonDoc = new class
        {
            /** @return array<string, float> */
            public function getArrayCopy(): array
            {
                return ['ok' => 1.0];
            }
        };

        $mongoDatabase = new class($bsonDoc)
        {
            public function __construct(private readonly object $doc) {}

            /** @param array<string, int> $command */
            public function command(array $command): \ArrayIterator
            {
                return new \ArrayIterator([$this->doc]);
            }
        };

        $connection = new class($mongoDatabase)
        {
            public function __construct(private readonly object $database) {}

            public function getDatabase(): object
            {
                return $this->database;
            }
        };

        $dbManager = Mockery::mock(DatabaseManager::class);
        $dbManager->shouldReceive('connection')
            ->once()
            ->with('mongodb')
            ->andReturn($connection);

        $service = new HealthCheckService($dbManager);
        $result = $service->check();

        $this->assertSame('ok', $result['status']);
        $this->assertSame('ok', $result['checks']['database']['status']);
    }

    public function test_check_handles_traversable_with_stdclass_and_empty_array_responses(): void
    {
        $stdDoc = (object) ['ok' => 1];

        $mongoDatabase = new class($stdDoc)
        {
            public function __construct(private readonly object $doc) {}

            /** @param array<string, int> $command */
            public function command(array $command): \ArrayIterator
            {
                return new \ArrayIterator([$this->doc]);
            }
        };

        $connection = new class($mongoDatabase)
        {
            public function __construct(private readonly object $database) {}

            public function getDatabase(): object
            {
                return $this->database;
            }
        };

        $dbManager = Mockery::mock(DatabaseManager::class);
        $dbManager->shouldReceive('connection')->once()->with('mongodb')->andReturn($connection);

        $service = new HealthCheckService($dbManager);
        $this->assertSame('ok', $service->check()['status']);

        $emptyDb = new class
        {
            /** @param array<string, int> $command */
            public function command(array $command): array
            {
                return [['ok' => 1]];
            }
        };
        $emptyConn = new class($emptyDb)
        {
            public function __construct(private readonly object $database) {}

            public function getDatabase(): object
            {
                return $this->database;
            }
        };
        $dbManager2 = Mockery::mock(DatabaseManager::class);
        $dbManager2->shouldReceive('connection')->once()->with('mongodb')->andReturn($emptyConn);

        $service2 = new HealthCheckService($dbManager2);
        $this->assertSame('ok', $service2->check()['status']);
    }

    public function test_check_returns_degraded_when_connection_has_no_get_database_method(): void
    {
        $connection = new class {};

        $dbManager = Mockery::mock(DatabaseManager::class);
        $dbManager->shouldReceive('connection')
            ->once()
            ->with('mongodb')
            ->andReturn($connection);

        $service = new HealthCheckService($dbManager);
        $result = $service->check();

        $this->assertSame('degraded', $result['status']);
        $this->assertSame('error', $result['checks']['database']['status']);
    }
}
