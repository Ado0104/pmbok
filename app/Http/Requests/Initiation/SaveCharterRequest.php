<?php

declare(strict_types=1);

namespace App\Http\Requests\Initiation;

use App\Models\Project;
use Illuminate\Foundation\Http\FormRequest;

class SaveCharterRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Project|null $project */
        $project = $this->route('project');

        return $project !== null && ($this->user()?->can('update', $project) ?? false);
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'objective' => ['required', 'string', 'max:2000'],
            'business_justification' => ['required', 'string', 'max:2000'],
            'high_level_scope' => ['required', 'string', 'max:3000'],
            'preliminary_budget' => ['required', 'numeric', 'min:0'],
            'preliminary_start_date' => ['required', 'date'],
            'preliminary_end_date' => ['required', 'date', 'after_or_equal:preliminary_start_date'],
            'sponsor_name' => ['required', 'string', 'max:120'],
            'assumptions' => ['nullable', 'string', 'max:2000'],
            'constraints' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'objective.required' => 'El objetivo del proyecto es obligatorio.',
            'business_justification.required' => 'La justificación de negocio es obligatoria.',
            'high_level_scope.required' => 'El alcance de alto nivel es obligatorio.',
            'preliminary_budget.required' => 'El presupuesto preliminar es obligatorio.',
            'preliminary_budget.numeric' => 'El presupuesto preliminar debe ser numérico.',
            'preliminary_budget.min' => 'El presupuesto preliminar no puede ser negativo.',
            'preliminary_start_date.required' => 'La fecha preliminar de inicio es obligatoria.',
            'preliminary_end_date.required' => 'La fecha preliminar de fin es obligatoria.',
            'preliminary_end_date.after_or_equal' => 'La fecha de fin debe ser igual o posterior a la fecha de inicio.',
            'sponsor_name.required' => 'El nombre del sponsor es obligatorio.',
        ];
    }
}
