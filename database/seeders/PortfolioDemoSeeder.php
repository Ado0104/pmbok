<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\ProjectPhase;
use App\Enums\ProjectStatus;
use App\Models\Project;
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

            Project::query()->firstOrCreate(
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
        }
    }
}
