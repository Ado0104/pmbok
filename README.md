# Gestor de Proyectos de Software (PMBOK 7.ª edición)

Aplicación web para la gestión de portafolios y proyectos de software alineada a la **7.ª edición del PMBOK** y Cuadros de Mando Integrales (CMI), construida con Laravel 12, Blade, Tailwind CSS v4 y MongoDB.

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
