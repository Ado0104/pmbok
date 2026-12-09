<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Enums\PmbokDomain;
use App\Models\PhaseTemplate;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePhaseTemplateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', PhaseTemplate::class) ?? false;
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'deliverables' => ['required', 'array', 'min:1'],
            'deliverables.*.code' => ['required', 'string', 'max:32'],
            'deliverables.*.title' => ['required', 'string', 'max:160'],
            'deliverables.*.description' => ['nullable', 'string', 'max:500'],
            'deliverables.*.pmbok_domains' => ['required', 'array', 'min:1'],
            'deliverables.*.pmbok_domains.*' => ['required', 'string', Rule::in(PmbokDomain::values())],
            'deliverables.*.required' => ['nullable'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'deliverables.required' => 'Debes configurar al menos un entregable para la fase.',
            'deliverables.min' => 'Debes configurar al menos un entregable para la fase.',
            'deliverables.*.code.required' => 'Cada entregable debe tener un código.',
            'deliverables.*.title.required' => 'Cada entregable debe tener un título.',
            'deliverables.*.pmbok_domains.required' => 'Selecciona al menos un dominio PMBOK 7 por entregable.',
            'deliverables.*.pmbok_domains.min' => 'Selecciona al menos un dominio PMBOK 7 por entregable.',
        ];
    }
}
