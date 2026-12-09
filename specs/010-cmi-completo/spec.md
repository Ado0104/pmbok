# Especificación de Funcionalidad: CMI Completo (Balanced Scorecard y Exportación)

**Feature Branch**: `010-cmi-completo` (integrada en `iteracion-4-gestion-operacion`)

**Created**: 2026-12-08

**Status**: Approved for Planning

**Input**: Descripción en `plan.md` §4 (010 · CMI completo): "Los cuadros de mando deben organizarse en las cuatro perspectivas del cuadro de mando integral: financiera (índice de desempeño de costo, desviación del presupuesto, estimación a la conclusión frente al presupuesto), cliente e interesados (entregables aceptados, satisfacción del sponsor, incidentes del cliente), procesos internos (índice de desempeño del cronograma, hitos cumplidos, cambios aprobados y rechazados, riesgos altos abiertos) y aprendizaje y crecimiento (lecciones aprendidas, capacitación, rotación del equipo). Cada indicador tiene una meta y umbrales de semáforo configurables por el Superadmin y muestra su tendencia en el tiempo. El cuadro del portafolio incluye un ranking de salud de los proyectos y el presupuesto total frente al ejecutado. Ambos cuadros se pueden exportar a PDF y a Excel."

## User Scenarios & Testing *(mandatory)*

### User Story 1 - Balanced Scorecard completo con 4 perspectivas y tendencia en el tiempo (Priority: P1)

Como gerente asignado o líder PMO necesito consultar en el CMI del proyecto las 4 perspectivas completas con metas, umbrales dinámicos, semáforo individual por KPI, cálculo integrado desde EVM, riesgos, incidentes, cambios, entregables y lecciones aprendidas, y la curva de tendencia histórica en el tiempo (`Chart.js`).

### User Story 2 - Ranking de salud del portafolio y presupuesto total vs. ejecutado (Priority: P1)

Como `Superadmin` necesito ver en el CMI del portafolio el ranking de salud (puntaje 0–100 de los proyectos), el comparativo de presupuesto total planificado (`BAC`) frente al ejecutado (`AC`) y las alertas detalladas con acceso directo al CMI de cada proyecto.

### User Story 3 - Configuración de umbrales KPI por el Superadmin y exportación PDF/Excel (Priority: P1)

Como `Superadmin` necesito configurar las metas y umbrales de semáforo de los KPIs (`CPI`, `SPI`, días en fase, riesgos altos, incidentes cliente) viendo el cambio reflejado inmediatamente en los semáforos; además ambos roles autorizados necesitan exportar los cuadros de mando de proyecto y de portafolio a **PDF** y **Excel** con los mismos valores calculados en pantalla.

## Requirements *(mandatory)*

- **FR-001**: `CmiService` DEBE calcular las 4 perspectivas completas con KPIs reales provenientes de `EvmSnapshot`, `ExecutionTask`, `ExecutionDeliverable`, `ProjectIncident`, `ChangeRequest`, `ProjectRisk`, `LessonLearned`, `ProjectPlan`, `BaselineVersion` y `ProjectClosure`.
- **FR-002**: `KpiThresholdService` DEBE permitir al `Superadmin` consultar y actualizar umbrales persistidos en MongoDB (`kpi_thresholds`), afectando dinámicamente la evaluación de semáforos en `CmiService`.
- **FR-003**: `CmiService::portfolioSummary()` DEBE incluir `ranking` de salud (`0..100`), `total_bac` y `total_ac` globales y por proyecto.
- **FR-004**: `CmiExportService` DEBE exportar el CMI de proyecto (`/proyectos/{project}/cmi/exportar/{format}`) y de portafolio (`/cmi/portafolio/exportar/{format}`) en formato `pdf` (`application/pdf`) y `excel` (`.xlsx` o `.xls` compatible con Excel) conservando las políticas de autorización de `CmiPolicy`.
