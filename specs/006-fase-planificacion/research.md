# Research: Fase de Planificación (`006-fase-planificacion`)

## 1. Visualización del Diagrama de Gantt (Accesible y Sin Dependencias Pesadas)

- **Decisión**: Implementar el diagrama de Gantt en Blade + Tailwind CSS mediante escala temporal calculada en `PlanningService::buildGanttTimeline(ProjectPlan $plan)` (porcentajes `offset_percent` y `width_percent` sobre el rango mínimo-máximo de fechas del proyecto), diferenciando actividades regulares e hitos (`is_milestone`), acompañado inmediatamente por la tabla estructurada de actividades y dependencias.
- **Motivo**: Evita añadir librerías externas pesadas o frágiles de Gantt JS, renderiza de forma determinista en SSR (verificable en PHPUnit Feature), funciona sin depender de APIs externas y cumple WCAG 2.2 AA porque cada barra tiene `aria-label` descriptivo y equivalente tabular completo.

## 2. Congelación e Inmutabilidad de Líneas Base para Spec 008

- **Decisión**: Separar `ProjectPlan` (estado vivo editable mientras `baseline_status = borrador`, con arrays embebidos para alcance, cronograma, presupuesto, RACI, comunicaciones y calidad) de `BaselineVersion` (colección inmutable con snapshots `scope_snapshot`, `schedule_snapshot`, `cost_snapshot`, `total_bac`, `version`, `change_request_id`).
- **Motivo**: Permite que Spec `006` congele la `v1` bloqueando ediciones directas de alcance/cronograma/costo en `PlanningService`, y deja lista la estructura exacta que Spec `008` consumirá al aprobar solicitudes de cambio (`v2`, `v3`, etc.) y calcular PV/BAC en EVM.

## 3. Modelo Separado para Riesgos (`ProjectRisk`)

- **Decisión**: Persistir riesgos en su propia colección `project_risks` con índice por `project_id` y `severity`, en lugar de embeberlos únicamente en `ProjectPlan`.
- **Motivo**: Spec `008` (Seguimiento de riesgos), Spec `010` (KPI `riesgos altos abiertos` en CMI) y los filtros del registro de riesgos requieren consultas y actualizaciones frecuentes individuales sin reescribir el documento entero de planificación ni colisionar con la congelación de líneas base.
