<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Database\DatabaseManager;
use Throwable;
use Traversable;

class HealthCheckService
{
    public function __construct(
        private readonly DatabaseManager $db,
    ) {}

    /**
     * Evalúa el estado operativo de la aplicación y la conectividad con MongoDB.
     *
     * @return array{
     *     status: string,
     *     app_name: string,
     *     environment: string,
     *     version: string,
     *     checked_at: string,
     *     checks: array{
     *         app: array{status: string},
     *         database: array{status: string, driver: string, message: string}
     *     }
     * }
     */
    public function check(): array
    {
        $databaseCheck = $this->checkDatabase();
        $overallStatus = $databaseCheck['status'] === 'ok' ? 'ok' : 'degraded';

        return [
            'status' => $overallStatus,
            'app_name' => (string) config('app.name', 'Gestor de Proyectos PMBOK'),
            'environment' => (string) config('app.env', 'production'),
            'version' => (string) config('app.version', '0.1.0'),
            'checked_at' => now('UTC')->toIso8601String(),
            'checks' => [
                'app' => [
                    'status' => 'ok',
                ],
                'database' => $databaseCheck,
            ],
        ];
    }

    /**
     * @return array{status: string, driver: string, message: string}
     */
    private function checkDatabase(): array
    {
        $driver = (string) config('database.default', 'mongodb');

        try {
            $connection = $this->db->connection($driver);

            if (! method_exists($connection, 'getDatabase')) {
                return [
                    'status' => 'error',
                    'driver' => $driver,
                    'message' => 'El controlador de base de datos no expone acceso directo a MongoDB.',
                ];
            }

            $database = $connection->getDatabase();
            $pingResult = $this->extractFirstDocument($database->command(['ping' => 1]));

            if ((float) ($pingResult['ok'] ?? 0.0) !== 1.0) {
                return [
                    'status' => 'error',
                    'driver' => $driver,
                    'message' => 'MongoDB respondió con un estado no saludable.',
                ];
            }

            return [
                'status' => 'ok',
                'driver' => $driver,
                'message' => 'Conexión verificada con MongoDB.',
            ];
        } catch (Throwable) {
            return [
                'status' => 'error',
                'driver' => $driver,
                'message' => 'No fue posible conectar con MongoDB.',
            ];
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function extractFirstDocument(mixed $response): array
    {
        if (is_array($response)) {
            if (array_key_exists('ok', $response)) {
                return $response;
            }

            return isset($response[0]) ? $this->normalizeDocument($response[0]) : [];
        }

        if ($response instanceof Traversable) {
            foreach ($response as $document) {
                return $this->normalizeDocument($document);
            }
        }

        return [];
    }

    /**
     * @return array<string, mixed>
     */
    private function normalizeDocument(mixed $document): array
    {
        if (is_array($document)) {
            return $document;
        }

        if (is_object($document) && method_exists($document, 'getArrayCopy')) {
            /** @var array<string, mixed> $copy */
            $copy = $document->getArrayCopy();

            return $copy;
        }

        if (is_object($document)) {
            return get_object_vars($document);
        }

        return [];
    }
}
