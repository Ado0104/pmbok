# Research: Fase de Cierre (`009-fase-cierre`)

- **Bloqueos de cierre estricto**: Se consulta directamente `ExecutionDeliverable` (`status != aceptado`) y `ChangeRequest` (`status = pendiente`) en `ProjectClosureService::validateReadiness()`. Así el estado se calcula en vivo sin depender de banderas manuales.
- **Modo solo lectura post-cierre**: `ProjectStatus::Cerrado` ya está protegido en `PlanningService`, `RiskService`, `ExecutionTaskService`, `IncidentService`, `ExecutionDeliverableService`, `EvmService`, `ChangeRequestService`, `LessonLearnedService`, `PhaseEngineService` y ahora en `ProjectClosureService`.
