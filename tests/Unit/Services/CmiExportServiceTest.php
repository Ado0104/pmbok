<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Enums\UserRole;
use App\Models\User;
use App\Services\AuditService;
use App\Services\CmiExportService;
use App\Services\CmiService;
use App\Services\KpiThresholdService;
use App\Services\PhaseEngineService;
use App\Services\PortfolioService;
use Illuminate\Http\Request;
use Tests\Concerns\RefreshesMongoDatabase;
use Tests\TestCase;
use ZipArchive;

class CmiExportServiceTest extends TestCase
{
    use RefreshesMongoDatabase;

    public function test_pdf_and_xlsx_exports_contain_exact_cmi_metrics(): void
    {
        $this->refreshMongoDatabase();

        $pmo = User::create([
            'name' => 'PMO',
            'email' => 'pmo@utpl.edu.ec',
            'password' => 'Clave123!',
            'role' => UserRole::Superadmin,
            'is_active' => true,
        ]);

        $manager = User::create([
            'name' => 'Gerente Export',
            'email' => 'exp@utpl.edu.ec',
            'password' => 'Clave123!',
            'role' => UserRole::Administrador,
            'is_active' => true,
        ]);

        $audit = new AuditService;
        $portfolioService = new PortfolioService($audit);
        $project = $portfolioService->create([
            'code' => 'PRJ-EXP',
            'name' => 'Proyecto Exportación',
            'sponsor_name' => 'Sponsor',
            'manager_id' => (string) $manager->getKey(),
            'budget_preliminary' => 15000,
        ], $pmo, Request::create('/admin/proyectos', 'POST'));

        $cmi = new CmiService(new PhaseEngineService($audit, $portfolioService), new KpiThresholdService($audit));
        $exporter = new CmiExportService;

        $projSummary = $cmi->projectSummary($project);
        $projPdf = $exporter->exportProjectPdf($projSummary);
        $this->assertStringStartsWith('%PDF-1.4', $projPdf);
        $this->assertStringContainsString('PRJ-EXP', $projPdf);
        $this->assertStringContainsString('15,000.00', $projPdf);

        $projXlsx = $exporter->exportProjectExcel($projSummary);
        $tmpProj = tempnam(sys_get_temp_dir(), 'test_proj_').'.xlsx';
        file_put_contents($tmpProj, $projXlsx);
        $zip = new ZipArchive;
        $this->assertTrue($zip->open($tmpProj) === true);
        $sheet1 = (string) $zip->getFromName('xl/worksheets/sheet1.xml');
        $this->assertStringContainsString('PRJ-EXP', $sheet1);
        $this->assertStringContainsString('15000.00', $sheet1);
        $zip->close();
        @unlink($tmpProj);

        $portSummary = $cmi->portfolioSummary();
        $portPdf = $exporter->exportPortfolioPdf($portSummary);
        $this->assertStringStartsWith('%PDF-1.4', $portPdf);
        $this->assertStringContainsString('PRJ-EXP', $portPdf);

        $portXlsx = $exporter->exportPortfolioExcel($portSummary);
        $tmpPort = tempnam(sys_get_temp_dir(), 'test_port_').'.xlsx';
        file_put_contents($tmpPort, $portXlsx);
        $zip2 = new ZipArchive;
        $this->assertTrue($zip2->open($tmpPort) === true);
        $sheet2 = (string) $zip2->getFromName('xl/worksheets/sheet2.xml');
        $this->assertStringContainsString('PRJ-EXP', $sheet2);
        $zip2->close();
        @unlink($tmpPort);
    }
}
