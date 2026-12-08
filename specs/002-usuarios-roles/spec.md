# Especificación de Funcionalidad: Usuarios, Roles, Aislamiento y Auditoría

**Feature Branch**: `002-usuarios-roles` (integrada en `iteracion-1-mvp`)

**Created**: 2026-12-08

**Status**: Approved for Planning

**Input**: Descripción en `plan.md` §4 (002 · Usuarios, roles, aislamiento y auditoría): "Necesitamos gestionar el acceso al sistema con dos roles. El Superadmin (líder de la PMO) administra usuarios: los crea, desactiva y asigna el rol de Administrador (gerente de proyecto). Los usuarios inician sesión con correo y contraseña y pueden recuperar la contraseña. Un gerente solo puede ver y gestionar los proyectos que tiene asignados y nunca los de otros gerentes; el Superadmin puede consultar todos. Toda acción relevante del sistema (inicios de sesión, cambios de usuarios y roles y, en el futuro, cambios en proyectos) debe quedar en una bitácora de auditoría con quién, qué, cuándo y los valores anterior y nuevo, consultable y filtrable por el Superadmin."

## User Scenarios & Testing *(mandatory)*

### User Story 1 - Autenticación, sesión y recuperación de contraseña (Priority: P1)

Como usuario del sistema (`Superadmin` o `Administrador`) necesito iniciar sesión con correo y contraseña, cerrar sesión de forma segura y poder recuperar mi contraseña si la olvido, impidiendo el ingreso si mi cuenta está desactivada.

**Why this priority**: Sin control de identidad y sesión no se puede aplicar autorización ni trazabilidad por usuario.

**Independent Test**: Se verifica enviando credenciales válidas e inválidas al inicio de sesión, probando una cuenta desactivada y completando el flujo de solicitud y restablecimiento de contraseña.

**Acceptance Scenarios**:

1. **Given** un usuario activo registrado con correo y contraseña válidos, **When** envía sus credenciales en el formulario de acceso, **Then** inicia sesión, accede a su panel correspondiente y se registra el evento en la bitácora de auditoría.
2. **Given** un usuario desactivado (`is_active = false`), **When** intenta iniciar sesión con su contraseña correcta, **Then** el sistema rechaza el acceso con un mensaje claro en español y registra el intento fallido.
3. **Given** un usuario registrado que olvidó su contraseña, **When** solicita un enlace de recuperación e ingresa una nueva contraseña con un token válido no expirado, **Then** su contraseña queda actualizada, puede iniciar sesión con ella y el restablecimiento queda auditado.

---

### User Story 2 - Administración de usuarios y roles por el Superadmin (Priority: P1)

Como `Superadmin` (líder de la PMO) necesito crear usuarios, editar sus datos, asignar o cambiar su rol (`Superadmin` o `Administrador`) y activarlos o desactivarlos, impidiendo que un `Administrador` acceda a esta gestión.

**Why this priority**: Habilita el alta controlada de gerentes de proyecto y el gobierno de permisos de la organización.

**Independent Test**: Se verifica autenticándose como `Superadmin` para crear, editar y desactivar un gerente (comprobando la auditoría) y como `Administrador` comprobando respuesta `403` al intentar acceder a las rutas de administración de usuarios.

**Acceptance Scenarios**:

1. **Given** una sesión activa de `Superadmin`, **When** crea un usuario con nombre, correo único, contraseña y rol `Administrador`, **Then** el usuario queda persistido y se crea una entrada de auditoría con el valor nuevo (sin incluir la contraseña en texto claro).
2. **Given** un usuario existente, **When** el `Superadmin` cambia su rol o lo desactiva, **Then** el cambio se guarda, se registra en auditoría con valores anteriores y nuevos, y si el usuario desactivado tenía sesión abierta se le revoca el acceso en su siguiente petición.
3. **Given** una sesión activa de `Superadmin`, **When** intenta desactivarse a sí mismo o dejar el sistema sin ningún `Superadmin` activo, **Then** el sistema bloquea la acción con un mensaje de validación claro.
4. **Given** una sesión activa de `Administrador`, **When** intenta acceder a la administración de usuarios, **Then** recibe acceso denegado (`403`).

