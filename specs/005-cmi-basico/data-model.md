# Data Model: CMI Básico (`005-cmi-basico`)

No se crean colecciones nuevas en MongoDB en la spec `005` (las series temporales `kpi_snapshots` y umbrales configurables se introducen en `010-cmi-completo`). Se calculan DTOs en tiempo real a partir de `projects`, `users`, `project_charters`, `stakeholders` y `audit_logs`:

## 1. `ProjectCmiSummary`
- `project`: entidad `Project`
- `phase_label`, `phase_order`: fase actual y orden `1..5`
- `entered_phase_at`, `days_in_phase`: fecha ISO y días enteros `>= 0`
- `deliverables`: `{ required_total, required_completed, required_pending, total, completed, completion_percent }`
- `signal`: `HealthSignal` (`verde` | `amarillo` | `rojo`)
- `signal_reasons`: lista de mensajes explicativos en español
- `perspectives`: resumen básico en las 4 perspectivas del Balanced Scorecard (`financiera`, `cliente`, `procesos`, `aprendizaje`)

## 2. `PortfolioCmiSummary`
- `totals`: `{ total_projects, active, paused, closed, total_budget_preliminary, alerts_count }`
- `by_phase`: conteo por cada una de las 5 fases en orden
- `by_signal`: conteo `{ verde, amarillo, rojo }`
- `by_manager`: lista de `{ manager_id, manager_name, total, verde, amarillo, rojo }`
- `alerts`: proyectos en `rojo` y `amarillo` ordenados por severidad y días en fase
- `projects`: lista completa de resúmenes por proyecto con enlace a su CMI
