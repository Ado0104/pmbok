<?php

declare(strict_types=1);

namespace App\Http\Requests\Monitoring;

use App\Models\Project;
use Illuminate\Foundation\Http\FormRequest;

class StoreEvmSnapshotRequest extends FormRequest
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
            'cutoff_date' => ['required', 'date'],
            'planned_percent' => ['required', 'numeric', 'between:0,100'],
            'earned_percent' => ['nullable', 'numeric', 'between:0,100'],
            'ac' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
