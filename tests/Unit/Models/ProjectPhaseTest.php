<?php

declare(strict_types=1);

namespace Tests\Unit\Models;

use App\Enums\PmbokDomain;
use App\Enums\ProjectPhase;
use App\Enums\ProjectStatus;
use Tests\TestCase;

class ProjectPhaseTest extends TestCase
{
    public function test_project_phases_follow_strict_order_with_next_and_previous(): void
    {
        $ordered = ProjectPhase::ordered();

        $this->assertCount(5, $ordered);
        $this->assertSame(ProjectPhase::Inicio, $ordered[0]);
        $this->assertSame(ProjectPhase::Planificacion, ProjectPhase::Inicio->next());
        $this->assertSame(ProjectPhase::Ejecucion, ProjectPhase::Planificacion->next());
        $this->assertSame(ProjectPhase::SeguimientoControl, ProjectPhase::Ejecucion->next());
        $this->assertSame(ProjectPhase::Cierre, ProjectPhase::SeguimientoControl->next());
        $this->assertNull(ProjectPhase::Cierre->next());

        $this->assertNull(ProjectPhase::Inicio->previous());
        $this->assertSame(ProjectPhase::Inicio, ProjectPhase::Planificacion->previous());
        $this->assertSame(ProjectPhase::SeguimientoControl, ProjectPhase::Cierre->previous());
    }

    public function test_pmbok_7_defines_all_eight_performance_domains_and_status_labels(): void
    {
        $this->assertCount(8, PmbokDomain::cases());
        $this->assertSame('Interesados', PmbokDomain::Interesados->label());
        $this->assertSame('Incertidumbre', PmbokDomain::Incertidumbre->label());
        $this->assertSame('Activo', ProjectStatus::Activo->label());
        $this->assertSame('Cerrado', ProjectStatus::Cerrado->label());
    }
}
