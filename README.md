# Gestor de Proyectos de Software (PMBOK 7.ª edición)

Aplicación web para la gestión de portafolios y proyectos de software alineada a la **7.ª edición del PMBOK** y Cuadros de Mando Integrales (CMI), construida con Laravel 12, Blade, Tailwind CSS v4 y MongoDB.

## Estado del MVP (Iteración 1 completa: Specs `001`–`005`)

- **Base y CI/CD (`001`):** Laravel 12 MVC, MongoDB (`mongodb/laravel-mongodb`), Tailwind CSS v4, Docker Compose, Pint, Larastan, PHPUnit + cobertura ≥ 80 % y SonarQube Quality Gate en PRs.
- **Usuarios, roles y auditoría (`002`):** Login, recuperación de contraseña, `Superadmin` (PMO) y `Administrador` (gerente), aislamiento estricto por proyecto (`ProjectPolicy`) y bitácora `/auditoria`.
- **Portafolio y motor de fases (`003`):** Alta/edición de proyectos, filtros, plantillas de entregables con dominios PMBOK 7 (`/admin/fases`) y avance bloqueante por fases con aprobaciones.
- **Fase de Inicio (`004`):** Acta de Constitución auditada, aprobación del sponsor y Matriz 2×2 de Poder e Interés sincronizada con los entregables de `Inicio`.
- **CMI Básico (`005`):** Cuadro de Mando Integral por proyecto (`/proyectos/{project}/cmi`) y consolidado de portafolio (`/cmi/portafolio`) con semáforos, alertas y gráficas Chart.js.
- **Fase de Planificación (`006`):** Enfoque de desarrollo, alcance EDT/Backlog, cronograma con diagrama de Gantt, presupuesto por partidas (BAC), matriz RACI, comunicaciones, calidad, riesgos con severidad calculada y líneas base congeladas (`v1`).
- **Fase de Ejecución (`007`):** Tablero Kanban, registro real de horas y costos (`AC`), gestión de incidentes y aceptación o rechazo de entregables ante el cliente.
- **Seguimiento, control y cambios (`008`):** Motor de Valor Ganado (EVM), control de cambios con versionado de líneas base y registro de lecciones aprendidas.
- **Fase de Cierre (`009`):** Validación previa de entregables/cambios, informe comparativo final, archivado en solo lectura y repositorio de lecciones (`/lecciones-aprendidas`).
- **CMI Completo (`010`):** Cuadro de Mando Integral de 4 perspectivas con umbrales configurables por Superadmin (`/admin/cmi/umbrales`), tendencias EVM, ranking de salud, BAC vs. AC y exportación a PDF y Excel (`.xlsx`).
- **Observabilidad (`011`):** Endpoint `/metrics` Prometheus, prueba de carga CI, comentario automático con latencia p95/RPS/errores/memoria, alertas y dashboards Grafana preprovisionados.

## Arranque rápido en local (Docker Compose)

```bash
cp .env.example .env
docker compose up -d --build
```

Servicios disponibles:
- **Aplicación web:** `http://localhost:8000`
- **Endpoint de salud:** `http://localhost:8000/health`
- **MongoDB 7:** `localhost:27017` (`pmbok_gestor`)
- **SonarQube Community:** `http://localhost:9000`

## Comandos de calidad y pruebas

```bash
# Crear índices MongoDB y datos de demostración (usuarios, plantillas de fases y proyectos)
php artisan mongodb:ensure-indexes
php artisan db:seed --class=PortfolioDemoSeeder

# Formato (Laravel Pint)
docker compose exec app ./vendor/bin/pint --test

# Análisis estático (Larastan / PHPStan nivel 5)
docker compose exec app ./vendor/bin/phpstan analyse

# Pruebas unitarias y de integración con cobertura
docker compose exec app ./vendor/bin/phpunit --coverage-clover build/logs/clover.xml --log-junit build/logs/junit.xml
docker compose exec app php scripts/check-coverage.php 80
```

## Pipeline de CI/CD en GitHub Actions

El workflow [`.github/workflows/ci-pr.yml`](.github/workflows/ci-pr.yml) se ejecuta en cada Pull Request hacia `main` e `iteracion-*` en este orden:

1. **Build y análisis estático:** Laravel Pint, Larastan y compilación de assets Vite/Tailwind.
2. **Tests y cobertura:** PHPUnit contra MongoDB 7 y validación de cobertura mínima ≥ 80 % en `app/Services` y `app/Policies`.
3. **SonarQube Quality Gate:** Análisis y verificación bloqueante del Quality Gate (`SONAR_TOKEN`, y opcionalmente `SONAR_HOST_URL` / `SONAR_ORGANIZATION`).
4. **Comentario automático en el PR:** Publica o actualiza un único resumen con pruebas, cobertura y enlace al Quality Gate.

## Estructura de documentación y especificaciones

- [prompt.md](prompt.md): Requisitos funcionales, no funcionales y criterios de aceptación.
- [plan.md](plan.md): Hoja de ruta SDD/Spec Kit en 4 iteraciones y 12 specs.
- [.specify/memory/constitution.md](.specify/memory/constitution.md): Principios arquitectónicos y de calidad no negociables.
- `specs/`: Especificaciones, planes técnicos, modelos de datos y tareas TDD.
