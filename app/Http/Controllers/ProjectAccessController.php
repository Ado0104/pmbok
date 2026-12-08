<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ProjectAccessController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Project::class);

        /** @var User $user */
        $user = $request->user();

        $projects = Project::query()
            ->forUser($user)
            ->orderBy('code')
            ->paginate(15);

        return view('projects.index', [
            'projects' => $projects,
            'isSuperadmin' => $user->isSuperadmin(),
        ]);
    }

    public function show(Request $request, Project $project): View
    {
        Gate::authorize('view', $project);

        /** @var User $user */
        $user = $request->user();

        return view('projects.show', [
            'project' => $project,
            'readOnly' => $user->isSuperadmin(),
        ]);
    }
}
