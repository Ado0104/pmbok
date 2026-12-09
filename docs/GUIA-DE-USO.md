# Guía de Uso por Rol y Usuarios de Prueba

## 1. Usuarios de Prueba (Demo Seeder)

Tras ejecutar `php artisan mongodb:ensure-indexes && php artisan db:seed --class=PortfolioDemoSeeder`, quedan disponibles:

| Rol | Correo | Contraseña | Acceso |
|---|---|---|---|
| **Superadmin (Líder PMO)** | `pmo@utpl.edu.ec` | `Pmbok2026!` | Todo el portafolio (solo lectura operativa), aprobación de fases y solicitudes de cambio, usuarios, plantillas de fases, auditoría, CMI consolidado y umbrales KPI. |
| **Administrador (Gerente 1)** | `gerente1@utpl.edu.ec` | `Pmbok2026!` | Gestión completa de sus proyectos asignados (`PRJ-001`, `PRJ-004`) y su CMI individual. |
| **Administrador (Gerente 2)** | `gerente2@utpl.edu.ec` | `Pmbok2026!` | Gestión completa de sus proyectos asignados (`PRJ-002`, `PRJ-005`) y su CMI individual. |
| **Administrador (Gerente 3)** | `gerente3@utpl.edu.ec` | `Pmbok2026!` | Gestión completa de sus proyectos asignados (`PRJ-003`) y su CMI individual. |

## 2. Guía para el Superadmin (Líder de la PMO)

1. **Portafolio y asignación** (`/proyectos`, `/admin/proyectos/crear`): crear proyectos, asignar gerente responsable y consultar el portafolio con filtros por fase, gerente y estado.
2. **Aprobaciones y gobierno** (`/proyectos/{id}`, `/admin/fases`, `/proyectos/{id}/control/cambios`): aprobar o rechazar solicitudes de paso de fase, configurar entregables obligatorios por dominio PMBOK 7 y decidir solicitudes de cambio (generando versiones `v2+` de línea base) o cierres formales.
3. **CMI de Portafolio y Umbrales** (`/cmi/portafolio`, `/admin/cmi/umbrales`): supervisar ranking de salud, presupuesto BAC vs. AC, proyectos en alerta y exportar a PDF o Excel (`.xlsx`).
4. **Usuarios y Auditoría** (`/admin/usuarios`, `/auditoria`): administrar cuentas/roles y revisar la bitácora inmutable.

## 3. Guía para el Administrador (Gerente de Proyecto)

1. **Inicio**: completar el Acta de Constitución (`/proyectos/{id}/inicio/acta`), registrar aprobación del sponsor y mapear interesados en la matriz Poder/Interés (`/proyectos/{id}/inicio/interesados`).
2. **Planificación**: elegir enfoque (`predictivo`/`ágil`/`híbrido`), definir EDT/Backlog, cronograma Gantt, presupuesto BAC, matriz RACI, comunicaciones y calidad (`/proyectos/{id}/planificacion`), registrar riesgos (`/proyectos/{id}/planificacion/riesgos`) y congelar líneas base (`v1`).
3. **Ejecución**: operar tareas Kanban y registrar horas/costos reales (`AC`) (`/proyectos/{id}/ejecucion/kanban`), gestionar incidentes (`/proyectos/{id}/ejecucion/incidentes`) y presentar entregables al cliente (`/proyectos/{id}/ejecucion/entregables`).
4. **Seguimiento y Control**: registrar mediciones EVM (`/proyectos/{id}/control/evm`), tramitar solicitudes de cambio (`/proyectos/{id}/control/cambios`) y registrar lecciones aprendidas (`/proyectos/{id}/control/lecciones`).
5. **Cierre y CMI**: redactar informe final comparativo (`/proyectos/{id}/cierre`), consultar lecciones compartidas (`/lecciones-aprendidas`) y monitorear el CMI del proyecto (`/proyectos/{id}/cmi`) exportable a PDF/Excel.
