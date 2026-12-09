# Especificación de Funcionalidad: Fase de Ejecución

**Feature Branch**: `007-fase-ejecucion` (integrada en `iteracion-2-planificar-ejecutar`)

**Created**: 2026-12-08

**Status**: Approved for Planning

**Input**: Descripción en `plan.md` §4 (007 · Fase de Ejecución): "En la fase de Ejecución el gerente y su equipo gestionan las tareas derivadas de la planificación en un tablero Kanban con responsable, estado, porcentaje de avance y fechas. Se registran las horas trabajadas y los costos reales por tarea, y los incidentes con su prioridad, responsable y resolución. Los entregables terminados se presentan al cliente, que los acepta o rechaza con un motivo; un entregable rechazado vuelve a trabajo. El avance y los costos reales deben quedar disponibles para medir el desempeño frente a las líneas base."

## User Scenarios & Testing *(mandatory)*

### User Story 1 - Tablero Kanban de tareas y registro real de horas y costos (AC) (Priority: P1)

Como gerente asignado (`Administrador`) en fase `Ejecución`, necesito gestionar tareas derivadas de la planificación en un tablero Kanban (`Por hacer`, `En progreso`, `En revisión`, `Completada`), registrar horas trabajadas y costos reales por tarea y consultar el costo real acumulado (`AC`) y avance promedio para sustentar la ejecución y posterior cálculo EVM.

**Why this priority**: Genera los datos operativos reales de avance y costo (`AC`) necesarios para `Ejecución` y `Seguimiento y control`.

**Independent Test**: Se verifica creando tareas en el Kanban, registrando horas y costos reales, comprobando que el acumulado `AC` coincide con las entradas, que `EJE-TAREAS-COSTOS` se sincroniza y que un gerente externo recibe `403`.

### User Story 2 - Registro de incidentes con prioridad y resolución (Priority: P1)

Como gerente asignado necesito registrar, filtrar y resolver incidentes del proyecto (incluyendo prioridad, origen interno o cliente, responsable y descripción de resolución) para controlar bloqueos operativos y alimentar métricas de satisfacción/calidad.

### User Story 3 - Entrega de entregables y aceptación o rechazo del cliente (Priority: P1)

Como gerente asignado necesito registrar entregables construidos, presentarlos al cliente y registrar su aceptación formal o rechazo con motivo obligatorio; si es rechazado, el entregable vuelve automáticamente a estado de trabajo (`en_trabajo`) conservando el historial de motivo y autor.

## Requirements *(mandatory)*

- **FR-001**: El sistema DEBE gestionar tareas Kanban vinculadas opcionalmente a actividades/alcance de planificación (`schedule_activity_code`, `scope_item_code`) con estado, responsable, porcentaje (`0..100`), fechas y registro de horas/costos reales (`actual_cost` acumulado).
- **FR-002**: El sistema DEBE registrar incidentes con prioridad (`baja`, `media`, `alta`, `critica`), origen (`interno`, `cliente`), responsable, estado y resolución.
- **FR-003**: El sistema DEBE gestionar entregables construidos con flujo `en_trabajo` → `presentado` → `aceptado` o `rechazado` (que retorna automáticamente a trabajo con motivo obligatorio registrado), sincronizando `EJE-TAREAS-COSTOS` y `EJE-ENTREGABLES`.
- **FR-004**: Toda mutación DEBE auditarse en `AuditLog` y protegerse mediante `ProjectPolicy`.
