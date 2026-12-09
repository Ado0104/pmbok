# Contratos HTTP: Fase de Ejecución (`007-fase-ejecucion`)

| Método | URI | Nombre | Autorización | Acción |
|---|---|---|---|---|
| `GET` | `/proyectos/{project}/ejecucion/kanban` | `projects.execution.kanban.index` | `view` | Tablero Kanban, métricas AC/horas y formularios. |
| `POST` | `/proyectos/{project}/ejecucion/kanban` | `projects.execution.kanban.store` | `update` | Crear tarea Kanban. |
| `PATCH` | `/proyectos/{project}/ejecucion/kanban/{task}` | `projects.execution.kanban.update` | `update` | Actualizar estado, responsable y avance `%`. |
| `POST` | `/proyectos/{project}/ejecucion/kanban/{task}/registros` | `projects.execution.kanban.log-work` | `update` | Registrar horas trabajadas y costo real (AC). |
| `DELETE` | `/proyectos/{project}/ejecucion/kanban/{task}` | `projects.execution.kanban.destroy` | `update` | Eliminar tarea Kanban. |
| `GET` | `/proyectos/{project}/ejecucion/incidentes` | `projects.execution.incidents.index` | `view` | Listado de incidentes por prioridad y estado. |
| `POST` | `/proyectos/{project}/ejecucion/incidentes` | `projects.execution.incidents.store` | `update` | Registrar incidente. |
| `PUT` | `/proyectos/{project}/ejecucion/incidentes/{incident}` | `projects.execution.incidents.update` | `update` | Actualizar estado o resolución de incidente. |
| `GET` | `/proyectos/{project}/ejecucion/entregables` | `projects.execution.deliverables.index` | `view` | Gestión y aceptación de entregables ante el cliente. |
| `POST` | `/proyectos/{project}/ejecucion/entregables` | `projects.execution.deliverables.store` | `update` | Crear entregable construido. |
| `POST` | `/proyectos/{project}/ejecucion/entregables/{deliverable}/presentar` | `projects.execution.deliverables.submit` | `update` | Presentar entregable al cliente. |
| `POST` | `/proyectos/{project}/ejecucion/entregables/{deliverable}/decidir` | `projects.execution.deliverables.decide` | `update` | Registrar aceptación o rechazo (vuelve a trabajo con motivo). |
