<?php

declare(strict_types=1);

namespace App\Http\Requests\Closure;

use App\Models\Project;
use Illuminate\Foundation\Http\FormRequest;

class SaveProjectClosureRequest extends FormRequest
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
            'executive_summary' => ['required', 'string', 'max:2500'],
            'scope_comparison' => ['required', 'string', 'max:2000'],
            'schedule_comparison' => ['required', 'string', 'max:2000'],
            'cost_comparison' => ['required', 'string', 'max:2000'],
            'quality_comparison' => ['required', 'string', 'max:2000'],
            'client_satisfaction_score' => ['required', 'integer', 'between:1,5'],
            'lessons_consolidated' => ['required', 'string', 'max:3000'],
        ];
    }
}
