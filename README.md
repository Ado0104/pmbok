# Gestor de Proyectos de Software (PMBOK 7.ª edición)

Aplicación web para la gestión integral de portafolios y proyectos de software alineada a la **7.ª edición del PMBOK**, con ciclo de vida estricto en 5 fases, Valor Ganado (EVM), Control de Cambios versionado, Cuadros de Mando Integrales (Balanced Scorecard) y observabilidad con Prometheus y Grafana.

## Cobertura funcional completa (Specs `001`–`012`)

- **Base y CI/CD (`001`):** Laravel 12 MVC, MongoDB 7 (`mongodb/laravel-mongodb`), Tailwind CSS v4, Docker Compose, Pint, Larastan, PHPUnit + cobertura ≥ 80 % y SonarQube Quality Gate en PRs.
- **Usuarios, roles y auditoría (`002`):** Login, recuperación de contraseña, `Superadmin` (PMO) y `Administrador` (gerente), aislamiento por proyecto (`ProjectPolicy`) y bitácora `/auditoria`.
- **Portafolio y motor de fases (`003`):** Alta/edición de proyectos, filtros, plantillas de entregables con dominios PMBOK 7 (`/admin/fases`) y avance bloqueante por fases con aprobaciones.
- **Fase de Inicio (`004`):** Acta de Constitución auditada, aprobación del sponsor y Matriz 2×2 de Poder e Interés sincronizada con `Inicio`.
- **CMI Básico (`005`) y CMI Completo BSC (`010`):** 4 perspectivas completas, tendencias EVM en `Chart.js`, umbrales configurables por Superadmin (`/admin/cmi/umbrales`), ranking de salud, presupuesto BAC vs. AC y exportación a **PDF** y **Excel (`.xlsx`)**.
- **Fase de Planificación (`006`):** Enfoque (`predictivo`/`ágil`/`híbrido`), alcance EDT/Backlog, cronograma con diagrama de Gantt accesible, presupuesto por partidas (BAC), matriz RACI, comunicaciones, calidad, riesgos con severidad y congelación inmutable de líneas base (`v1`).
- **Fase de Ejecución (`007`):** Tablero Kanban, registro real de horas y costos (`AC`), gestión de incidentes y aceptación o rechazo de entregables ante el cliente.
- **Seguimiento, control y cambios (`008`):** Valor Ganado (`PV`, `EV`, `AC`, `CV`, `SV`, `CPI`, `SPI`, `EAC`, `ETC`, `VAC`), solicitudes de cambio con versionado histórico de líneas base y lecciones aprendidas.
- **Fase de Cierre (`009`):** Validación previa de entregables/cambios, informe comparativo final, archivado en solo lectura y repositorio organizacional de lecciones (`/lecciones-aprendidas`).
- **Observabilidad (`011`):** Endpoint Prometheus `/metrics`, prueba de carga (`scripts/load-test.php`), comentario automático en PR con latencia p95/RPS/errores/memoria, alertas y panel Grafana versionado.
- **UX, WCAG 2.2 AA y entrega (`012`):** Auditoría automatizada de accesibilidad, datos demo completos y documentación técnica y de usuario.

## Arranque rápido en local (Docker Compose)

1. Copiar variables de entorno y levantar servicios:

```bash
cp .env.example .env
docker compose up -d --build
```

2. Inicializar índices MongoDB y datos de demostración (**1 comando** para demo completo):

```bash
docker compose exec app php artisan mongodb:ensure-indexes
docker compose exec app php artisan db:seed --class=PortfolioDemoSeeder
```

Servicios disponibles:
- **Aplicación web:** `http://localhost:8000`
- **Endpoint de salud / métricas:** `http://localhost:8000/health` · `http://localhost:8000/metrics`
- **MongoDB 7:** `localhost:27017` (`pmbok_gestor`)
- **SonarQube Community:** `http://localhost:9000`
- **Prometheus:** `http://localhost:9090`
- **Grafana:** `http://localhost:3000` (panel preprovisionado `PMBOK - Observabilidad y Rendimiento`)

### Variables de entorno principales (`.env.example`)

- `APP_NAME`, `APP_ENV`, `APP_KEY`, `APP_URL`, `APP_LOCALE=es`, `APP_TIMEZONE=America/Guayaquil`
- `DB_CONNECTION=mongodb`, `MONGODB_URI`, `MONGODB_DATABASE`
- `GRAFANA_ADMIN_USER`, `GRAFANA_ADMIN_PASSWORD` (opcionales en `docker-compose.yml`)

## Comandos de calidad, pruebas y carga

```bash
# Formato (Laravel Pint) y análisis estático (Larastan nivel 5)
docker compose exec app ./vendor/bin/pint --test
docker compose exec app ./vendor/bin/phpstan analyse --memory-limit=512M

# Pruebas unitarias e integración con cobertura (>= 80% en Services/Policies)
docker compose exec app ./vendor/bin/phpunit --configuration phpunit.xml.dist --coverage-clover build/logs/clover.xml --log-junit build/logs/junit.xml
docker compose exec app php scripts/check-coverage.php 80

# Prueba de carga corta contra /health, /, /login y /metrics
php scripts/load-test.php http://127.0.0.1:8000 50
```

## Pipeline de CI/CD en GitHub Actions

- [`.github/workflows/ci-pr.yml`](.github/workflows/ci-pr.yml): ejecuta en orden Pint + Larastan + Vite build → PHPUnit + cobertura mínima ≥ 80 % → SonarQube Quality Gate (PRs y `main`) → entorno efímero + prueba de carga Prometheus (`observability`) → comentario automático consolidado en el PR.
- [`.github/workflows/deploy-main.yml`](.github/workflows/deploy-main.yml): valida `docker compose`, construye imagen Docker de producción y verifica paneles/alertas Prometheus y Grafana al integrar a `main`.

## Documentación y especificaciones

- [docs/ARQUITECTURA-Y-MODELO-DATOS.md](docs/ARQUITECTURA-Y-MODELO-DATOS.md): Diagrama de arquitectura MVC y modelo completo de colecciones e índices MongoDB.
- [docs/GUIA-DE-USO.md](docs/GUIA-DE-USO.md): Usuarios de prueba (`pmo@utpl.edu.ec`, `gerente1..3@utpl.edu.ec`) y guía paso a paso por rol.
- [docs/AUDITORIA-UX-WCAG.md](docs/AUDITORIA-UX-WCAG.md): Auditoría WCAG 2.2 AA y 10 heurísticas de Nielsen.
- [prompt.md](prompt.md), [plan.md](plan.md) y [.specify/memory/constitution.md](.specify/memory/constitution.md): Requisitos, roadmap SDD y constitución del proyecto.
- `specs/`: Especificaciones, planes, contratos y tareas TDD (`001` a `012`).
