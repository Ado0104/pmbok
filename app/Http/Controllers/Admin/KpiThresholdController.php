<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateKpiThresholdsRequest;
use App\Models\User;
use App\Services\KpiThresholdService;
use DomainException;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class KpiThresholdController extends Controller
{
    public function __construct(
        private readonly KpiThresholdService $thresholdService,
    ) {}

    public function edit(Request $request): View
    {
        /** @var User|null $user */
        $user = $request->user();
        if ($user === null || ! $user->isSuperadmin()) {
            abort(403);
        }

        return view('admin.cmi.thresholds', [
            'thresholds' => $this->thresholdService->current(),
        ]);
    }

    public function update(UpdateKpiThresholdsRequest $request): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        /** @var array{
         *     cpi_green_min: float|int|string,
         *     cpi_yellow_min: float|int|string,
         *     spi_green_min: float|int|string,
         *     spi_yellow_min: float|int|string,
         *     days_yellow_min: int|string,
         *     days_red_min: int|string,
         *     high_risks_yellow_min: int|string,
         *     high_risks_red_min: int|string,
         *     client_incidents_yellow_min: int|string,
         *     client_incidents_red_min: int|string,
         *     satisfaction_green_min: float|int|string,
         *     satisfaction_yellow_min: float|int|string
         * } $data */
        $data = $request->validated();

        try {
            $this->thresholdService->update($data, $actor, $request);
        } catch (DomainException $exception) {
            return back()->withInput()->withErrors(['thresholds' => $exception->getMessage()]);
        }

        return redirect()
            ->route('admin.cmi.thresholds.edit')
            ->with('status', 'Umbrales KPI actualizados y aplicados al semáforo CMI.');
    }
}
