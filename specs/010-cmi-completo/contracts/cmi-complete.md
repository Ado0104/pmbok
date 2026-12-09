# Contratos HTTP: CMI Completo (`010-cmi-completo`)

| Método | URI | Nombre | Autorización | Acción |
|---|---|---|---|---|
| `GET` | `/proyectos/{project}/cmi/exportar/{format}` | `projects.cmi.export` | `view-project-cmi` | Exporta el CMI del proyecto a `pdf` o `excel`. |
| `GET` | `/cmi/portafolio/exportar/{format}` | `cmi.portfolio.export` | `view-portfolio-cmi` | Exporta el CMI consolidado del portafolio a `pdf` o `excel`. |
| `GET` | `/admin/cmi/umbrales` | `admin.cmi.thresholds.edit` | `Superadmin` | Formulario de metas y umbrales de KPIs. |
| `PUT` | `/admin/cmi/umbrales` | `admin.cmi.thresholds.update` | `Superadmin` | Actualiza y audita umbrales de semáforos CMI. |
