# Research: CMI Básico (`005-cmi-basico`)

## 1. Librería de gráficas JavaScript

- **Decisión:** Instalar `chart.js` como dependencia npm y empaquetarla en Vite (`resources/js/cmi-charts.js`) leyendo configuraciones JSON embebidas en atributos `data-chart` de los elementos `<canvas>`.
- **Justificación:** Evita scripts inline frágiles, funciona 100 % sin conexión a CDNs externos, mantiene estricto el CSP y aprovecha el pipeline Vite ya existente.

## 2. Cálculo de días en fase y umbrales de salud

- **Decisión:** Determinar la fecha de entrada a la fase actual buscando la última transición con `action === 'approved'` (o `reopened`) cuyo `to_phase` coincida con `current_phase`; si no existe (fase `Inicio` inicial), usar `created_at` del proyecto.
- **Justificación:** Refleja exactamente cuánto tiempo lleva el proyecto en su fase vigente sin requerir una colección histórica adicional en el MVP.
