---
description: "Lista ordenada de tareas TDD para la spec 002-usuarios-roles"
---

# Tasks: Usuarios, Roles, Aislamiento y Auditoría (`002-usuarios-roles`)

**Input**: Design documents from `/specs/002-usuarios-roles/`
**Prerequisites**: `plan.md`, `spec.md`, `research.md`, `data-model.md`, `contracts/auth-users-audit.md`

## Phase 1: Especificación y Diseño (Spec Kit)

- [x] T000 Redactar artefactos Spec Kit de `002-usuarios-roles` (`spec.md`, `plan.md`, `research.md`, `data-model.md`, `quickstart.md`, `contracts/auth-users-audit.md`, `tasks.md`)

---

## Phase 2: T001 — Núcleo de Autenticación, Modelos MongoDB y Roles

- [x] T001 Configurar `config/auth.php`, `config/hashing.php`, `config/mail.php`, `App\Enums\UserRole`, modelos MongoDB (`User`, `AuditLog`, `Project`, `PasswordResetToken`), trait de pruebas `RefreshesMongoDatabase` y pruebas unitarias base de modelos.

---

## Phase 3: T002 — Bitácora de Auditoría (`AuditService`) e Índices MongoDB

- [x] T002 Escribir pruebas TDD (`AuditServiceTest`, `AuditLogPolicyTest`, `AuditLogAccessTest`) e implementar `AuditService`, `AuditLogPolicy` y comando `mongodb:ensure-indexes` con sanitización de secretos.

---

## Phase 4: T003 — Inicio de Sesión, Cierre de Sesión y Recuperación de Contraseña

- [ ] T003 Escribir pruebas TDD (`AuthServiceTest`, `AuthenticationTest`, `PasswordResetTest`) e implementar `AuthService`, `LoginController`, `PasswordResetController`, Form Requests y vistas accesibles WCAG 2.2 AA en español.

---

## Phase 5: T004 — Gestión de Usuarios y Roles por Superadmin

- [ ] T004 Escribir pruebas TDD (`UserPolicyTest`, `UserManagementServiceTest`, `UserManagementTest`) e implementar `UserPolicy`, `UserManagementService`, `UserController`, Form Requests y vistas CRUD de usuarios en español.

---

## Phase 6: T005 — Aislamiento por Proyecto, Vista de Auditoría y Cierre de Spec

- [ ] T005 Escribir pruebas TDD (`ProjectPolicyTest`, `ProjectIsolationTest`, `AuditLogFilterTest`) e implementar `ProjectPolicy`, `ProjectAccessController`, `AuditLogController`, middleware `EnsureUserIsActive`, navegación por rol en `layouts/app.blade.php`, `UserSeeder`, actualización de documentación y verificación integral (Pint, Larastan, PHPUnit, cobertura ≥ 80 % y Vite).
