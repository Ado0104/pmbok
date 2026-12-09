# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Estado del proyecto

Proyecto académico (UTPL) de gestión de proyectos alineado a **PMBOK 7.ª edición** con el roadmap completo **Specs `001`–`012`** implementado en 4 iteraciones:
- **Iteración 1 (`iteracion-1-mvp`):** Specs `001-base-y-ci`, `002-usuarios-roles`, `003-portafolio-fases`, `004-fase-inicio`, `005-cmi-basico`.
- **Iteración 2 (`iteracion-2-planificar-ejecutar`):** Specs `006-fase-planificacion` (enfoque, EDT/Backlog, Gantt, BAC, RACI, comunicaciones, calidad, riesgos y líneas base congeladas `v1`) y `007-fase-ejecucion` (Kanban, horas/costos reales `AC`, incidentes y aceptación/rechazo de entregables).
- **Iteración 3 (`iteracion-3-controlar-cerrar`):** Specs `008-seguimiento-control` (EVM completo, solicitudes de cambio con versionado de `BaselineVersion` y lecciones aprendidas) y `009-fase-cierre` (precondiciones estrictas de cierre, informe final, archivado en solo lectura y `/lecciones-aprendidas`).
- **Iteración 4 (`iteracion-4-gestion-operacion`):** Specs `010-cmi-completo` (BSC 4 perspectivas, umbrales `KpiThresholdService`, ranking, BAC vs. AC y exportación PDF/XLSX), `011-observabilidad` (`/metrics` Prometheus, alertas, Grafana, `load-test.php` en CI/CD y `deploy-main.yml`) y `012-ux-accesibilidad-entrega` (auditoría automatizada WCAG 2.2 AA / Nielsen y documentación en `docs/`).

## Comandos principales

```bash
docker compose up -d --build
docker compose exec app ./vendor/bin/pint --test
docker compose exec app ./vendor/bin/phpstan analyse --memory-limit=512M
docker compose exec app ./vendor/bin/phpunit --coverage-clover build/logs/clover.xml
docker compose exec app php scripts/check-coverage.php 80
```

## Marco de referencia: PMBOK 7.ª edición

Todos los entregables de gestión de proyectos siguen la **7.ª edición del PMBOK**: 12 principios, 8 dominios de desempeño (interesados, equipo, enfoque de desarrollo y ciclo de vida, planificación, trabajo del proyecto, entrega, medición, incertidumbre), modelos/métodos/artefactos y adaptación (tailoring). No estructurar el trabajo por los 49 procesos ni las 10 áreas de conocimiento de la 6.ª edición salvo petición expresa.

## Skills del proyecto

Las skills viven en `.claude/skills/` (`skills-lock.json` fija el origen de las instaladas externamente y Spec Kit gestiona las `speckit-*`). No edites a mano las carpetas de skills: reinstala o actualiza con el CLI correspondiente.
