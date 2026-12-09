<?php

declare(strict_types=1);

namespace App\Http\Requests\Planning;

use App\Enums\DevelopmentApproach;
use App\Models\Project;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveScopeApproachRequest extends FormRequest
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
            'development_approach' => ['required', 'string', Rule::in(array_column(DevelopmentApproach::cases(), 'value'))],
            'approach_rationale' => ['required', 'string', 'max:1500'],
            'scope_items' => ['required', 'array', 'min:1'],
            'scope_items.*.code' => ['required', 'string', 'max:30'],
            'scope_items.*.title' => ['required', 'string', 'max:200'],
            'scope_items.*.type' => ['required', 'string', Rule::in(['wbs', 'epic', 'story'])],
            'scope_items.*.parent_code' => ['nullable', 'string', 'max:30'],
            'scope_items.*.description' => ['nullable', 'string', 'max:1000'],
            'scope_items.*.acceptance_criteria' => ['nullable', 'string', 'max:1000'],
            'scope_items.*.estimated_hours' => ['nullable', 'numeric', 'min:0'],
            'scope_items.*.planned_cost' => ['nullable', 'numeric', 'min:0'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'development_approach.required' => 'Debes seleccionar un enfoque de desarrollo.',
            'approach_rationale.required' => 'Debes justificar el enfoque seleccionado.',
            'scope_items.required' => 'Debes registrar al menos un ítem de alcance (EDT/WBS o backlog).',
            'scope_items.min' => 'Debes registrar al menos un ítem de alcance (EDT/WBS o backlog).',
            'scope_items.*.code.required' => 'Cada ítem de alcance requiere un código.',
            'scope_items.*.title.required' => 'Cada ítem de alcance requiere un título.',
        ];
    }
}
