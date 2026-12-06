# Especificación de Funcionalidad: Base Técnica y Pipeline de Calidad

**Feature Branch**: `001-base-y-ci` (integrada en `iteracion-1-mvp`)

**Created**: 2026-12-06

**Status**: Approved for Planning

**Input**: Descripción en `plan.md` §4 (001 · Base técnica y pipeline de calidad): "Como equipo de desarrollo necesitamos una base del sistema y un flujo de integración continua para que cada Pull Request reciba de forma automática retroalimentación de calidad antes de integrarse. Cada PR debe ejecutar el análisis estático del código, la suite de tests con informe de cobertura y un análisis de calidad con un umbral (quality gate) que bloquee la integración si no se cumple. Al terminar, el PR debe recibir un comentario automático con el resumen de los tests, el porcentaje de cobertura y el estado del quality gate con un enlace al detalle. El sistema debe poder levantarse en local con un solo comando y mostrar una página de estado."

## User Scenarios & Testing *(mandatory)*

### User Story 1 - Entorno local reproducible y página de estado (Priority: P1)

Como integrante del equipo de desarrollo necesito levantar la aplicación y su base de datos en local con un único comando y consultar una página de estado para verificar de inmediato que la aplicación, las vistas web y la conectividad de datos están operativas.

**Why this priority**: Sin una base ejecutable y verificable en local no es posible desarrollar ni validar de forma incremental ninguna especificación posterior (`002` a `012`).

**Independent Test**: Se verifica levantando el entorno en local con un único comando y accediendo a la ruta raíz y al indicador de estado, comprobando respuesta satisfactoria, interfaz en español accesible por teclado y verificación real de conexión con la base de datos.

**Acceptance Scenarios**:

1. **Given** un equipo con el entorno de contenedores listo y la configuración de ejemplo copiada, **When** el desarrollador ejecuta el comando único de arranque local, **Then** el servidor web y la base de datos inician sin pasos manuales adicionales.
2. **Given** el sistema en ejecución con conexión activa a la base de datos, **When** un usuario o monitor consulta la página principal y el endpoint de estado, **Then** el sistema responde con estado saludable, mostrando en español la versión, el entorno y la confirmación de conectividad con la base de datos.
3. **Given** un fallo temporal en la conectividad con la base de datos, **When** se consulta el endpoint de estado, **Then** el sistema responde con estado degradado (`503`) indicando explícitamente qué dependencia falló sin exponer credenciales ni trazas internas.

---

### User Story 2 - Pipeline automático de calidad en cada Pull Request (Priority: P1)

Como equipo de desarrollo necesitamos que cada Pull Request hacia las ramas protegidas (`main` o `iteracion-*`) ejecute automáticamente el análisis de estilo y tipado estático, la suite de pruebas automatizadas con reporte de cobertura y el análisis de calidad con umbral bloqueante antes de permitir el merge.

**Why this priority**: Garantiza desde el primer Pull Request que ningún cambio rompa la calidad mínima, la cobertura ≥ 80 % en la lógica de negocio o las reglas de estilo acordadas.

**Independent Test**: Se verifica abriendo un Pull Request de prueba (o disparando la ejecución del flujo de CI) y comprobando la secuencia ordenada de trabajos: análisis estático → tests con cobertura → evaluación del quality gate → publicación de resultado bloqueante si algún paso falla.

**Acceptance Scenarios**:

1. **Given** un Pull Request nuevo o actualizado hacia `main` o `iteracion-*`, **When** se dispara el flujo de integración continua, **Then** se ejecutan en orden: comprobación de estilo, análisis estático de código, suite de pruebas con informe de cobertura y evaluación del quality gate.
2. **Given** un cambio que introduce errores de estilo, fallos de análisis estático, tests rotos o incumplimiento del quality gate, **When** finaliza la ejecución del pipeline, **Then** el check requerido falla e impide el merge del Pull Request.
3. **Given** un cambio limpio que supera estilo, análisis estático, tests y quality gate, **When** finaliza el pipeline, **Then** todos los checks requeridos quedan en estado aprobado.

---

### User Story 3 - Comentario automático de resumen en el Pull Request (Priority: P2)

Como revisor o docente quiero ver automáticamente un comentario actualizado en cada Pull Request con el resumen de pruebas, el porcentaje de cobertura y el estado del quality gate con su enlace directo, para auditar la calidad sin tener que navegar por todos los registros internos de ejecución.

**Why this priority**: Cumple la exigencia explícita de visibilidad en cada PR (`prompt.md` §7.5) y sienta la base que luego ampliará la spec `011` con las métricas de Prometheus y Grafana.

**Independent Test**: Se verifica ejecutando el flujo sobre un PR de prueba y confirmando que existe un único comentario automático (actualizable en nuevos commits del mismo PR) con la tabla de resultados, cobertura y enlace al quality gate.

