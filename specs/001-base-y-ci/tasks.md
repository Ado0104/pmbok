---
description: "Lista ordenada de tareas TDD para la spec 001-base-y-ci"
---

# Tasks: Base Técnica y Pipeline de Calidad (`001-base-y-ci`)

**Input**: Design documents from `/specs/001-base-y-ci/`
**Prerequisites**: `plan.md`, `spec.md`, `research.md`, `data-model.md`, `contracts/health-endpoint.md`

## Phase 1: Setup (Shared Infrastructure)

- [x] T001 Definir `composer.json`, `package.json`, `vite.config.js` y `.env.example` para Laravel 12 + `mongodb/laravel-mongodb` + Tailwind CSS v4
- [x] T002 [P] Configurar herramientas de calidad estática y pruebas: `pint.json`, `phpstan.neon.dist`, `phpunit.xml.dist` y `sonar-project.properties`
- [x] T003 [P] Crear entorno reproducible con `docker/php/Dockerfile` y `docker-compose.yml` (app, mongo y sonarqube)

---

## Phase 2: Foundational (Blocking Prerequisites)

- [x] T004 Configurar núcleo mínimo de Laravel (`bootstrap/app.php`, `config/app.php`, `config/database.php`, `app/Policies/.gitkeep`, `database/.gitkeep`) con conexión `mongodb` por defecto
- [x] T005 [P] Crear layout base accesible WCAG 2.2 AA en español (`resources/views/layouts/app.blade.php`, `resources/css/app.css`, `resources/js/app.js`)

**Checkpoint**: Base estructural y layout accesible listos para iniciar pruebas e implementación por historia de usuario.

---

## Phase 3: User Story 1 - Entorno local reproducible y página de estado (Priority: P1) 🎯 MVP

**Goal**: Disponer de `HealthCheckService`, controlador `HealthController`, endpoint `/health` y vista `/` en español con verificación real de MongoDB.

**Independent Test**: Ejecutar PHPUnit sobre `HealthCheckServiceTest` y `HealthEndpointTest` verificando estados `200` y `503` sin exponer credenciales.

### Tests for User Story 1 (TDD - escribir primero) ⚠️

- [x] T006 [P] [US1] Escribir pruebas unitarias de `HealthCheckService` (estado saludable y fallo controlado de MongoDB) en `tests/Unit/Services/HealthCheckServiceTest.php`
- [x] T007 [P] [US1] Escribir pruebas de integración para `GET /` y `GET /health` (`200` y `503`) en `tests/Feature/HealthEndpointTest.php`

### Implementation for User Story 1

- [x] T008 [US1] Implementar `App\Services\HealthCheckService` en `app/Services/HealthCheckService.php`
- [x] T009 [US1] Implementar `App\Http\Controllers\HealthController` en `app/Http/Controllers/HealthController.php` y registrar rutas en `routes/web.php`
- [x] T010 [US1] Implementar vista de estado en español y accesible en `resources/views/status.blade.php`

**Checkpoint**: US1 completa, verificada con tests y lista para arrancar en un comando.

---

## Phase 4: User Story 2 & 3 - Pipeline de CI en Pull Requests y Comentario Automático (Priority: P1/P2)

**Goal**: Ejecutar análisis estático, tests con cobertura (≥ 80 % en `app/Services`), Quality Gate de SonarQube y publicar/actualizar un único comentario automático en el PR.

**Independent Test**: Validar sintaxis YAML del workflow `.github/workflows/ci-pr.yml` y la cadena ordenada de jobs (`static-analysis` → `tests` → `sonarqube` → `pr-comment`).

### Implementation for User Story 2 & 3

- [x] T011 [P] [US2] Crear script de verificación de cobertura mínima (≥ 80 %) sobre `app/Services` y `app/Policies` en `scripts/check-coverage.php`
- [x] T012 [US2] Crear workflow `.github/workflows/ci-pr.yml` con jobs secuenciales: Pint + Larastan, PHPUnit + cobertura + validación de umbral, SonarQube Quality Gate bloqueante
- [x] T013 [US3] Agregar job `pr-comment` en `.github/workflows/ci-pr.yml` para publicar o actualizar comentario único con resumen de pruebas, cobertura y estado/enlace de Quality Gate

---

## Phase 5: Polish & Cross-Cutting Concerns

- [x] T014 [P] Actualizar `README.md` y `CLAUDE.md` con instrucciones de arranque, pruebas y configuración de secretos de CI
- [x] T015 Validar compilación de assets frontend (`npm install && npm run build`) y ejecución completa de Pint, Larastan, PHPUnit y cobertura (`97.37%` global, `96.61%` en Services/Policies)
