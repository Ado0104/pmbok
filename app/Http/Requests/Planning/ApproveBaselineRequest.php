<?php

declare(strict_types=1);

namespace App\Http\Requests\Planning;

use App\Models\Project;
use Illuminate\Foundation\Http\FormRequest;

class ApproveBaselineRequest extends FormRequest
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
            'approval_comment' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