---

### User Story 3 - Aislamiento estricto por proyecto entre gerentes (Priority: P1)

Como gerente de proyecto (`Administrador`) necesito ver y gestionar únicamente los proyectos que tengo asignados sin poder consultar ni modificar proyectos de otros gerentes, mientras que el `Superadmin` puede consultar todos los proyectos del portafolio en modo lectura.

**Why this priority**: Es una regla de seguridad no negociable (`prompt.md` §2 y §8.1) requerida desde antes de construir el CRUD completo del portafolio en la spec `003`.

**Independent Test**: Se verifica con dos gerentes distintos (`Gerente A` y `Gerente B`) asignados a proyectos separados: `Gerente A` obtiene `200` en su proyecto y `403` al consultar o intentar modificar el proyecto de `Gerente B`; `Superadmin` ve ambos en modo lectura.

**Acceptance Scenarios**:

1. **Given** dos proyectos asignados a gerentes distintos (`Gerente A` y `Gerente B`), **When** `Gerente A` consulta el listado de proyectos, **Then** solo visualiza los suyos.
2. **Given** el identificador de un proyecto asignado a `Gerente B`, **When** `Gerente A` intenta abrir su detalle o enviar una acción sobre él, **Then** recibe acceso denegado (`403`).
3. **Given** una sesión activa de `Superadmin`, **When** consulta el listado y el detalle de cualquier proyecto, **Then** puede verlos todos en modo lectura.

---

### User Story 4 - Bitácora de auditoría consultable y filtrable (Priority: P2)

Como `Superadmin` necesito consultar y filtrar la bitácora de auditoría por actor, acción, tipo de entidad y rango de fechas para rastrear quién hizo qué, cuándo y qué valores cambiaron.

**Why this priority**: Garantiza la trazabilidad exigida por el Principio III de la Constitución y prepara la infraestructura reutilizable para proyectos y líneas base.

**Independent Test**: Se verifica generando eventos de login y cambios de usuarios, consultando `/auditoria` como `Superadmin` con filtros combinados y comprobando acceso denegado (`403`) para `Administrador`.

**Acceptance Scenarios**:

1. **Given** registros de auditoría de inicios de sesión y cambios de usuarios, **When** el `Superadmin` consulta `/auditoria` aplicando filtros por acción o fechas, **Then** visualiza los registros ordenados del más reciente al más antiguo con actor, acción, fecha y detalle de valores anterior/nuevo.
2. **Given** una sesión activa de `Administrador`, **When** intenta consultar `/auditoria`, **Then** recibe acceso denegado (`403`).

### Edge Cases

- ¿Qué ocurre si un usuario intenta iniciar sesión con un correo inexistente o contraseña incorrecta? Se responde con el mismo mensaje genérico en español para no enumerar cuentas y se registra el intento fallido (sin exponer contraseñas).
- ¿Qué pasa si un `Superadmin` cambia su correo o intenta crear un correo duplicado? La validación en línea rechaza correos repetidos en español.
- ¿Qué pasa si se intenta recuperar contraseña de un usuario inactivo? No se envía token ni se revela estado de cuenta en el mensaje público, y no se permite restablecer si la cuenta está desactivada.
- ¿Qué ocurre si una petición autenticada llega después de que el `Superadmin` desactivó esa cuenta? El middleware de verificación de usuario activo cierra la sesión, redirige al login y notifica que la cuenta fue desactivada.

## Requirements *(mandatory)*

### Functional Requirements

