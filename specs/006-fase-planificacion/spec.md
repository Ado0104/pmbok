# Especificación de Funcionalidad: Fase de Planificación y Líneas Base

**Feature Branch**: `006-fase-planificacion` (integrada en `iteracion-2-planificar-ejecutar`)

**Created**: 2026-12-08

**Status**: Approved for Planning

**Input**: Descripción en `plan.md` §4 (006 · Fase de Planificación y líneas base): "En la fase de Planificación el gerente debe elegir el enfoque de desarrollo (predictivo, ágil o híbrido) y, según el enfoque, descomponer el alcance en una estructura de desglose del trabajo o en un backlog priorizado. Debe construir el cronograma con actividades, dependencias e hitos en vista de diagrama de Gantt, estimar el presupuesto por partidas, definir la matriz RACI del equipo, registrar los riesgos con probabilidad, impacto, severidad calculada, respuesta y responsable, definir el plan de comunicaciones y los criterios de calidad y aceptación. Al aprobar la planificación se congelan las líneas base de alcance, cronograma y costo, que solo podrán cambiar más adelante mediante solicitudes de cambio aprobadas."

## User Scenarios & Testing *(mandatory)*

### User Story 1 - Enfoque de desarrollo, alcance (EDT/Backlog), cronograma Gantt y presupuesto (Priority: P1)

Como gerente asignado (`Administrador`) de un proyecto en fase `Planificación`, necesito seleccionar el enfoque de desarrollo (`predictivo`, `ágil` o `híbrido`), descomponer el alcance como EDT/WBS o backlog priorizado, registrar actividades con dependencias e hitos visibles en un diagrama de Gantt y definir el presupuesto por partidas (calculando el total BAC) para consolidar las líneas base de alcance, cronograma y costo.

**Why this priority**: Sin alcance estructurado, cronograma con hitos ni presupuesto por partidas no existen líneas base contra las cuales ejecutar ni calcular valor ganado en fases posteriores.

**Independent Test**: Se verifica guardando enfoque/alcance y cronograma/presupuesto en un proyecto en fase `Planificación`, comprobando que el cálculo del presupuesto total (BAC) coincide con la suma de partidas, que el Gantt renderiza las barras e hitos con sus fechas y que se marca automáticamente `PLA-ENFOQUE`.

**Acceptance Scenarios**:

1. **Given** un proyecto en fase `Planificación` asignado al gerente, **When** selecciona enfoque `híbrido` y guarda ítems de alcance (EDT/backlog), **Then** se persisten con auditoría y se marca como completado el entregable `PLA-ENFOQUE`.
2. **Given** actividades con fechas inicio/fin, dependencias e hitos junto a partidas presupuestarias, **When** guarda cronograma y costos, **Then** el sistema valida fechas coherentes (`end_date >= start_date`), calcula el BAC total y muestra el diagrama de Gantt accesible.
3. **Given** un gerente externo al proyecto o el `Superadmin` intentando editar, **When** envía una mutación a planificación, **Then** el sistema rechaza la operación con `403`.

---

### User Story 2 - Matriz RACI, riesgos con severidad, plan de comunicaciones y criterios de calidad (Priority: P1)

Como gerente asignado necesito definir la matriz RACI del equipo, el registro de riesgos (con cálculo automático de severidad `probabilidad × impacto`, estrategia de respuesta y responsable), el plan de comunicaciones y los criterios de calidad y aceptación para cubrir los dominios **Equipo** e **Incertidumbre** de PMBOK 7.

**Why this priority**: Completa los artefactos de gobierno humano, riesgo, comunicación y aceptación obligatorios antes de congelar la planificación.

**Independent Test**: Se verifica creando/editando/eliminando riesgos, RACI, comunicaciones y criterios de calidad, comprobando cálculo automático `severity = probability * impact`, aislamiento por proyecto y marcado automático de `PLA-RACI-RIESGOS`.

**Acceptance Scenarios**:

