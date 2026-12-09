---
description: "Lista ordenada de tareas TDD para la spec 005-cmi-basico"
---

# Tasks: CMI Básico de Proyecto y de Portafolio (`005-cmi-basico`)

## Phase 1: Especificación y Diseño (Spec Kit)

- [x] T000 Redactar artefactos Spec Kit de `005-cmi-basico` (`spec.md`, `plan.md`, `research.md`, `data-model.md`, `quickstart.md`, `contracts/cmi-basic.md`, `tasks.md`)

## Phase 2: T001 — Semáforo, Policy y Motor de Cálculo CMI

- [x] T001 Escribir pruebas TDD (`CmiPolicyTest`, `CmiServiceTest`) e implementar enum `HealthSignal`, `CmiPolicy` y `CmiService` (días en fase, entregables completos/pendientes, semáforo por umbrales por defecto y agregación de portafolio).

## Phase 3: T002 — Chart.js, Controlador y Rutas Protegidas

- [ ] T002 Instalar `chart.js` y configurar `resources/js/cmi-charts.js` + `resources/js/app.js`; escribir pruebas Feature TDD (`CmiAccessTest`) e implementar `CmiController` y rutas `/proyectos/{project}/cmi` y `/cmi/portafolio`.

## Phase 4: T003 — Vistas CMI Accesibles y Enlaces de Navegación

- [ ] T003 Escribir pruebas Feature de renderizado (`CmiViewsTest`) e implementar `resources/views/cmi/project.blade.php` y `resources/views/cmi/portfolio.blade.php` (WCAG 2.2 AA en español con gráficas Chart.js y tablas resumen) más enlaces en `layouts/app.blade.php`, `projects/index.blade.php` y `projects/show.blade.php`.

## Phase 5: T004 — Datos Demo Variados y Cierre del MVP

- [ ] T004 Ampliar `PortfolioDemoSeeder` con proyectos en distintos semáforos (`verde`, `amarillo`, `rojo`) y fases, actualizar `README.md`/`CLAUDE.md` y ejecutar validación integral (Pint, Larastan, PHPUnit, cobertura ≥ 80 % y Vite `npm run build`).
