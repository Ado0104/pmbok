# Contrato HTTP: Página Principal y Endpoint de Estado (`001-base-y-ci`)

## 1. `GET /` — Página de estado de la plataforma

- **Propósito:** Vista HTML en español que confirma que la plataforma está en línea, muestra el estado en tiempo real de la aplicación y la base de datos MongoDB, y resume el marco PMBOK 7.ª edición.
- **Respuesta exitosa:** `200 OK` (`text/html; charset=UTF-8`).
- **Accesibilidad:** HTML5 semántico (`lang="es"`), skip link, landmarks, contraste WCAG 2.2 AA.

## 2. `GET /health` — Endpoint de salud

- **Propósito:** Verificación programática de salud para monitoreo, Docker healthcheck y pipeline de CI.
- **Content-Type:** `application/json`.

### Respuesta `200 OK` (Sistema saludable)

```json
{
  "status": "ok",
  "app_name": "Gestor de Proyectos PMBOK",
  "environment": "local",
  "version": "0.1.0",
  "checked_at": "2026-12-06T15:45:00+00:00",
  "checks": {
    "app": {
      "status": "ok"
    },
    "database": {
      "status": "ok",
      "driver": "mongodb",
      "message": "Conexión verificada con MongoDB."
    }
  }
}
```

### Respuesta `503 Service Unavailable` (Dependencia degradada)

```json
{
  "status": "degraded",
  "app_name": "Gestor de Proyectos PMBOK",
  "environment": "local",
  "version": "0.1.0",
  "checked_at": "2026-12-06T15:45:00+00:00",
  "checks": {
    "app": {
      "status": "ok"
    },
    "database": {
      "status": "error",
      "driver": "mongodb",
      "message": "No fue posible conectar con MongoDB."
    }
  }
}
```

### Reglas de seguridad del contrato
- Nunca incluir URI de conexión, usuario, contraseña ni stack traces en `checks.database.message`.
