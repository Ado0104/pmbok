# Research: CMI Completo (`010-cmi-completo`)

- **Exportación PDF y Excel sin dependencias pesadas**:
  - **PDF**: Generación determinista de PDF 1.4 válido (`%PDF-1.4 ... %%EOF`) mediante `CmiExportService` con contenido en español normalizado (PDF standard Type1 Helvetica), sirviendo `Content-Type: application/pdf` y descargable como `.pdf`.
  - **Excel**: Generación de libro Excel compatible mediante OpenXML SpreadsheetML (`.xls` XML UTF-8 estructurado o `.xlsx` via `ZipArchive` si está disponible) con hojas separadas (`Resumen`, `Perspectivas_BSC`, `Portafolio_Ranking`), manteniendo exactamente los mismos números que muestra `CmiService`.
- **Compatibilidad hacia atrás**: Se conservan todas las claves originales de `CmiService::projectSummary()` y `portfolioSummary()` añadiendo `kpis_bsc`, `trends`, `financials` (`bac`, `ac`, `eac`), `ranking` y `thresholds`.
