# Arquitectura del Sistema y Modelo de Datos MongoDB

## 1. Arquitectura General (Laravel 12 MVC + MongoDB + Observabilidad)

```mermaid
flowchart TB
  Browser[Navegador · Blade + Tailwind v4 + Chart.js] -->|HTTP/HTTPS| MW[Middlewares: Auth · EnsureUserIsActive · CollectHttpMetrics]
  MW --> Ctrl[Controllers delgados + Form Requests]
  Ctrl --> Pol[Policies / Gates · Aislamiento por proyecto]
  Ctrl --> Svc[Services · Lógica PMBOK 7, EVM, CMI, Auditoría]
  Svc --> DB[(MongoDB 7 · mongodb/laravel-mongodb)]
  Svc --> Cache[(Cache HTTP Telemetría)]
  Prometheus[Prometheus v2.54] -->|Scrape /metrics| Ctrl
  Grafana[Grafana v11.2] -->|PromQL| Prometheus
```

## 2. Capas MVC

- **Controllers (`app/Http/Controllers/`)**: Delgados; autorizan mediante `Gate::authorize(...)` / `ProjectPolicy`, delegan validación a `FormRequest` y ejecutan reglas de negocio mediante `Services`.
- **Form Requests (`app/Http/Requests/`)**: Validan reglas estructurales y entregan mensajes claros en español.
- **Policies (`app/Policies/`)**: `ProjectPolicy`, `UserPolicy`, `AuditLogPolicy`, `PhaseTemplatePolicy`, `CmiPolicy`.
- **Services (`app/Services/`)**:
  - Portafolio y Fases: `PortfolioService`, `PhaseTemplateService`, `PhaseEngineService`, `AuditService`.
  - Inicio: `InitiationCharterService`, `StakeholderService`.
  - Planificación: `PlanningService`, `RiskService`.
  - Ejecución: `ExecutionTaskService`, `IncidentService`, `ExecutionDeliverableService`.
  - Control y Cierre: `EvmService`, `ChangeRequestService`, `LessonLearnedService`, `ProjectClosureService`.
  - CMI y Operación: `CmiService`, `KpiThresholdService`, `CmiExportService`, `TelemetryService`, `HealthCheckService`.

## 3. Modelo de Datos en MongoDB (Embebido vs. Referenciado e Índices)

| Colección | Estrategia | Referencia / Embebidos | Índices declarados (`EnsureMongoIndexesCommand`) |
|---|---|---|---|
| `users` | Referenciada | — | `email` (unique), `role`, `is_active` |
| `audit_logs` | Referenciada (inmutable) | `actor_id`, `entity_id` + snapshots | `created_at` (-1), `action`, `entity_type`, `actor_id`, `actor_email` |
| `projects` | Raíz + Embebido | Embebe `phases[fase].deliverables[]`, `pending_transition`, `phase_transitions[]`; referencia `manager_id` | `code` (unique), `manager_id`, `current_phase`, `status` |
| `phase_templates` | Raíz + Embebido | Embebe plantilla de `deliverables[]` con `pmbok_domains[]` | `phase` (unique), `order` |
| `project_charters` | Referenciada | `project_id` → `projects._id` | `project_id` (unique) |
| `stakeholders` | Referenciada | `project_id` → `projects._id` | `project_id`, `(project_id, power_level, interest_level)` |
| `project_plans` | Raíz + Embebido | Embebe `scope_items[]`, `schedule_activities[]`, `budget_items[]`, `raci_entries[]`, `communication_plans[]`, `quality_criteria[]` | `project_id` (unique) |
| `baseline_versions` | Referenciada (inmutable) | Embebe `scope_snapshot`, `schedule_snapshot`, `cost_snapshot`; referencia `project_id`, `change_request_id` | `(project_id, version)` (unique) |
| `project_risks` | Referenciada | `project_id` → `projects._id` | `(project_id, severity)` (-1), `(project_id, code)` (unique) |
| `execution_tasks` | Raíz + Embebido | Embebe `work_logs[]` (horas y costo real AC); referencia `project_id` | `(project_id, status)`, `(project_id, code)` (unique) |
| `project_incidents` | Referenciada | `project_id` → `projects._id` | `(project_id, status)`, `(project_id, code)` (unique) |
| `execution_deliverables` | Raíz + Embebido | Embebe `review_history[]`; referencia `project_id` | `(project_id, code)` (unique) |
| `evm_snapshots` | Referenciada (histórico) | `project_id` → `projects._id` | `(project_id, cutoff_date)` (-1) |
| `change_requests` | Referenciada | `project_id` → `projects._id` | `(project_id, status)`, `(project_id, code)` (unique) |
| `lessons_learned` | Referenciada | `project_id` → `projects._id` | `(project_id, created_at)` (-1) |
| `project_closures` | Referenciada | `project_id` → `projects._id` | `project_id` (unique) |
| `kpi_thresholds` | Configuración global | `key = 'default'` | `key` (unique) |
| `password_reset_tokens` | Referenciada | `email` | `email` |
