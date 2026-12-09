# Plan de Implementación: Fase de Cierre

**Branch**: `009-fase-cierre` (`iteracion-3-controlar-cerrar`) | **Date**: 2026-12-08 | **Spec**: [spec.md](spec.md)

## Source Code Layout

- Model: `app/Models/ProjectClosure.php` (`project_closures` collection, único `project_id`)
- Service: `app/Services/ProjectClosureService.php`
- Controller: `app/Http/Controllers/Closure/ProjectClosureController.php`
- Requests: `app/Http/Requests/Closure/SaveProjectClosureRequest.php`, `ApproveClosureRequest.php`
- Views: `resources/views/projects/closure/show.blade.php`, `resources/views/lessons/organizational.blade.php`
