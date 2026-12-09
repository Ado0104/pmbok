# Especificación de Funcionalidad: Portafolio de Proyectos y Motor de Fases

**Feature Branch**: `003-portafolio-fases` (integrada en `iteracion-1-mvp`)

**Created**: 2026-12-08

**Status**: Approved for Planning

**Input**: Descripción en `plan.md` §4 (003 · Portafolio de proyectos y motor de fases): "El Superadmin necesita registrar los proyectos de software de la organización y asignar a cada uno un gerente responsable, y consultar el portafolio completo con filtros por fase, gerente y estado. Cada proyecto recorre en orden las fases Inicio, Planificación, Ejecución, Seguimiento y control y Cierre. Cada fase tiene entregables obligatorios configurables por el Superadmin. El gerente solo puede solicitar el paso a la siguiente fase cuando todos los entregables obligatorios de la fase actual están completos; el paso queda registrado con fecha, responsable y comentario de aprobación. La interfaz debe mostrar en todo momento en qué fase está el proyecto y qué falta para avanzar."

## User Scenarios & Testing *(mandatory)*

### User Story 1 - Alta, edición y filtrado del portafolio por el Superadmin (Priority: P1)

Como `Superadmin` (líder de la PMO) necesito registrar nuevos proyectos de software, editar sus datos generales, asignar o reasignar un gerente responsable (`Administrador` activo) y consultar el portafolio completo filtrando por fase, gerente, estado o texto, para gobernar todos los proyectos de la organización.

**Why this priority**: Sin registro y asignación de proyectos desde la interfaz, los gerentes no tienen proyectos reales que conducir por el ciclo de vida.

**Independent Test**: Se verifica autenticándose como `Superadmin` para crear y editar un proyecto asignado a un gerente, filtrarlo en el portafolio y confirmar que un `Administrador` recibe `403` al intentar crear o editar proyectos del portafolio.

**Acceptance Scenarios**:

1. **Given** una sesión activa de `Superadmin` y al menos un usuario activo con rol `Administrador`, **When** registra un proyecto con código único, nombre, sponsor, fechas preliminares, presupuesto preliminar y gerente asignado, **Then** el proyecto inicia en fase `Inicio`, estado `Activo`, recibe los entregables configurados de la plantilla y queda registrado en auditoría.
2. **Given** un portafolio con múltiples proyectos en distintas fases, estados y gerentes, **When** el `Superadmin` aplica filtros combinados por fase, gerente y estado, **Then** el listado muestra únicamente los proyectos coincidentes; un `Administrador` sigue viendo exclusivamente los suyos filtrados.
3. **Given** una sesión activa de `Administrador`, **When** intenta acceder a crear o editar un proyecto en el portafolio administrativo, **Then** recibe acceso denegado (`403`).

---

### User Story 2 - Configuración de entregables obligatorios por fase PMBOK 7 (Priority: P1)

Como `Superadmin` necesito configurar la lista de entregables obligatorios de cada una de las 5 fases (`Inicio`, `Planificación`, `Ejecución`, `Seguimiento y control`, `Cierre`), asociando cada entregable a uno o más de los 8 dominios de desempeño del PMBOK 7, para estandarizar los criterios de avance en la organización.

**Why this priority**: El motor de fases depende de criterios explícitos de completitud por fase y trazabilidad hacia PMBOK 7.

**Independent Test**: Se verifica configurando entregables en `/admin/fases`, comprobando que un nuevo proyecto hereda esos entregables con sus dominios PMBOK 7 y que un `Administrador` recibe `403` al intentar modificar plantillas.

**Acceptance Scenarios**:

1. **Given** una sesión activa de `Superadmin`, **When** añade, edita o marca como obligatorio/opcional un entregable en una fase con sus dominios PMBOK 7, **Then** la plantilla se guarda y queda auditada.
2. **Given** un proyecto ya creado antes de modificar la plantilla global, **When** se edita la plantilla global, **Then** las aprobaciones históricas ya registradas del proyecto no se pierden ni alteran retroactivamente.

---

### User Story 3 - Motor estricto de fases, entregables y aprobación de paso (Priority: P1)

Como gerente asignado (`Administrador`) necesito registrar el cumplimiento de los entregables de la fase actual y solicitar el paso a la siguiente fase únicamente cuando todos los entregables obligatorios estén completos; y como `Superadmin` necesito aprobar o rechazar esa solicitud dejando fecha, responsable y comentario registrados, o registrar una reapertura excepcional a la fase anterior con justificación.

**Why this priority**: Es la regla central de gobernanza del producto (`prompt.md` §3 y §8.2).

**Independent Test**: Se verifica intentando solicitar avance con entregables pendientes (bloqueado), completando los obligatorios, solicitando el paso como gerente y aprobando como `Superadmin`, comprobando que no se pueden saltar fases y que todo queda en el historial de transiciones y auditoría.

**Acceptance Scenarios**:

1. **Given** un proyecto en fase `Inicio` con al menos un entregable obligatorio pendiente, **When** el gerente asignado intenta solicitar el paso a `Planificación`, **Then** el sistema bloquea la solicitud indicando exactamente qué entregables faltan.
2. **Given** un proyecto con el 100 % de los entregables obligatorios de la fase actual completados, **When** el gerente envía la solicitud de paso de fase, **Then** queda registrada como solicitud pendiente para aprobación de la PMO.
3. **Given** una solicitud pendiente de paso de fase, **When** el `Superadmin` la aprueba con comentario, **Then** el proyecto avanza estrictamente a la fase siguiente inmediata y registra en `phase_transitions` y en `audit_logs` la fecha, el responsable y el comentario.
4. **Given** un proyecto en cualquier fase posterior a `Inicio`, **When** se intenta saltar fases (ej. de `Inicio` a `Ejecución`) o retroceder sin registro formal, **Then** el motor rechaza la operación; solo el `Superadmin` puede reabrir la fase inmediata anterior registrando un comentario obligatorio.

