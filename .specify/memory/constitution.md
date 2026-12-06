<!--
Sync Impact Report:
- Version change: template -> 1.0.0
- Modified principles: N/A (initial ratification)
- Added sections: Core Principles (I-VIII), Stack y Restricciones Tecnicas, Flujo de Desarrollo y Calidad, Governance
- Removed sections: None
- Follow-up TODOs: None
-->

# Gestor de Proyectos de Software PMBOK Constitution

## Core Principles

### I. Marco PMBOK 7.ª Edición y Gobierno de Fases

El ciclo de vida de cada proyecto recorre las fases **Inicio → Planificación → Ejecución → Seguimiento y control → Cierre**. Todo entregable DEBE asociarse explícitamente a uno o más de los 8 dominios de desempeño de la 7.ª edición del PMBOK (Interesados, Equipo, Enfoque de desarrollo y ciclo de vida, Planificación, Trabajo del proyecto, Entrega, Medición e Incertidumbre). No se permite avanzar de fase sin completar los entregables obligatorios y registrar una aprobación formal (fecha, responsable y comentario). Las herramientas de medición y control de cambios operan durante la ejecución sin habilitar el paso a Cierre mientras existan entregables sin aceptar o cambios pendientes.

### II. Aislamiento por Proyecto y Mínimo Privilegio

El sistema opera con dos roles estrictos: **Superadmin** (líder de la PMO, con acceso de administración global y lectura de todo el portafolio) y **Administrador** (gerente de proyecto, con acceso completo e independiente únicamente a sus proyectos asignados). Toda consulta y mutación DEBE autorizarse por proyecto mediante Policies/Gates de Laravel y cubrirse con pruebas de acceso denegado entre gerentes. Las aprobaciones externas (sponsor en Inicio, cliente en Ejecución/Cierre) se registran internamente por el rol autorizado dejando constancia del aprobador, fecha y evidencia.

### III. Trazabilidad y Control de Líneas Base (NON-NEGOTIABLE)

Toda acción relevante del sistema (inicios de sesión, gestión de usuarios/roles, cambios en actas, aprobaciones de fase, cambios de línea base y archivado) DEBE quedar registrada en una bitácora de auditoría inmutable con quién, qué, cuándo, valor anterior y valor nuevo. Una vez congeladas en Planificación, las líneas base de alcance, cronograma y costo solo pueden modificarse mediante solicitudes de cambio aprobadas, generando una nueva versión histórica.

### IV. Test-First y Rigor Numérico (NON-NEGOTIABLE)

El desarrollo sigue disciplina TDD: los tests unitarios y de integración se escriben antes de la implementación. La cobertura mínima exigida es del **80 %** en la lógica de negocio (`Services`) y en la autorización (`Policies`). Los cálculos de Valor Ganado (PV, EV, AC, CV, SV, CPI, SPI, EAC, ETC, VAC) y los KPIs de los Cuadros de Mando Integrales (CMI) DEBEN validarse con casos numéricos conocidos.

### V. Calidad Continua y Observabilidad en CI/CD

Cada Pull Request DEBE ejecutar el pipeline completo en orden: análisis estático (Pint, Larastan/PHPStan), suite de tests con informe de cobertura, análisis SonarQube con Quality Gate bloqueante y, una vez habilitada la spec de observabilidad, despliegue en entorno efímero con prueba de carga corta y recolección de métricas Prometheus/Grafana. Todo PR DEBE recibir el comentario automático obligatorio con el resumen de resultados y enlace al Quality Gate.

### VI. Usabilidad y Accesibilidad (WCAG 2.2 AA)

La interfaz completa DEBE estar en español, cumplir las 10 heurísticas de usabilidad de Nielsen y alcanzar conformidad **WCAG 2.2 nivel AA** (contraste suficiente, navegación por teclado, etiquetas explícitas en formularios, foco visible, validaciones en línea, confirmación en acciones destructivas y estados vacíos informativos). El diseño DEBE ser responsive para escritorio y tableta como mínimo, con navegación guiada por fases que muestre qué falta para avanzar.

### VII. Arquitectura MVC Simple en Laravel y MongoDB

La aplicación sigue arquitectura MVC estricta en Laravel: Controllers delgados, Form Requests para validación, Policies para autorización y Services para lógica de negocio. La persistencia utiliza MongoDB mediante `mongodb/laravel-mongodb`, documentando explícitamente en `data-model.md` qué estructuras se embeben y cuáles se referencian con sus índices. No se añadirán capas ni dependencias sin justificación documentada en el `plan.md` de cada spec.

### VIII. Especificaciones Pequeñas y Entrega Incremental

Cada funcionalidad se desarrolla siguiendo el ciclo Spec-Driven Development (`specify → clarify → plan → tasks → analyze → implement`) en especificaciones pequeñas e independientes que entregan valor verificable con datos semilla.

## Stack y Restricciones Técnicas

- **Backend:** PHP 8.4+, Laravel (última versión estable), `mongodb/laravel-mongodb`.
- **Frontend:** Vistas Blade, Tailwind CSS y librería de gráficos JavaScript para los CMI.
- **Calidad:** Laravel Pint, Larastan/PHPStan, PHPUnit o Pest con cobertura (`pcov`/`xdebug`), SonarQube/SonarCloud.
- **Entorno y Observabilidad:** Docker Compose (app, MongoDB, SonarQube, Prometheus, Grafana) y GitHub Actions.
- **Idioma del producto:** Español en toda la interfaz, mensajes de validación, reportes exportados (PDF/Excel) y guías de usuario.

## Flujo de Desarrollo y Calidad

- Toda spec se trabaja en rama dedicada o integrada hacia su rama de iteración (`iteracion-1-mvp` a `iteracion-4-gestion-operacion`) y hacia `main` mediante Pull Request.
- Definición de terminado (DoD) por spec: criterios de aceptación cubiertos por tests, cobertura ≥ 80 % en lógica nueva y Policies, análisis estático sin errores, Quality Gate de SonarQube en verde, comentario automático publicado en el PR, sin regresiones WCAG 2.2 AA y documentación (`CLAUDE.md` / `README.md`) actualizada si corresponde.

## Governance

Esta Constitución prevalece sobre cualquier otra práctica o preferencia ad hoc del proyecto. Toda revisión de código y plan técnico (`plan.md`) DEBE verificar el cumplimiento de los Principios I a VIII antes de iniciar la implementación.

- **Enmiendas:** Cualquier modificación a principios no negociables requiere documentar la motivación, actualizar la versión siguiendo versionado semántico (`MAJOR` para cambios incompatibles o eliminación de principios, `MINOR` para nuevos principios o ampliaciones materiales, `PATCH` para aclaraciones) y propagar los ajustes a las plantillas o planes dependientes.
- **Guía operativa:** Consultar `CLAUDE.md`, `prompt.md` y `plan.md` para detalles de referencia PMBOK 7 y roadmap de especificaciones.

**Version**: 1.0.0 | **Ratified**: 2026-12-06 | **Last Amended**: 2026-12-06
