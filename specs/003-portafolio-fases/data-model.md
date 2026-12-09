# Data Model: Portafolio de Proyectos y Motor de Fases (`003-portafolio-fases`)

## 1. Colección `phase_templates` (`App\Models\PhaseTemplate`)

| Campo | Tipo BSON | Obligatorio | Descripción |
|---|---|---|---|
| `_id` | `ObjectId` | Sí | Identificador único |
| `phase` | `string` (único) | Sí | `inicio`, `planificacion`, `ejecucion`, `seguimiento_control`, `cierre` |
| `order` | `int` | Sí | Orden estricto `1` a `5` |
| `name` | `string` | Sí | Nombre visible en español |
| `deliverables` | `array` (embebido) | Sí | Lista de `{ code, title, description, pmbok_domains[], required }` |
| `updated_at` / `created_at` | `UTCDateTime` | Sí | Marcas temporales |

- **Índices:** `phase` (único), `order`.

## 2. Colección `projects` (`App\Models\Project` ampliado)

| Campo | Tipo BSON | Obligatorio | Descripción |
|---|---|---|---|
| `code` | `string` (único) | Sí | Código del proyecto |
| `name` | `string` | Sí | Nombre |
| `description` | `string` | No | Resumen del proyecto |
| `sponsor_name` | `string` | Sí | Nombre del sponsor |
| `manager_id` | `string` | Sí | Referencia al `_id` del gerente (`Administrador`) |
| `status` | `string` | Sí | `activo`, `en_pausa`, `cerrado` |
| `current_phase` | `string` | Sí | Fase activa del ciclo de vida |
| `planned_start_date` | `string` (`YYYY-MM-DD`) | No | Fecha de inicio planificada |
| `planned_end_date` | `string` (`YYYY-MM-DD`) | No | Fecha de fin planificada |
| `budget_preliminary` | `double` | No | Presupuesto preliminar |
| `phases` | `object` (embebido) | Sí | Mapa por código de fase: `{ deliverables: [...], pending_transition: {...}|null }` |
| `phase_transitions` | `array` (embebido) | Sí | Historial inmutable `{ from_phase, to_phase, action, decided_by_id, decided_by_name, decided_at, comment }` |

- **Índices adicionales:** `status`, `current_phase`, `manager_id`.
