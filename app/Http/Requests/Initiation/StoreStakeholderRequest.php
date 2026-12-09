<?php

declare(strict_types=1);

namespace App\Http\Requests\Initiation;

use App\Enums\PowerInterestLevel;
use App\Models\Project;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreStakeholderRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Project|null $project */
        $project = $this->route('project');

        return $project !== null && ($this->user()?->can('update', $project) ?? false);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'role' => ['required', 'string', 'max:120'],
            'organization' => ['nullable', 'string', 'max:120'],
            'power_level' => ['required', 'string', Rule::in(PowerInterestLevel::values())],
            'interest_level' => ['required', 'string', Rule::in(PowerInterestLevel::values())],
            'engagement_strategy' => ['required', 'string', 'max:500'],
            'contact_info' => ['nullable', 'string', 'max:160'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'El nombre del interesado es obligatorio.',
            'role.required' => 'El rol del interesado es obligatorio.',
            'power_level.required' => 'Selecciona el nivel de poder.',
            'interest_level.required' => 'Selecciona el nivel de interés.',
            'engagement_strategy.required' => 'Define la estrategia de involucramiento.',
        ];
    }
}
