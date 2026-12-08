# Data Model: Usuarios, Roles, Aislamiento y Auditoría (`002-usuarios-roles`)

## Colecciones MongoDB (todas referenciadas)

### 1. Colección `users` (`App\Models\User`)

| Campo | Tipo BSON | Obligatorio | Descripción |
|---|---|---|---|
| `_id` | `ObjectId` | Sí | Identificador único |
| `name` | `string` | Sí | Nombre completo del usuario |
| `email` | `string` | Sí | Correo electrónico único (normalizado en minúsculas) |
| `password` | `string` | Sí | Hash bcrypt/argon2 de contraseña (nunca auditado) |
| `role` | `string` | Sí | `superadmin` \| `administrador` |
| `is_active` | `bool` | Sí | Estado habilitado de la cuenta (`true` por defecto) |
| `last_login_at` | `UTCDateTime` | No | Fecha del último ingreso exitoso |
| `remember_token` | `string` | No | Token de sesión persistente |
| `created_at` / `updated_at` | `UTCDateTime` | Sí | Marcas temporales |

- **Índices:** `email` (único), `role`, `is_active`.

---

### 2. Colección `audit_logs` (`App\Models\AuditLog`)

| Campo | Tipo BSON | Obligatorio | Descripción |
|---|---|---|---|
| `_id` | `ObjectId` | Sí | Identificador único |
| `actor_id` | `string` | No | ID del usuario que ejecutó la acción (`null` si intento anónimo fallido) |
| `actor_name` | `string` | No | Nombre del actor al momento del evento |
| `actor_email` | `string` | No | Correo asociado al evento |
| `action` | `string` | Sí | Código de evento (ej. `auth.login.success`, `user.role_changed`) |
| `entity_type` | `string` | Sí | Entidad afectada (`user`, `auth`, `project`) |
| `entity_id` | `string` | No | Identificador de la entidad afectada |
| `old_values` | `object` | No | Valores anteriores sanitizados (subdocumento embebido) |
| `new_values` | `object` | No | Valores nuevos sanitizados (subdocumento embebido) |
| `ip_address` | `string` | No | Dirección IP de origen |
| `user_agent` | `string` | No | Agente de usuario |
| `created_at` | `UTCDateTime` | Sí | Marca temporal UTC del evento |

- **Índices:** `created_at` (descendente), `action`, `entity_type`, `actor_id`.
- **Decisión de diseño:** Colección independiente (referenciada) por crecimiento ilimitado y consultas transversales por fecha/actor/acción; `old_values` y `new_values` se embeben como snapshots inmutables del evento.

---

### 3. Colección `projects` (`App\Models\Project` — base para aislamiento)

| Campo | Tipo BSON | Obligatorio | Descripción |
|---|---|---|---|
| `_id` | `ObjectId` | Sí | Identificador único |
| `code` | `string` | Sí | Código único de proyecto (ej. `PRJ-001`) |
| `name` | `string` | Sí | Nombre del proyecto |
| `manager_id` | `string` | Sí | Referencia al `_id` del gerente (`Administrador`) asignado |
| `status` | `string` | Sí | Estado general (`activo`, `en_pausa`, `cerrado`) |
| `current_phase` | `string` | Sí | Fase PMBOK actual (`inicio`, etc.) |
| `created_at` / `updated_at` | `UTCDateTime` | Sí | Marcas temporales |

- **Índices:** `code` (único), `manager_id`, `current_phase`.

---

### 4. Colección `password_reset_tokens` (`App\Models\PasswordResetToken`)

| Campo | Tipo BSON | Obligatorio | Descripción |
|---|---|---|---|
| `_id` | `ObjectId` | Sí | Identificador único |
| `email` | `string` | Sí | Correo normalizado en minúsculas |
| `token` | `string` | Sí | Hash del token temporal |
| `created_at` | `UTCDateTime` | Sí | Fecha de emisión (caduca a los 60 minutos) |

- **Índices:** `email`.
