<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\CharterStatus;
use App\Enums\PowerInterestLevel;
use App\Enums\ProjectPhase;
use App\Enums\ProjectStatus;
use App\Models\Project;
use App\Models\ProjectCharter;
use App\Models\Stakeholder;
use App\Models\User;
use App\Services\AuditService;
use App\Services\PortfolioService;
use Illuminate\Database\Seeder;

class PortfolioDemoSeeder extends Seeder
{
    public function run(): void
    {
        (new PhaseTemplateSeeder)->run();
        (new UserSeeder)->run();

        $managers = User::query()->where('role', 'administrador')->orderBy('email')->get();
        if ($managers->isEmpty()) {
            return;
        }

        $portfolio = new PortfolioService(new AuditService);

        $samples = [
            ['code' => 'PRJ-001', 'name' => 'Portal de Titulación UTPL', 'phase' => ProjectPhase::Inicio, 'status' => ProjectStatus::Activo, 'budget' => 32000],
            ['code' => 'PRJ-002', 'name' => 'Sistema de Gestión Docente', 'phase' => ProjectPhase::Planificacion, 'status' => ProjectStatus::Activo, 'budget' => 48000],
            ['code' => 'PRJ-003', 'name' => 'App Móvil Campus Inteligente', 'phase' => ProjectPhase::Ejecucion, 'status' => ProjectStatus::Activo, 'budget' => 65000],
            ['code' => 'PRJ-004', 'name' => 'Integración Analítica Académica', 'phase' => ProjectPhase::SeguimientoControl, 'status' => ProjectStatus::EnPausa, 'budget' => 41000],
            ['code' => 'PRJ-005', 'name' => 'Migración Repositorio Institucional', 'phase' => ProjectPhase::Cierre, 'status' => ProjectStatus::Cerrado, 'budget' => 29000],
        ];

        foreach ($samples as $index => $sample) {
            /** @var User $manager */
            $manager = $managers[$index % $managers->count()];

            $project = Project::query()->firstOrCreate(
                ['code' => $sample['code']],
                [
                    'name' => $sample['name'],
                    'description' => 'Proyecto demostrativo del portafolio PMBOK 7.',
                    'sponsor_name' => 'Dirección de Tecnologías UTPL',
                    'manager_id' => (string) $manager->getKey(),
                    'status' => $sample['status'],
                    'current_phase' => $sample['phase'],
                    'planned_start_date' => '2026-10-01',
                    'planned_end_date' => '2027-03-31',
                    'budget_preliminary' => $sample['budget'],
                    'phases' => $portfolio->buildInitialPhases(),
                    'phase_transitions' => [],
                ],
            );

            if ($sample['code'] === 'PRJ-001') {
                ProjectCharter::query()->firstOrCreate(
                    ['project_id' => (string) $project->getKey()],
                    [
                        'objective' => 'Digitalizar integralmente el proceso de titulación académica.',
                        'business_justification' => 'Reducir tiempos de revisión y mejorar la trazabilidad institucional.',
                        'high_level_scope' => 'Portal web, gestión documental y notificaciones.',
                        'preliminary_budget' => (float) $sample['budget'],
                        'preliminary_start_date' => '2026-10-01',
                        'preliminary_end_date' => '2027-03-31',
                        'sponsor_name' => 'Dirección de Tecnologías UTPL',
                        'assumptions' => 'Disponibilidad del equipo académico.',
                        'constraints' => 'Cumplimiento WCAG 2.2 AA.',
                        'status' => CharterStatus::Borrador,
                    ],
                );

                Stakeholder::query()->firstOrCreate(
                    ['project_id' => (string) $project->getKey(), 'name' => 'Dirección Académica'],
                    [
                        'role' => 'Sponsor Funcional',
                        'organization' => 'UTPL',
                        'power_level' => PowerInterestLevel::Alto,
                        'interest_level' => PowerInterestLevel::Alto,
                        'engagement_strategy' => 'Comité quincenal de seguimiento.',
                        'contact_info' => 'academica@utpl.edu.ec',
                    ],
                );
            }
        }
    }
}
