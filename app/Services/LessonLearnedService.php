<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\ProjectStatus;
use App\Models\LessonLearned;
use App\Models\Project;
use App\Models\User;
use DomainException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;

class LessonLearnedService
{
    public function __construct(
        private readonly AuditService $audit,
        private readonly ChangeRequestService $changeRequestService,
    ) {}

    /**
     * @return Collection<int, LessonLearned>
     */
    public function listForProject(Project $project): Collection
    {
        return LessonLearned::query()
            ->where('project_id', (string) $project->getKey())
            ->orderByDesc('created_at')
            ->get();
    }

    /**
     * @param  array{
     *     category: string,
     *     situation: string,
     *     lesson: string,
     *     recommendation: string
     * }  $data
     */
    public function record(Project $project, array $data, User $actor, Request $request): LessonLearned
    {
        if ($project->status === ProjectStatus::Cerrado) {
            throw new DomainException('No se pueden registrar lecciones aprendidas en un proyecto cerrado.');
        }

        $lesson = LessonLearned::create([
            'project_id' => (string) $project->getKey(),
            'phase' => $project->current_phase->value,
            'category' => trim($data['category']),
            'situation' => trim($data['situation']),
            'lesson' => trim($data['lesson']),
            'recommendation' => trim($data['recommendation']),
            'author_name' => $actor->name,
            'recorded_by_id' => (string) $actor->getKey(),
        ]);

        $this->audit->record(
            action: 'lesson.recorded',
            entityType: 'lesson_learned',
            entityId: (string) $lesson->getKey(),
            actor: $actor,
            oldValues: null,
            newValues: [
                'project_id' => $lesson->project_id,
                'phase' => $lesson->phase,
                'category' => $lesson->category,
            ],
            request: $request,
        );

        $this->changeRequestService->syncControlDeliverable($project, $actor, $request);

        return $lesson;
    }
}