1. **Given** un riesgo con `probability = 4` e `impact = 5`, **When** se registra o actualiza en el proyecto, **Then** el sistema calcula `severity = 20`, lo clasifica como `Crítico` y registra el cambio en auditoría.
2. **Given** registros completos de RACI, comunicaciones, criterios de calidad y al menos un riesgo activo, **When** el servicio evalúa entregables, **Then** marca automáticamente como completado `PLA-RACI-RIESGOS`.

---

### User Story 3 - Aprobación de planificación, congelación de líneas base e historial versionado (Priority: P1)

Como gerente asignado necesito aprobar formalmente la planificación para congelar las líneas base de alcance, cronograma y costo en la versión `v1` (`BaselineVersion`), impidiendo cualquier edición directa posterior salvo mediante solicitudes de cambio aprobadas (Spec 008).

**Why this priority**: Garantiza el Principio III de la Constitución (control estricto e inmutable de líneas base).

**Independent Test**: Se verifica aprobando las líneas base con todos los artefactos listos, comprobando la creación de `BaselineVersion` v1, la activación de `PLA-CRONOGRAMA-COSTOS` y el rechazo con error de dominio si se intenta editar alcance, cronograma o presupuesto directamente después de congelar.

**Acceptance Scenarios**:

1. **Given** un proyecto en fase `Planificación` con alcance, cronograma, presupuesto, RACI, riesgos, comunicaciones y calidad completos, **When** el gerente aprueba las líneas base, **Then** `baseline_status` pasa a `aprobada`, se crea `BaselineVersion` `v1` inmutable, se audita `planning.baseline_approved` y se completa `PLA-CRONOGRAMA-COSTOS`.
2. **Given** líneas base ya congeladas (`baseline_status = aprobada`), **When** alguien intenta modificar directamente alcance, cronograma o presupuesto, **Then** el sistema bloquea la edición directa e informa que requiere solicitud de cambio aprobada.

### Edge Cases

- ¿Qué ocurre si se intenta aprobar las líneas base sin haber registrado al menos un riesgo o sin actividades/presupuesto? Se rechaza con mensaje claro indicando qué artefacto falta.
- ¿Qué pasa si una actividad de cronograma tiene `end_date < start_date` o una dependencia inexistente? La validación Form Request en español lo bloquea en línea.
- ¿Qué pasa si el proyecto está en otra fase (`Inicio`, `Ejecución`, etc.) o `cerrado`? Los artefactos pueden consultarse en solo lectura (por quien tiene permiso `view`), pero la edición/aprobación de planificación queda bloqueada.

## Requirements *(mandatory)*

### Functional Requirements

- **FR-001**: El sistema DEBE permitir elegir el enfoque de desarrollo (`predictivo`, `agil`, `hibrido`) y registrar ítems de alcance (EDT/WBS o backlog priorizado con horas estimadas y costo planificado).
- **FR-002**: El sistema DEBE registrar el cronograma (actividades con código, nombre, fechas inicio/fin, dependencia e indicador de hito) y visualizarlo en un diagrama de Gantt accesible en español junto con tabla resumen equivalente.
- **FR-003**: El sistema DEBE registrar el presupuesto por partidas calculando automáticamente el presupuesto total planificado (`BAC`).
- **FR-004**: El sistema DEBE gestionar la matriz RACI (`R`, `A`, `C`, `I`), el plan de comunicaciones y los criterios de calidad y aceptación.
- **FR-005**: El sistema DEBE gestionar un registro independiente de riesgos por proyecto calculando automáticamente `severity = probability * impact` (`1..25`), banda de severidad, estrategia de respuesta, disparadores, responsable y estado (`RiskStatus`).
- **FR-006**: Al aprobar la planificación, el sistema DEBE congelar alcance, cronograma y costo creando `BaselineVersion` `v1` inmutable, impedir ediciones directas posteriores de esas líneas base y completar automáticamente `PLA-CRONOGRAMA-COSTOS`.
- **FR-007**: Toda mutación relevante DEBE auditarse en `AuditLog`, respetar aislamiento por proyecto (`ProjectPolicy`) y mantener vistas WCAG 2.2 AA en español.
