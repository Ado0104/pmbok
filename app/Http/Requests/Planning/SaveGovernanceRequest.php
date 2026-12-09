<?php

declare(strict_types=1);

namespace App\Http\Requests\Planning;

use App\Enums\RaciRole;
use App\Models\Project;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveGovernanceRequest extends FormRequest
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
            'raci_entries' => ['required', 'array', 'min:1'],
            'raci_entries.*.deliverable_or_activity' => ['required', 'string', 'max:160'],
            'raci_entries.*.role_name' => ['required', 'string', 'max:100'],
            'raci_entries.*.responsible_name' => ['required', 'string', 'max:120'],
            'raci_entries.*.raci' => ['required', 'string', Rule::in(array_column(RaciRole::cases(), 'value'))],
            'communication_plans' => ['required', 'array', 'min:1'],
            'communication_plans.*.audience' => ['required', 'string', 'max:120'],
            'communication_plans.*.channel' => ['required', 'string', 'max:100'],
            'communication_plans.*.frequency' => ['required', 'string', 'max:80'],
            'communication_plans.*.owner' => ['required', 'string', 'max:120'],
            'communication_plans.*.content_purpose' => ['required', 'string', 'max:250'],
            'quality_criteria' => ['required', 'array', 'min:1'],
            'quality_criteria.*.deliverable_name' => ['required', 'string', 'max:160'],
            'quality_criteria.*.metric' => ['required', 'string', 'max:160'],
            'quality_criteria.*.acceptance_criteria' => ['required', 'string', 'max:300'],
            'quality_criteria.*.verification_method' => ['required', 'string', 'max:200'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'raci_entries.required' => 'Debes registrar al menos una asignación en la matriz RACI.',
            'communication_plans.required' => 'Debes registrar al menos una línea en el plan de comunicaciones.',
            'quality_criteria.required' => 'Debes registrar al menos un criterio de calidad y aceptación.',
        ];
    }
}
