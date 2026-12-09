<?php

declare(strict_types=1);

namespace App\Http\Requests\Initiation;

use App\Models\Project;
use Illuminate\Foundation\Http\FormRequest;

class ApproveCharterRequest extends FormRequest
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
            'approved_by_sponsor_name' => ['required', 'string', 'max:120'],
            'approved_at' => ['required', 'date'],
            'approval_comment' => ['required', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'approved_by_sponsor_name.required' => 'Indica el nombre del sponsor que aprueba el acta.',
            'approved_at.required' => 'Indica la fecha de aprobación del sponsor.',
            'approval_comment.required' => 'Registra un comentario u observación de aprobación.',
        ];
    }
}
