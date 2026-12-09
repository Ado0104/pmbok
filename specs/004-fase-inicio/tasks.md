---
description: "Lista ordenada de tareas TDD para la spec 004-fase-inicio"
---

# Tasks: Fase de Inicio (`004-fase-inicio`)

## Phase 1: Especificación y Diseño (Spec Kit)

- [x] T000 Redactar artefactos Spec Kit de `004-fase-inicio` (`spec.md`, `plan.md`, `research.md`, `data-model.md`, `quickstart.md`, `contracts/initiation-phase.md`, `tasks.md`)

## Phase 2: T001 — Enums, Modelos MongoDB e Índices de Inicio

- [x] T001 Escribir pruebas unitarias TDD (`InitiationModelsTest`) e implementar enums (`CharterStatus`, `PowerInterestLevel`, `StakeholderQuadrant`), modelos (`ProjectCharter`, `Stakeholder`), actualización de índices en `EnsureMongoIndexesCommand` y `RefreshesMongoDatabase`.

## Phase 3: T002 — Servicio de Acta de Constitución y Aprobación del Sponsor

- [x] T002 Escribir pruebas TDD (`InitiationCharterServiceTest`) e implementar `PhaseEngineService::syncDeliverable()` e `InitiationCharterService` (guardado auditado, invalidación de aprobación al editar y aprobación formal del sponsor).

## Phase 4: T003 — Servicio de Interesados y Matriz Poder/Interés

- [ ] T003 Escribir pruebas TDD (`StakeholderServiceTest`) e implementar `StakeholderService` (CRUD aislado por proyecto, agrupación en 4 cuadrantes de matriz poder/interés, sincronización `INI-INTERESADOS` y auditoría).

## Phase 5: T004 — Controladores, Form Requests y Vista de Acta + Sponsor

- [ ] T004 Escribir pruebas Feature TDD (`ProjectCharterTest`) e implementar `ProjectCharterController`, `SaveCharterRequest`, `ApproveCharterRequest` y vista WCAG 2.2 AA `projects/initiation/charter.blade.php`.

## Phase 6: T005 — Controlador y Vista de Interesados, Integración y Cierre

- [ ] T005 Escribir pruebas Feature TDD (`StakeholderMatrixTest`) e implementar `StakeholderController`, `StoreStakeholderRequest`, `UpdateStakeholderRequest`, vista `projects/initiation/stakeholders.blade.php`, enlaces directos en `projects/show.blade.php`, ampliación de `PortfolioDemoSeeder`, actualización de `README.md`/`CLAUDE.md` y verificación integral (Pint, Larastan, PHPUnit, cobertura ≥ 80 % y Vite).
