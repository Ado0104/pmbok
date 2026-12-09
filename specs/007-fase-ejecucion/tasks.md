---
description: "Lista ordenada de tareas TDD para la spec 007-fase-ejecucion"
---

# Tasks: Fase de Ejecución (`007-fase-ejecucion`)

## Phase 1: Especificación y Diseño (Spec Kit)

- [x] T000 Redactar artefactos Spec Kit de `007-fase-ejecucion` (`spec.md`, `plan.md`, `research.md`, `data-model.md`, `quickstart.md`, `contracts/execution-phase.md`, `tasks.md`)

## Phase 2: T001 — Enums, Modelos MongoDB e Índices de Ejecución

- [x] T001 Escribir pruebas unitarias TDD (`ExecutionModelsTest`) e implementar enums (`TaskStatus`, `IncidentPriority`, `IncidentStatus`, `IncidentOrigin`, `DeliverableAcceptanceStatus`), modelos (`ExecutionTask`, `ProjectIncident`, `ExecutionDeliverable`), índices en `EnsureMongoIndexesCommand` y limpieza en `RefreshesMongoDatabase`.

## Phase 3: T002 — Servicios de Kanban/AC, Incidentes y Entregables

- [ ] T002 Escribir pruebas TDD (`ExecutionServicesTest`) e implementar `ExecutionTaskService`, `IncidentService` y `ExecutionDeliverableService` (avance real, AC acumulado, rechazo de entregable que vuelve a trabajo, auditoría y sincronización `EJE-TAREAS-COSTOS` y `EJE-ENTREGABLES`).

## Phase 4: T003 — Controladores, Form Requests y Rutas de Ejecución

- [ ] T003 Escribir pruebas Feature TDD (`ExecutionWorkflowTest`) e implementar `KanbanTaskController`, `IncidentController`, `ExecutionDeliverableController`, sus Form Requests y rutas en `routes/web.php`.

## Phase 5: T004 — Vistas Kanban, Incidentes, Entregables, Seeder y Cierre

- [ ] T004 Implementar vistas WCAG 2.2 AA en español (`projects/execution/{kanban,incidents,deliverables}.blade.php`), enlaces en `projects/show.blade.php`, datos demo en `PortfolioDemoSeeder`, actualización de `README.md`/`CLAUDE.md` y verificación integral (Pint, Larastan, PHPUnit, cobertura ≥ 80 % y Vite).
