# Implementation Plan: Portafolio de Proyectos y Motor de Fases

**Branch**: `003-portafolio-fases` (en rama `iteracion-1-mvp`) | **Date**: 2026-12-08 | **Spec**: [spec.md](spec.md)

## Summary

Implementar el gobierno completo del portafolio de proyectos para el `Superadmin` (CRUD, asignación de gerentes activos y filtros combinados), la configuración de entregables obligatorios por fase mapeados a los 8 dominios del PMBOK 7 (`PhaseTemplateService`), el motor estricto de avance/aprobación/reapertura de las 5 fases (`PhaseEngineService`) y la vista guiada del ciclo de vida con indicador de progreso y requisitos pendientes en español (WCAG 2.2 AA).

## Technical Context

**Language/Version**: PHP 8.4 (`mongodb`, `pcov`) + Node.js 22 (Vite + Tailwind CSS v4)
**Primary Dependencies**: Laravel 12, `mongodb/laravel-mongodb` (`^5.0`)
**Storage**: MongoDB 7 (colecciones `projects` con subdocumentos `phases` y `phase_transitions`, `phase_templates`, `users`, `audit_logs`)
**Testing**: PHPUnit 11 con `RefreshesMongoDatabase` contra `pmbok_gestor_test`
**Target Platform**: Web responsive (escritorio y tableta), interfaz en español WCAG 2.2 AA
**Project Type**: Aplicación web monolítica MVC (Laravel + Blade + Tailwind CSS)
**Constraints**: Cobertura ≥ 80 % en `app/Services` y `app/Policies`; Pint y Larastan nivel 5 en verde; cero salto de fases o mutaciones sin auditoría

## Constitution Check

| Principio | Cumplimiento en Spec 003 | Estado |
|---|---|---|
| I. PMBOK 7.ª edición | 5 fases en orden, cada entregable asociado explícitamente a `PmbokDomain`, bloqueo sin entregables ni aprobación. | Cumple |
| II. Aislamiento por proyecto | `ProjectPolicy` restringe gestión operativa al gerente asignado; `Superadmin` gobierna portafolio, plantillas y aprobaciones PMO. | Cumple |
| III. Trazabilidad y auditoría | Todas las mutaciones de proyecto, plantilla, entregables y transiciones se registran en `audit_logs` y `phase_transitions`. | Cumple |
| IV. Test-First y rigor | Pruebas unitarias (`PhaseEngineServiceTest`, `PortfolioServiceTest`, `PhaseTemplateServiceTest`) y Feature escritas antes de implementar. | Cumple |
| V. Calidad continua | Cada tarea se valida con Pint, Larastan, PHPUnit y umbral ≥ 80 % antes de commit/push. | Cumple |
| VI. Usabilidad y WCAG 2.2 AA | Stepper de 5 fases accesible, filtros claros, validaciones en línea y estados vacíos en español. | Cumple |
| VII. MVC Laravel + MongoDB | Controllers delgados, Form Requests, Policies y Services; subdocumentos embebidos justificados en `data-model.md`. | Cumple |
| VIII. Entrega incremental | Dividida en 5 tareas atómicas (`T001`–`T005`) reutilizables por las specs `004`–`009`. | Cumple |

## Project Structure

### Documentation (this feature)

```text
specs/003-portafolio-fases/
├── spec.md
├── plan.md
├── research.md
├── data-model.md
├── quickstart.md
├── contracts/
│   └── portfolio-phases.md
└── tasks.md
```

### Source Code (repository root)

```text
app/
├── Enums/{PmbokDomain,ProjectPhase,ProjectStatus}.php
├── Http/
│   ├── Controllers/
│   │   ├── Admin/{PhaseTemplateController,PortfolioController}.php
│   │   └── {PhaseTransitionController,ProjectAccessController}.php
│   └── Requests/
│       ├── Admin/{StoreProjectRequest,UpdatePhaseTemplateRequest,UpdateProjectRequest}.php
│       └── {DecidePhaseTransitionRequest,RequestPhaseTransitionRequest,UpdateDeliverableRequest}.php
├── Models/{PhaseTemplate,Project}.php
├── Policies/{PhaseTemplatePolicy,ProjectPolicy}.php
└── Services/{PhaseEngineService,PhaseTemplateService,PortfolioService}.php
```

## Complexity Tracking

No hay violaciones a la Constitución.
