<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\HealthSignal;
use App\Enums\ProjectPhase;
use App\Models\Project;
use App\Services\CmiExportService;
use App\Services\CmiService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class CmiController extends Controller
{
    public function __construct(
        private readonly CmiService $cmiService,
        private readonly CmiExportService $exportService,
    ) {}

    public function project(Project $project): View
    {
        Gate::authorize('view-project-cmi', $project);

        $summary = $this->cmiService->projectSummary($project);

        return view('cmi.project', [
            'summary' => $summary,
            'project' => $summary['project'],
        ]);
    }

    public function portfolio(): View
    {
        Gate::authorize('view-portfolio-cmi');

        $portfolio = $this->cmiService->portfolioSummary();

        return view('cmi.portfolio', [
            'portfolio' => $portfolio,
            'phases' => ProjectPhase::ordered(),
            'signals' => HealthSignal::cases(),
        ]);
    }

    public function exportProject(Project $project, string $format): Response
    {
        Gate::authorize('view-project-cmi', $project);

        $summary = $this->cmiService->projectSummary($project);

        if ($format === 'pdf') {
            return response($this->exportService->exportProjectPdf($summary), 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'attachment; filename="cmi-'.$project->code.'.pdf"',
            ]);
        }

        if ($format === 'excel') {
            return response($this->exportService->exportProjectExcel($summary), 200, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Content-Disposition' => 'attachment; filename="cmi-'.$project->code.'.xlsx"',
            ]);
        }

        abort(404);
    }

    public function exportPortfolio(string $format): Response
    {
        Gate::authorize('view-portfolio-cmi');

        $portfolio = $this->cmiService->portfolioSummary();

        if ($format === 'pdf') {
            return response($this->exportService->exportPortfolioPdf($portfolio), 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'attachment; filename="cmi-portafolio.pdf"',
            ]);
        }

        if ($format === 'excel') {
            return response($this->exportService->exportPortfolioExcel($portfolio), 200, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Content-Disposition' => 'attachment; filename="cmi-portafolio.xlsx"',
            ]);
        }

        abort(404);
    }
}
