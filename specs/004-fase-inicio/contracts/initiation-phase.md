# Contratos HTTP: Fase de Inicio (`004-fase-inicio`)

## 1. Acta de Constitución y Aprobación del Sponsor

| Método | Ruta | Policy | Descripción |
|---|---|---|---|
| `GET` | `/proyectos/{project}/inicio/acta` | `ProjectPolicy::view` | Muestra formulario (gerente en Inicio) o solo lectura (PMO/otra fase) |
| `PUT` | `/proyectos/{project}/inicio/acta` | `ProjectPolicy::update` | Guarda/actualiza acta, audita y marca `INI-ACTA` completo |
| `POST` | `/proyectos/{project}/inicio/acta/aprobar` | `ProjectPolicy::update` | Registra aprobación del sponsor y marca `INI-SPONSOR` completo |

## 2. Registro de Interesados y Matriz Poder/Interés

| Método | Ruta | Policy | Descripción |
|---|---|---|---|
| `GET` | `/proyectos/{project}/inicio/interesados` | `ProjectPolicy::view` | Lista interesados, matriz 2×2 Poder/Interés y alta (gerente) |
| `POST` | `/proyectos/{project}/inicio/interesados` | `ProjectPolicy::update` | Registra interesado, audita y sincroniza `INI-INTERESADOS` |
| `PUT` | `/proyectos/{project}/inicio/interesados/{stakeholder}` | `ProjectPolicy::update` | Actualiza interesado y audita |
| `DELETE` | `/proyectos/{project}/inicio/interesados/{stakeholder}` | `ProjectPolicy::update` | Elimina interesado, audita y sincroniza `INI-INTERESADOS` |
