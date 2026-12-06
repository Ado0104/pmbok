# Quickstart: Entorno Local y Verificación (`001-base-y-ci`)

## Requisitos previos

- Docker y Docker Compose v2 (recomendado), **o** PHP 8.4 con extensiones `mongodb` y `pcov`, Composer y Node.js 22+.

## 1. Arranque local en un solo comando (Docker Compose)

```bash
cp .env.example .env
docker compose up -d --build
```

Servicios levantados:
- **Aplicación web (Laravel + Blade + Tailwind):** `http://localhost:8000`
- **Endpoint de estado JSON:** `http://localhost:8000/health`
- **MongoDB 7:** `mongodb://localhost:27017`
- **SonarQube Community (perfil `quality` opcional):** `docker compose --profile quality up -d` en `http://localhost:9000`

## 2. Verificación de calidad en local

```bash
# Formato (Laravel Pint)
docker compose exec app ./vendor/bin/pint --test

# Análisis estático (Larastan / PHPStan)
docker compose exec app ./vendor/bin/phpstan analyse

# Pruebas unitarias e integración con cobertura
docker compose exec app ./vendor/bin/phpunit --coverage-text --coverage-clover build/logs/clover.xml
```

## 3. Secretos requeridos en GitHub Actions

Para habilitar el Quality Gate completo en cada Pull Request:
- `SONAR_TOKEN`: token de autenticación en SonarQube o SonarCloud.
- `SONAR_HOST_URL` (variable o secreto opcional): URL del servidor SonarQube (si se omite, se asume `https://sonarcloud.io` con `SONAR_ORGANIZATION` y `SONAR_PROJECT_KEY`).
