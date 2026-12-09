# Contratos HTTP: CMI Básico (`005-cmi-basico`)

| Método | Ruta | Policy | Descripción |
|---|---|---|---|
| `GET` | `/proyectos/{project}/cmi` | `CmiPolicy::viewProject` | CMI del proyecto (`200` para gerente asignado o `Superadmin`; `403` para otro gerente) |
| `GET` | `/cmi/portafolio` | `CmiPolicy::viewPortfolio` | CMI consolidado del portafolio (`200` solo `Superadmin`; `403` para `Administrador`) |
