# Implementation Plan: Base Técnica y Pipeline de Calidad

**Branch**: `001-base-y-ci` (en rama `iteracion-1-mvp`) | **Date**: 2026-12-06 | **Spec**: [spec.md](spec.md)

**Input**: Feature specification from `/specs/001-base-y-ci/spec.md`

## Summary

Establecer la base técnica reproducible del Gestor de Proyectos PMBOK 7 con Laravel (arquitectura MVC: Controllers delgados, Services, Policies, Form Requests), MongoDB (`mongodb/laravel-mongodb`), vistas Blade con Tailwind CSS accesibles (WCAG 2.2 AA, interfaz en español), entorno Docker Compose de un solo comando y pipeline de Pull Request en GitHub Actions (Laravel Pint, Larastan, PHPUnit con cobertura ≥ 80 % en `app/Services`, SonarQube/SonarCloud con Quality Gate bloqueante y comentario automático único en el PR).

## Technical Context

**Language/Version**: PHP 8.4 (con extensiones `mongodb` y `pcov`) + Node.js 22 LTS (build de assets Vite/Tailwind)
**Primary Dependencies**: Laravel 12 (`laravel/framework`), `mongodb/laravel-mongodb` (`^5.0`), Tailwind CSS v4 (`@tailwindcss/vite`), Laravel Pint, Larastan (`larastan/larastan`), PHPUnit 11
**Storage**: MongoDB 7 (`mongodb/laravel-mongodb`) — en la spec `001` solo se verifica conectividad (`ping`) sin colecciones de negocio persistidas aún
**Testing**: PHPUnit (`tests/Unit`, `tests/Feature`) con reporte Clover (`build/logs/clover.xml`) y JUnit (`build/logs/junit.xml`)
**Target Platform**: Contenedores Linux vía Docker Compose (local y CI) + navegadores modernos (escritorio y tableta)
**Project Type**: Aplicación web monolítica MVC (Laravel + Blade + Tailwind CSS)
**Performance Goals**: Respuesta de `/health` < 500 ms en condiciones normales; arranque local reproducible en 1 comando
**Constraints**: Cobertura ≥ 80 % en `app/Services` y `app/Policies`; interfaz en español y WCAG 2.2 AA; sin exposición de credenciales ni trazas en errores `503`
**Scale/Scope**: Base estructural para 12 specs incrementales (MVP en specs `001`–`005`)

## Constitution Check

*GATE: Verificado antes de diseño y después de Phase 1.*

| Principio | Cumplimiento en Spec 001 | Estado |
|---|---|---|
| I. PMBOK 7.ª edición | La página inicial en español presenta el marco PMBOK 7 (12 principios, 8 dominios, 5 fases del ciclo de vida). | Cumple |
| II. Aislamiento por proyecto | Directorio `app/Policies/` preparado y regla de cobertura ≥ 80 % configurada en CI para `Services` y `Policies`. | Cumple |
| III. Trazabilidad y auditoría | En esta spec no hay entidades de negocio mutables; el estado de dependencias no expone secretos. | Cumple |
| IV. Test-First y rigor numérico | Tests unitarios e integración de `HealthCheckService` y rutas `/` y `/health` redactados antes de la implementación; umbral ≥ 80 % verificado en CI. | Cumple |
| V. Calidad continua y CI/CD | Pipeline en `.github/workflows/ci-pr.yml` con orden estricto: Pint + Larastan → PHPUnit + cobertura → SonarQube Quality Gate → comentario en PR. | Cumple |
| VI. Usabilidad y WCAG 2.2 AA | Vista principal en español, landmarks semánticos (`header`, `main`, `footer`), enlace "Saltar al contenido", contraste AA y foco visible. | Cumple |
| VII. MVC Laravel + MongoDB | `HealthController` delgado delega en `App\Services\HealthCheckService`; `data-model.md` documenta la estrategia MongoDB base. | Cumple |
| VIII. Entrega incremental | Spec pequeña, independiente y verificable antes de avanzar a `002-usuarios-roles`. | Cumple |

## Project Structure

### Documentation (this feature)

```text
specs/001-base-y-ci/
├── spec.md
├── plan.md
├── research.md
├── data-model.md
├── quickstart.md
├── contracts/
│   └── health-endpoint.md
└── tasks.md
```

### Source Code (repository root)

```text
app/
├── Http/
│   └── Controllers/
│       └── HealthController.php
├── Policies/
│   └── .gitkeep
└── Services/
    └── HealthCheckService.php

bootstrap/
└── app.php

config/
├── app.php
└── database.php

database/
└── .gitkeep

docker/
└── php/
    └── Dockerfile

resources/
├── css/
│   └── app.css
├── js/
│   └── app.js
└── views/
    ├── layouts/
    │   └── app.blade.php
    └── status.blade.php

routes/
└── web.php

tests/
├── Feature/
│   └── HealthEndpointTest.php
└── Unit/
    └── Services/
        └── HealthCheckServiceTest.php

.github/
└── workflows/
    └── ci-pr.yml

.env.example
composer.json
docker-compose.yml
package.json
phpstan.neon.dist
phpunit.xml.dist
pint.json
sonar-project.properties
vite.config.js
```

**Structure Decision**: Se adopta la estructura estándar de Laravel MVC en la raíz del repositorio para evitar capas innecesarias (Principio VII), aislando la infraestructura de contenedores en `docker/` y la automatización de CI en `.github/workflows/`.

## Complexity Tracking

No hay violaciones a la Constitución que requieran justificación en esta especificación.
