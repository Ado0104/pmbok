# Especificación de Funcionalidad: Observabilidad con Prometheus y Grafana

**Feature Branch**: `011-observabilidad` (integrada en `iteracion-4-gestion-operacion`)

**Created**: 2026-12-08

**Status**: Approved for Planning

**Input**: Descripción en `plan.md` §4 (011 · Observabilidad en CI/CD): "En cada PR se despliega un entorno temporal, se ejecuta una prueba de carga corta y se recogen métricas de latencia (p95), tasa de errores, peticiones por segundo y consumo de memoria. El comentario automático del PR se amplía con esas métricas y con un enlace o captura del panel de monitoreo. En producción, el panel de monitoreo está siempre disponible y se generan alertas cuando la tasa de errores o la latencia superan los umbrales definidos."

## User Scenarios & Testing *(mandatory)*

### User Story 1 - Exposición de métricas Prometheus y evaluación de alertas (Priority: P1)

Como equipo de ingeniería y operación necesito un endpoint `/metrics` en formato OpenMetrics/Prometheus que recoja latencia por percentiles (`p95`), tasa de errores, peticiones totales y consumo de memoria junto con métricas de negocio del portafolio, además de reglas de alerta cuando error rate o latencia p95 superan los umbrales.

### User Story 2 - Entorno efímero en PR, prueba de carga, Grafana y despliegue a `main` (Priority: P1)

Como equipo necesito que el pipeline CI ejecute una prueba de carga corta en un entorno temporal por PR, exporte `observability-summary.json`, incluya latencia p95, tasa de errores, RPS y memoria en el comentario del PR con enlace al panel versionado de Grafana, y que `docker-compose.yml` provea Prometheus y Grafana preconfigurados para local y producción.

## Requirements *(mandatory)*

- **FR-001**: `GET /metrics` DEBE devolver formato texto Prometheus `0.0.4` con histograma de duración HTTP, conteo de peticiones, errores, consumo de memoria y métricas de proyectos.
- **FR-002**: `CollectHttpMetrics` middleware DEBE medir todas las peticiones web y actualizar el estado de métricas de forma determinista y tolerante a fallos.
- **FR-003**: `TelemetryService::evaluateAlerts()` DEBE disparar alerta cuando `error_rate > threshold` o `p95_ms > threshold` (validado en tests).
- **FR-004**: El repositorio DEBE versionar configuración de Prometheus (`prometheus.yml`, `alert-rules.yml`), panel Grafana (`pmbok-observability.json`), prueba de carga (`scripts/load-test.php`) e integración en `.github/workflows/ci-pr.yml` y `.github/workflows/deploy-main.yml`.
