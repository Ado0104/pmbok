# Contratos HTTP: Portafolio y Motor de Fases (`003-portafolio-fases`)

## 1. Portafolio administrativo (solo `Superadmin`)

| Método | Ruta | Policy | Descripción |
|---|---|---|---|
| `GET` | `/admin/proyectos/crear` | `ProjectPolicy::create` | Formulario de alta de proyecto |
| `POST` | `/admin/proyectos` | `ProjectPolicy::create` | Crea proyecto, inicializa fases y audita |
| `GET` | `/admin/proyectos/{project}/editar` | `ProjectPolicy::managePortfolio` | Formulario de edición y asignación |
| `PUT` | `/admin/proyectos/{project}` | `ProjectPolicy::managePortfolio` | Actualiza datos/gerente/estado y audita |

## 2. Plantillas de entregables por fase (solo `Superadmin`)

| Método | Ruta | Policy | Descripción |
|---|---|---|---|
| `GET` | `/admin/fases` | `PhaseTemplatePolicy::viewAny` | Lista las 5 fases y entregables configurados |
| `GET` | `/admin/fases/{phase}/editar` | `PhaseTemplatePolicy::update` | Edición de entregables obligatorios y dominios PMBOK 7 |
| `PUT` | `/admin/fases/{phase}` | `PhaseTemplatePolicy::update` | Guarda plantilla de fase y audita |

## 3. Portafolio y motor de fases en proyecto

| Método | Ruta | Policy | Descripción |
|---|---|---|---|
| `GET` | `/proyectos` | `ProjectPolicy::viewAny` | Listado con filtros (`search`, `phase`, `status`, `manager_id`) |
| `GET` | `/proyectos/{project}` | `ProjectPolicy::view` | Vista guiada con stepper de 5 fases, entregables y aprobaciones |
| `PATCH` | `/proyectos/{project}/entregables/{code}` | `ProjectPolicy::update` | Marca/desmarca entregable de fase actual (solo gerente asignado) |
| `POST` | `/proyectos/{project}/fase/solicitar` | `ProjectPolicy::update` | Solicita paso a fase siguiente (bloquea si faltan obligatorios) |
| `POST` | `/proyectos/{project}/fase/aprobar` | `ProjectPolicy::approvePhase` | Aprueba solicitud pendiente (solo `Superadmin`) |
| `POST` | `/proyectos/{project}/fase/rechazar` | `ProjectPolicy::approvePhase` | Rechaza solicitud pendiente con comentario (solo `Superadmin`) |
| `POST` | `/proyectos/{project}/fase/reabrir` | `ProjectPolicy::approvePhase` | Reabre fase inmediata anterior con motivo obligatorio (solo `Superadmin`) |