---

### User Story 4 - Indicador visual de progreso del ciclo de vida (Priority: P2)

Como usuario autorizado necesito visualizar en el detalle del proyecto un indicador de progreso con las 5 fases en orden, la fase actual resaltada, los entregables pendientes para avanzar y el historial de aprobaciones, para saber en todo momento qué falta para pasar a la siguiente fase.

**Why this priority**: Materializa la navegación guiada por fases exigida en `prompt.md` §5.

**Independent Test**: Se verifica abriendo el detalle de un proyecto como gerente asignado o `Superadmin` y comprobando los 5 pasos del ciclo de vida, sus dominios PMBOK 7, la lista de requisitos pendientes y el historial de transiciones.

**Acceptance Scenarios**:

1. **Given** un proyecto en fase `Inicio` con entregables completados y pendientes, **When** el gerente asignado o el `Superadmin` consulta su detalle, **Then** ve las 5 fases en orden, el porcentaje/conteo de entregables obligatorios completados en la fase actual, qué falta exactamente para solicitar el paso y el historial de aprobaciones previas.

### Edge Cases

- ¿Qué ocurre si se intenta asignar como gerente a un usuario inactivo o con rol `Superadmin`? La validación rechaza la asignación y exige un `Administrador` activo.
- ¿Qué ocurre si dos usuarios intentan aprobar simultáneamente la misma solicitud o un gerente solicita paso cuando ya existe una solicitud pendiente? El motor verifica el estado actual antes de persistir y evita transiciones duplicadas.
- ¿Qué pasa cuando un proyecto llega a `Cierre` y se aprueba su cierre? No tiene fase siguiente y su estado pasa a `cerrado` sin permitir nuevas solicitudes de avance.
- ¿Qué ocurre si un proyecto ya existente carece de estructura `phases` (por ejemplo creado en la spec `002`)? Se inicializan sus fases automáticamente desde la plantilla sin perder los datos base.

## Requirements *(mandatory)*

### Functional Requirements

- **FR-001**: El `Superadmin` DEBE poder crear y editar proyectos (`code` único, `name`, `description`, `sponsor_name`, `manager_id`, `status`, `planned_start_date`, `planned_end_date`, `budget_preliminary`), auditando creación, edición y cambios de gerente.
- **FR-002**: El listado de proyectos DEBE permitir filtrar por `phase`, `manager_id` (para `Superadmin`), `status` y búsqueda por código/nombre, manteniendo estricto aislamiento por gerente asignado.
- **FR-003**: El sistema DEBE gestionar exactamente las 5 fases ordenadas del ciclo de vida: `inicio` → `planificacion` → `ejecucion` → `seguimiento_control` → `cierre`.
- **FR-004**: El `Superadmin` DEBE poder configurar la lista de entregables por fase (`code`, `title`, `description`, `pmbok_domains`, `required`) asociando al menos un dominio de desempeño del PMBOK 7 a cada entregable.
- **FR-005**: El gerente asignado (`Administrador`) DEBE poder marcar/desmarcar entregables de la fase actual con nota de evidencia; ningún otro gerente puede hacerlo (`403`).
- **FR-006**: El gerente asignado solo puede solicitar el paso a la fase siguiente inmediata cuando el 100 % de los entregables `required` de la fase actual estén completados.
- **FR-007**: El `Superadmin` aprueba o rechaza la solicitud de paso de fase con comentario obligatorio en rechazo/reapertura; al aprobar, el proyecto avanza una única fase en orden y registra fecha, responsable y comentario en el historial de transiciones y en `audit_logs`.
- **FR-008**: No se permite saltar fases ni retroceder de forma implícita; una reapertura a la fase inmediata anterior solo puede realizarla el `Superadmin` con motivo explícito auditado.
- **FR-009**: La vista de detalle del proyecto DEBE mostrar de forma accesible (WCAG 2.2 AA, español) la barra de progreso de 5 fases, qué entregables obligatorios faltan para avanzar y el historial de aprobaciones.

### Key Entities *(include if feature involves data)*

- **Plantilla de Fase (`PhaseTemplate`)**: Configuración por fase (`phase`, `order`, `name`, `deliverables[]` con `code`, `title`, `description`, `pmbok_domains[]`, `required`).
- **Proyecto (`Project`)**: Extiende la entidad de `002` con metadatos de portafolio, `phases` embebidas (estado de entregables y `pending_transition`) y `phase_transitions[]` inmutables.

## Success Criteria *(mandatory)*

### Measurable Outcomes

- **SC-001**: El 100 % de los intentos de solicitar avance con entregables obligatorios pendientes, saltar fases o acceder desde otro gerente son rechazados por reglas de dominio/Policy y cubiertos por tests.
- **SC-002**: Cada alta/edición de proyecto, cambio de plantilla, cambio de entregable, solicitud, aprobación, rechazo y reapertura genera su entrada en `audit_logs`.
- **SC-003**: La cobertura en `app/Services` y `app/Policies` se mantiene ≥ 80 % con Pint (`passed`) y Larastan nivel 5 (`0` errores).

## Assumptions

- Las pantallas específicas de entregables de cada fase (Acta de Constitución en Inicio, EDT/Gantt en Planificación, Kanban en Ejecución, EVM en Seguimiento, Informe Final en Cierre) se conectarán a este motor en las specs `004` a `009`; en `003` el gerente registra el cumplimiento y nota de evidencia de cada entregable de forma genérica.
