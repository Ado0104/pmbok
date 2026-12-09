# Contratos HTTP: Observabilidad (`011-observabilidad`)

| Método | URI | Nombre | Respuesta |
|---|---|---|---|
| `GET` | `/metrics` | `metrics` | `text/plain; version=0.0.4; charset=utf-8` con contadores, histograma de latencia y gauges del sistema. |