- **FR-001**: El sistema DEBE autenticar usuarios mediante correo electrónico y contraseña contra MongoDB, soportando cierre de sesión seguro e invalidación de token CSRF.
- **FR-002**: El sistema DEBE soportar exactamente dos roles: `superadmin` (Líder PMO) y `administrador` (Gerente de proyecto).
- **FR-003**: El sistema DEBE impedir el inicio de sesión y cerrar sesiones activas de cuentas con `is_active = false`.
- **FR-004**: El sistema DEBE permitir la recuperación de contraseña mediante token temporal con caducidad de 60 minutos almacenado en MongoDB, registrando el restablecimiento en auditoría.
- **FR-005**: Solo el `Superadmin` DEBE poder listar, crear, editar, asignar rol y activar/desactivar usuarios; cualquier intento de un `Administrador` DEBE ser rechazado con `403`.
- **FR-006**: El sistema DEBE impedir que un `Superadmin` se desactive a sí mismo o cambie su propio rol dejando cero `Superadmin` activos.
- **FR-007**: El sistema DEBE proveer una `ProjectPolicy` y alcance por proyecto que garantice que un `Administrador` solo accede a los proyectos donde es gerente asignado, y que un `Superadmin` puede consultar todos en lectura.
- **FR-008**: Todo evento relevante (`auth.login.success`, `auth.login.failed`, `auth.logout`, `auth.password.reset`, `user.created`, `user.updated`, `user.role_changed`, `user.status_changed`) DEBE registrarse de forma inmutable en la bitácora `audit_logs` con `actor_id`, `actor_email`, `action`, `entity_type`, `entity_id`, `old_values`, `new_values`, `ip_address` y `created_at`, excluyendo contraseñas o secretos.
- **FR-009**: Solo el `Superadmin` DEBE poder consultar y filtrar `/auditoria`.
- **FR-010**: Todas las vistas y formularios de autenticación, usuarios, proyectos protegidos y auditoría DEBEN estar en español, mostrar validaciones en línea, estados vacíos claros y cumplir WCAG 2.2 AA.

### Key Entities *(include if feature involves data)*

- **Usuario (`User`)**: Representa una cuenta del sistema (`name`, `email`, `password` cifrada, `role`, `is_active`, `last_login_at`, `created_at`, `updated_at`).
- **Bitácora de Auditoría (`AuditLog`)**: Registro cronológico inmutable de eventos (`actor_id`, `actor_name`, `actor_email`, `action`, `entity_type`, `entity_id`, `old_values`, `new_values`, `ip_address`, `user_agent`, `created_at`).
- **Proyecto Base (`Project`)**: Entidad mínima de proyecto para hacer efectivo y verificable el aislamiento por gerente (`name`, `code`, `manager_id`, `status`, `current_phase`), que será extendida con el motor completo de fases en la spec `003`.
- **Token de Recuperación (`PasswordResetToken`)**: Registro temporal por correo para restablecer contraseña (`email`, `token` hash, `created_at`).

## Success Criteria *(mandatory)*

### Measurable Outcomes

- **SC-001**: El 100 % de los escenarios de aislamiento entre gerentes (`Gerente A` vs `Gerente B`) y restricción de rutas administrativas pasan en pruebas automatizadas contra MongoDB 7 (`403` garantizado en accesos no autorizados).
- **SC-002**: Toda mutación de usuario/rol y evento de autenticación genera su correspondiente registro en `audit_logs` sin exponer contraseñas en texto plano.
- **SC-003**: La cobertura de código en `app/Services` y `app/Policies` se mantiene ≥ 80 % con Pint (`passed`) y Larastan nivel 5 (`0` errores).
- **SC-004**: Todos los formularios nuevos incluyen etiquetas `<label>`, mensajes de error asociados (`aria-describedby` / inline), foco visible y navegación por teclado.

## Assumptions

- Para el envío de correos de recuperación de contraseña en local y pruebas se utiliza el mailer `log` / `array` de Laravel; en producción podrá configurarse SMTP en `.env`.
- La creación y edición completa de proyectos desde interfaz gráfica se implementará en la spec `003-portafolio-fases`; en esta spec `002` se modela la entidad mínima `Project` y su `ProjectPolicy` con vista de listado/detalle filtrada por rol para comprobar el aislamiento obligatorio desde el principio.
