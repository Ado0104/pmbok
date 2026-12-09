# Research: Auditoría UX y Accesibilidad (`012-ux-accesibilidad-entrega`)

- Se auditó el conjunto completo de vistas Blade y flujos HTML bajo las 10 heurísticas de Nielsen y WCAG 2.2 nivel AA.
- Hallazgo corregido: los formularios repetibles en `projects/planning/show.blade.php` usaban `<label>` sin `for`/`aria-label` en campos generados dinámicamente; se incorporan atributos `aria-label` e índices accesibles tanto en SSR como en `resources/js/planning-forms.js`.
