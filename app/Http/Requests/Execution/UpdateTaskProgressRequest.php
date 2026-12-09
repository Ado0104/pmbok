<?php

declare(strict_types=1);

namespace App\Http\Requests\Execution;

use App\Enums\TaskStatus;
use App\Models\Project;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTaskProgressRequest extends FormRequest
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
            'status' => ['required', 'string', Rule::in(array_column(TaskStatus::cases(), 'value'))],
            'progress_percent' => ['required', 'integer', 'between:0,100'],
            'assignee_name' => ['nullable', 'string', 'max:120'],
        ];
    }
}
