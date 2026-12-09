# Contratos HTTP: Autenticación, Usuarios, Proyectos y Auditoría (`002-usuarios-roles`)

## 1. Autenticación y recuperación de contraseña

| Método | Ruta | Acceso | Descripción |
|---|---|---|---|
| `GET` | `/login` | Invitado | Formulario accesible de inicio de sesión en español |
| `POST` | `/login` | Invitado | Autentica credenciales activas; audita éxito o fallo |
| `POST` | `/logout` | Autenticado | Cierra sesión e invalida token CSRF; audita salida |
| `GET` | `/recuperar-contrasena` | Invitado | Solicitud de enlace de recuperación |
| `POST` | `/recuperar-contrasena` | Invitado | Genera token temporal en `password_reset_tokens` |
| `GET` | `/restablecer-contrasena/{token}` | Invitado | Formulario para definir nueva contraseña |
| `POST` | `/restablecer-contrasena` | Invitado | Valida token (≤ 60 min), actualiza hash y audita |

## 2. Administración de usuarios (solo `Superadmin`)

| Método | Ruta | Policy | Descripción |
|---|---|---|---|
| `GET` | `/admin/usuarios` | `UserPolicy::viewAny` | Listado paginado y filtrado de usuarios |
| `GET` | `/admin/usuarios/crear` | `UserPolicy::create` | Formulario de alta |
| `POST` | `/admin/usuarios` | `UserPolicy::create` | Crea usuario y registra `user.created` |
| `GET` | `/admin/usuarios/{user}/editar` | `UserPolicy::update` | Formulario de edición |
| `PUT` | `/admin/usuarios/{user}` | `UserPolicy::update` | Actualiza datos/rol y registra `user.updated` / `user.role_changed` |
| `PATCH` | `/admin/usuarios/{user}/estado` | `UserPolicy::toggleActive` | Activa/desactiva usuario y registra `user.status_changed` |

## 3. Aislamiento de proyectos

| Método | Ruta | Policy | Comportamiento |
|---|---|---|---|
| `GET` | `/proyectos` | `ProjectPolicy::viewAny` | `Superadmin` ve todos; `Administrador` ve solo los asignados |
| `GET` | `/proyectos/{project}` | `ProjectPolicy::view` | `200` si `Superadmin` o gerente asignado; `403` para otro gerente |

## 4. Bitácora de auditoría (solo `Superadmin`)

| Método | Ruta | Policy | Comportamiento |
|---|---|---|---|
| `GET` | `/auditoria` | `AuditLogPolicy::viewAny` | Listado paginado con filtros (`action`, `entity_type`, `actor_email`, `from`, `to`); `403` para `Administrador` |
