<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\BaselineStatus;
use App\Enums\ChangeRequestStatus;
use App\Enums\CharterStatus;
use App\Enums\DeliverableAcceptanceStatus;
use App\Enums\DevelopmentApproach;
use App\Enums\HealthSignal;
use App\Enums\IncidentOrigin;
use App\Enums\IncidentPriority;
use App\Enums\IncidentStatus;
use App\Enums\PowerInterestLevel;
use App\Enums\ProjectPhase;
use App\Enums\ProjectStatus;
use App\Enums\RiskStatus;
use App\Enums\TaskStatus;
use App\Models\BaselineVersion;
use App\Models\ChangeRequest;
use App\Models\EvmSnapshot;
use App\Models\ExecutionDeliverable;
use App\Models\ExecutionTask;
use App\Models\LessonLearned;
use App\Models\Project;
use App\Models\ProjectCharter;
use App\Models\ProjectClosure;
use App\Models\ProjectIncident;
use App\Models\ProjectPlan;
use App\Models\ProjectRisk;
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

            if ($sample['code'] === 'PRJ-002') {
                ProjectPlan::query()->firstOrCreate(
                    ['project_id' => (string) $project->getKey()],
                    [
                        'development_approach' => DevelopmentApproach::Hibrido,
                        'approach_rationale' => 'Iteraciones quincenales con hitos institucionales trimestrales.',
                        'scope_items' => [
                            ['code' => 'EDT-1', 'title' => 'Gestión de carga horaria docente', 'type' => 'wbs', 'parent_code' => null, 'estimated_hours' => 120, 'planned_cost' => 18000],
                            ['code' => 'EDT-2', 'title' => 'Reportes académicos y alertas', 'type' => 'story', 'parent_code' => 'EDT-1', 'estimated_hours' => 80, 'planned_cost' => 12000],
                        ],
                        'schedule_activities' => [
                            ['code' => 'ACT-1', 'name' => 'Modelado de datos académicos', 'start_date' => '2026-10-15', 'end_date' => '2026-11-10', 'dependency_code' => null, 'is_milestone' => false, 'scope_item_code' => 'EDT-1'],
                            ['code' => 'H-1', 'name' => 'Revisión de línea base docente', 'start_date' => '2026-11-11', 'end_date' => '2026-11-11', 'dependency_code' => 'ACT-1', 'is_milestone' => true, 'scope_item_code' => 'EDT-1'],
                        ],
                        'budget_items' => [
                            ['code' => 'PRE-01', 'category' => 'Ingeniería', 'description' => 'Desarrollo backend y vistas', 'planned_amount' => 36000],
                            ['code' => 'PRE-02', 'category' => 'Calidad', 'description' => 'Pruebas automatizadas y accesibilidad', 'planned_amount' => 12000],
                        ],
                        'raci_entries' => [
                            ['deliverable_or_activity' => 'EDT-1', 'role_name' => 'Líder Técnico', 'responsible_name' => $manager->name, 'raci' => 'A'],
                        ],
                        'communication_plans' => [
                            ['audience' => 'Vicerrectorado', 'channel' => 'Comité mensual', 'frequency' => 'Mensual', 'owner' => $manager->name, 'content_purpose' => 'Avance frente a hitos'],
                        ],
                        'quality_criteria' => [
                            ['deliverable_name' => 'Portal Docente', 'metric' => 'Cobertura de pruebas', 'acceptance_criteria' => '>= 80% y conformidad WCAG AA', 'verification_method' => 'Pipeline CI'],
                        ],
                        'baseline_status' => BaselineStatus::Borrador,
                        'current_baseline_version' => 0,
                    ],
                );

                ProjectRisk::query()->firstOrCreate(
                    ['project_id' => (string) $project->getKey(), 'code' => 'RSK-01'],
                    [
                        'title' => 'Cambios normativos en calendario académico',
                        'category' => 'Alcance',
                        'probability' => 3,
                        'impact' => 4,
                        'severity' => 12,
                        'response_strategy' => 'Mitigar parametrizando reglas de calendario por período.',
                        'owner_name' => $manager->name,
                        'triggers' => 'Resolución del consejo académico',
                        'status' => RiskStatus::Identificado,
                    ],
                );
            }

            if ($sample['code'] === 'PRJ-003') {
                $plan3 = ProjectPlan::query()->firstOrCreate(
                    ['project_id' => (string) $project->getKey()],
                    [
                        'development_approach' => DevelopmentApproach::Agil,
                        'approach_rationale' => 'Entregas continuas móviles con retrospectivas quincenales.',
                        'scope_items' => [
                            ['code' => 'EP-1', 'title' => 'Autenticación y perfil campus', 'type' => 'epic', 'parent_code' => null, 'estimated_hours' => 140, 'planned_cost' => 25000],
                            ['code' => 'ST-2', 'title' => 'Notificaciones de clases y eventos', 'type' => 'story', 'parent_code' => 'EP-1', 'estimated_hours' => 160, 'planned_cost' => 40000],
                        ],
                        'schedule_activities' => [
                            ['code' => 'SP-1', 'name' => 'Sprint 1 · Autenticación móvil', 'start_date' => '2026-10-05', 'end_date' => '2026-11-05', 'dependency_code' => null, 'is_milestone' => false, 'scope_item_code' => 'EP-1'],
                            ['code' => 'SP-2', 'name' => 'Sprint 2 · Módulo notificaciones', 'start_date' => '2026-11-06', 'end_date' => '2026-12-20', 'dependency_code' => 'SP-1', 'is_milestone' => false, 'scope_item_code' => 'ST-2'],
                        ],
                        'budget_items' => [
                            ['code' => 'PRE-01', 'category' => 'Desarrollo Móvil', 'description' => 'Equipo iOS/Android', 'planned_amount' => 50000],
                            ['code' => 'PRE-02', 'category' => 'Cloud y Push', 'description' => 'Infraestructura y mensajería', 'planned_amount' => 15000],
                        ],
                        'raci_entries' => [
                            ['deliverable_or_activity' => 'EP-1', 'role_name' => 'Product Owner', 'responsible_name' => $manager->name, 'raci' => 'A'],
                        ],
                        'communication_plans' => [
                            ['audience' => 'Estudiantes piloto', 'channel' => 'Demo de Sprint', 'frequency' => 'Quincenal', 'owner' => $manager->name, 'content_purpose' => 'Validación de incremento'],
                        ],
                        'quality_criteria' => [
                            ['deliverable_name' => 'App Campus', 'metric' => 'Tasa de fallos', 'acceptance_criteria' => '< 1% en pruebas piloto', 'verification_method' => 'Suite QA + telemetría'],
                        ],
                        'baseline_status' => BaselineStatus::Aprobada,
                        'current_baseline_version' => 1,
                        'baseline_approved_at' => $now->subDays(7)->toIso8601String(),
                        'baseline_approved_by_id' => (string) $manager->getKey(),
                        'baseline_approval_comment' => 'Líneas base aprobadas para Ejecución.',
                    ],
                );

                BaselineVersion::query()->firstOrCreate(
                    ['project_id' => (string) $project->getKey(), 'version' => 1],
                    [
                        'reason' => 'Aprobación inicial de Planificación',
                        'approved_by_id' => (string) $manager->getKey(),
                        'approved_at' => $now->subDays(7)->toIso8601String(),
                        'change_request_id' => null,
                        'scope_snapshot' => ['development_approach' => DevelopmentApproach::Agil->value, 'items' => $plan3->scope_items ?? []],
                        'schedule_snapshot' => ['start_date' => '2026-10-05', 'end_date' => '2026-12-20', 'total_days' => 77, 'activities' => $plan3->schedule_activities ?? []],
                        'cost_snapshot' => ['items' => $plan3->budget_items ?? [], 'total_bac' => 65000.0],
                    ],
                );

                ExecutionTask::query()->firstOrCreate(
                    ['project_id' => (string) $project->getKey(), 'code' => 'TSK-01'],
                    [
                        'title' => 'Autenticación biométrica e institucional',
                        'assignee_name' => $manager->name,
                        'status' => TaskStatus::Completada,
                        'progress_percent' => 100,
                        'scope_item_code' => 'EP-1',
                        'schedule_activity_code' => 'SP-1',
                        'estimated_cost' => 24000.0,
                        'actual_hours' => 136.0,
                        'actual_cost' => 23200.0,
                        'work_logs' => [
                            ['logged_at' => $now->subDays(4)->toIso8601String(), 'worker_name' => $manager->name, 'hours' => 136.0, 'cost' => 23200.0, 'note' => 'Sprint 1 completado'],
                        ],
                    ],
                );

                ExecutionTask::query()->firstOrCreate(
                    ['project_id' => (string) $project->getKey(), 'code' => 'TSK-02'],
                    [
                        'title' => 'Servicio push de notificaciones académicas',
                        'assignee_name' => $manager->name,
                        'status' => TaskStatus::EnProgreso,
                        'progress_percent' => 55,
                        'scope_item_code' => 'ST-2',
                        'schedule_activity_code' => 'SP-2',
                        'estimated_cost' => 18000.0,
                        'actual_hours' => 64.0,
                        'actual_cost' => 9800.0,
                        'work_logs' => [
                            ['logged_at' => $now->subDays(2)->toIso8601String(), 'worker_name' => $manager->name, 'hours' => 64.0, 'cost' => 9800.0, 'note' => 'Avance parcial Sprint 2'],
                        ],
                    ],
                );

                ProjectIncident::query()->firstOrCreate(
                    ['project_id' => (string) $project->getKey(), 'code' => 'INC-01'],
                    [
                        'title' => 'Latencia intermitente en notificaciones iOS',
                        'description' => 'Retraso puntual en dispositivos antiguos durante horas pico.',
                        'priority' => IncidentPriority::Media,
                        'origin' => IncidentOrigin::Cliente,
                        'status' => IncidentStatus::EnAtencion,
                        'assignee_name' => $manager->name,
                    ],
                );

                ExecutionDeliverable::query()->firstOrCreate(
                    ['project_id' => (string) $project->getKey(), 'code' => 'ENT-01'],
                    [
                        'title' => 'Módulo de acceso móvil UTPL',
                        'acceptance_criteria' => 'Login institucional en < 2 segundos.',
                        'status' => DeliverableAcceptanceStatus::Aceptado,
                        'submitted_at' => $now->subDays(3)->toIso8601String(),
                        'client_name' => 'Dirección de Tecnologías UTPL',
                        'accepted_at' => $now->subDays(2)->toIso8601String(),
                        'review_history' => [
                            ['action' => 'aceptado', 'actor_name' => $manager->name, 'client_name' => 'Dirección de Tecnologías UTPL', 'comment' => 'Validado en piloto.', 'recorded_at' => $now->subDays(2)->toIso8601String()],
                        ],
                    ],
                );
            }

            if ($sample['code'] === 'PRJ-004') {
                BaselineVersion::query()->firstOrCreate(
                    ['project_id' => (string) $project->getKey(), 'version' => 1],
                    [
                        'reason' => 'Línea base inicial analítica',
                        'approved_by_id' => (string) $manager->getKey(),
                        'approved_at' => $now->subDays(40)->toIso8601String(),
                        'scope_snapshot' => ['items' => [['code' => 'EDT-1', 'title' => 'ETL Académico']]],
                        'schedule_snapshot' => ['total_days' => 90],
                        'cost_snapshot' => ['total_bac' => 41000.0],
                    ],
                );

                EvmSnapshot::query()->firstOrCreate(
                    ['project_id' => (string) $project->getKey(), 'cutoff_date' => $now->toDateString()],
                    [
                        'baseline_version' => 1,
                        'bac' => 41000.0,
                        'planned_percent' => 70.0,
                        'earned_percent' => 52.0,
                        'pv' => 28700.0,
                        'ev' => 21320.0,
                        'ac' => 27500.0,
                        'cv' => -6180.0,
                        'sv' => -7380.0,
                        'cpi' => 0.7753,
                        'spi' => 0.7429,
                        'eac' => 52882.75,
                        'etc' => 25382.75,
                        'vac' => -11882.75,
                        'cost_signal' => HealthSignal::Rojo,
                        'schedule_signal' => HealthSignal::Rojo,
                        'overall_signal' => HealthSignal::Rojo,
                        'notes' => 'Desviación crítica de costo y cronograma por bloqueo ETL.',
                        'recorded_by_id' => (string) $manager->getKey(),
                    ],
                );

                ChangeRequest::query()->firstOrCreate(
                    ['project_id' => (string) $project->getKey(), 'code' => 'SC-01'],
                    [
                        'title' => 'Reajuste de alcance ETL de cohortes',
                        'description' => 'Priorizar indicadores obligatorios de deserción antes de reportes históricos.',
                        'justification' => 'Recuperar SPI y controlar EAC.',
                        'impact_scope' => 'Reordenamiento de fase 2 ETL',
                        'impact_schedule_days' => 12,
                        'impact_cost' => 3500.0,
                        'status' => ChangeRequestStatus::Pendiente,
                        'requested_by_id' => (string) $manager->getKey(),
                        'requested_by_name' => $manager->name,
                    ],
                );

                LessonLearned::query()->firstOrCreate(
                    ['project_id' => (string) $project->getKey(), 'category' => 'Integración de datos'],
                    [
                        'phase' => ProjectPhase::SeguimientoControl->value,
                        'situation' => 'Esquemas heterogéneos retrasaron el ETL inicial.',
                        'lesson' => 'Validar contratos de datos desde Planificación.',
                        'recommendation' => 'Incorporar pruebas de contrato automatizadas.',
                        'author_name' => $manager->name,
                        'recorded_by_id' => (string) $manager->getKey(),
                    ],
                );
            }

            if ($sample['code'] === 'PRJ-005') {
                ProjectClosure::query()->firstOrCreate(
                    ['project_id' => (string) $project->getKey()],
                    [
                        'executive_summary' => 'Migración institucional completada con cero pérdida documental.',
                        'scope_comparison' => '100% de repositorios migrados conforme a EDT.',
                        'schedule_comparison' => 'Entregado 3 días antes del hito comprometido.',
                        'cost_comparison' => 'Ejecutado al 96% del presupuesto BAC ($27,840.00 / $29,000.00).',
                        'quality_comparison' => 'Auditoría de integridad 100% aprobada.',
                        'client_satisfaction_score' => 5,
                        'lessons_consolidated' => 'Automatizar verificación de hashes antes del corte de producción.',
                        'formal_acceptance_by' => 'Dirección de Tecnologías UTPL',
                        'status' => 'cerrado',
                        'approved_by_id' => (string) ($pmo?->getKey() ?? 'pmo'),
                        'approved_by_name' => $pmo?->name ?? 'Líder PMO',
                        'closed_at' => $now->subDays(2)->toIso8601String(),
                    ],
                );

                LessonLearned::query()->firstOrCreate(
                    ['project_id' => (string) $project->getKey(), 'category' => 'Migración'],
                    [
                        'phase' => ProjectPhase::Cierre->value,
                        'situation' => 'Validación masiva de objetos digitales.',
                        'lesson' => 'Automatizar verificación de integridad por lotes.',
                        'recommendation' => 'Incluir scripts de auditoría SHA-256 en el plan.',
                        'author_name' => $manager->name,
                        'recorded_by_id' => (string) $manager->getKey(),
                    ],
                );
            }
        }
    }
}
