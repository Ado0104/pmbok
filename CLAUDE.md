# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Estado del proyecto

Proyecto académico (UTPL) de gestión de proyectos. **Iteración 1 (Specs `001`–`005`)** en `iteracion-1-mvp`; **Iteración 2 (Specs `006`–`007`)** en `iteracion-2-planificar-ejecutar`; **Iteración 3 (Specs `008`–`009`) completada** en `iteracion-3-controlar-cerrar`:
- **Spec `001-base-y-ci`:** esqueleto Laravel 12 MVC con MongoDB (`mongodb/laravel-mongodb`), Blade + Tailwind CSS v4, `HealthCheckService` (`/`, `/health`), Docker Compose y pipeline CI en `.github/workflows/ci-pr.yml`.
- **Spec `002-usuarios-roles`:** autenticación, recuperación de contraseña, roles `Superadmin` y `Administrador`, gestión de usuarios, aislamiento por proyecto (`ProjectPolicy`) y bitácora de auditoría (`AuditService` / `/auditoria`).
- **Spec `003-portafolio-fases`:** CRUD de portafolio y asignación de gerentes (`PortfolioService`), plantillas configurables de entregables con dominios PMBOK 7 (`PhaseTemplateService`), motor estricto de 5 fases y aprobaciones (`PhaseEngineService`) y vista guiada de ciclo de vida.
- **Spec `004-fase-inicio`:** Acta de Constitución auditada y aprobación del sponsor (`InitiationCharterService`), registro de interesados y matriz 2×2 Poder/Interés (`StakeholderService`) sincronizados con los entregables obligatorios de Inicio.
- **Spec `005-cmi-basico`:** CMI básico de proyecto y de portafolio (`CmiService`, `CmiPolicy`, `CmiController`) con semáforos por umbrales por defecto y gráficas `Chart.js`.
- **Spec `006-fase-planificacion`:** enfoque (`predictivo`/`agil`/`hibrido`), alcance EDT/Backlog, cronograma con diagrama de Gantt, presupuesto por partidas (BAC), matriz RACI, comunicaciones, calidad, registro de riesgos con severidad (`RiskService`) y congelación inmutable de líneas base `v1` (`PlanningService`, `BaselineVersion`).
- **Spec `007-fase-ejecucion`:** tablero Kanban con horas y costos reales `AC` (`ExecutionTaskService`), incidentes por prioridad/origen (`IncidentService`) y aceptación de entregables ante el cliente con retorno automático a trabajo si se rechazan (`ExecutionDeliverableService`).
- **Spec `008-seguimiento-control`:** cálculo EVM completo (`PV`, `EV`, `AC`, `CV`, `SV`, `CPI`, `SPI`, `EAC`, `ETC`, `VAC`) en `EvmService`, solicitudes de cambio con versionado de `BaselineVersion` (`ChangeRequestService`) y lecciones aprendidas (`LessonLearnedService`).
- **Spec `009-fase-cierre`:** validación estricta de cierre sin entregables ni cambios pendientes, informe comparativo contra líneas base, archivo en solo lectura y repositorio organizacional de lecciones (`/lecciones-aprendidas`) vía `ProjectClosureService`.
- **Spec `010-cmi-completo`:** Balanced Scorecard completo de 4 perspectivas, umbrales configurables (`KpiThresholdService`), tendencias EVM en `Chart.js`, ranking de salud, presupuesto BAC vs. AC y exportación a PDF y Excel (`.xlsx`) en `CmiExportService`.
- **Spec `011-observabilidad`:** exporter Prometheus `/metrics` (`TelemetryService`, `CollectHttpMetrics`), prueba de carga (`scripts/load-test.php`), entorno efímero y reporte en PR (`ci-pr.yml`), alertas y paneles Grafana en `monitoring/` + `docker-compose.yml`.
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
