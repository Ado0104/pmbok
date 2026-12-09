# Data Model: Fase de Inicio (`004-fase-inicio`)

## 1. Colección `project_charters` (`App\Models\ProjectCharter`)

| Campo | Tipo BSON | Obligatorio | Descripción |
|---|---|---|---|
| `_id` | `ObjectId` | Sí | Identificador único |
| `project_id` | `string` (único) | Sí | Referencia a `projects._id` |
| `objective` | `string` | Sí | Objetivo general del proyecto |
| `business_justification` | `string` | Sí | Justificación de negocio / valor esperado |
| `high_level_scope` | `string` | Sí | Alcance de alto nivel |
| `preliminary_budget` | `double` | Sí | Presupuesto preliminar |
| `preliminary_start_date` | `string` | Sí | Fecha preliminar de inicio |
| `preliminary_end_date` | `string` | Sí | Fecha preliminar de cierre |
| `sponsor_name` | `string` | Sí | Nombre del sponsor |
| `assumptions` | `string` | No | Supuestos iniciales |
| `constraints` | `string` | No | Restricciones iniciales |
| `status` | `string` | Sí | `borrador` \| `aprobada` |
| `approved_by_sponsor_name` | `string` | No | Nombre de quien aprobó |
| `approved_at` | `string` (`YYYY-MM-DD`) | No | Fecha de aprobación del sponsor |
| `approval_comment` | `string` | No | Observación de aprobación |
| `recorded_by_id` | `string` | No | Usuario que registró la aprobación |

- **Índices:** `project_id` (único).

## 2. Colección `stakeholders` (`App\Models\Stakeholder`)

| Campo | Tipo BSON | Obligatorio | Descripción |
|---|---|---|---|
| `_id` | `ObjectId` | Sí | Identificador único |
| `project_id` | `string` | Sí | Referencia a `projects._id` |
| `name` | `string` | Sí | Nombre del interesado |
| `role` | `string` | Sí | Rol en el proyecto u organización |
| `organization` | `string` | No | Área o entidad |
| `power_level` | `string` | Sí | `alto` \| `bajo` |
| `interest_level` | `string` | Sí | `alto` \| `bajo` |
| `engagement_strategy` | `string` | Sí | Estrategia de involucramiento |
| `contact_info` | `string` | No | Correo o medio de contacto |

- **Índices:** `project_id`, compuesto (`project_id`, `power_level`, `interest_level`).
