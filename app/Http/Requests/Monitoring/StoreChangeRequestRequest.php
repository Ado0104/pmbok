<?php

declare(strict_types=1);

namespace App\Http\Requests\Monitoring;

use App\Models\Project;
use Illuminate\Foundation\Http\FormRequest;

class StoreChangeRequestRequest extends FormRequest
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
            'description' => ['required', 'string', 'max:2000'],
            'justification' => ['required', 'string', 'max:2000'],
            'impact_scope' => ['required', 'string', 'max:1500'],
            'impact_schedule_days' => ['required', 'integer', 'between:-365,365'],
            'impact_cost' => ['required', 'numeric'],
        ];
    }
}
