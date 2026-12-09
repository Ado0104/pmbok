<?php

declare(strict_types=1);

namespace Tests\Unit\Models;

use App\Enums\DeliverableAcceptanceStatus;
use App\Enums\IncidentOrigin;
use App\Enums\IncidentPriority;
use App\Enums\IncidentStatus;
use App\Enums\ProjectPhase;
use App\Enums\ProjectStatus;
use App\Enums\TaskStatus;
use App\Enums\UserRole;
use App\Models\ExecutionDeliverable;
use App\Models\ExecutionTask;
use App\Models\Project;
use App\Models\ProjectIncident;
use App\Models\User;
use Tests\Concerns\RefreshesMongoDatabase;
use Tests\TestCase;

class ExecutionModelsTest extends TestCase
{
    use RefreshesMongoDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->refreshMongoDatabase();
    }

    public function test_execution_enums_and_models_persist_correctly(): void
    {
        $manager = User::create([
            'name' => 'Gerente Eje',
            'email' => 'eje@utpl.edu.ec',
            'password' => 'Clave123!',
            'role' => UserRole::Administrador,
            'is_active' => true,
        ]);

        $project = Project::create([
            'code' => 'PRJ-E01',
            'name' => 'Proyecto Ejecución',
            'manager_id' => (string) $manager->getKey(),
            'status' => ProjectStatus::Activo,
            'current_phase' => ProjectPhase::Ejecucion,
        ]);

        $task = ExecutionTask::create([
            'project_id' => (string) $project->getKey(),
            'code' => 'TSK-01',
            'title' => 'Implementar API de pagos',
            'assignee_name' => 'Carlos Ruiz',
            'status' => TaskStatus::EnProgreso,
            'progress_percent' => 50,
            'estimated_cost' => 1200.0,
            'actual_hours' => 16.5,
            'actual_cost' => 660.0,
            'work_logs' => [],
        ]);

        $incident = ProjectIncident::create([
            'project_id' => (string) $project->getKey(),
            'code' => 'INC-01',
            'title' => 'Error de timeout en pasarela',
            'priority' => IncidentPriority::Alta,
            'origin' => IncidentOrigin::Cliente,
            'status' => IncidentStatus::Abierto,
            'assignee_name' => 'Carlos Ruiz',
        ]);

        $deliverable = ExecutionDeliverable::create([
            'project_id' => (string) $project->getKey(),
            'code' => 'ENT-01',
            'title' => 'Módulo de autenticación móvil',
            'status' => DeliverableAcceptanceStatus::EnTrabajo,
            'review_history' => [],
        ]);

        $this->assertSame(TaskStatus::EnProgreso, $task->status);
        $this->assertSame(660.0, $task->actual_cost);
        $this->assertTrue($incident->status->isOpen());
        $this->assertSame('Crítica', IncidentPriority::Critica->label());
        $this->assertSame(DeliverableAcceptanceStatus::EnTrabajo, $deliverable->status);
        $this->assertCount(4, TaskStatus::ordered());
    }
}
