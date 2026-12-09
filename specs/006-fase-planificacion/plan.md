# Plan de Implementación: Fase de Planificación y Líneas Base

**Branch**: `006-fase-planificacion` (`iteracion-2-planificar-ejecutar`) | **Date**: 2026-12-08 | **Spec**: [spec.md](spec.md)

## Summary

Implementar la **Fase de Planificación** siguiendo la arquitectura MVC estricta de Laravel + MongoDB, cubriendo los dominios PMBOK 7 (**Enfoque de desarrollo y ciclo de vida**, **Planificación**, **Equipo** e **Incertidumbre**). Incluye enfoque y alcance (EDT/Backlog), cronograma con hitos y vista Gantt accesible, presupuesto por partidas con cálculo BAC, matriz RACI, plan de comunicaciones, criterios de calidad/aceptación, registro de riesgos con severidad calculada y congelación inmutable de líneas base en `BaselineVersion` v1.

## Technical Context

**Language/Version**: PHP 8.4+, Laravel 12, Blade + Tailwind CSS v4 + Vite JS
**Primary Dependencies**: `mongodb/laravel-mongodb`, Laravel Pint, Larastan/PHPStan, PHPUnit + PCOV
**Storage**: MongoDB (`project_plans`, `baseline_versions`, `project_risks`, más `projects` y `audit_logs`)
**Testing**: PHPUnit (`Unit` + `Feature` TDD, ≥ 80 % cobertura en `app/Services` y `app/Policies`)
**Target Platform**: Web responsive (escritorio y tableta), WCAG 2.2 nivel AA, español integral
**Constraints**: Cero dependencias externas pesadas nuevas; vista Gantt construida con SVG/HTML accesible y CSS/JS propio ligero en Vite sin añadir librerías complejas.

## Constitution Check

- **I. PMBOK 7.ª edición**: Entregables mapeados a `PLA-ENFOQUE`, `PLA-CRONOGRAMA-COSTOS` y `PLA-RACI-RIESGOS` con sus dominios PMBOK 7. No se completa `PLA-CRONOGRAMA-COSTOS` ni se habilita paso a Ejecución sin congelar líneas base.
- **II. Aislamiento por proyecto**: Todas las rutas usan `Gate::authorize('view'|'update', $project)` y verifican pertenencia del `ProjectRisk` al `$project` de la ruta.
- **III. Trazabilidad y líneas base**: `AuditService` registra cambios en plan, riesgos y aprobación `v1`. Tras `baseline_status = aprobada`, alcance/cronograma/costo quedan congelados y solo podrán versionarse vía solicitudes de cambio (Spec 008).
- **IV. Test-first**: Pruebas TDD en `Unit` (`PlanningModelsTest`, `PlanningServiceTest`, `RiskServiceTest`) y `Feature` (`PlanningWorkflowTest`, `RiskManagementTest`).
- **VI. Usabilidad y WCAG 2.2 AA**: Diagrama Gantt accesible con representación tabular equivalente, etiquetas explícitas, foco visible, mensajes de error en español y confirmaciones antes de eliminar riesgos o congelar líneas base.
- **VII. Laravel MVC + MongoDB**: Controllers delgados (`PlanningController`, `RiskController`), Form Requests dedicados y Services (`PlanningService`, `RiskService`).

## Project Structure

### Documentation (this feature)

```text
specs/006-fase-planificacion/
├── spec.md
├── plan.md
├── research.md
├── data-model.md
├── quickstart.md
├── contracts/
│   └── planning-phase.md
└── tasks.md
```

### Source Code (repository root)

```text
app/
├── Enums/
│   ├── BaselineStatus.php
│   ├── DevelopmentApproach.php
│   ├── RaciRole.php
│   └── RiskStatus.php
├── Models/
│   ├── BaselineVersion.php
│   ├── ProjectPlan.php
│   └── ProjectRisk.php
├── Services/
│   ├── PlanningService.php
│   └── RiskService.php
├── Http/
│   ├── Controllers/Planning/
│   │   ├── PlanningController.php
│   │   └── RiskController.php
│   └── Requests/Planning/
│       ├── ApproveBaselineRequest.php
│       ├── SaveGovernanceRequest.php
│       ├── SaveRiskRequest.php
│       ├── SaveScheduleBudgetRequest.php
│       └── SaveScopeApproachRequest.php
resources/
├── js/
│   └── planning-forms.js
└── views/projects/planning/
    ├── show.blade.php
    └── risks.blade.php
```
