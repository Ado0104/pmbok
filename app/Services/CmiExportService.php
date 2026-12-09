<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Project;
use RuntimeException;
use ZipArchive;

class CmiExportService
{
    /**
     * Genera un archivo PDF 1.4 válido con los indicadores del CMI del proyecto.
     *
     * @param  array<string, mixed>  $summary
     */
    public function exportProjectPdf(array $summary): string
    {
        /** @var Project $project */
        $project = $summary['project'];
        $financials = $summary['financials'];

        $lines = [
            "CUADRO DE MANDO INTEGRAL - {$project->code} ({$project->name})",
            "Fase actual: {$summary['phase_label']} | Dias en fase: {$summary['days_in_phase']}",
            "Salud general: {$summary['signal']->label()} | Puntaje: {$summary['health_score']}/100",
            sprintf(
                'Financiero -> BAC: $%s | AC: $%s | EAC: $%s | CPI: %s | SPI: %s',
                number_format((float) $financials['bac'], 2),
                number_format((float) $financials['ac'], 2),
                number_format((float) $financials['eac'], 2),
                $financials['cpi'] !== null ? number_format((float) $financials['cpi'], 2) : 'N/D',
                $financials['spi'] !== null ? number_format((float) $financials['spi'], 2) : 'N/D',
            ),
            '-----------------------------------------------------------------------',
        ];

        foreach ($summary['bsc'] as $perspective => $kpis) {
            $lines[] = 'Perspectiva: '.mb_strtoupper((string) $perspective);
            foreach ($kpis as $kpi) {
                $lines[] = sprintf('  - %s: %s (Meta: %s) [%s]', $kpi['name'], $kpi['value'], $kpi['target'], $kpi['signal']->label());
            }
        }

        return $this->renderPdfDocument($lines);
    }

    /**
     * Genera un libro Excel (.xlsx) válido con los KPIs del proyecto.
     *
     * @param  array<string, mixed>  $summary
     */
    public function exportProjectExcel(array $summary): string
    {
        /** @var Project $project */
        $project = $summary['project'];
        $financials = $summary['financials'];

        $resumenRows = [
            ['Campo', 'Valor'],
            ['Codigo', $project->code],
            ['Nombre', $project->name],
            ['Fase actual', $summary['phase_label']],
            ['Dias en fase', (string) $summary['days_in_phase']],
            ['Semaforo', $summary['signal']->label()],
            ['Puntaje salud', (string) $summary['health_score']],
            ['BAC ($)', number_format((float) $financials['bac'], 2, '.', '')],
            ['AC ($)', number_format((float) $financials['ac'], 2, '.', '')],
            ['EAC ($)', number_format((float) $financials['eac'], 2, '.', '')],
            ['CPI', $financials['cpi'] !== null ? number_format((float) $financials['cpi'], 2, '.', '') : 'N/D'],
            ['SPI', $financials['spi'] !== null ? number_format((float) $financials['spi'], 2, '.', '') : 'N/D'],
        ];

        $bscRows = [['Perspectiva', 'Indicador', 'Valor', 'Meta', 'Semaforo']];
        foreach ($summary['bsc'] as $perspective => $kpis) {
            foreach ($kpis as $kpi) {
                $bscRows[] = [
                    (string) $perspective,
                    (string) $kpi['name'],
                    (string) $kpi['value'],
                    (string) $kpi['target'],
                    $kpi['signal']->label(),
                ];
            }
        }

        return $this->buildXlsxBinary([
            'Resumen' => $resumenRows,
            'Perspectivas_BSC' => $bscRows,
        ]);
    }

