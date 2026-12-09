<?php

declare(strict_types=1);

namespace App\Http\Requests\Closure;

use App\Models\Project;
use Illuminate\Foundation\Http\FormRequest;

class ApproveClosureRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Project|null $project */
        $project = $this->route('project');

        return $project !== null && ($this->user()?->can('approvePhase', $project) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'formal_acceptance_by' => ['required', 'string', 'max:150'],
        ];
    }
}
