<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Enums\PmbokDomain;
use App\Enums\ProjectPhase;
use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\AuditService;
use App\Services\PhaseTemplateService;
use DomainException;
use Illuminate\Http\Request;
use Tests\Concerns\RefreshesMongoDatabase;
use Tests\TestCase;

class PhaseTemplateServiceTest extends TestCase
{
    use RefreshesMongoDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->refreshMongoDatabase();
    }

    public function test_update_deliverables_persists_pmbok_domains_and_audits_changes(): void
    {
        $pmo = User::create([
            'name' => 'Líder PMO',
            'email' => 'pmo@utpl.edu.ec',
            'password' => 'ClaveSegura123!',
            'role' => UserRole::Superadmin,
            'is_active' => true,
        ]);

        $service = new PhaseTemplateService(new AuditService);
        $template = $service->findByPhase(ProjectPhase::Inicio->value);

        $updated = $service->updateDeliverables($template, [
            [
                'code' => 'ini-acta',
                'title' => 'Acta de constitución firmada',
                'description' => 'Documento formal de apertura',
                'pmbok_domains' => [PmbokDomain::Interesados->value, PmbokDomain::EnfoqueCicloVida->value],
                'required' => true,
            ],
            [
                'code' => 'ini-extra',
                'title' => 'Análisis de viabilidad opcional',
                'description' => 'Complemento técnico',
                'pmbok_domains' => [PmbokDomain::Incertidumbre->value],
                'required' => false,
            ],
        ], $pmo, Request::create('/admin/fases/inicio', 'PUT'));

        $this->assertCount(2, $updated->deliverables);
        $this->assertSame('INI-ACTA', $updated->deliverables[0]['code']);
        $this->assertFalse($updated->deliverables[1]['required']);
        $this->assertTrue(AuditLog::query()->where('action', 'phase_template.updated')->exists());
    }

    public function test_rejects_duplicate_deliverable_codes_within_same_phase(): void
    {
        $pmo = User::create([
            'name' => 'Líder PMO',
            'email' => 'pmo@utpl.edu.ec',
            'password' => 'ClaveSegura123!',
            'role' => UserRole::Superadmin,
            'is_active' => true,
        ]);

        $service = new PhaseTemplateService(new AuditService);
        $template = $service->findByPhase(ProjectPhase::Inicio->value);

        $this->expectException(DomainException::class);
        $service->updateDeliverables($template, [
            [
                'code' => 'INI-DUP',
                'title' => 'Uno',
                'description' => 'Desc',
                'pmbok_domains' => [PmbokDomain::Interesados->value],
                'required' => true,
            ],
            [
                'code' => 'ini-dup',
                'title' => 'Dos',
                'description' => 'Desc',
                'pmbok_domains' => [PmbokDomain::Equipo->value],
                'required' => true,
            ],
        ], $pmo, Request::create('/admin/fases/inicio', 'PUT'));
    }
}
