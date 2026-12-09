# Especificación de Funcionalidad: Fase de Inicio (PMBOK 7.ª edición)

**Feature Branch**: `004-fase-inicio` (integrada en `iteracion-1-mvp`)

**Created**: 2026-12-08

**Status**: Approved for Planning

**Input**: Descripción en `plan.md` §4 (004 · Fase de Inicio): "En la fase de Inicio, el gerente de proyecto debe elaborar el acta de constitución del proyecto (objetivo, justificación de negocio, alcance de alto nivel, presupuesto y fechas preliminares, sponsor, supuestos y restricciones) y registrar a los interesados con su rol, nivel de poder e interés y estrategia de involucramiento, viéndolos en una matriz de poder e interés. El sponsor debe aprobar el acta y esa aprobación queda registrada. Con el acta aprobada y al menos un interesado registrado, la fase de Inicio se considera completa y el proyecto puede solicitar el paso a Planificación."

## User Scenarios & Testing *(mandatory)*

### User Story 1 - Elaboración y actualización auditada del Acta de Constitución (Priority: P1)

Como gerente asignado (`Administrador`) necesito elaborar y actualizar el Acta de Constitución de mi proyecto (objetivo, justificación de negocio, alcance de alto nivel, presupuesto y fechas preliminares, sponsor, supuestos y restricciones) para formalizar la autorización inicial del proyecto bajo el dominio **Enfoque de desarrollo y ciclo de vida** e **Interesados**.

**Why this priority**: El acta es el documento fundacional de la fase de Inicio y habilita la aprobación formal del sponsor.

**Independent Test**: Se verifica creando y editando el acta desde un proyecto en fase `Inicio` como gerente asignado, comprobando que cada cambio queda en `audit_logs` (`old_values`/`new_values`) y que el entregable `INI-ACTA` se marca completo automáticamente.

**Acceptance Scenarios**:

1. **Given** un proyecto asignado al gerente en fase `Inicio`, **When** guarda el acta con todos los campos obligatorios completos, **Then** el acta se persiste, se sincroniza el entregable `INI-ACTA` como completado y se registra `charter.saved` en auditoría.
2. **Given** un acta previamente aprobada por el sponsor, **When** el gerente modifica su contenido, **Then** el sistema guarda el historial de cambios en auditoría y revoca la aprobación vigente del sponsor (`INI-SPONSOR` vuelve a pendiente) hasta confirmar nueva conformidad.

---

### User Story 2 - Registro de aprobación del Sponsor (Priority: P1)

Como gerente asignado necesito registrar la aprobación formal del sponsor sobre el Acta de Constitución (nombre del sponsor, fecha y comentario de conformidad) para completar el entregable `INI-SPONSOR`.

**Why this priority**: Sin la aprobación registrada del sponsor no se puede completar la fase de Inicio ni solicitar el paso a Planificación.

**Independent Test**: Se verifica intentando aprobar un acta no elaborada (bloqueado), elaborándola y registrando la aprobación del sponsor, comprobando la persistencia de fecha/nombre/comentario, la auditoría `charter.sponsor_approved` y el estado completado de `INI-SPONSOR`.

**Acceptance Scenarios**:

1. **Given** un proyecto sin acta guardada, **When** se intenta registrar la aprobación del sponsor, **Then** el sistema rechaza la operación indicando que primero debe elaborarse el acta.
2. **Given** un proyecto con acta guardada, **When** el gerente registra la aprobación del sponsor con nombre, fecha y comentario, **Then** el acta queda en estado `aprobada`, se marca completo el entregable `INI-SPONSOR` y se registra en auditoría.

---

### User Story 3 - Registro de interesados y Matriz de Poder e Interés (Priority: P1)

Como gerente asignado necesito registrar, editar y eliminar interesados del proyecto con su rol, nivel de poder (`alto`/`bajo`), nivel de interés (`alto`/`bajo`) y estrategia de involucramiento, visualizándolos automáticamente en una matriz 2×2 de poder e interés para gestionar el dominio **Interesados**.

**Why this priority**: Con el acta aprobada y al menos un interesado registrado, la fase de Inicio cumple el 100 % de sus entregables obligatorios y habilita la solicitud de paso a Planificación.

**Independent Test**: Se verifica creando interesados en distintos cuadrantes, comprobando su ubicación en la matriz 2×2 y verificando que `INI-INTERESADOS` se completa al existir al menos un interesado y vuelve a pendiente si se eliminan todos.

