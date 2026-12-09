<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\ProjectPhase;
use App\Enums\ProjectStatus;
use App\Enums\UserRole;
use App\Models\PhaseTemplate;
use App\Models\Project;
use App\Models\User;
use Database\Seeders\PhaseTemplateSeeder;
use DomainException;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;

class PortfolioService
{
    public function __construct(
        private readonly AuditService $audit,
    ) {}

    /**
     * @param  array{search?: string|null, phase?: string|null, status?: string|null, manager_id?: string|null}  $filters
     * @return LengthAwarePaginator<int, Project>
     */
    public function listForUser(User $user, array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $appliedFilters = $filters;
        if (! $user->isSuperadmin()) {
            $appliedFilters['manager_id'] = null;
        }

        return Project::query()
            ->with('manager')
            ->forUser($user)
            ->filter($appliedFilters)
            ->orderBy('code')
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * @return Collection<int, User>
     */
    public function activeManagers(): Collection
    {
        return User::query()
            ->where('role', UserRole::Administrador->value)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();
    }

    /**
     * @param  array{
     *     code: string,
     *     name: string,
     *     description?: string|null,
     *     sponsor_name: string,
     *     manager_id: string,
     *     planned_start_date?: string|null,
     *     planned_end_date?: string|null,
     *     budget_preliminary?: float|int|string|null
     * }  $data
     */
    public function create(array $data, User $actor, Request $request): Project
    {
        $manager = $this->resolveActiveManager($data['manager_id']);

        $project = Project::create([
            'code' => mb_strtoupper(trim($data['code'])),
            'name' => trim($data['name']),
            'description' => isset($data['description']) ? trim((string) $data['description']) : null,
            'sponsor_name' => trim($data['sponsor_name']),
            'manager_id' => (string) $manager->getKey(),
            'status' => ProjectStatus::Activo,
            'current_phase' => ProjectPhase::Inicio,
            'planned_start_date' => $data['planned_start_date'] ?? null,
            'planned_end_date' => $data['planned_end_date'] ?? null,
            'budget_preliminary' => isset($data['budget_preliminary']) && $data['budget_preliminary'] !== ''
                ? (float) $data['budget_preliminary']
                : null,
            'phases' => $this->buildInitialPhases(),
            'phase_transitions' => [],
        ]);

        $this->audit->record(
            action: 'project.created',
            entityType: 'project',
            entityId: (string) $project->getKey(),
            actor: $actor,
            oldValues: null,
            newValues: [
                'code' => $project->code,
                'name' => $project->name,
                'manager_id' => $project->manager_id,
                'status' => $project->status->value,
                'current_phase' => $project->current_phase->value,
            ],
            request: $request,
        );

        return $project;
    }

    /**
     * @param  array{
     *     code: string,
     *     name: string,
     *     description?: string|null,
     *     sponsor_name: string,
     *     manager_id: string,
     *     status: string,
     *     planned_start_date?: string|null,
     *     planned_end_date?: string|null,
     *     budget_preliminary?: float|int|string|null
     * }  $data
     */
    public function update(Project $project, array $data, User $actor, Request $request): Project
    {
        $manager = $this->resolveActiveManager($data['manager_id']);
        $newStatus = ProjectStatus::from($data['status']);

        $oldValues = [
            'code' => $project->code,
            'name' => $project->name,
            'sponsor_name' => $project->sponsor_name,
            'manager_id' => $project->manager_id,
            'status' => $project->status->value,
        ];

        $project->code = mb_strtoupper(trim($data['code']));
        $project->name = trim($data['name']);
        $project->description = isset($data['description']) ? trim((string) $data['description']) : null;
        $project->sponsor_name = trim($data['sponsor_name']);
        $project->manager_id = (string) $manager->getKey();
        $project->status = $newStatus;
        $project->planned_start_date = $data['planned_start_date'] ?? null;
        $project->planned_end_date = $data['planned_end_date'] ?? null;
        $project->budget_preliminary = isset($data['budget_preliminary']) && $data['budget_preliminary'] !== ''
            ? (float) $data['budget_preliminary']
            : null;
        $project->save();

        $newValues = [
            'code' => $project->code,
            'name' => $project->name,
            'sponsor_name' => $project->sponsor_name,
            'manager_id' => $project->manager_id,
            'status' => $project->status->value,
        ];

        $this->audit->record(
            action: 'project.updated',
            entityType: 'project',
            entityId: (string) $project->getKey(),
            actor: $actor,
            oldValues: $oldValues,
            newValues: $newValues,
            request: $request,
        );

        if ($oldValues['manager_id'] !== $newValues['manager_id']) {
            $this->audit->record(
                action: 'project.manager_assigned',
                entityType: 'project',
                entityId: (string) $project->getKey(),
                actor: $actor,
                oldValues: ['manager_id' => $oldValues['manager_id']],
                newValues: ['manager_id' => $newValues['manager_id']],
                request: $request,
            );
        }

        return $project;
    }

    /**
     * Construye el mapa inicial de las 5 fases desde las plantillas configuradas.
     *
     * @return array<string, array{deliverables: list<array<string, mixed>>, pending_transition: null}>
     */
    public function buildInitialPhases(): array
    {
        $templates = PhaseTemplate::query()->orderBy('order')->get();
        if ($templates->isEmpty()) {
            (new PhaseTemplateSeeder)->run();
            $templates = PhaseTemplate::query()->orderBy('order')->get();
        }

        $phases = [];
        foreach ($templates as $template) {
            $deliverables = [];
            foreach ($template->deliverables as $item) {
                $deliverables[] = [
                    'code' => $item['code'],
                    'title' => $item['title'],
                    'description' => $item['description'],
                    'pmbok_domains' => $item['pmbok_domains'],
                    'required' => (bool) $item['required'],
                    'completed' => false,
                    'completed_at' => null,
                    'completed_by_id' => null,
                    'evidence_note' => null,
                ];
            }

            $phases[$template->phase] = [
                'deliverables' => $deliverables,
                'pending_transition' => null,
            ];
        }

        return $phases;
    }

    private function resolveActiveManager(string $managerId): User
    {
        /** @var User|null $manager */
        $manager = User::query()->find($managerId);

        if ($manager === null || ! $manager->isManager() || ! $manager->is_active) {
            throw new DomainException('El gerente asignado debe ser un Administrador activo.');
        }

        return $manager;
    }
}
