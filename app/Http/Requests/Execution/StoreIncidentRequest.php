<?php

declare(strict_types=1);

namespace App\Http\Requests\Execution;

use App\Enums\IncidentOrigin;
use App\Enums\IncidentPriority;
use App\Models\Project;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreIncidentRequest extends FormRequest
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
            'priority' => ['required', 'string', Rule::in(array_column(IncidentPriority::cases(), 'value'))],
            'origin' => ['nullable', 'string', Rule::in(array_column(IncidentOrigin::cases(), 'value'))],
            'assignee_name' => ['required', 'string', 'max:120'],
        ];
    }
}
