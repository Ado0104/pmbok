# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Estado del proyecto

Proyecto académico (UTPL) de gestión de proyectos. Implementación base (`001-base-y-ci`) en progreso sobre la rama `iteracion-1-mvp`:
- Esqueleto Laravel 12 MVC con MongoDB (`mongodb/laravel-mongodb`), Blade + Tailwind CSS v4 y `HealthCheckService` (`/`, `/health`).
- Entorno contenedorizado en `docker-compose.yml` (app, MongoDB 7, SonarQube) y pipeline CI en `.github/workflows/ci-pr.yml`.
- Especificaciones SDD gestionadas con Spec Kit en `.specify/` y `specs/`.

## Comandos principales (dentro de Docker Compose)

```bash
docker compose up -d --build
docker compose exec app ./vendor/bin/pint --test
docker compose exec app ./vendor/bin/phpstan analyse
docker compose exec app ./vendor/bin/phpunit --coverage-clover build/logs/clover.xml
docker compose exec app php scripts/check-coverage.php 80
```

## Marco de referencia: PMBOK 7.ª edición

Todos los entregables de gestión de proyectos siguen la **7.ª edición del PMBOK**: 12 principios, 8 dominios de desempeño (interesados, equipo, enfoque de desarrollo y ciclo de vida, planificación, trabajo del proyecto, entrega, medición, incertidumbre), modelos/métodos/artefactos y adaptación (tailoring). No estructurar el trabajo por los 49 procesos ni las 10 áreas de conocimiento de la 6.ª edición salvo petición expresa.

## Skills del proyecto

Las skills viven en `.claude/skills/` (`skills-lock.json` fija el origen de las instaladas externamente y Spec Kit gestiona las `speckit-*`). No edites a mano las carpetas de skills: reinstala o actualiza con el CLI correspondiente.

| Skill | Origen | Uso |
|---|---|---|
| `pmbok-project-management` | zzafergok/skills | Inicio, planificación, riesgos, cambios, seguimiento y cierre de proyectos |
| `senior-architect` | alirezarezvani/claude-skills | Decisiones de arquitectura, ADRs, diagramas Mermaid (incluye scripts Python en `scripts/`) |
| `modern-web-guidance` | GoogleChrome/modern-web-guidance | Buenas prácticas actuales de HTML/CSS/JS del lado del cliente |
| `chrome-extensions` | GoogleChrome/modern-web-guidance | Extensiones de Chrome con Manifest V3 |
| `speckit-*` | github/spec-kit | Flujo SDD (`constitution`, `specify`, `clarify`, `plan`, `checklist`, `tasks`, `analyze`, `implement`) |
