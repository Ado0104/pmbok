<?php

declare(strict_types=1);

namespace Tests\Unit\Models;

use App\Enums\CharterStatus;
use App\Enums\PowerInterestLevel;
use App\Enums\ProjectPhase;
use App\Enums\ProjectStatus;
use App\Enums\StakeholderQuadrant;
use App\Models\Project;
use App\Models\ProjectCharter;
use App\Models\Stakeholder;
use Tests\Concerns\RefreshesMongoDatabase;
use Tests\TestCase;

class InitiationModelsTest extends TestCase
{
    use RefreshesMongoDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->refreshMongoDatabase();
    }

    public function test_stakeholder_quadrant_maps_all_power_and_interest_combinations(): void
    {
        $this->assertSame(
            StakeholderQuadrant::GestionarCerca,
            StakeholderQuadrant::fromLevels(PowerInterestLevel::Alto, PowerInterestLevel::Alto),
        );
        $this->assertSame(
            StakeholderQuadrant::MantenerSatisfecho,
            StakeholderQuadrant::fromLevels(PowerInterestLevel::Alto, PowerInterestLevel::Bajo),
        );
        $this->assertSame(
            StakeholderQuadrant::MantenerInformado,
            StakeholderQuadrant::fromLevels(PowerInterestLevel::Bajo, PowerInterestLevel::Alto),
        );
        $this->assertSame(
            StakeholderQuadrant::Monitorear,
            StakeholderQuadrant::fromLevels(PowerInterestLevel::Bajo, PowerInterestLevel::Bajo),
        );
    }

    public function test_charter_and_stakeholder_persist_and_relate_to_project(): void
    {
        $project = Project::create([
            'code' => 'PRJ-INI-1',
            'name' => 'Sistema Inicio',
            'manager_id' => 'mgr-1',
            'status' => ProjectStatus::Activo,
            'current_phase' => ProjectPhase::Inicio,
        ]);

        $charter = ProjectCharter::create([
            'project_id' => (string) $project->getKey(),
            'objective' => 'Implementar portal académico',
            'business_justification' => 'Reducir tiempos de trámite',
            'high_level_scope' => 'Módulos web y API',
            'preliminary_budget' => 30000,
            'preliminary_start_date' => '2026-12-10',
            'preliminary_end_date' => '2027-04-30',
            'sponsor_name' => 'Decanato TI',
            'assumptions' => 'Equipo asignado a tiempo completo',
            'constraints' => 'Presupuesto tope 30k',
            'status' => CharterStatus::Borrador,
        ]);

        $stakeholder = Stakeholder::create([
            'project_id' => (string) $project->getKey(),
            'name' => 'Dra. María López',
            'role' => 'Sponsor Ejecutivo',
            'organization' => 'Vicerrectorado',
            'power_level' => PowerInterestLevel::Alto,
            'interest_level' => PowerInterestLevel::Alto,
            'engagement_strategy' => 'Reuniones quincenales de seguimiento',
            'contact_info' => 'mlopez@utpl.edu.ec',
        ]);

        $this->assertSame(CharterStatus::Borrador, $charter->status);
        $this->assertSame('Borrador', $charter->status->label());
        $this->assertSame((string) $project->getKey(), (string) $charter->project?->getKey());
        $this->assertSame(StakeholderQuadrant::GestionarCerca, $stakeholder->quadrant());
        $this->assertSame('Gestionar de cerca', $stakeholder->quadrant()->label());
    }
}
