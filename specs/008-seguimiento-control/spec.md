# Especificación de Funcionalidad: Seguimiento, Control y Gestión de Cambios

**Feature Branch**: `008-seguimiento-control` (integrada en `iteracion-3-controlar-cerrar`)

**Created**: 2026-12-08

**Status**: Approved for Planning

**Input**: Descripción en `plan.md` §4 (008 · Seguimiento, control y cambios): "Durante el seguimiento y control el gerente necesita medir el desempeño del proyecto frente a sus líneas base con la técnica de valor ganado (valor planificado, valor ganado, costo real, variaciones, índices de desempeño de costo y cronograma y estimaciones a la conclusión) en una fecha de corte, con semáforos según umbrales. Cualquier cambio en alcance, cronograma o costo debe tramitarse como una solicitud de cambio con descripción, justificación y análisis de impacto; al aprobarse genera una nueva versión de la línea base y se conserva el historial de versiones. El gerente también actualiza el estado de los riesgos y registra lecciones aprendidas a medida que surgen."

## User Scenarios & Testing *(mandatory)*

### User Story 1 - Medición de Valor Ganado (EVM) con fecha de corte y semáforos (Priority: P1)

Como gerente asignado (`Administrador`) o líder PMO (`Superadmin`), necesito calcular y registrar mediciones de Valor Ganado (`PV`, `EV`, `AC`, `CV`, `SV`, `CPI`, `SPI`, `EAC`, `ETC`, `VAC`) contra la versión vigente de línea base (`BAC`) con fecha de corte y semáforos automáticos para evaluar la salud real del costo y cronograma.

### User Story 2 - Solicitudes de cambio que versionan líneas base congeladas (Priority: P1)

Como gerente asignado necesito presentar solicitudes de cambio con descripción, justificación y análisis de impacto en alcance, plazo y costo; al aprobarse por el líder PMO (`Superadmin`), el sistema DEBE generar una nueva versión histórica de la línea base (`BaselineVersion` v2, v3...) actualizando `ProjectPlan` y conservando las versiones previas.

### User Story 3 - Seguimiento de riesgos y lecciones aprendidas en curso (Priority: P1)

Como gerente asignado necesito actualizar el estado y disparadores de los riesgos del proyecto y registrar lecciones aprendidas a medida que surgen, sincronizando los entregables `SEG-EVM` y `SEG-RIESGOS-CAMBIOS` cuando no existan cambios pendientes.

## Requirements *(mandatory)*

- **FR-001**: `EvmService` DEBE calcular `PV`, `EV`, `AC`, `CV`, `SV`, `CPI`, `SPI`, `EAC`, `ETC`, `VAC` validados con casos numéricos conocidos en tests unitarios y almacenar snapshots históricos en `evm_snapshots`.
- **FR-002**: `ChangeRequestService` DEBE gestionar solicitudes `pendiente → aprobada | rechazada`, generando automáticamente una nueva versión de `BaselineVersion` al aprobar y bloqueando el cierre/transición con cambios pendientes.
- **FR-003**: `LessonLearnedService` DEBE registrar lecciones aprendidas asociadas al proyecto y fase, consultables posteriormente en Cierre y portafolio.
- **FR-004**: Toda acción queda auditada en `AuditLog` y protegida por `ProjectPolicy`.
