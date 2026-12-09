# Implementation Plan: CMI Básico de Proyecto y de Portafolio

**Branch**: `005-cmi-basico` (en rama `iteracion-1-mvp`) | **Date**: 2026-12-08 | **Spec**: [spec.md](spec.md)

## Summary

Construir el Cuadro de Mando Integral básico por proyecto y de portafolio para cerrar el MVP (Iteración 1): servicio de cálculo determinista `CmiService` con umbrales por defecto (`verde`, `amarillo`, `rojo`), `CmiPolicy`, controlador `CmiController`, gráficas JavaScript con `Chart.js` compiladas con Vite y vistas Blade accesibles WCAG 2.2 AA en español.

## Technical Context

**Language/Version**: PHP 8.4 (`mongodb`, `pcov`) + Node.js 22 (`Vite` + `Tailwind CSS v4` + `Chart.js`)
**Primary Dependencies**: Laravel 12, `mongodb/laravel-mongodb` (`^5.0`), `chart.js` (`^4.4`)
**Storage**: Lectura agregada sobre MongoDB 7 (`projects`, `users`, `project_charters`, `stakeholders`, `audit_logs`)
**Testing**: PHPUnit 11 con `RefreshesMongoDatabase` y pruebas unitarias deterministas de umbrales
**Target Platform**: Web responsive (escritorio y tableta), interfaz en español WCAG 2.2 AA
**Constraints**: Cobertura ≥ 80 % en `app/Services` y `app/Policies`; Pint y Larastan nivel 5 en verde

## Constitution Check

| Principio | Cumplimiento en Spec 005 | Estado |
|---|---|---|
| I. PMBOK 7.ª edición | Muestra distribución por las 5 fases, estado de entregables y dominio de medición inicial. | Cumple |
| II. Aislamiento por proyecto | `CmiPolicy` restringe `/cmi/portafolio` a `Superadmin` y `/proyectos/{project}/cmi` al gerente asignado o PMO. | Cumple |
| III. Trazabilidad y auditoría | Contabiliza actividad de auditoría e historial de transiciones en la perspectiva de Aprendizaje/Procesos. | Cumple |
| IV. Test-First y rigor numérico | Pruebas unitarias exactas sobre días en fase, porcentajes y umbrales `verde`/`amarillo`/`rojo`. | Cumple |
| V. Calidad continua | Pint, Larastan, PHPUnit, cobertura ≥ 80 % y Vite verificados por tarea. | Cumple |
| VI. Usabilidad y WCAG 2.2 AA | Gráficas Chart.js con `aria-label`, tablas resumen equivalentes y semáforos con etiqueta textual + ícono/color. | Cumple |
| VII. MVC Laravel + MongoDB | `CmiController` delgado delegando en `CmiService`. | Cumple |
| VIII. Entrega incremental | Cierra la Iteración 1 (MVP) en 4 tareas (`T001`–`T004`). | Cumple |

## Project Structure

```text
app/
├── Enums/HealthSignal.php
├── Http/Controllers/CmiController.php
├── Policies/CmiPolicy.php
└── Services/CmiService.php

resources/
├── js/{app.js,cmi-charts.js}
└── views/cmi/{portfolio.blade.php,project.blade.php}
```

## Complexity Tracking

No hay violaciones a la Constitución.
