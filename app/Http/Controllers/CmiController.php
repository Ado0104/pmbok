<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\HealthSignal;
use App\Enums\ProjectPhase;
use App\Models\Project;
use App\Services\CmiService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;

class CmiController extends Controller
{
    public function __construct(
        private readonly CmiService $cmiService,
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
}
