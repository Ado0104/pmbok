# Research: Fase de Inicio (`004-fase-inicio`)

## 1. Colecciones separadas vs. embebidas para Acta e Interesados

- **Decisión:** Almacenar `project_charters` (índice único por `project_id`) y `stakeholders` (índice por `project_id`) en colecciones independientes en MongoDB y sincronizar únicamente el estado booleano y nota de evidencia de `INI-ACTA`, `INI-SPONSOR` e `INI-INTERESADOS` dentro de `Project.phases.inicio`.
- **Justificación:** Un proyecto puede tener decenas de interesados que se editan o filtran individualmente; separarlos evita reescribir todo el documento `projects` en cada alta/edición de interesado, mantiene limpio `audit_logs` por entidad (`project_charter`, `stakeholder`) y conserva desacoplado el motor genérico de fases.

## 2. Sincronización del motor de fases (`PhaseEngineService`)

- **Decisión:** Agregar un método dedicado `syncDeliverable(Project, code, completed, note, actor, request)` en `PhaseEngineService` para que `InitiationCharterService` y `StakeholderService` actualicen automáticamente los entregables de `Inicio` sin duplicar lógica.
- **Justificación:** Mantiene una única fuente de verdad para la completitud de entregables obligatorios antes de solicitar el paso a Planificación.