    /**
     * Genera un PDF 1.4 válido con el CMI consolidado del portafolio.
     *
     * @param  array<string, mixed>  $portfolio
     */
    public function exportPortfolioPdf(array $portfolio): string
    {
        $totals = $portfolio['totals'];
        $lines = [
            'CMI CONSOLIDADO DEL PORTAFOLIO PMBOK 7',
            "Proyectos totales: {$totals['total_projects']} | Activos: {$totals['active']} | Pausa: {$totals['paused']} | Cerrados: {$totals['closed']}",
            sprintf(
                'Presupuesto BAC total: $%s | Costo Real AC total: $%s | Ejecucion: %s%%',
                number_format((float) $totals['total_bac'], 2),
                number_format((float) $totals['total_ac'], 2),
                number_format((float) $totals['budget_execution_percent'], 1),
            ),
            '-----------------------------------------------------------------------',
            'Ranking de salud del portafolio:',
        ];

        foreach ($portfolio['ranking'] as $index => $item) {
            /** @var Project $project */
            $project = $item['project'];
            $lines[] = sprintf(
                '#%d %s (%s) | Salud: %d/100 [%s] | BAC $%s | AC $%s',
                $index + 1,
                $project->code,
                $item['phase_label'],
                $item['health_score'],
                $item['signal']->label(),
                number_format((float) $item['financials']['bac'], 2),
                number_format((float) $item['financials']['ac'], 2),
            );
        }

        return $this->renderPdfDocument($lines);
    }

    /**
     * Genera un archivo Excel (.xlsx) válido con totales y ranking del portafolio.
     *
     * @param  array<string, mixed>  $portfolio
     */
    public function exportPortfolioExcel(array $portfolio): string
    {
        $totals = $portfolio['totals'];
        $summaryRows = [
            ['Metrica', 'Valor'],
            ['Total proyectos', (string) $totals['total_projects']],
            ['Proyectos activos', (string) $totals['active']],
            ['Proyectos en pausa', (string) $totals['paused']],
            ['Proyectos cerrados', (string) $totals['closed']],
            ['Presupuesto total BAC ($)', number_format((float) $totals['total_bac'], 2, '.', '')],
            ['Costo ejecutado AC ($)', number_format((float) $totals['total_ac'], 2, '.', '')],
            ['% Ejecucion presupuestaria', number_format((float) $totals['budget_execution_percent'], 1, '.', '')],
            ['Proyectos con alertas', (string) $totals['alerts_count']],
        ];

        $rankingRows = [['Posicion', 'Codigo', 'Proyecto', 'Fase', 'Semaforo', 'Puntaje', 'BAC ($)', 'AC ($)']];
        foreach ($portfolio['ranking'] as $index => $item) {
            /** @var Project $project */
            $project = $item['project'];
            $rankingRows[] = [
                (string) ($index + 1),
                $project->code,
                $project->name,
                $item['phase_label'],
                $item['signal']->label(),
                (string) $item['health_score'],
                number_format((float) $item['financials']['bac'], 2, '.', ''),
                number_format((float) $item['financials']['ac'], 2, '.', ''),
            ];
        }

        return $this->buildXlsxBinary([
            'Resumen_Portafolio' => $summaryRows,
            'Ranking_Proyectos' => $rankingRows,
        ]);
    }

    /**
     * @param  list<string>  $lines
     */
    private function renderPdfDocument(array $lines): string
    {
        $stream = "BT\n/F1 10 Tf\n40 780 Td\n14 TL\n";
        foreach ($lines as $index => $raw) {
            $clean = $this->asciiSafe($raw);
            $escaped = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $clean);
            if ($index === 0) {
                $stream .= "({$escaped}) Tj\n";
            } else {
                $stream .= "T* ({$escaped}) Tj\n";
            }
        }
        $stream .= "ET\n";

        $objects = [
            1 => '<< /Type /Catalog /Pages 2 0 R >>',
            2 => '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            3 => '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>',
            4 => '<< /Length '.strlen($stream)." >>\nstream\n{$stream}endstream",
            5 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
        ];

        $pdf = "%PDF-1.4\n";
        $offsets = [0];
        foreach ($objects as $num => $body) {
            $offsets[$num] = strlen($pdf);
            $pdf .= "{$num} 0 obj\n{$body}\nendobj\n";
        }

