<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\PmbokDomain;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdatePhaseTemplateRequest;
use App\Models\PhaseTemplate;
use App\Models\User;
use App\Services\PhaseTemplateService;
use DomainException;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class PhaseTemplateController extends Controller
{
    public function __construct(
        private readonly PhaseTemplateService $templateService,
    ) {}

    public function index(): View
    {
        Gate::authorize('viewAny', PhaseTemplate::class);

        return view('admin.phases.index', [
            'templates' => $this->templateService->allOrdered(),
            'domainLabels' => collect(PmbokDomain::cases())->mapWithKeys(
                static fn (PmbokDomain $d): array => [$d->value => $d->label()]
            )->all(),
        ]);
    }

    public function edit(string $phase): View
    {
        $template = $this->templateService->findByPhase($phase);
        Gate::authorize('update', $template);

        return view('admin.phases.edit', [
            'template' => $template,
            'domains' => PmbokDomain::cases(),
        ]);
    }

    public function update(UpdatePhaseTemplateRequest $request, string $phase): RedirectResponse
    {
        $template = $this->templateService->findByPhase($phase);
        Gate::authorize('update', $template);

        /** @var User $actor */
        $actor = $request->user();

        /** @var array<int, array{code: string, title: string, description?: string|null, pmbok_domains: list<string>, required?: bool|int|string|null}> $deliverables */
        $deliverables = array_values((array) $request->validated('deliverables'));

        try {
            $this->templateService->updateDeliverables($template, $deliverables, $actor, $request);
        } catch (DomainException $exception) {
            return back()->withInput()->withErrors(['deliverables' => $exception->getMessage()]);
        }

        return redirect()
            ->route('admin.phases.index')
            ->with('status', "Entregables de la fase {$template->name} actualizados correctamente.");
    }
}
