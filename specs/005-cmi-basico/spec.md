# Especificación de Funcionalidad: CMI Básico de Proyecto y de Portafolio

**Feature Branch**: `005-cmi-basico` (integrada en `iteracion-1-mvp`)

**Created**: 2026-12-08

**Status**: Approved for Planning

**Input**: Descripción en `plan.md` §4 (005 · CMI básico - cierre del MVP): "Cada gerente necesita un cuadro de mando integral por proyecto que muestre de un vistazo la fase actual, el tiempo que lleva en ella, los entregables completos y pendientes y un semáforo de salud. El Superadmin necesita un cuadro de mando del portafolio con un resumen gerencial de todos los proyectos: distribución por fase y por gerente, proyectos con alertas y acceso al cuadro de mando de cada proyecto. Cada usuario solo ve los cuadros de mando que le corresponden según su rol."

## User Scenarios & Testing *(mandatory)*

### User Story 1 - CMI por proyecto para el gerente asignado y Superadmin (Priority: P1)

Como gerente asignado (`Administrador`) o líder PMO (`Superadmin`) necesito consultar el Cuadro de Mando Integral básico de un proyecto para visualizar su fase actual, los días transcurridos en esa fase, el conteo y detalle de entregables obligatorios completos y pendientes, el semáforo de salud con su justificación y la lectura inicial de las cuatro perspectivas del CMI.

**Why this priority**: Permite al gerente y a la PMO detectar retrasos o entregables pendientes desde el MVP antes de solicitar cambios de fase.

**Independent Test**: Se verifica consultando `/proyectos/{project}/cmi` con proyectos en distintos estados y antigüedades de fase, comprobando que los números coinciden con los registros reales, que un gerente externo recibe `403` y que el semáforo aplica los umbrales por defecto.

**Acceptance Scenarios**:

1. **Given** un proyecto asignado al gerente en fase `Inicio` con entregables parciales, **When** accede a `/proyectos/{project}/cmi`, **Then** visualiza la fase actual, días en la fase, entregables completos frente a pendientes, porcentaje de avance y semáforo (`verde`, `amarillo` o `rojo`) con el motivo calculado.
2. **Given** un proyecto en pausa o con más de 30 días en su fase actual y entregables obligatorios pendientes, **When** se calcula su CMI, **Then** el semáforo marca `rojo` con la alerta correspondiente.
3. **Given** un gerente externo al proyecto, **When** intenta abrir `/proyectos/{project}/cmi`, **Then** recibe acceso denegado (`403`).

---

### User Story 2 - CMI consolidado del portafolio para el Superadmin (Priority: P1)

Como `Superadmin` (líder de la PMO) necesito consultar un Cuadro de Mando del Portafolio que consolide todos los proyectos con la distribución por fase PMBOK 7, la distribución por gerente, el conteo por estado de salud, el listado de proyectos con alertas y el acceso directo al CMI y detalle de cada proyecto.

**Why this priority**: Cierra el MVP cumpliendo la visión consolidada de portafolio exigida en `prompt.md` §1 y §4.

**Independent Test**: Se verifica autenticándose como `Superadmin` en `/cmi/portafolio` con múltiples proyectos en distintas fases y estados (comprobando totales, gráficas y enlaces), y como `Administrador` comprobando respuesta `403`.

**Acceptance Scenarios**:

1. **Given** múltiples proyectos distribuidos entre varios gerentes, fases y estados de salud, **When** el `Superadmin` consulta `/cmi/portafolio`, **Then** ve totales consolidados, distribución por fase y por gerente, proyectos en alerta (`amarillo` y `rojo`) y enlaces al CMI individual de cada proyecto.
2. **Given** una sesión activa de `Administrador` (gerente), **When** intenta acceder a `/cmi/portafolio`, **Then** recibe acceso denegado (`403`).

### Edge Cases

- ¿Qué ocurre si el portafolio aún no tiene proyectos registrados? El CMI de portafolio muestra totales en cero y un estado vacío informativo en español invitando a registrar el primer proyecto.
- ¿Qué ocurre si un proyecto ya cerró (`status = cerrado`)? Su semáforo refleja `verde` (`Proyecto cerrado`) y no genera alertas de retraso.
- ¿Qué pasa si un proyecto no tiene `phase_transitions` aprobadas aún? Los días en fase se calculan desde `created_at` del proyecto (mínimo `0` días).

## Requirements *(mandatory)*

### Functional Requirements

- **FR-001**: El sistema DEBE calcular en un servicio dedicado (`CmiService`) las métricas de CMI por proyecto: fase actual, fecha de entrada y días en fase, entregables obligatorios completos/pendientes y totales, porcentaje de cumplimiento, semáforo de salud (`verde`, `amarillo`, `rojo`) con motivos y resumen básico de las 4 perspectivas del Balanced Scorecard.
- **FR-002**: El sistema DEBE aplicar umbrales por defecto deterministas para el semáforo:
  - `verde`: proyecto cerrado o sin alertas (≤ 14 días en fase con pendientes, o 100 % de entregables completos sin rechazo pendiente).
  - `amarillo`: entre `15` y `30` días en la fase actual con entregables obligatorios pendientes, o última transición rechazada sin nueva solicitud.
  - `rojo`: proyecto `en_pausa` o `> 30` días en la fase actual con entregables obligatorios pendientes.
- **FR-003**: El sistema DEBE calcular para el `Superadmin` el CMI consolidado del portafolio: totales de proyectos y presupuesto preliminar, distribución por fase PMBOK 7, distribución por gerente (con conteo por semáforo), resumen por semáforo y listado de proyectos con alertas ordenado por severidad (`rojo` antes que `amarillo`) con enlace al CMI individual.
- **FR-004**: El acceso DEBE respetar estrictamente roles y aislamiento: `/cmi/portafolio` solo para `Superadmin` (`403` para gerentes); `/proyectos/{project}/cmi` solo para `Superadmin` o el gerente asignado (`403` para otros gerentes).
- **FR-005**: Las vistas de CMI DEBEN incluir gráficas renderizadas con librería JavaScript (`Chart.js`) acompañadas de tablas/textos equivalentes en español para cumplir **WCAG 2.2 AA** sin depender únicamente del color.

### Key Entities *(include if feature involves data)*

- **Resumen CMI de Proyecto (`ProjectCmiSummary`)**: DTO calculado en tiempo real desde `Project`, `ProjectCharter` y `Stakeholder`.
- **Resumen CMI de Portafolio (`PortfolioCmiSummary`)**: DTO consolidado sobre todas las colecciones `projects` y `users`.

## Success Criteria *(mandatory)*

### Measurable Outcomes

- **SC-001**: Todos los valores numéricos mostrados en el CMI por proyecto y de portafolio coinciden al 100 % con los registros de MongoDB y superan pruebas unitarias deterministas de umbrales.
- **SC-002**: El 100 % de las pruebas de autorización confirman `403` para gerentes en `/cmi/portafolio` y en CMI de proyectos ajenos.
- **SC-003**: Cobertura ≥ 80 % en `app/Services` y `app/Policies`, Pint `passed`, Larastan nivel 5 con `0` errores y assets Vite compilados con `Chart.js`.
