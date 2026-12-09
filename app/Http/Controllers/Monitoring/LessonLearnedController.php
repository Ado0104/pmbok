<?php

declare(strict_types=1);

namespace App\Http\Controllers\Monitoring;

use App\Enums\ProjectStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Monitoring\StoreLessonLearnedRequest;
use App\Models\Project;
use App\Models\User;
use App\Services\LessonLearnedService;
use DomainException;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class LessonLearnedController extends Controller
{
    public function __construct(
        private readonly LessonLearnedService $lessonService,
    ) {}

    public function index(Request $request, Project $project): View
    {
        Gate::authorize('view', $project);

        /** @var User $user */
        $user = $request->user();
        $canEdit = $user->can('update', $project) && $project->status !== ProjectStatus::Cerrado;

        return view('projects.monitoring.lessons', [
            'project' => $project,
            'lessons' => $this->lessonService->listForProject($project),
            'canEdit' => $canEdit,
        ]);
    }

    public function store(StoreLessonLearnedRequest $request, Project $project): RedirectResponse
    {
        Gate::authorize('update', $project);

        /** @var User $actor */
        $actor = $request->user();

        /** @var array{category: string, situation: string, lesson: string, recommendation: string} $data */
        $data = $request->validated();

        try {
            $this->lessonService->record($project, $data, $actor, $request);
        } catch (DomainException $exception) {
            return back()->withInput()->withErrors(['lesson' => $exception->getMessage()]);
        }

        return redirect()
            ->route('projects.monitoring.lessons.index', $project)
            ->with('status', 'Lección aprendida registrada.');
    }
}
