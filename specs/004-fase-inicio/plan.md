# Implementation Plan: Fase de Inicio (`004-fase-inicio`)

**Branch**: `004-fase-inicio` (en rama `iteracion-1-mvp`) | **Date**: 2026-12-08 | **Spec**: [spec.md](spec.md)

## Summary

Implementar los artefactos formales de la fase de Inicio del PMBOK 7: Acta de Constitución (`ProjectCharter`, edición auditada y registro de aprobación del sponsor) y Registro de Interesados con Matriz 2×2 de Poder e Interés (`Stakeholder`), conectados automáticamente al motor de entregables de `PhaseEngineService` (`INI-ACTA`, `INI-SPONSOR`, `INI-INTERESADOS`) y protegidos por `ProjectPolicy`.

## Technical Context

**Language/Version**: PHP 8.4 (`mongodb`, `pcov`) + Node.js 22 (Vite + Tailwind CSS v4)
**Primary Dependencies**: Laravel 12, `mongodb/laravel-mongodb` (`^5.0`)
**Storage**: MongoDB 7 (colecciones `project_charters`, `stakeholders`, `projects`, `audit_logs`)
**Testing**: PHPUnit 11 con `RefreshesMongoDatabase`
**Target Platform**: Web responsive (escritorio y tableta), interfaz en español WCAG 2.2 AA
**Constraints**: Cobertura ≥ 80 % en `app/Services` y `app/Policies`; Pint y Larastan nivel 5 en verde

## Constitution Check

| Principio | Cumplimiento en Spec 004 | Estado |
|---|---|---|
| I. PMBOK 7.ª edición | Cubre los dominios *Interesados* y *Enfoque de desarrollo y ciclo de vida* mediante acta, matriz e hitos de aprobación. | Cumple |
| II. Aislamiento por proyecto | Toda ruta de acta e interesados pasa por `ProjectPolicy::view` / `ProjectPolicy::update`. | Cumple |
| III. Trazabilidad y auditoría | `InitiationCharterService` y `StakeholderService` auditan creación, edición, eliminación y aprobación del sponsor. | Cumple |
| IV. Test-First y rigor | Pruebas unitarias y Feature TDD antes de implementar; cobertura ≥ 80 %. | Cumple |
| V. Calidad continua | Pint, Larastan, PHPUnit y Vite verificados en cada tarea. | Cumple |
| VI. Usabilidad y WCAG 2.2 AA | Formularios accesibles con `<label>`, `aria-describedby`, confirmación al eliminar interesados y matriz comprensible sin depender solo del color. | Cumple |
| VII. MVC Laravel + MongoDB | Colecciones referenciadas `project_charters` y `stakeholders` con índices en `project_id`. | Cumple |
| VIII. Entrega incremental | 5 tareas atómicas (`T001`–`T005`) con commit y push por tarea. | Cumple |

## Project Structure

```text
app/
├── Enums/{CharterStatus,PowerInterestLevel,StakeholderQuadrant}.php
├── Http/
│   ├── Controllers/Initiation/{ProjectCharterController,StakeholderController}.php
│   └── Requests/Initiation/{ApproveCharterRequest,SaveCharterRequest,StoreStakeholderRequest,UpdateStakeholderRequest}.php
├── Models/{ProjectCharter,Stakeholder}.php
└── Services/{InitiationCharterService,StakeholderService}.php
```

## Complexity Tracking

No hay violaciones a la Constitución.
