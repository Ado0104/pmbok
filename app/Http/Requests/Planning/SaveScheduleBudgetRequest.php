<?php

declare(strict_types=1);

namespace App\Http\Requests\Planning;

use App\Models\Project;
use Illuminate\Foundation\Http\FormRequest;

class SaveScheduleBudgetRequest extends FormRequest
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
            'schedule_activities' => ['required', 'array', 'min:1'],
            'schedule_activities.*.code' => ['required', 'string', 'max:30'],
            'schedule_activities.*.name' => ['required', 'string', 'max:200'],
            'schedule_activities.*.start_date' => ['required', 'date'],
            'schedule_activities.*.end_date' => ['required', 'date'],
            'schedule_activities.*.dependency_code' => ['nullable', 'string', 'max:30'],
            'schedule_activities.*.is_milestone' => ['nullable', 'boolean'],
            'schedule_activities.*.scope_item_code' => ['nullable', 'string', 'max:30'],
            'budget_items' => ['required', 'array', 'min:1'],
            'budget_items.*.code' => ['required', 'string', 'max:30'],
            'budget_items.*.category' => ['required', 'string', 'max:100'],
            'budget_items.*.description' => ['required', 'string', 'max:250'],
            'budget_items.*.planned_amount' => ['required', 'numeric', 'min:0'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'schedule_activities.required' => 'Debes registrar al menos una actividad o hito en el cronograma.',
            'schedule_activities.*.code.required' => 'Cada actividad requiere un código.',
            'schedule_activities.*.name.required' => 'Cada actividad requiere un nombre.',
            'schedule_activities.*.start_date.required' => 'Cada actividad requiere fecha de inicio.',
            'schedule_activities.*.end_date.required' => 'Cada actividad requiere fecha de fin.',
            'budget_items.required' => 'Debes registrar al menos una partida presupuestaria.',
            'budget_items.*.planned_amount.required' => 'Cada partida presupuestaria requiere un monto planificado.',
            'budget_items.*.planned_amount.min' => 'El monto planificado no puede ser negativo.',
        ];
    }
}
