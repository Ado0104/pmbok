<?php

declare(strict_types=1);

namespace App\Http\Requests\Execution;

use App\Enums\TaskStatus;
use App\Models\Project;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreExecutionTaskRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Project|null $project */
        $project = $this->route('project');

        return $project !== null && ($this->user()?->can('update', $project) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'max:30'],
            'title' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:1500'],
            'assignee_name' => ['required', 'string', 'max:120'],
            'status' => ['nullable', 'string', Rule::in(array_column(TaskStatus::cases(), 'value'))],
            'progress_percent' => ['nullable', 'integer', 'between:0,100'],
            'start_date' => ['nullable', 'date'],
            'due_date' => ['nullable', 'date'],
            'scope_item_code' => ['nullable', 'string', 'max:30'],
            'schedule_activity_code' => ['nullable', 'string', 'max:30'],
            'estimated_cost' => ['nullable', 'numeric', 'min:0'],
        ];
    }
}