**Acceptance Scenarios**:

1. **Given** un proyecto en fase `Inicio`, **When** el gerente registra un interesado con poder `alto` e interés `alto`, **Then** aparece en el cuadrante «Gestionar de cerca» de la matriz y el entregable `INI-INTERESADOS` se marca completo.
2. **Given** un proyecto con acta aprobada por el sponsor y al menos un interesado registrado, **When** el gerente consulta el proyecto, **Then** todos los entregables obligatorios de `Inicio` figuran completos y puede solicitar el paso a `Planificación`.
3. **Given** un gerente externo al proyecto o el `Superadmin`, **When** el gerente externo intenta consultar/editar el acta o interesados recibe `403`, y cuando el `Superadmin` los consulta los visualiza en modo solo lectura.

### Edge Cases

- ¿Qué ocurre si el proyecto ya avanzó fuera de `Inicio` (ej. a `Planificación`) o está `Cerrado`? El acta y la matriz siguen visibles en solo lectura, sin admitir ediciones directas desde Inicio ni aprobación retroactiva sin reapertura formal.
- ¿Qué ocurre si se elimina el último interesado registrado mientras el proyecto sigue en `Inicio`? `INI-INTERESADOS` pasa automáticamente a pendiente y bloquea la solicitud de paso a Planificación.
- ¿Qué ocurre si otro gerente intenta acceder a `/proyectos/{project}/inicio/acta` o `/proyectos/{project}/inicio/interesados`? Recibe `403 Forbidden`.

## Requirements *(mandatory)*

### Functional Requirements

- **FR-001**: El gerente asignado DEBE poder crear y editar el Acta de Constitución (objetivo, justificación de negocio, alcance de alto nivel, presupuesto preliminar, fechas preliminares, sponsor, supuestos y restricciones) en un proyecto en fase `Inicio`.
- **FR-002**: Cada creación o modificación del acta DEBE auditarse con `old_values` y `new_values` en `audit_logs`, y sincronizar automáticamente `INI-ACTA` en `PhaseEngineService`.
- **FR-003**: El gerente asignado DEBE poder registrar la aprobación del sponsor (nombre del sponsor, fecha de aprobación y comentario) solo cuando exista un acta guardada, marcando `INI-SPONSOR` completo y registrando `charter.sponsor_approved` en auditoría.
- **FR-004**: Cualquier edición del acta posterior a una aprobación DEBE invalidar la aprobación previa y requerir nueva confirmación del sponsor.
- **FR-005**: El gerente asignado DEBE poder gestionar interesados (`name`, `role`, `organization`, `power_level`, `interest_level`, `engagement_strategy`, `contact_info`) con sincronización automática de `INI-INTERESADOS` (`count >= 1`) y auditoría de alta, edición y eliminación.
- **FR-006**: La interfaz DEBE mostrar los interesados agrupados en la matriz 2×2 de Poder e Interés (Gestionar de cerca, Mantener satisfecho, Mantener informado, Monitorear) cumpliendo WCAG 2.2 AA y en español.
- **FR-007**: El acceso debe respetar estrictamente `ProjectPolicy` (`Superadmin` solo lectura; gerente ajeno `403`).

### Key Entities *(include if feature involves data)*

- **Acta de Constitución (`ProjectCharter`)**: Colección `project_charters` (1 documento por proyecto) con datos de apertura, estado (`borrador` | `aprobada`) y metadatos de aprobación del sponsor.
- **Interesado (`Stakeholder`)**: Colección `stakeholders` referenciada por `project_id`, con niveles de poder e interés, cuadrante calculado y estrategia de involucramiento.

## Success Criteria *(mandatory)*

### Measurable Outcomes

- **SC-001**: Con acta elaborada + aprobación del sponsor registrada + ≥ 1 interesado, los 3 entregables obligatorios de `Inicio` (`INI-ACTA`, `INI-SPONSOR`, `INI-INTERESADOS`) quedan completos automáticamente y habilitan la solicitud de paso a `Planificación`.
- **SC-002**: El 100 % de las mutaciones en acta, aprobación e interesados generan entrada en `audit_logs` y respetan aislamiento `403` entre gerentes.
- **SC-003**: Cobertura ≥ 80 % en `app/Services` y `app/Policies`, Pint `passed` y Larastan nivel 5 con `0` errores.
