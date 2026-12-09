# Contratos HTTP: Seguimiento y Control (`008-seguimiento-control`)

| Método | URI | Nombre | Autorización | Acción |
|---|---|---|---|---|
| `GET` | `/proyectos/{project}/control/evm` | `projects.monitoring.evm.index` | `view` | Panel EVM con último corte, semáforos e historial. |
| `POST` | `/proyectos/{project}/control/evm` | `projects.monitoring.evm.store` | `update` | Calcular y registrar medición EVM a fecha de corte. |
| `GET` | `/proyectos/{project}/control/cambios` | `projects.monitoring.changes.index` | `view` | Listado de solicitudes de cambio y versiones de línea base. |
| `POST` | `/proyectos/{project}/control/cambios` | `projects.monitoring.changes.store` | `update` | Crear solicitud de cambio (`pendiente`). |
| `POST` | `/proyectos/{project}/control/cambios/{changeRequest}/aprobar` | `projects.monitoring.changes.approve` | `approvePhase` | Aprobar cambio y generar nueva versión de `BaselineVersion`. |
| `POST` | `/proyectos/{project}/control/cambios/{changeRequest}/rechazar` | `projects.monitoring.changes.reject` | `approvePhase` | Rechazar solicitud con comentario. |
| `GET` | `/proyectos/{project}/control/lecciones` | `projects.monitoring.lessons.index` | `view` | Lecciones aprendidas del proyecto. |
| `POST` | `/proyectos/{project}/control/lecciones` | `projects.monitoring.lessons.store` | `update` | Registrar lección aprendida en curso. |
