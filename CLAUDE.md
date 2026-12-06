# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Estado del proyecto

Proyecto académico (UTPL) de gestión de proyectos. La rama `main` contiene la base compartida de la aplicación:
- Esqueleto Laravel 12 MVC con MongoDB (`mongodb/laravel-mongodb`), Vite + Tailwind CSS v4 y layout base WCAG 2.2 AA en español.
- Herramientas base de calidad: `pint.json`, `phpstan.neon.dist` y `phpunit.xml.dist`.
- Configuración de Spec Kit en `.specify/` y Constitución del proyecto en `.specify/memory/constitution.md`.

Las funcionalidades por especificación se desarrollan en las ramas de iteración (`iteracion-1-mvp` a `iteracion-4-gestion-operacion`).

## Comandos base de verificación

```bash
php vendor/bin/pint --test
php vendor/bin/phpstan analyse --memory-limit=512M
php vendor/bin/phpunit --configuration phpunit.xml.dist
npm run build
```

## Marco de referencia: PMBOK 7.ª edición

Todos los entregables de gestión de proyectos siguen la **7.ª edición del PMBOK**: 12 principios, 8 dominios de desempeño (interesados, equipo, enfoque de desarrollo y ciclo de vida, planificación, trabajo del proyecto, entrega, medición, incertidumbre), modelos/métodos/artefactos y adaptación (tailoring). No estructurar el trabajo por los 49 procesos ni las 10 áreas de conocimiento de la 6.ª edición salvo petición expresa.

## Skills del proyecto

Las skills viven en `.claude/skills/` (`skills-lock.json` fija el origen de las instaladas externamente y Spec Kit gestiona las `speckit-*`). No edites a mano las carpetas de skills: reinstala o actualiza con el CLI correspondiente.

| Skill | Origen | Uso |
|---|---|---|
| `pmbok-project-management` | zzafergok/skills | Inicio, planificación, riesgos, cambios, seguimiento y cierre de proyectos |
| `senior-architect` | alirezarezvani/claude-skills | Decisiones de arquitectura, ADRs, diagramas Mermaid (incluye scripts Python en `scripts/`) |
| `modern-web-guidance` | GoogleChrome/modern-web-guidance | Buenas prácticas actuales de HTML/CSS/JS del lado del cliente |
| `chrome-extensions` | GoogleChrome/modern-web-guidance | Extensiones de Chrome con Manifest V3 |
| `speckit-*` | github/spec-kit | Flujo SDD (`constitution`, `specify`, `clarify`, `plan`, `checklist`, `tasks`, `analyze`, `implement`) |
