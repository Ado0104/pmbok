<?php

declare(strict_types=1);

namespace App\Http\Requests\Planning;

use App\Enums\RiskStatus;
use App\Models\Project;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveRiskRequest extends FormRequest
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
            'category' => ['required', 'string', 'max:80'],
            'probability' => ['required', 'integer', 'between:1,5'],
            'impact' => ['required', 'integer', 'between:1,5'],
            'response_strategy' => ['required', 'string', 'max:500'],
            'owner_name' => ['required', 'string', 'max:120'],
            'triggers' => ['nullable', 'string', 'max:300'],
            'status' => ['nullable', 'string', Rule::in(array_column(RiskStatus::cases(), 'value'))],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'code.required' => 'El código del riesgo es obligatorio.',
            'title.required' => 'El título del riesgo es obligatorio.',
            'category.required' => 'La categoría del riesgo es obligatoria.',
            'probability.between' => 'La probabilidad debe estar entre 1 y 5.',
            'impact.between' => 'El impacto debe estar entre 1 y 5.',
            'response_strategy.required' => 'La estrategia de respuesta es obligatoria.',
            'owner_name.required' => 'El responsable del riesgo es obligatorio.',
        ];
    }
}
