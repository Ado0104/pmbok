# Plan de Implementación: Observabilidad (`011-observabilidad`)

**Branch**: `011-observabilidad` (`iteracion-4-gestion-operacion`) | **Date**: 2026-12-08 | **Spec**: [spec.md](spec.md)

## Source Code Layout

- Middleware: `app/Http/Middleware/CollectHttpMetrics.php`
- Service: `app/Services/TelemetryService.php`
- Controller: `app/Http/Controllers/MetricsController.php` (`GET /metrics`)
- Monitoring & Docker: `monitoring/prometheus/{prometheus,alert-rules}.yml`, `monitoring/grafana/provisioning/**`, `monitoring/grafana/dashboards/pmbok-observability.json`, `docker-compose.yml`
- CI/CD: `scripts/load-test.php`, `.github/workflows/ci-pr.yml`, `.github/workflows/deploy-main.yml`
