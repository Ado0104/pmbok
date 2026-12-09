# Data Model: Métricas Prometheus (`011-observabilidad`)

- Clave de caché `pmbok:telemetry:http`:
  - `requests_total`: `int`
  - `errors_total`: `int`
  - `duration_sum_seconds`: `float`
  - `buckets`: mapa de umbral (`"0.05"`, `"0.1"`, `"0.25"`, `"0.5"`, `"1"`, `"2.5"`, `"5"`, `"+Inf"`) a conteo acumulado `int`
  - `by_status`: mapa de código HTTP a conteo `int`
