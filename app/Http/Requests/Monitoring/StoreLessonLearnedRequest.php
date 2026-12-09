<?php

declare(strict_types=1);

namespace App\Http\Requests\Monitoring;

use App\Models\Project;
use Illuminate\Foundation\Http\FormRequest;

class StoreLessonLearnedRequest extends FormRequest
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
            'category' => ['required', 'string', 'max:80'],
            'situation' => ['required', 'string', 'max:1500'],
            'lesson' => ['required', 'string', 'max:1500'],
            'recommendation' => ['required', 'string', 'max:1500'],
        ];
    }
}
