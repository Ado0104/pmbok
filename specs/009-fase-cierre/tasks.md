---
description: "Lista ordenada de tareas TDD para la spec 009-fase-cierre"
---

# Tasks: Fase de Cierre (`009-fase-cierre`)

## Phase 1: Especificación y Diseño (Spec Kit)

- [x] T000 Redactar artefactos Spec Kit de `009-fase-cierre` (`spec.md`, `plan.md`, `research.md`, `data-model.md`, `quickstart.md`, `contracts/closure-phase.md`, `tasks.md`)

## Phase 2: T001 — Modelo `ProjectClosure`, Índices y Servicio `ProjectClosureService`

- [x] T001 Escribir pruebas TDD (`ProjectClosureServiceTest`) e implementar `ProjectClosure`, índices MongoDB, limpieza en `RefreshesMongoDatabase` y `ProjectClosureService` (validación estricta de entregables/cambios pendientes, informe comparativo contra líneas base, aprobación/archivado en solo lectura y lecciones organizacionales).

## Phase 3: T002 — Controlador, Form Requests, Rutas y Pruebas Feature

- [x] T002 Escribir pruebas Feature TDD (`ProjectClosureWorkflowTest`) e implementar `ProjectClosureController`, `SaveProjectClosureRequest`, `ApproveClosureRequest` y rutas `/proyectos/{project}/cierre` y `/lecciones-aprendidas`.

## Phase 4: T003 — Vistas Accesibles de Cierre y Lecciones, Demo Seeder y Cierre Iteración 3

- [x] T003 Implementar vistas WCAG 2.2 AA (`projects/closure/show.blade.php`, `lessons/organizational.blade.php`), enlaces en `layouts/app.blade.php` y `projects/show.blade.php`, datos en `PortfolioDemoSeeder` (`PRJ-005`), actualizar `README.md`/`CLAUDE.md` y validar Pint, Larastan, PHPUnit, cobertura ≥ 80 % y Vite.