        $xrefOffset = strlen($pdf);
        $pdf .= "xref\n0 ".(count($objects) + 1)."\n";
        $pdf .= "0000000000 65535 f \n";
        foreach ($objects as $num => $_body) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$num]);
        }

        $pdf .= "trailer\n<< /Size ".(count($objects) + 1)." /Root 1 0 R >>\n";
        $pdf .= "startxref\n{$xrefOffset}\n%%EOF";

        return $pdf;
    }

    /**
     * Construye un archivo OOXML (.xlsx) con hojas múltiples mediante ZipArchive.
     *
     * @param  array<string, list<list<string>>>  $sheets
     */
    private function buildXlsxBinary(array $sheets): string
    {
        $tempPath = tempnam(sys_get_temp_dir(), 'cmi_xlsx_');
        if ($tempPath === false) {
            throw new RuntimeException('No se pudo crear archivo temporal para exportación Excel.');
        }

        $zip = new ZipArchive;
        if ($zip->open($tempPath, ZipArchive::OVERWRITE) !== true) {
            @unlink($tempPath);
            throw new RuntimeException('No se pudo inicializar el paquete XLSX.');
        }

        $zip->addFromString('[Content_Types].xml', $this->contentTypesXml(count($sheets)));
        $zip->addFromString('_rels/.rels', $this->rootRelsXml());
        $zip->addFromString('xl/workbook.xml', $this->workbookXml(array_keys($sheets)));
        $zip->addFromString('xl/_rels/workbook.xml.rels', $this->workbookRelsXml(count($sheets)));

        $sheetNum = 1;
        foreach ($sheets as $rows) {
            $zip->addFromString("xl/worksheets/sheet{$sheetNum}.xml", $this->worksheetXml($rows));
            $sheetNum++;
        }

        $zip->close();
        $binary = (string) file_get_contents($tempPath);
        @unlink($tempPath);

        return $binary;
    }

    private function contentTypesXml(int $sheetCount): string
    {
        $overrides = '';
        for ($i = 1; $i <= $sheetCount; $i++) {
            $overrides .= '<Override PartName="/xl/worksheets/sheet'.$i.'.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            .$overrides
            .'</Types>';
    }

    private function rootRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            .'</Relationships>';
    }

    /**
     * @param  list<string>  $names
     */
    private function workbookXml(array $names): string
    {
        $sheetsXml = '';
        foreach ($names as $index => $name) {
            $id = $index + 1;
            $safeName = htmlspecialchars($name, ENT_XML1);
            $sheetsXml .= '<sheet name="'.$safeName.'" sheetId="'.$id.'" r:id="rId'.$id.'"/>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .'<sheets>'.$sheetsXml.'</sheets>'
            .'</workbook>';
    }

    private function workbookRelsXml(int $sheetCount): string
    {
        $rels = '';
        for ($i = 1; $i <= $sheetCount; $i++) {
            $rels .= '<Relationship Id="rId'.$i.'" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet'.$i.'.xml"/>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .$rels
            .'</Relationships>';
    }

    /**
     * @param  list<list<string>>  $rows
     */
    private function worksheetXml(array $rows): string
    {
        $rowsXml = '';
        foreach ($rows as $rowIdx => $cols) {
            $r = $rowIdx + 1;
            $cellsXml = '';
            foreach ($cols as $colIdx => $value) {
                $colLetter = chr(65 + min(25, $colIdx));
                $safe = htmlspecialchars($value, ENT_XML1);
                $cellsXml .= '<c r="'.$colLetter.$r.'" t="inlineStr"><is><t>'.$safe.'</t></is></c>';
            }
            $rowsXml .= '<row r="'.$r.'">'.$cellsXml.'</row>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<sheetData>'.$rowsXml.'</sheetData>'
            .'</worksheet>';
    }

    private function asciiSafe(string $text): string
    {
        $converted = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text);

        return $converted !== false ? $converted : $text;
    }
}
