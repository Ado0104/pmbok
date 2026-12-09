# Research: Fase de Ejecución (`007-fase-ejecucion`)

- **Costos reales (AC) por tarea**: Se embebe `work_logs[]` dentro de cada `ExecutionTask` manteniendo `actual_hours` y `actual_cost` precalculados en la tarea. Así cada lectura Kanban/EVM agrega `sum('actual_cost')` en una sola consulta indexada por `project_id` sin joins complejos en MongoDB.
- **Rechazo de entregable vuelve a trabajo**: Cuando se registra un rechazo desde el cliente (`reject`), se exige `rejection_reason`, se añade al historial `review_history[]` embebido, y el estado vuelve a `en_trabajo` (`DeliverableAcceptanceStatus::EnTrabajo`) conservando `last_rejection_reason` visible en UI para corrección y nueva presentación.
