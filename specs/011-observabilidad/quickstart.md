# Quickstart: Verificación de `011-observabilidad`

```bash
php vendor/bin/pint --test
php vendor/bin/phpstan analyse --memory-limit=512M
php vendor/bin/phpunit --configuration phpunit.xml.dist --coverage-clover build/logs/clover.xml --log-junit build/logs/junit.xml
php scripts/check-coverage.php 80
```

Con Docker Compose:
- Prometheus UI: `http://localhost:9090`
- Grafana Dashboards: `http://localhost:3000` (panel `PMBOK - Observabilidad`)
- Endpoint scrapeado: `http://localhost:8000/metrics`
