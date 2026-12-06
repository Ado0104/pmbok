# Gestor de Proyectos de Software (PMBOK 7.ª edición)

Aplicación web para la gestión de portafolios y proyectos de software alineada a la **7.ª edición del PMBOK** y Cuadros de Mando Integrales (CMI), construida con Laravel 12, Blade, Tailwind CSS v4 y MongoDB.

## Base del proyecto

- **Framework y persistencia:** Laravel 12 MVC + `mongodb/laravel-mongodb` (`config/database.php`).
- **Frontend:** Blade + Vite + Tailwind CSS v4 (`npm ci && npm run build`) con layout base accesible WCAG 2.2 AA en español (`resources/views/layouts/app.blade.php`).
- **Calidad estática y pruebas:** Laravel Pint (`pint.json`), Larastan nivel 5 (`phpstan.neon.dist`) y PHPUnit (`phpunit.xml.dist`).
- **Gobernanza SDD:** Spec Kit (`.specify/` y `.specify/memory/constitution.md`).

## Documentación principal

- [prompt.md](prompt.md): Requisitos funcionales, no funcionales y criterios de aceptación.
- [plan.md](plan.md): Hoja de ruta SDD/Spec Kit en 4 iteraciones y 12 specs.
- [.specify/memory/constitution.md](.specify/memory/constitution.md): Principios arquitectónicos y de calidad no negociables.
