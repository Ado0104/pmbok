---
description: "Lista ordenada de tareas TDD para la spec 010-cmi-completo"
---

# Tasks: CMI Completo (Balanced Scorecard y Exportación) (`010-cmi-completo`)

## Phase 1: Especificación y Diseño (Spec Kit)

- [x] T000 Redactar artefactos Spec Kit de `010-cmi-completo` (`spec.md`, `plan.md`, `research.md`, `data-model.md`, `quickstart.md`, `contracts/cmi-complete.md`, `tasks.md`)

## Phase 2: T001 — Modelo `KpiThreshold`, Índices y `KpiThresholdService`

- [x] T001 Escribir pruebas TDD (`KpiThresholdServiceTest`) e implementar `KpiThreshold`, `KpiThresholdService`, actualización de `EnsureMongoIndexesCommand` y limpieza en `RefreshesMongoDatabase`.

## Phase 3: T002 — CMI Completo en `CmiService` y Servicio `CmiExportService` (PDF/Excel)

- [x] T002 Escribir pruebas TDD (`CmiCompleteServiceTest`, `CmiExportServiceTest`) y ampliar `CmiService` con las 4 perspectivas BSC completas, umbrales dinámicos, tendencias EVM, ranking de salud y presupuesto BAC vs. AC; implementar `CmiExportService` (PDF y Excel coherentes con los datos en pantalla).

## Phase 4: T003 — Controladores, Rutas de Umbrales/Exportación y Pruebas Feature

- [x] T003 Escribir pruebas Feature TDD (`CmiCompleteFeatureTest`) e implementar `KpiThresholdController`, `UpdateKpiThresholdsRequest`, métodos de exportación en `CmiController` y rutas protegidas.

## Phase 5: T004 — Vistas BSC Avanzadas, Gráficas de Tendencia, Seeder y Cierre

- [ ] T004 Actualizar `cmi/project.blade.php`, `cmi/portfolio.blade.php` y `layouts/app.blade.php`, crear `admin/cmi/thresholds.blade.php`, validar Pint, Larastan, PHPUnit, cobertura ≥ 80 % y Vite.
