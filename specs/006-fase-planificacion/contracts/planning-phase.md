# Contratos HTTP y Reglas: Fase de Planificación (`006-fase-planificacion`)

## Rutas (bajo middleware `['auth', 'active']`)

| Método | URI | Nombre | Autorización | Acción |
|---|---|---|---|---|
| `GET` | `/proyectos/{project}/planificacion` | `projects.planning.show` | `view` sobre `$project` | Muestra planificación completa, Gantt, presupuesto BAC, RACI, comunicaciones, calidad y estado de líneas base (`v1+`). |
| `PUT` | `/proyectos/{project}/planificacion/enfoque-alcance` | `projects.planning.scope.save` | `update` sobre `$project` | Guarda enfoque + ítems EDT/Backlog (bloqueado si línea base congelada). |
| `PUT` | `/proyectos/{project}/planificacion/cronograma-costos` | `projects.planning.schedule-budget.save` | `update` sobre `$project` | Guarda actividades Gantt + partidas de costo (bloqueado si línea base congelada). |
| `PUT` | `/proyectos/{project}/planificacion/equipo-calidad` | `projects.planning.governance.save` | `update` sobre `$project` | Guarda RACI, plan de comunicaciones y criterios de calidad/aceptación. |
| `POST` | `/proyectos/{project}/planificacion/aprobar-lineas-base` | `projects.planning.baseline.approve` | `update` sobre `$project` | Congela líneas base creando `BaselineVersion` v1 y completa `PLA-CRONOGRAMA-COSTOS`. |
| `GET` | `/proyectos/{project}/planificacion/riesgos` | `projects.planning.risks.index` | `view` sobre `$project` | Lista riesgos ordenados por severidad con formulario de alta/edición. |
| `POST` | `/proyectos/{project}/planificacion/riesgos` | `projects.planning.risks.store` | `update` sobre `$project` | Registra nuevo riesgo calculando `severity = probability * impact`. |
| `PUT` | `/proyectos/{project}/planificacion/riesgos/{risk}` | `projects.planning.risks.update` | `update` sobre `$project` + pertenencia | Actualiza riesgo y recalcula severidad. |
| `DELETE` | `/proyectos/{project}/planificacion/riesgos/{risk}` | `projects.planning.risks.destroy` | `update` sobre `$project` + pertenencia | Elimina riesgo y re-sincroniza `PLA-RACI-RIESGOS`. |
