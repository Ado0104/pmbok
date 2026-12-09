# Research: Seguimiento, Control y Cambios (`008-seguimiento-control`)

- **Fórmulas EVM**: Se adoptan fórmulas estándar PMBOK (`CV = EV - AC`, `SV = EV - PV`, `CPI = EV / AC`, `SPI = EV / PV`, `EAC = BAC / CPI`, `ETC = max(0, EAC - AC)`, `VAC = BAC - EAC`). Los semáforos siguen umbrales por defecto `Verde >= 0.95`, `Amarillo >= 0.85`, `Rojo < 0.85`.
- **Versionado de líneas base**: Cada `ChangeRequest` aprobada genera `BaselineVersion` con `version = $current + 1` y `change_request_id` enlazado; si `impact_cost != 0`, añade partida de ajuste al presupuesto `ProjectPlan` actualizando `total_bac` para mediciones EVM futuras sin perder el historial previo.
