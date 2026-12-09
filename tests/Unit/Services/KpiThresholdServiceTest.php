<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\AuditService;
use App\Services\KpiThresholdService;
use DomainException;
use Illuminate\Http\Request;
use Tests\Concerns\RefreshesMongoDatabase;
use Tests\TestCase;

class KpiThresholdServiceTest extends TestCase
{
    use RefreshesMongoDatabase;

    private User $pmo;

    private KpiThresholdService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->refreshMongoDatabase();

        $this->pmo = User::create([
            'name' => 'PMO',
            'email' => 'pmo@utpl.edu.ec',
            'password' => 'Clave123!',
            'role' => UserRole::Superadmin,
            'is_active' => true,
        ]);

        $this->service = new KpiThresholdService(new AuditService);
    }

    public function test_returns_defaults_and_persists_valid_threshold_updates_with_audit(): void
    {
        $defaults = $this->service->current();
        $this->assertSame(0.95, $defaults->cpi_green_min);
        $this->assertSame(15, $defaults->days_yellow_min);
        $this->assertSame(30, $defaults->days_red_min);

        $updated = $this->service->update([
            'cpi_green_min' => 0.98,
            'cpi_yellow_min' => 0.9,
            'spi_green_min' => 0.97,
            'spi_yellow_min' => 0.88,
            'days_yellow_min' => 10,
            'days_red_min' => 20,
            'high_risks_yellow_min' => 1,
            'high_risks_red_min' => 2,
            'client_incidents_yellow_min' => 1,
            'client_incidents_red_min' => 2,
            'satisfaction_green_min' => 4.2,
            'satisfaction_yellow_min' => 3.5,
        ], $this->pmo, Request::create('/admin/cmi/umbrales', 'PUT'));

        $this->assertSame(0.98, $updated->cpi_green_min);
        $this->assertSame(10, $this->service->current()->days_yellow_min);
        $this->assertSame(1, AuditLog::query()->where('action', 'cmi.thresholds_updated')->count());
    }

    public function test_rejects_inverted_threshold_bounds(): void
    {
        $this->expectException(DomainException::class);

        $this->service->update([
            'cpi_green_min' => 0.8,
            'cpi_yellow_min' => 0.9,
            'spi_green_min' => 0.95,
            'spi_yellow_min' => 0.85,
            'days_yellow_min' => 15,
            'days_red_min' => 30,
            'high_risks_yellow_min' => 1,
            'high_risks_red_min' => 3,
            'client_incidents_yellow_min' => 1,
            'client_incidents_red_min' => 3,
            'satisfaction_green_min' => 4.0,
            'satisfaction_yellow_min' => 3.0,
        ], $this->pmo, Request::create('/admin/cmi/umbrales', 'PUT'));
    }
}
