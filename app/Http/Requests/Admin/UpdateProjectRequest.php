<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Enums\ProjectStatus;
use App\Models\Project;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProjectRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('code')) {
            $this->merge([
                'code' => mb_strtoupper(trim((string) $this->input('code'))),
            ]);
        }
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        /** @var Project|null $project */
        $project = $this->route('project');

        return [
            'code' => [
                'required',
                'string',
                'max:32',
                Rule::unique('projects', 'code')->ignore($project?->getKey(), '_id'),
            ],
            'name' => ['required', 'string', 'max:160'],
            'description' => ['nullable', 'string', 'max:2000'],
            'sponsor_name' => ['required', 'string', 'max:120'],
            'manager_id' => ['required', 'string'],
            'status' => ['required', 'string', Rule::in(ProjectStatus::values())],
            'planned_start_date' => ['nullable', 'date'],
            'planned_end_date' => ['nullable', 'date', 'after_or_equal:planned_start_date'],
            'budget_preliminary' => ['nullable', 'numeric', 'min:0'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'code.required' => 'El código del proyecto es obligatorio.',
            'code.unique' => 'Ya existe otro proyecto con ese código.',
            'name.required' => 'El nombre del proyecto es obligatorio.',
            'sponsor_name.required' => 'El nombre del sponsor es obligatorio.',
            'manager_id.required' => 'Selecciona un gerente responsable.',
            'status.required' => 'El estado es obligatorio.',
            'status.in' => 'El estado seleccionado no es válido.',
            'planned_end_date.after_or_equal' => 'La fecha de fin debe ser igual o posterior a la de inicio.',
            'budget_preliminary.numeric' => 'El presupuesto preliminar debe ser numérico.',
            'budget_preliminary.min' => 'El presupuesto preliminar no puede ser negativo.',
        ];
    }
}
