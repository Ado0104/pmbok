<?php

declare(strict_types=1);

namespace App\Http\Requests\Execution;

use App\Enums\IncidentPriority;
use App\Enums\IncidentStatus;
use App\Models\Project;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateIncidentRequest extends FormRequest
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
            'status' => ['required', 'string', Rule::in(array_column(IncidentStatus::cases(), 'value'))],
            'priority' => ['nullable', 'string', Rule::in(array_column(IncidentPriority::cases(), 'value'))],
            'assignee_name' => ['nullable', 'string', 'max:120'],
            'resolution' => ['nullable', 'string', 'max:1500'],
        ];
    }
}
