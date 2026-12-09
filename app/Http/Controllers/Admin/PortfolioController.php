<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\ProjectStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreProjectRequest;
use App\Http\Requests\Admin\UpdateProjectRequest;
use App\Models\Project;
use App\Models\User;
use App\Services\PortfolioService;
use DomainException;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class PortfolioController extends Controller
{
    public function __construct(
        private readonly PortfolioService $portfolioService,
    ) {}

    public function create(): View
    {
        Gate::authorize('create', Project::class);

        return view('admin.projects.create', [
            'managers' => $this->portfolioService->activeManagers(),
        ]);
    }

    public function store(StoreProjectRequest $request): RedirectResponse
    {
        Gate::authorize('create', Project::class);

        /** @var User $actor */
        $actor = $request->user();

        /** @var array{code: string, name: string, description?: string|null, sponsor_name: string, manager_id: string, planned_start_date?: string|null, planned_end_date?: string|null, budget_preliminary?: float|int|string|null} $data */
        $data = $request->validated();

        try {
            $this->portfolioService->create($data, $actor, $request);
        } catch (DomainException $exception) {
            return back()->withInput()->withErrors(['manager_id' => $exception->getMessage()]);
        }

        return redirect()
            ->route('projects.index')
            ->with('status', 'Proyecto registrado en el portafolio correctamente.');
    }

    public function edit(Project $project): View
    {
        Gate::authorize('managePortfolio', $project);

        return view('admin.projects.edit', [
            'project' => $project,
            'managers' => $this->portfolioService->activeManagers(),
            'statuses' => ProjectStatus::cases(),
        ]);
    }

    public function update(UpdateProjectRequest $request, Project $project): RedirectResponse
    {
        Gate::authorize('managePortfolio', $project);

        /** @var User $actor */
        $actor = $request->user();

        /** @var array{code: string, name: string, description?: string|null, sponsor_name: string, manager_id: string, status: string, planned_start_date?: string|null, planned_end_date?: string|null, budget_preliminary?: float|int|string|null} $data */
        $data = $request->validated();

        try {
            $this->portfolioService->update($project, $data, $actor, $request);
        } catch (DomainException $exception) {
            return back()->withInput()->withErrors(['manager_id' => $exception->getMessage()]);
        }

        return redirect()
            ->route('projects.index')
            ->with('status', 'Proyecto actualizado correctamente.');
    }
}