**Acceptance Scenarios**:

1. **Given** la finalización de los pasos de tests, cobertura y quality gate en un Pull Request, **When** se ejecuta el paso de reporte del pipeline, **Then** el sistema publica (o actualiza si ya existe) un comentario estructurado en el PR con: total de pruebas aprobadas/fallidas, porcentaje de cobertura y estado del quality gate con enlace al detalle.
2. **Given** que el análisis de quality gate no pudo ejecutarse por ausencia de credenciales en un fork externo, **When** finaliza el paso de reporte, **Then** el comentario indica explícitamente el estado pendiente/omitido del quality gate sin falsificar un aprobado.

---

### Edge Cases

- ¿Qué ocurre si el endpoint de estado es consultado mientras la base de datos aún está iniciando? Debe devolver `503 Service Unavailable` con JSON estructurado (`status: "degraded"`) y no un error `500` no controlado.
- ¿Qué pasa cuando un PR recibe múltiples commits seguidos? El comentario automático debe actualizar el comentario previo del bot (marcador único) en lugar de duplicar comentarios en cada push.
- ¿Qué ocurre si el porcentaje de cobertura en la lógica de negocio cae por debajo del 80 %? Tanto el paso de cobertura/quality gate como el resumen en el PR deben reflejar el incumplimiento y bloquear el merge.

## Requirements *(mandatory)*

### Functional Requirements

- **FR-001**: El sistema DEBE ofrecer una vista web inicial en español (accesible según WCAG 2.2 AA: estructura semántica, contraste AA, foco visible y navegación por teclado) que identifique la aplicación y su estado general.
- **FR-002**: El sistema DEBE exponer un endpoint de verificación de salud que compruebe en tiempo real la aplicación y la conexión a la base de datos, devolviendo `200` cuando todo esté operativo o `503` cuando alguna dependencia falle.
- **FR-003**: El proyecto DEBE incluir un entorno contenedorizado reproducible con un único comando de arranque local que levante la aplicación web, la base de datos y los servicios base de calidad.
- **FR-004**: El repositorio DEBE incluir un flujo de integración continua ejecutado en cada Pull Request hacia `main` y `iteracion-*` en este orden estricto:
  1. Verificación de formato/estilo de código y análisis estático.
  2. Suite de pruebas unitarias e integración con generación de informe de cobertura (`Clover` / `Cobertura`).
  3. Análisis de calidad de código con evaluación de Quality Gate bloqueante (`wait` habilitado).
  4. Publicación o actualización automática del comentario resumen en el Pull Request.
- **FR-005**: El comentario automático en el PR DEBE incluir: resumen de pruebas ejecutadas (aprobadas, fallidas, omitidas), porcentaje total de cobertura, estado del Quality Gate y enlace directo al reporte de calidad.
- **FR-006**: El proyecto DEBE contar desde esta base con un `HealthCheckService` (en la capa de servicios) y sus pruebas unitarias y de integración escritas bajo enfoque TDD, manteniendo ≥ 80 % de cobertura en `app/Services`.

### Key Entities *(include if feature involves data)*

- **Estado del Sistema (`SystemHealth`)**: Representación transitoria del estado general (`ok` | `degraded`), marca temporal, versión de la aplicación y detalle por componente (`app`, `database`) sin datos sensibles.

## Success Criteria *(mandatory)*

### Measurable Outcomes

- **SC-001**: El entorno completo arranca en local con un solo comando (`docker compose up -d --build`) y el endpoint de estado responde en menos de `500 ms` en condiciones normales.
- **SC-002**: La suite inicial de pruebas alcanza ≥ 80 % de cobertura en la capa de lógica de negocio (`app/Services`) y pasa al 100 % sin advertencias de análisis estático ni de formato.
- **SC-003**: Todo Pull Request hacia `main` o `iteracion-*` genera o actualiza un único comentario automático con el resumen de pruebas, cobertura y estado del Quality Gate con enlace al detalle.
- **SC-004**: Un fallo deliberado en estilo, análisis estático, pruebas o Quality Gate bloquea el estado final del workflow en el Pull Request.

## Assumptions

- Las reglas de protección de ramas en GitHub (`Require status checks to pass before merging`) se activan en la configuración del repositorio apuntando al job de Quality Gate y tests del workflow.
- El análisis de SonarQube/SonarCloud requiere el secreto `SONAR_TOKEN` (y opcionalmente `SONAR_HOST_URL` si se usa una instancia propia de SonarQube en lugar de SonarCloud); localmente también se provee servicio SonarQube en `docker-compose.yml` para pruebas locales.
- Esta especificación sienta la base técnica del pipeline; la prueba de carga efímera con Prometheus y Grafana se incorpora posteriormente en la spec `011-observabilidad`.
