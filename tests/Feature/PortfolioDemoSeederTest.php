<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Project;
use App\Models\User;
use App\Services\CmiService;
use Database\Seeders\PortfolioDemoSeeder;
use Tests\Concerns\RefreshesMongoDatabase;
use Tests\TestCase;

class PortfolioDemoSeederTest extends TestCase
{
    use RefreshesMongoDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->refreshMongoDatabase();
    }

    public function test_demo_seeder_populates_roles_five_projects_and_all_cmi_health_signals(): void
    {
        (new PortfolioDemoSeeder)->run();

        $this->assertSame(1, User::query()->where('role', UserRole::Superadmin->value)->count());
        $this->assertSame(3, User::query()->where('role', UserRole::Administrador->value)->count());
        $this->assertSame(5, Project::query()->count());

        $summary = app(CmiService::class)->portfolioSummary();
        $this->assertSame(5, $summary['totals']['total_projects']);
        $this->assertGreaterThanOrEqual(1, $summary['by_signal']['verde']);
        $this->assertGreaterThanOrEqual(1, $summary['by_signal']['amarillo']);
        $this->assertGreaterThanOrEqual(1, $summary['by_signal']['rojo']);
    }
}
