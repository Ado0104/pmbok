# Implementation Plan: Usuarios, Roles, Aislamiento y Auditoría

**Branch**: `002-usuarios-roles` (en rama `iteracion-1-mvp`) | **Date**: 2026-12-08 | **Spec**: [spec.md](spec.md)

**Input**: Feature specification from `/specs/002-usuarios-roles/spec.md`

## Summary

Implementar autenticación con correo y contraseña, recuperación de contraseña compatible con MongoDB 7, gestión de usuarios y roles (`Superadmin` / `Administrador`) protegida por `UserPolicy`, bitácora inmutable de auditoría (`AuditService` + `AuditLog`) consultable y filtrable por `Superadmin`, y aislamiento estricto por proyecto (`ProjectPolicy`) con pruebas TDD unitarias e integración contra MongoDB 7 manteniendo ≥ 80 % de cobertura en `Services` y `Policies`.

## Technical Context

**Language/Version**: PHP 8.4 (`mongodb`, `pcov`) + Node.js 22 (Vite + Tailwind CSS v4)
**Primary Dependencies**: Laravel 12, `mongodb/laravel-mongodb` (`^5.0`), `MongoDB\Laravel\Auth\User`
**Storage**: MongoDB 7 (colecciones `users`, `audit_logs`, `projects`, `password_reset_tokens`)
**Testing**: PHPUnit 11 con trait `RefreshesMongoDatabase` contra `pmbok_gestor_test` y mocks en unitarios
**Target Platform**: Web responsive (escritorio y tableta), interfaz en español WCAG 2.2 AA
**Project Type**: Aplicación web monolítica MVC (Laravel + Blade + Tailwind CSS)
**Performance Goals**: Consultas paginadas e indexadas en `users`, `projects` y `audit_logs`
**Constraints**: Cobertura ≥ 80 % en `app/Services` y `app/Policies`; Pint y Larastan nivel 5 en verde; cero contraseñas en `audit_logs`
**Scale/Scope**: Soporte para PMO y múltiples gerentes de proyecto con aislamiento obligatorio

## Constitution Check

| Principio | Cumplimiento en Spec 002 | Estado |
|---|---|---|
| I. PMBOK 7.ª edición | Prepara los roles de gobernanza PMO (`Superadmin`) y Gerente (`Administrador`) y la entidad base `Project`. | Cumple |
| II. Aislamiento por proyecto | `UserPolicy` y `ProjectPolicy` aseguran mínimo privilegio y aislamiento estricto entre gerentes. | Cumple |
| III. Trazabilidad y auditoría | `AuditService` registra actor, acción, entidad, `old_values`, `new_values`, IP y timestamp en `audit_logs` inmutable. | Cumple |
| IV. Test-First y rigor numérico | Pruebas unitarias (`Policies`, `Services`) y Feature contra MongoDB escritas antes de implementar; cobertura ≥ 80 %. | Cumple |
| V. Calidad continua y CI/CD | Cada tarea pasa Pint, Larastan, PHPUnit y umbral de cobertura antes de commit/push. | Cumple |
| VI. Usabilidad y WCAG 2.2 AA | Formularios en español con `<label>`, errores en línea vinculados (`aria-describedby`), foco visible y confirmación en desactivación. | Cumple |
| VII. MVC Laravel + MongoDB | Controllers delgados, Form Requests para validación, Policies para autorización y Services para lógica de negocio. | Cumple |
| VIII. Entrega incremental | Dividida en 5 tareas atómicas con commit, push y verificación independiente por tarea. | Cumple |

## Project Structure

### Documentation (this feature)

```text
specs/002-usuarios-roles/
├── spec.md
├── plan.md
├── research.md
├── data-model.md
├── quickstart.md
├── contracts/
│   └── auth-users-audit.md
└── tasks.md
```

### Source Code (repository root)

```text
app/
├── Enums/
│   └── UserRole.php
├── Http/
│   ├── Controllers/
│   │   ├── Admin/
│   │   │   ├── AuditLogController.php
│   │   │   └── UserController.php
│   │   ├── Auth/
│   │   │   ├── LoginController.php
│   │   │   └── PasswordResetController.php
│   │   └── ProjectAccessController.php
│   ├── Middleware/
│   │   └── EnsureUserIsActive.php
│   └── Requests/
│       ├── Admin/
│       │   ├── StoreUserRequest.php
│       │   └── UpdateUserRequest.php
│       └── Auth/
│           ├── ForgotPasswordRequest.php
│           ├── LoginRequest.php
│           └── ResetPasswordRequest.php
├── Models/
│   ├── AuditLog.php
│   ├── PasswordResetToken.php
│   ├── Project.php
│   └── User.php
├── Policies/
│   ├── AuditLogPolicy.php
│   ├── ProjectPolicy.php
│   └── UserPolicy.php
├── Providers/
│   └── AppServiceProvider.php
└── Services/
    ├── AuthService.php
    ├── AuditService.php
    └── UserManagementService.php

config/
├── auth.php
├── hashing.php
└── mail.php

resources/views/
├── admin/
│   ├── audit/index.blade.php
│   └── users/{index,create,edit}.blade.php
├── auth/{login,forgot-password,reset-password}.blade.php
├── layouts/app.blade.php
└── projects/{index,show}.blade.php

tests/
├── Concerns/RefreshesMongoDatabase.php
├── Feature/
│   ├── Admin/UserManagementTest.php
│   ├── AuditLogAccessTest.php
│   ├── Auth/{AuthenticationTest,PasswordResetTest}.php
│   └── ProjectIsolationTest.php
└── Unit/
    ├── Policies/{ProjectPolicyTest,UserPolicyTest}.php
    └── Services/{AuditServiceTest,AuthServiceTest,UserManagementServiceTest}.php
```

**Structure Decision**: Se mantiene el monolito MVC estándar de Laravel usando `MongoDB\Laravel\Auth\User` y `MongoDB\Laravel\Eloquent\Model` para todas las colecciones.

## Complexity Tracking

No hay violaciones a la Constitución que requieran justificación.
