# Research: Portafolio de Proyectos y Motor de Fases (`003-portafolio-fases`)

## 1. Modelo de persistencia de fases y entregables en MongoDB

- **Decisión:** Almacenar las plantillas globales de fase en la colección `phase_templates` e instanciar dentro del documento `projects` el mapa embebido `phases` (entregables y `pending_transition`) junto al arreglo inmutable `phase_transitions`.
- **Justificación:** Evita joins costosos al renderizar el portafolio y el stepper del proyecto, preserva la historia de entregables y aprobaciones del proyecto aun si la plantilla global cambia después, y facilita que las specs `004`–`009` marquen automáticamente entregables por `code` mediante `PhaseEngineService`.

## 2. Separación de responsabilidades entre Gerente y Superadmin en el paso de fase

- **Decisión:** El gerente asignado (`Administrador`) marca entregables y envía la solicitud de paso de fase cuando todos los obligatorios están completos; el `Superadmin` (líder PMO) aprueba o rechaza la transición (o excepcionalmente reabre la fase inmediata anterior con motivo obligatorio).
- **Justificación:** Cumple con la segregación de funciones del `prompt.md` §3 ("solicitud y el registro de la aprobación de paso de fase") y evita que quien ejecuta los entregables se autoapruebe el cambio de fase sin supervisión PMO.
