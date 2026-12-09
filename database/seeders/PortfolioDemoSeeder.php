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
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;

class PortfolioDemoSeeder extends Seeder
{
    public function run(): void
    {
        (new PhaseTemplateSeeder)->run();
        (new UserSeeder)->run();

        $pmo = User::query()->where('role', 'superadmin')->first();
        $managers = User::query()->where('role', 'administrador')->orderBy('email')->get();
        if ($managers->isEmpty()) {
            return;
        }

        $portfolio = new PortfolioService(new AuditService);
        $now = CarbonImmutable::now('UTC');

        $samples = [
            [
                'code' => 'PRJ-001',
                'name' => 'Portal de Titulación UTPL',
                'phase' => ProjectPhase::Inicio,
                'status' => ProjectStatus::Activo,
                'budget' => 32000,
                'days_ago' => 4,
                'transitions' => [],
            ],
            [
                'code' => 'PRJ-002',
                'name' => 'Sistema de Gestión Docente',
                'phase' => ProjectPhase::Planificacion,
                'status' => ProjectStatus::Activo,
                'budget' => 48000,
                'days_ago' => 22,
                'transitions' => [[
                    'from_phase' => ProjectPhase::Inicio->value,
                    'to_phase' => ProjectPhase::Planificacion->value,
                    'action' => 'approved',
                    'decided_by_id' => (string) ($pmo?->getKey() ?? 'pmo'),
                    'decided_by_name' => $pmo?->name ?? 'Líder PMO',
                    'decided_at' => $now->subDays(22)->toIso8601String(),
                    'comment' => 'Inicio aprobado hacia Planificación.',
                ]],
            ],
            [
                'code' => 'PRJ-003',
                'name' => 'App Móvil Campus Inteligente',
                'phase' => ProjectPhase::Ejecucion,
                'status' => ProjectStatus::Activo,
                'budget' => 65000,
                'days_ago' => 6,
                'transitions' => [[
                    'from_phase' => ProjectPhase::Planificacion->value,
                    'to_phase' => ProjectPhase::Ejecucion->value,
                    'action' => 'approved',
                    'decided_by_id' => (string) ($pmo?->getKey() ?? 'pmo'),
                    'decided_by_name' => $pmo?->name ?? 'Líder PMO',
                    'decided_at' => $now->subDays(6)->toIso8601String(),
                    'comment' => 'Planificación aprobada hacia Ejecución.',
                ]],
            ],
            [
                'code' => 'PRJ-004',
                'name' => 'Integración Analítica Académica',
                'phase' => ProjectPhase::SeguimientoControl,
                'status' => ProjectStatus::EnPausa,
                'budget' => 41000,
                'days_ago' => 34,
                'transitions' => [[
                    'from_phase' => ProjectPhase::Ejecucion->value,
                    'to_phase' => ProjectPhase::SeguimientoControl->value,
                    'action' => 'approved',
                    'decided_by_id' => (string) ($pmo?->getKey() ?? 'pmo'),
                    'decided_by_name' => $pmo?->name ?? 'Líder PMO',
                    'decided_at' => $now->subDays(34)->toIso8601String(),
                    'comment' => 'Paso a seguimiento y control.',
                ]],
            ],
            [
                'code' => 'PRJ-005',
                'name' => 'Migración Repositorio Institucional',
                'phase' => ProjectPhase::Cierre,
                'status' => ProjectStatus::Cerrado,
                'budget' => 29000,
                'days_ago' => 2,
                'transitions' => [[
                    'from_phase' => ProjectPhase::SeguimientoControl->value,
                    'to_phase' => ProjectPhase::Cierre->value,
                    'action' => 'approved',
                    'decided_by_id' => (string) ($pmo?->getKey() ?? 'pmo'),
                    'decided_by_name' => $pmo?->name ?? 'Líder PMO',
                    'decided_at' => $now->subDays(2)->toIso8601String(),
                    'comment' => 'Cierre formal aprobado.',
                ]],
            ],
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
                    'phase_transitions' => $sample['transitions'],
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
