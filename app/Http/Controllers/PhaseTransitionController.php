<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\DecidePhaseTransitionRequest;
use App\Http\Requests\RequestPhaseTransitionRequest;
use App\Http\Requests\UpdateDeliverableRequest;
use App\Models\Project;
use App\Models\User;
use App\Services\PhaseEngineService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class PhaseTransitionController extends Controller
{
    public function __construct(
        private readonly PhaseEngineService $phaseEngine,
    ) {}

    public function toggleDeliverable(UpdateDeliverableRequest $request, Project $project, string $code): RedirectResponse
    {
        Gate::authorize('update', $project);

        /** @var User $actor */
        $actor = $request->user();

        try {
            $this->phaseEngine->toggleDeliverable(
                project: $project,
                deliverableCode: $code,
                completed: $request->boolean('completed'),
                evidenceNote: $request->string('evidence_note')->toString(),
                actor: $actor,
                request: $request,
            );
        } catch (DomainException $exception) {
            return back()->withErrors(['phase' => $exception->getMessage()]);
        }

        return redirect()
            ->route('projects.show', $project)
            ->with('status', 'Estado del entregable actualizado.');
    }

    public function requestTransition(RequestPhaseTransitionRequest $request, Project $project): RedirectResponse
    {
        Gate::authorize('update', $project);

        /** @var User $actor */
        $actor = $request->user();

        try {
            $this->phaseEngine->requestTransition(
                project: $project,
                comment: $request->string('comment')->toString(),
                actor: $actor,
                request: $request,
                targetPhase: $request->string('target_phase')->toString() ?: null,
            );
        } catch (DomainException $exception) {
            return back()->withErrors(['phase' => $exception->getMessage()]);
        }

        return redirect()
            ->route('projects.show', $project)
            ->with('status', 'Solicitud de paso de fase enviada para aprobación de la PMO.');
    }

    public function approve(DecidePhaseTransitionRequest $request, Project $project): RedirectResponse
    {
        Gate::authorize('approvePhase', $project);

        /** @var User $actor */
        $actor = $request->user();

        try {
            $this->phaseEngine->approveTransition(
                project: $project,
                comment: $request->string('comment')->toString(),
                actor: $actor,
                request: $request,
            );
        } catch (DomainException $exception) {
            return back()->withErrors(['phase' => $exception->getMessage()]);
        }

        return redirect()
            ->route('projects.show', $project)
            ->with('status', 'Paso de fase aprobado correctamente.');
    }

    public function reject(DecidePhaseTransitionRequest $request, Project $project): RedirectResponse
    {
        Gate::authorize('approvePhase', $project);

        /** @var User $actor */
        $actor = $request->user();

        try {
            $this->phaseEngine->rejectTransition(
                project: $project,
                comment: $request->string('comment')->toString(),
                actor: $actor,
                request: $request,
            );
        } catch (DomainException $exception) {
            return back()->withErrors(['phase' => $exception->getMessage()]);
        }

        return redirect()
            ->route('projects.show', $project)
            ->with('status', 'Solicitud de paso de fase rechazada.');
    }

    public function reopen(DecidePhaseTransitionRequest $request, Project $project): RedirectResponse
    {
        Gate::authorize('approvePhase', $project);

        /** @var User $actor */
        $actor = $request->user();

        try {
            $this->phaseEngine->reopenPreviousPhase(
                project: $project,
                comment: $request->string('comment')->toString(),
                actor: $actor,
                request: $request,
            );
        } catch (DomainException $exception) {
            return back()->withErrors(['phase' => $exception->getMessage()]);
        }

        return redirect()
            ->route('projects.show', $project)
            ->with('status', 'Fase anterior reabierta con registro en bitácora.');
    }
}
