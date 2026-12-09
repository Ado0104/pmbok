# Auditoría de Usabilidad (Nielsen) y Accesibilidad (WCAG 2.2 Nivel AA)

## 1. Verificación Automatizada

Ejecutada mediante [`tests/Feature/AccessibilityAndUxAuditTest.php`](../tests/Feature/AccessibilityAndUxAuditTest.php) sobre rutas públicas, rutas de gerente (`Administrador`) y rutas administrativas (`Superadmin`):

- `<html lang="es">` presente en el 100 % de las vistas.
- Meta `viewport` responsive presente en la plantilla base [`layouts/app.blade.php`](../resources/views/layouts/app.blade.php).
- Enlace de salto al contenido principal (`href="#contenido-principal"`) y landmark `<main id="contenido-principal" tabindex="-1">`.
- Encabezado `<h1>` único/jerárquico presente en cada ruta auditada.
- **100 % de controles `<input>`, `<select>` y `<textarea>`** asociados mediante `<label for="...">` o `aria-label`.

## 2. Hallazgos Detectados y Corregidos en Spec 012

1. **Formularios dinámicos de Planificación (`projects/planning/show.blade.php` + `resources/js/planning-forms.js`)**:
   - *Hallazgo*: Los bloques repetibles de alcance, cronograma, presupuesto, RACI, comunicaciones y calidad renderizaban `<label>` sin atributo `for` enlazado a un `id`.
   - *Corrección*: Se añadieron `id` y `for` indexados (`scope_code_0`, `act_name_0`, etc.) en SSR y actualización automática de índices al clonar filas con JavaScript.
2. **Casilla «Recordar sesión» en Login (`resources/views/auth/login.blade.php`)**:
   - *Hallazgo*: Envolvía el `<input name="remember">` en `<label>` sin `for="remember"` explícito.
   - *Corrección*: Se añadió `id="remember"` y `for="remember"` para compatibilidad completa con lectores de pantalla y control por voz.

## 3. Cumplimiento de las 10 Heurísticas de Nielsen

1. **Visibilidad del estado del sistema**: Stepper de 5 fases en `projects/show.blade.php` indicando fase actual, entregables completos/pendientes y motivo exacto de bloqueo.
2. **Coincidencia con el mundo real**: Terminología íntegra en español alineada al marco PMBOK 7.ª edición (sin jerga técnica en interfaz).
3. **Control y libertad del usuario**: Botones de retorno contextual y ciclo de entregables que retorna a trabajo con motivo explícito.
4. **Consistencia y estándares**: Sistema visual unificado Tailwind CSS v4, insignias semáforo con etiqueta textual (no solo color) y tablas equivalentes a las gráficas Chart.js y Gantt.
5. **Prevención de errores**: Bloqueo previo antes de solicitar transición, aprobar líneas base o cerrar proyectos; confirmación explícita en acciones destructivas (`confirm(...)`).
6. **Reconocimiento antes que recuerdo**: Listado explícito de entregables pendientes para avanzar y umbrales visibles en CMI.
7. **Flexibilidad y eficiencia**: Navegación directa por rol, filtros de portafolio/auditoría/incidentes y exportación 1-clic a PDF y Excel (`.xlsx`).
8. **Diseño estético y minimalista**: Tarjetas limpias enfocadas en métricas clave y alertas accionables.
9. **Ayuda ante errores**: Bloques `role="alert"` con mensajes específicos en español en cada Form Request y Service.
10. **Ayuda y documentación**: Guía de uso por rol en [`docs/GUIA-DE-USO.md`](GUIA-DE-USO.md) y estados vacíos explicativos.
