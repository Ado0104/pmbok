# Data Model: Fase de Cierre (`009-fase-cierre`)

- **`project_closures`** (índice único `['project_id' => 1]`): `project_id`, `executive_summary`, `scope_comparison`, `schedule_comparison`, `cost_comparison`, `quality_comparison`, `client_satisfaction_score` (`1..5`), `lessons_consolidated`, `formal_acceptance_by`, `status` (`borrador|cerrado`), `approved_by_id`, `approved_by_name`, `closed_at`.
