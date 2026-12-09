<?php

declare(strict_types=1);

namespace App\Http\Requests\Monitoring;

use App\Models\Project;
use Illuminate\Foundation\Http\FormRequest;

class DecideChangeRequestRequest extends FormRequest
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
            'decision_comment' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
