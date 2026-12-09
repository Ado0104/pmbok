# Contratos HTTP: Fase de Cierre (`009-fase-cierre`)

| Método | URI | Nombre | Autorización | Acción |
|---|---|---|---|---|
| `GET` | `/proyectos/{project}/cierre` | `projects.closure.show` | `view` | Muestra checklist de cierre, comparativa líneas base e informe final. |
| `PUT` | `/proyectos/{project}/cierre` | `projects.closure.save` | `update` | Guarda borrador de informe final y consolidación de lecciones. |
| `POST` | `/proyectos/{project}/cierre/aprobar` | `projects.closure.approve` | `approvePhase` | Aprueba el cierre formal si no hay bloqueos y archiva el proyecto en solo lectura. |
| `GET` | `/lecciones-aprendidas` | `lessons.organizational` | `auth, active` | Repositorio compartido de lecciones aprendidas de proyectos del portafolio. |
