<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\PmbokDomain;
use App\Enums\ProjectPhase;
use App\Models\PhaseTemplate;
use Illuminate\Database\Seeder;

class PhaseTemplateSeeder extends Seeder
{
    public function run(): void
    {
        $definitions = self::defaultDefinitions();

        foreach ($definitions as $definition) {
            PhaseTemplate::query()->updateOrCreate(
                ['phase' => $definition['phase']],
                $definition,
            );
        }
    }

    /**
     * @return list<array{
     *     phase: string,
     *     order: int,
     *     name: string,
     *     deliverables: list<array{code: string, title: string, description: string, pmbok_domains: list<string>, required: bool}>
     * }>
     */
    public static function defaultDefinitions(): array
    {
        return [
            [
                'phase' => ProjectPhase::Inicio->value,
                'order' => ProjectPhase::Inicio->order(),
                'name' => ProjectPhase::Inicio->label(),
                'deliverables' => [
                    [
                        'code' => 'INI-ACTA',
                        'title' => 'Acta de constitución del proyecto',
                        'description' => 'Objetivo, justificación, alcance de alto nivel, presupuesto y fechas preliminares.',
                        'pmbok_domains' => [PmbokDomain::EnfoqueCicloVida->value, PmbokDomain::Interesados->value],
                        'required' => true,
                    ],
                    [
                        'code' => 'INI-INTERESADOS',
                        'title' => 'Registro de interesados (matriz poder/interés)',
                        'description' => 'Identificación de interesados clave con nivel de poder, interés y estrategia.',
                        'pmbok_domains' => [PmbokDomain::Interesados->value],
                        'required' => true,
                    ],
                    [
                        'code' => 'INI-SPONSOR',
                        'title' => 'Aprobación del sponsor',
                        'description' => 'Conformidad formal del patrocinador para habilitar la planificación.',
                        'pmbok_domains' => [PmbokDomain::Interesados->value, PmbokDomain::EnfoqueCicloVida->value],
                        'required' => true,
                    ],
                ],
            ],
            [
                'phase' => ProjectPhase::Planificacion->value,
                'order' => ProjectPhase::Planificacion->order(),
                'name' => ProjectPhase::Planificacion->label(),
                'deliverables' => [
                    [
                        'code' => 'PLA-ENFOQUE',
                        'title' => 'Enfoque de desarrollo y alcance (EDT / Backlog)',
                        'description' => 'Selección predictivo, ágil o híbrido y descomposición del alcance.',
                        'pmbok_domains' => [PmbokDomain::EnfoqueCicloVida->value, PmbokDomain::Planificacion->value],
                        'required' => true,
                    ],
                    [
                        'code' => 'PLA-CRONOGRAMA-COSTOS',
                        'title' => 'Cronograma con hitos y línea base de costos',
                        'description' => 'Actividades, hitos y presupuesto por partidas aprobado.',
                        'pmbok_domains' => [PmbokDomain::Planificacion->value],
                        'required' => true,
                    ],
                    [
                        'code' => 'PLA-RACI-RIESGOS',
                        'title' => 'Matriz RACI, riesgos y comunicaciones',
                        'description' => 'Roles del equipo, matriz de riesgos con respuesta y plan de comunicaciones.',
                        'pmbok_domains' => [PmbokDomain::Equipo->value, PmbokDomain::Incertidumbre->value],
                        'required' => true,
                    ],
                ],
            ],
            [
                'phase' => ProjectPhase::Ejecucion->value,
                'order' => ProjectPhase::Ejecucion->order(),
                'name' => ProjectPhase::Ejecucion->label(),
                'deliverables' => [
                    [
                        'code' => 'EJE-TAREAS-COSTOS',
                        'title' => 'Ejecución de tareas y registro real de horas/costos',
                        'description' => 'Avance operativo del tablero Kanban y costos reales acumulados.',
                        'pmbok_domains' => [PmbokDomain::TrabajoProyecto->value, PmbokDomain::Equipo->value],
                        'required' => true,
                    ],
                    [
                        'code' => 'EJE-ENTREGABLES',
                        'title' => 'Entregables construidos y presentados al cliente',
                        'description' => 'Validación de entregables y gestión de incidentes.',
                        'pmbok_domains' => [PmbokDomain::Entrega->value],
                        'required' => true,
                    ],
                ],
            ],
            [
                'phase' => ProjectPhase::SeguimientoControl->value,
                'order' => ProjectPhase::SeguimientoControl->order(),
                'name' => ProjectPhase::SeguimientoControl->label(),
                'deliverables' => [
                    [
                        'code' => 'SEG-EVM',
                        'title' => 'Informe de valor ganado (PV, EV, AC, CPI, SPI, EAC)',
                        'description' => 'Medición frente a líneas base y evaluación de semáforos.',
                        'pmbok_domains' => [PmbokDomain::Medicion->value],
                        'required' => true,
                    ],
                    [
                        'code' => 'SEG-RIESGOS-CAMBIOS',
                        'title' => 'Control de cambios, riesgos y lecciones en curso',
                        'description' => 'Solicitudes de cambio tramitadas y seguimiento de disparadores de riesgo.',
                        'pmbok_domains' => [PmbokDomain::Incertidumbre->value, PmbokDomain::Medicion->value],
                        'required' => true,
                    ],
                ],
            ],
            [
                'phase' => ProjectPhase::Cierre->value,
                'order' => ProjectPhase::Cierre->order(),
                'name' => ProjectPhase::Cierre->label(),
                'deliverables' => [
                    [
                        'code' => 'CIE-ACEPTACION',
                        'title' => 'Aceptación formal de todos los entregables',
                        'description' => 'Conformidad del cliente sin entregables ni cambios pendientes.',
                        'pmbok_domains' => [PmbokDomain::Entrega->value],
                        'required' => true,
                    ],
                    [
                        'code' => 'CIE-INFORME-LECCIONES',
                        'title' => 'Informe final y lecciones aprendidas consolidadas',
                        'description' => 'Comparativa contra líneas base y archivo del conocimiento organizacional.',
                        'pmbok_domains' => [PmbokDomain::Medicion->value, PmbokDomain::Entrega->value],
                        'required' => true,
                    ],
                ],
            ],
        ];
    }
}
