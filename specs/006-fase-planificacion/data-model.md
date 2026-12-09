# Data Model: Fase de Planificación (`006-fase-planificacion`)

## Estrategia Embebido vs. Referenciado en MongoDB

1. **`project_plans` (1 documento por proyecto, referenciado por `project_id` único)**
   - **Embebido dentro de `project_plans`**:
     - `scope_items[]`: descomposición del alcance (EDT/WBS o Backlog priorizado: `code`, `title`, `type`, `parent_code`, `description`, `acceptance_criteria`, `estimated_hours`, `planned_cost`).
     - `schedule_activities[]`: actividades del cronograma (`code`, `name`, `start_date`, `end_date`, `dependency_code`, `is_milestone`, `scope_item_code`).
     - `budget_items[]`: partidas presupuestarias (`code`, `category`, `description`, `planned_amount`).
     - `raci_entries[]`: filas de matriz RACI (`deliverable_or_activity`, `role_name`, `responsible_name`, `raci`).
     - `communication_plans[]`: ítems del plan de comunicaciones (`audience`, `channel`, `frequency`, `owner`, `content_purpose`).
     - `quality_criteria[]`: criterios de calidad y aceptación (`deliverable_name`, `metric`, `acceptance_criteria`, `verification_method`).
   - **Motivo**: Todos estos artefactos se consultan juntos en el expediente de planificación y su volumen por proyecto es acotado.
   - **Campos de cabecera y congelación**: `project_id` (unique), `development_approach` (`predictivo|agil|hibrido`), `approach_rationale`, `baseline_status` (`borrador|aprobada`), `current_baseline_version` (`int`), `baseline_approved_at`, `baseline_approved_by_id`, `baseline_approval_comment`.

2. **`baseline_versions` (colección histórica referenciada por `project_id`)**
   - Índice único compuesto: `['project_id' => 1, 'version' => 1]`.
   - Campos: `project_id`, `version`, `reason`, `approved_by_id`, `approved_at`, `scope_snapshot`, `schedule_snapshot`, `cost_snapshot` (incluye `total_bac`), `change_request_id` (nullable, para Spec 008).

3. **`project_risks` (colección independiente referenciada por `project_id`)**
   - Índices: `['project_id' => 1, 'severity' => -1]` y `['project_id' => 1, 'code' => 1]` (único por proyecto).
   - Campos: `project_id`, `code`, `title`, `description`, `category`, `probability` (`1..5`), `impact` (`1..5`), `severity` (`1..25`), `response_strategy`, `owner_name`, `triggers`, `status` (`RiskStatus`).
