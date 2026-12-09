<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Services\HealthCheckService;
use Mockery;
use Tests\TestCase;

class HealthEndpointTest extends TestCase
{
    public function test_health_endpoint_returns_200_when_system_is_healthy(): void
    {
        $mock = Mockery::mock(HealthCheckService::class);
        $mock->shouldReceive('check')->once()->andReturn([
            'status' => 'ok',
            'app_name' => 'Gestor de Proyectos PMBOK',
            'environment' => 'testing',
            'version' => '0.1.0',
            'checked_at' => '2026-12-06T15:45:00+00:00',
            'checks' => [
                'app' => ['status' => 'ok'],
                'database' => [
                    'status' => 'ok',
                    'driver' => 'mongodb',
                    'message' => 'Conexión verificada con MongoDB.',
                ],
            ],
        ]);
        $this->app->instance(HealthCheckService::class, $mock);

        $response = $this->getJson('/health');

        $response->assertStatus(200)
            ->assertJsonPath('status', 'ok')
            ->assertJsonPath('checks.app.status', 'ok')
            ->assertJsonPath('checks.database.status', 'ok')
            ->assertJsonPath('checks.database.driver', 'mongodb');
    }

    public function test_health_endpoint_returns_503_when_database_is_degraded(): void
    {
        $mock = Mockery::mock(HealthCheckService::class);
        $mock->shouldReceive('check')->once()->andReturn([
            'status' => 'degraded',
            'app_name' => 'Gestor de Proyectos PMBOK',
            'environment' => 'testing',
            'version' => '0.1.0',
            'checked_at' => '2026-12-06T15:45:00+00:00',
            'checks' => [
                'app' => ['status' => 'ok'],
                'database' => [
                    'status' => 'error',
                    'driver' => 'mongodb',
                    'message' => 'No fue posible conectar con MongoDB.',
                ],
            ],
        ]);
        $this->app->instance(HealthCheckService::class, $mock);

        $response = $this->getJson('/health');

        $response->assertStatus(503)
            ->assertJsonPath('status', 'degraded')
            ->assertJsonPath('checks.database.status', 'error');
    }

    public function test_home_page_renders_spanish_accessible_status_view(): void
    {
        $mock = Mockery::mock(HealthCheckService::class);
        $mock->shouldReceive('check')->once()->andReturn([
            'status' => 'ok',
            'app_name' => 'Gestor de Proyectos PMBOK',
            'environment' => 'testing',
            'version' => '0.1.0',
            'checked_at' => '2026-12-06T15:45:00+00:00',
            'checks' => [
                'app' => ['status' => 'ok'],
                'database' => [
                    'status' => 'ok',
                    'driver' => 'mongodb',
                    'message' => 'Conexión verificada con MongoDB.',
                ],
            ],
        ]);
        $this->app->instance(HealthCheckService::class, $mock);

        $response = $this->get('/');

        $response->assertStatus(200)
            ->assertSee('lang="es"', false)
            ->assertSee('Saltar al contenido principal')
            ->assertSee('Estado del sistema')
            ->assertSee('Operativo')
            ->assertSee('Inicio')
            ->assertSee('Planificación')
            ->assertSee('Ejecución')
            ->assertSee('Seguimiento y control')
            ->assertSee('Cierre');
    }
}
