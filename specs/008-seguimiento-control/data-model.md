# Data Model: Seguimiento y Control (`008-seguimiento-control`)

1. **`evm_snapshots`**: `project_id`, `cutoff_date`, `baseline_version`, `bac`, `planned_percent`, `earned_percent`, `pv`, `ev`, `ac`, `cv`, `sv`, `cpi`, `spi`, `eac`, `etc`, `vac`, `cost_signal`, `schedule_signal`, `overall_signal`, `notes`, `recorded_by_id`. Índices: `['project_id' => 1, 'cutoff_date' => -1]`.
2. **`change_requests`**: `project_id`, `code`, `title`, `description`, `justification`, `impact_scope`, `impact_schedule_days`, `impact_cost`, `status`, `requested_by_id`, `requested_by_name`, `decided_by_id`, `decided_by_name`, `decided_at`, `decision_comment`, `resulting_baseline_version`. Índices: `['project_id' => 1, 'status' => 1]`, único `['project_id' => 1, 'code' => 1]`.
3. **`lessons_learned`**: `project_id`, `phase`, `category`, `situation`, `lesson`, `recommendation`, `author_name`, `recorded_by_id`. Índice: `['project_id' => 1, 'created_at' => -1]`.
