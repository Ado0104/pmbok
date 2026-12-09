<?php

declare(strict_types=1);

namespace Tests\Unit\Models;

use App\Enums\BaselineStatus;
use App\Enums\DevelopmentApproach;
use App\Enums\ProjectPhase;
use App\Enums\ProjectStatus;
use App\Enums\RaciRole;
use App\Enums\RiskStatus;
use App\Enums\UserRole;
use App\Models\BaselineVersion;
use App\Models\Project;
use App\Models\ProjectPlan;
use App\Models\ProjectRisk;
use App\Models\User;
use Tests\Concerns\RefreshesMongoDatabase;
use Tests\TestCase;

class PlanningModelsTest extends TestCase
{
    use RefreshesMongoDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->refreshMongoDatabase();
    }

    public function test_enums_expose_spanish_labels_and_helpers(): void
    {
        $this->assertStringContainsString('Híbrido', DevelopmentApproach::Hibrido->label());
        $this->assertStringContainsString('Backlog', DevelopmentApproach::Agil->scopeArtifactLabel());
        $this->assertStringContainsString('congelada', BaselineStatus::Aprobada->label());
        $this->assertTrue(RiskStatus::Identificado->isOpen());
        $this->assertFalse(RiskStatus::Cerrado->isOpen());
        $this->assertStringContainsString('Aprobador', RaciRole::Accountable->label());
    }

    public function test_project_plan_and_baseline_version_persist_and_compute_bac(): void
    {
        $manager = User::create([
            'name' => 'Gerente Plan',
            'email' => 'plan@utpl.edu.ec',
            'password' => 'Secret123!',
            'role' => UserRole::Administrador,
            'is_active' => true,
        ]);

        $project = Project::create([
            'code' => 'PRJ-P01',
            'name' => 'Proyecto Planificación',
            'manager_id' => (string) $manager->getKey(),
            'status' => ProjectStatus::Activo,
            'current_phase' => ProjectPhase::Planificacion,
        ]);

        $plan = ProjectPlan::create([
            'project_id' => (string) $project->getKey(),
            'development_approach' => DevelopmentApproach::Hibrido,
            'approach_rationale' => 'Arquitectura incremental con hitos contractuales.',
            'budget_items' => [
                ['code' => 'B-01', 'category' => 'Talento humano', 'description' => 'Equipo núcleo', 'planned_amount' => 18500.5],
                ['code' => 'B-02', 'category' => 'Infraestructura', 'description' => 'Servidores y CI', 'planned_amount' => 4200.25],
            ],
            'baseline_status' => BaselineStatus::Borrador,
            'current_baseline_version' => 0,
        ]);

        $this->assertFalse($plan->isFrozen());
        $this->assertSame(22700.75, $plan->totalBudgetAtCompletion());
        $this->assertSame((string) $project->getKey(), (string) $plan->project?->getKey());

        $plan->baseline_status = BaselineStatus::Aprobada;
        $plan->current_baseline_version = 1;
        $plan->save();

        $this->assertTrue($plan->fresh()?->isFrozen());

        $version = BaselineVersion::create([
            'project_id' => (string) $project->getKey(),
            'version' => 1,
            'reason' => 'Aprobación inicial',
            'approved_by_id' => (string) $manager->getKey(),
            'approved_at' => now()->toIso8601String(),
            'scope_snapshot' => ['items' => []],
            'schedule_snapshot' => ['activities' => []],
            'cost_snapshot' => ['total_bac' => 22700.75],
        ]);

        $this->assertSame(1, $version->version);
        $this->assertSame(22700.75, $version->cost_snapshot['total_bac']);
    }

    public function test_project_risk_computes_severity_and_band_accurately(): void
    {
        $this->assertSame(20, ProjectRisk::calculateSeverity(4, 5));

        $critical = new ProjectRisk(['probability' => 4, 'impact' => 5, 'severity' => 20]);
        $high = new ProjectRisk(['probability' => 3, 'impact' => 4, 'severity' => 12]);
        $medium = new ProjectRisk(['probability' => 2, 'impact' => 3, 'severity' => 6]);
        $low = new ProjectRisk(['probability' => 1, 'impact' => 3, 'severity' => 3]);

        $this->assertSame('Crítico', $critical->severityBand());
        $this->assertTrue($critical->isHighSeverity());
        $this->assertSame('Alto', $high->severityBand());
        $this->assertTrue($high->isHighSeverity());
        $this->assertSame('Medio', $medium->severityBand());
        $this->assertFalse($medium->isHighSeverity());
        $this->assertSame('Bajo', $low->severityBand());
    }
}
