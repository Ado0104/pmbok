---
description: "Lista ordenada de tareas TDD para la spec 008-seguimiento-control"
---

# Tasks: Seguimiento, Control y Cambios (`008-seguimiento-control`)

## Phase 1: Especificación y Diseño (Spec Kit)

- [x] T000 Redactar artefactos Spec Kit de `008-seguimiento-control` (`spec.md`, `plan.md`, `research.md`, `data-model.md`, `quickstart.md`, `contracts/monitoring-phase.md`, `tasks.md`)

## Phase 2: T001 — Enum, Modelos MongoDB e Índices

- [ ] T001 Escribir pruebas unitarias TDD (`MonitoringModelsTest`) e implementar `ChangeRequestStatus`, modelos (`EvmSnapshot`, `ChangeRequest`, `LessonLearned`), índices en `EnsureMongoIndexesCommand` y limpieza en `RefreshesMongoDatabase`.

## Phase 3: T002 — Servicios EVM, Control de Cambios y Lecciones Aprendidas

- [ ] T002 Escribir pruebas TDD (`EvmServiceTest`, `ChangeRequestServiceTest`) e implementar `EvmService` (fórmulas validadas con casos numéricos conocidos), `ChangeRequestService` (aprobación que crea nueva `BaselineVersion` y conserva historial) y `LessonLearnedService`, sincronizando `SEG-EVM` y `SEG-RIESGOS-CAMBIOS`.

## Phase 4: T003 — Controladores, Form Requests y Rutas

- [ ] T003 Escribir pruebas Feature TDD (`MonitoringWorkflowTest`) e implementar `EvmController`, `ChangeRequestController`, `LessonLearnedController`, sus Form Requests y rutas en `routes/web.php`.

## Phase 5: T004 — Vistas EVM/Cambios/Lecciones, Demo Seeder y Cierre

- [ ] T004 Implementar vistas WCAG 2.2 AA en español (`projects/monitoring/{evm,changes,lessons}.blade.php`), enlaces en `projects/show.blade.php`, datos demo en `PortfolioDemoSeeder`, actualización de `README.md`/`CLAUDE.md` y verificación integral (Pint, Larastan, PHPUnit, cobertura ≥ 80 % y Vite).
