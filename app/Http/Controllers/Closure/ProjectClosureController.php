<?php

declare(strict_types=1);

namespace App\Http\Controllers\Closure;

use App\Enums\ProjectPhase;
use App\Enums\ProjectStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Closure\ApproveClosureRequest;
use App\Http\Requests\Closure\SaveProjectClosureRequest;
use App\Models\Project;
use App\Models\User;
use App\Services\ProjectClosureService;
use DomainException;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ProjectClosureController extends Controller
{
    public function __construct(
        private readonly ProjectClosureService $closureService,
    ) {}

    public function show(Request $request, Project $project): View
    {
        Gate::authorize('view', $project);

        /** @var User $user */
        $user = $request->user();
        $canEdit = $user->can('update', $project)
            && $project->current_phase === ProjectPhase::Cierre
            && $project->status !== ProjectStatus::Cerrado;
        $canApprove = $user->can('approvePhase', $project)
            && $project->current_phase === ProjectPhase::Cierre
            && $project->status !== ProjectStatus::Cerrado;

        return view('projects.closure.show', [
            'project' => $project,
            'closure' => $this->closureService->forProject($project),
            'readiness' => $this->closureService->validateReadiness($project),
            'baseline' => $this->closureService->latestBaseline($project),
            'canEdit' => $canEdit,
            'canApprove' => $canApprove,
        ]);
    }

    public function save(SaveProjectClosureRequest $request, Project $project): RedirectResponse
    {
        Gate::authorize('update', $project);

        /** @var User $actor */
        $actor = $request->user();

        /** @var array{
         *     executive_summary: string,
         *     scope_comparison: string,
         *     schedule_comparison: string,
         *     cost_comparison: string,
         *     quality_comparison: string,
         *     client_satisfaction_score: int|string,
         *     lessons_consolidated: string
         * } $data */
        $data = $request->validated();

        try {
            $this->closureService->saveFinalReport($project, $data, $actor, $request);
        } catch (DomainException $exception) {
            return back()->withInput()->withErrors(['closure' => $exception->getMessage()]);
        }

        return redirect()
            ->route('projects.closure.show', $project)
            ->with('status', 'Informe final de cierre guardado.');
    }

    public function approve(ApproveClosureRequest $request, Project $project): RedirectResponse
    {
        Gate::authorize('approvePhase', $project);

        /** @var User $approver */
        $approver = $request->user();

        /** @var array{formal_acceptance_by: string} $data */
        $data = $request->validated();

        try {
            $this->closureService->approveAndArchive($project, $data['formal_acceptance_by'], $approver, $request);
        } catch (DomainException $exception) {
            return back()->withInput()->withErrors(['closure' => $exception->getMessage()]);
        }

        return redirect()
            ->route('projects.closure.show', $project)
            ->with('status', 'Cierre formal aprobado: el proyecto ha sido archivado en modo solo lectura.');
    }

    public function organizationalLessons(): View
    {
        return view('lessons.organizational', [
            'lessons' => $this->closureService->organizationalLessons(),
        ]);
    }
}
