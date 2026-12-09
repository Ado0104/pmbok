# Plan de Implementación: CMI Completo (`010-cmi-completo`)

**Branch**: `010-cmi-completo` (`iteracion-4-gestion-operacion`) | **Date**: 2026-12-08 | **Spec**: [spec.md](spec.md)

## Source Code Layout

- Model: `app/Models/KpiThreshold.php` (`kpi_thresholds` collection)
- Services: `app/Services/KpiThresholdService.php`, `app/Services/CmiService.php` (ampliado), `app/Services/CmiExportService.php`
- Controllers: `app/Http/Controllers/Admin/KpiThresholdController.php`, `app/Http/Controllers/CmiController.php` (ampliado con `exportProject` / `exportPortfolio`)
- Requests: `app/Http/Requests/Admin/UpdateKpiThresholdsRequest.php`
- Views: `resources/views/admin/cmi/thresholds.blade.php`, actualización de `resources/views/cmi/{project,portfolio}.blade.php`
