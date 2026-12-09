<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateKpiThresholdsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isSuperadmin() ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'cpi_green_min' => ['required', 'numeric', 'between:0.5,2.0'],
            'cpi_yellow_min' => ['required', 'numeric', 'between:0.3,2.0'],
            'spi_green_min' => ['required', 'numeric', 'between:0.5,2.0'],
            'spi_yellow_min' => ['required', 'numeric', 'between:0.3,2.0'],
            'days_yellow_min' => ['required', 'integer', 'min:1'],
            'days_red_min' => ['required', 'integer', 'min:2'],
            'high_risks_yellow_min' => ['required', 'integer', 'min:1'],
            'high_risks_red_min' => ['required', 'integer', 'min:2'],
            'client_incidents_yellow_min' => ['required', 'integer', 'min:1'],
            'client_incidents_red_min' => ['required', 'integer', 'min:2'],
            'satisfaction_green_min' => ['required', 'numeric', 'between:1,5'],
            'satisfaction_yellow_min' => ['required', 'numeric', 'between:1,5'],
        ];
    }
}
