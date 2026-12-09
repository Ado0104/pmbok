# Especificación de Funcionalidad: Fase de Cierre

**Feature Branch**: `009-fase-cierre` (integrada en `iteracion-3-controlar-cerrar`)

**Created**: 2026-12-08

**Status**: Approved for Planning

**Input**: Descripción en `plan.md` §4 (009 · Fase de Cierre): "Para cerrar un proyecto el gerente debe confirmar que todos los entregables fueron aceptados y que no quedan solicitudes de cambio pendientes, generar un informe final que compare el resultado real con las líneas base de alcance, cronograma, costo y calidad, y consolidar las lecciones aprendidas. Tras la aprobación del cierre, el proyecto queda archivado en modo de solo lectura, se puede consultar y sus lecciones aprendidas quedan disponibles para otros proyectos del portafolio."

## User Scenarios & Testing *(mandatory)*

### User Story 1 - Validación previa, informe final comparativo y consolidación de lecciones (Priority: P1)

Como gerente asignado (`Administrador`) en fase `Cierre`, necesito comprobar automáticamente que no existan entregables sin aceptar ni solicitudes de cambio pendientes, generar el informe final comparado contra las líneas base (alcance, plazo, costo y calidad), registrar la satisfacción del sponsor/cliente y consolidar las lecciones aprendidas del proyecto.

### User Story 2 - Aprobación del cierre, archivo en solo lectura y repositorio de lecciones (Priority: P1)

Como líder PMO (`Superadmin`), necesito aprobar el cierre formal del proyecto bloqueando toda edición futura (`status = cerrado`), mientras el proyecto permanece consultable en solo lectura, cuenta en el CMI del portafolio y comparte sus lecciones aprendidas con el resto de la organización.

## Requirements *(mandatory)*

- **FR-001**: `ProjectClosureService` DEBE impedir el cierre si existen `ExecutionDeliverable` sin aceptar (`status != aceptado`) o `ChangeRequest` en estado `pendiente`.
- **FR-002**: El informe final DEBE comparar alcance, cronograma, costo y calidad reales contra la última `BaselineVersion` vigente e incluir satisfacción del cliente (`1..5`) y resumen consolidado de lecciones aprendidas.
- **FR-003**: Al aprobar el cierre formal (`Superadmin`), `$project->status` DEBE pasar a `Cerrado`, completarse `CIE-ACEPTACION` y `CIE-INFORME-LECCIONES`, auditarse `project.closed_archived` y rechazarse cualquier mutación posterior.
- **FR-004**: Las lecciones aprendidas consolidadas DEBEN poder consultarse en una vista organizacional compartida (`/lecciones-aprendidas`).
