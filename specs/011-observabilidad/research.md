# Research: Observabilidad (`011-observabilidad`)

- **Persistencia ligera de métricas HTTP**: Se almacena en el driver `Cache` configurado (con `Increment`/estado estructurado seguro) evitando sobrecarga en MongoDB en cada request y permitiendo scraping rápido desde Prometheus en `/metrics`.
- **Prueba de carga en CI**: `scripts/load-test.php` usa cURL/stream HTTP concurrente/rápido sobre un servidor efímero en CI (`php artisan serve`), consulta `/metrics` y genera `build/logs/observability-summary.json` para que el job de comentario del PR publique p95, tasa de errores, RPS y memoria.
