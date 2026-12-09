---
description: "Lista ordenada de tareas TDD para la spec 003-portafolio-fases"
---

# Tasks: Portafolio de Proyectos y Motor de Fases (`003-portafolio-fases`)

## Phase 1: Especificación y Diseño (Spec Kit)

- [x] T000 Redactar artefactos Spec Kit de `003-portafolio-fases` (`spec.md`, `plan.md`, `research.md`, `data-model.md`, `quickstart.md`, `contracts/portfolio-phases.md`, `tasks.md`)

## Phase 2: T001 — Enums PMBOK 7, Plantillas y Modelo `Project` Extendido

- [x] T001 Escribir pruebas unitarias TDD (`ProjectPhaseTest`, `PhaseTemplateTest`) e implementar enums (`ProjectPhase`, `ProjectStatus`, `PmbokDomain`), modelo `PhaseTemplate`, extensión de `Project` (filtros y subdocumentos de fase), `PhaseTemplateSeeder` e índices en `EnsureMongoIndexesCommand`.

## Phase 3: T002 — Alta, Edición y Filtros del Portafolio (`Superadmin`)

- [x] T002 Escribir pruebas TDD (`PortfolioServiceTest`, `PortfolioManagementTest`) e implementar `PortfolioService`, `PortfolioController`, Form Requests (`StoreProjectRequest`, `UpdateProjectRequest`), `ProjectPolicy::managePortfolio`, vistas CRUD y filtros en `/proyectos`.

## Phase 4: T003 — Configuración de Entregables Obligatorios por Fase

- [x] T003 Escribir pruebas TDD (`PhaseTemplateServiceTest`, `PhaseTemplatePolicyTest`, `PhaseTemplateManagementTest`) e implementar `PhaseTemplateService`, `PhaseTemplatePolicy`, `PhaseTemplateController`, `UpdatePhaseTemplateRequest` y vistas `/admin/fases`.

## Phase 5: T004 — Motor Estricto de Fases y Aprobaciones

- [x] T004 Escribir pruebas TDD (`PhaseEngineServiceTest`, `PhaseWorkflowTest`) e implementar `PhaseEngineService` (entregables, solicitud bloqueante, aprobación, rechazo y reapertura auditada), `PhaseTransitionController`, Form Requests y `ProjectPolicy::approvePhase`.

## Phase 6: T005 — Vista Guiada de Ciclo de Vida, Demo Seeder y Cierre

- [x] T005 Actualizar `projects/show.blade.php` con el stepper visual de 5 fases, requisitos pendientes e historial de aprobaciones; actualizar navegación en `layouts/app.blade.php`, crear `PortfolioDemoSeeder`, actualizar `README.md`/`CLAUDE.md` y validar Pint, Larastan, PHPUnit, cobertura ≥ 80 % y Vite.
