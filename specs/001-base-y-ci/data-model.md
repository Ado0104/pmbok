# Data Model: Base Técnica y Pipeline de Calidad (`001-base-y-ci`)

## Estrategia general en MongoDB

Aunque la especificación `001-base-y-ci` no persiste colecciones de dominio todavía, fija la arquitectura de datos sobre MongoDB (`mongodb/laravel-mongodb`) que heredarán las specs `002` a `012`:

1. **Qué se embebe (subdocumentos):**
   - Configuraciones o snapshots inmutables acotados en tamaño y consultados siempre junto a su padre (ej. entregas de fase, aprobaciones de cambio de fase, versiones congeladas de líneas base).
2. **Qué se referencia (colecciones independientes con índices):**
   - Entidades con crecimiento ilimitado o consulta transversal (`users`, `projects`, `tasks`, `time_cost_entries`, `risks`, `incidents`, `change_requests`, `lessons_learned`, `audit_logs`, `kpi_snapshots`).

## Modelo transitorio en Spec 001

### `SystemHealth` (Value Object / DTO no persistido)

Representa el resultado de evaluación en tiempo real devuelto por `App\Services\HealthCheckService`:

| Campo | Tipo | Descripción |
|---|---|---|
| `status` | `string` (`ok` \| `degraded`) | Estado agregado del sistema |
| `app_name` | `string` | Nombre de la aplicación (`config('app.name')`) |
| `environment` | `string` | Entorno activo (`local`, `testing`, `production`) |
| `version` | `string` | Versión declarada de la aplicación |
| `checked_at` | `string` (ISO-8601) | Marca temporal UTC de la comprobación |
| `checks.app.status` | `string` (`ok`) | Estado del proceso Laravel |
| `checks.database.status` | `string` (`ok` \| `error`) | Estado de conectividad con MongoDB (`ping`) |
| `checks.database.driver` | `string` (`mongodb`) | Motor de base de datos configurado |
| `checks.database.message` | `string` | Mensaje seguro en español sin credenciales |

## Índices

No se crean índices de negocio en la spec `001`. La base de datos se valida mediante el comando administrativo `{ ping: 1 }` sobre la base configurada en `DB_DATABASE`.
