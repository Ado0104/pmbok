---
description: "Lista ordenada de tareas TDD para la spec 006-fase-planificacion"
---

# Tasks: Fase de Planificación y Líneas Base (`006-fase-planificacion`)

## Phase 1: Especificación y Diseño (Spec Kit)

- [x] T000 Redactar artefactos Spec Kit de `006-fase-planificacion` (`spec.md`, `plan.md`, `research.md`, `data-model.md`, `quickstart.md`, `contracts/planning-phase.md`, `tasks.md`)

## Phase 2: T001 — Enums, Modelos MongoDB e Índices de Planificación

- [ ] T001 Escribir pruebas unitarias TDD (`PlanningModelsTest`) e implementar enums (`DevelopmentApproach`, `BaselineStatus`, `RiskStatus`, `RaciRole`), modelos (`ProjectPlan`, `BaselineVersion`, `ProjectRisk`), índices en `EnsureMongoIndexesCommand` y limpieza en `RefreshesMongoDatabase`.

## Phase 3: T002 — Servicios de Planificación, Líneas Base y Riesgos

- [ ] T002 Escribir pruebas TDD (`PlanningServiceTest`, `RiskServiceTest`) e implementar `PlanningService` y `RiskService` (enfoque/EDT/backlog, cronograma Gantt, presupuesto BAC, RACI, comunicaciones, calidad, severidad `probabilidad × impacto`, congelación inmutable `v1`, auditoría y sincronización `PLA-ENFOQUE`, `PLA-CRONOGRAMA-COSTOS`, `PLA-RACI-RIESGOS`).

## Phase 4: T003 — Controladores, Form Requests y Rutas Protegidas

- [ ] T003 Escribir pruebas Feature TDD (`PlanningWorkflowTest`, `RiskManagementTest`) e implementar `PlanningController`, `RiskController`, Form Requests (`SaveScopeApproachRequest`, `SaveScheduleBudgetRequest`, `SaveGovernanceRequest`, `ApproveBaselineRequest`, `SaveRiskRequest`) y rutas en `routes/web.php`.

## Phase 5: T004 — Vistas Accesibles con Diagrama de Gantt, Seeder y Cierre

- [ ] T004 Implementar vistas WCAG 2.2 AA en español (`projects/planning/show.blade.php` con diagrama de Gantt accesible + tabla equivalente y líneas base, `projects/planning/risks.blade.php`), `resources/js/planning-forms.js`, enlaces en `projects/show.blade.php`, ampliación de `PortfolioDemoSeeder`, actualización de `README.md`/`CLAUDE.md` y verificación integral (Pint, Larastan, PHPUnit, cobertura ≥ 80 % y Vite).
