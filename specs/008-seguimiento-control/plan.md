# Plan de Implementación: Seguimiento, Control y Cambios

**Branch**: `008-seguimiento-control` (`iteracion-3-controlar-cerrar`) | **Date**: 2026-12-08 | **Spec**: [spec.md](spec.md)

## Summary

Implementar el motor de Valor Ganado (**EVM**), el flujo formal de **Solicitudes de Cambio** con versionado automático de `BaselineVersion` y el registro de **Lecciones Aprendidas** en curso, manteniendo aislamiento por proyecto y auditoría completa.

## Source Code Layout

- Enums: `ChangeRequestStatus` (`pendiente|aprobada|rechazada`)
- Models: `EvmSnapshot` (`evm_snapshots`), `ChangeRequest` (`change_requests`), `LessonLearned` (`lessons_learned`)
- Services: `EvmService`, `ChangeRequestService`, `LessonLearnedService`
- Controllers: `Monitoring\EvmController`, `Monitoring\ChangeRequestController`, `Monitoring\LessonLearnedController`
- Views: `resources/views/projects/monitoring/{evm,changes,lessons}.blade.php`
