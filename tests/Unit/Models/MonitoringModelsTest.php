<?php

declare(strict_types=1);

namespace Tests\Unit\Models;

use App\Enums\ChangeRequestStatus;
use App\Enums\HealthSignal;
use App\Enums\ProjectPhase;
use App\Enums\ProjectStatus;
use App\Enums\UserRole;
use App\Models\ChangeRequest;
use App\Models\EvmSnapshot;
use App\Models\LessonLearned;
use App\Models\Project;
use App\Models\User;
use Tests\Concerns\RefreshesMongoDatabase;
use Tests\TestCase;

class MonitoringModelsTest extends TestCase
{
    use RefreshesMongoDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->refreshMongoDatabase();
    }

    public function test_monitoring_models_and_enum_persist_accurately(): void
    {
        $manager = User::create([
            'name' => 'Gerente Control',
            'email' => 'ctrl@utpl.edu.ec',
            'password' => 'Clave123!',
            'role' => UserRole::Administrador,
            'is_active' => true,
        ]);

        $project = Project::create([
            'code' => 'PRJ-MON',
            'name' => 'Proyecto Monitoreo',
            'manager_id' => (string) $manager->getKey(),
            'status' => ProjectStatus::Activo,
            'current_phase' => ProjectPhase::SeguimientoControl,
        ]);

        $snapshot = EvmSnapshot::create([
            'project_id' => (string) $project->getKey(),
            'cutoff_date' => '2026-12-08',
            'baseline_version' => 1,
            'bac' => 10000.0,
            'planned_percent' => 50.0,
            'earned_percent' => 45.0,
            'pv' => 5000.0,
            'ev' => 4500.0,
            'ac' => 4000.0,
            'cv' => 500.0,
            'sv' => -500.0,
            'cpi' => 1.125,
            'spi' => 0.9,
            'eac' => 8888.89,
            'etc' => 4888.89,
            'vac' => 1111.11,
            'cost_signal' => HealthSignal::Verde,
            'schedule_signal' => HealthSignal::Amarillo,
            'overall_signal' => HealthSignal::Amarillo,
            'recorded_by_id' => (string) $manager->getKey(),
        ]);

        $cr = ChangeRequest::create([
            'project_id' => (string) $project->getKey(),
            'code' => 'SC-01',
            'title' => 'Integración SSO',
            'description' => 'Agregar SAML institucional',
            'justification' => 'Requisito auditoría',
            'impact_scope' => '+1 historia de usuario',
            'impact_schedule_days' => 5,
            'impact_cost' => 1500.0,
            'status' => ChangeRequestStatus::Pendiente,
            'requested_by_id' => (string) $manager->getKey(),
            'requested_by_name' => $manager->name,
        ]);

        $lesson = LessonLearned::create([
            'project_id' => (string) $project->getKey(),
            'phase' => ProjectPhase::SeguimientoControl->value,
            'category' => 'Pruebas',
            'situation' => 'Falta de datos semilla realistas',
            'lesson' => 'Definir seeders desde el sprint 1',
            'recommendation' => 'Mantener seeders sincronizados por spec',
            'author_name' => $manager->name,
            'recorded_by_id' => (string) $manager->getKey(),
        ]);

        $this->assertSame(1.125, $snapshot->cpi);
        $this->assertSame(HealthSignal::Amarillo, $snapshot->overall_signal);
        $this->assertSame(ChangeRequestStatus::Pendiente, $cr->status);
        $this->assertStringContainsString('Pendiente', ChangeRequestStatus::Pendiente->label());
        $this->assertSame('Pruebas', $lesson->category);
    }
}
