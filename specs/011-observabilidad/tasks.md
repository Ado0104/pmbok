---
description: "Lista ordenada de tareas TDD para la spec 011-observabilidad"
---

# Tasks: Observabilidad con Prometheus y Grafana (`011-observabilidad`)

## Phase 1: Especificación y Diseño (Spec Kit)

- [x] T000 Redactar artefactos Spec Kit de `011-observabilidad` (`spec.md`, `plan.md`, `research.md`, `data-model.md`, `quickstart.md`, `contracts/observability.md`, `tasks.md`)

## Phase 2: T001 — `TelemetryService`, Middleware HTTP, `/metrics` y Pruebas TDD

- [x] T001 Escribir pruebas TDD (`TelemetryServiceTest`, `MetricsEndpointTest`) e implementar `TelemetryService` (histograma p95, error rate, memoria, evaluación de alertas), `CollectHttpMetrics` middleware, `MetricsController` y ruta `GET /metrics`.

## Phase 3: T002 — Prometheus, Alertas, Grafana Dashboard y Docker Compose

- [x] T002 Crear configuración versionada en `monitoring/prometheus/` (`prometheus.yml`, `alert-rules.yml`) y `monitoring/grafana/` (datasource, provisioning y dashboard `pmbok-observability.json`) e incorporar servicios `prometheus` y `grafana` en `docker-compose.yml`.

## Phase 4: T003 — Entorno Efímero, Prueba de Carga, CI/CD PR & Main y Cierre

- [ ] T003 Crear `scripts/load-test.php`, ampliar `.github/workflows/ci-pr.yml` con entorno efímero, métricas y comentario actualizado en PR, añadir `.github/workflows/deploy-main.yml`, actualizar `README.md`/`CLAUDE.md` y validar Pint, Larastan, PHPUnit, cobertura ≥ 80 % y Vite.
