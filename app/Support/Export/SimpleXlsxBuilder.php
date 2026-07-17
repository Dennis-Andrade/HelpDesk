<?php
declare(strict_types=1);

namespace App\Support\Export;

use RuntimeException;
use ZipArchive;

final class SimpleXlsxBuilder
{
    public static function tickets(array $rows, array $meta): string
    {
        $cfg = self::config();
        $sheet = [];
        $sheet[] = [$cfg['header_label']];
        $sheet[] = ['Generado', date($cfg['date_format'])];
        if ($meta !== []) {
            $sheet[] = ['Filtros aplicados'];
            foreach ($meta as $label => $value) {
                $sheet[] = [$label, $value];
            }
        }
        $sheet[] = [''];
        $sheet[] = [
            'Código',
            'Asunto',
            'Categoría',
            'Prioridad',
            'Estado',
            'Cooperativa',
            'Fecha apertura',
            'Fecha cierre',
            'Reportado por',
            'Responsable',
            'Descripción',
            'Observaciones',
        ];

        foreach ($rows as $row) {
            $sheet[] = [
                self::stringify($row['codigo'] ?? ''),
                self::stringify($row['asunto'] ?? ''),
                self::stringify($row['categoria'] ?? ''),
                self::stringify($row['prioridad'] ?? ''),
                self::stringify($row['estado'] ?? ''),
                self::stringify($row['cooperativa'] ?? ''),
                self::formatDateTime($row['fecha_apertura'] ?? ''),
                self::formatDateTime($row['fecha_cierre'] ?? ''),
                self::stringify($row['reportado_por'] ?? ''),
                self::stringify($row['responsable'] ?? ''),
                self::stringify($row['descripcion'] ?? ''),
                self::stringify($row['observaciones'] ?? ''),
            ];
        }

        return self::buildWorkbook($sheet, $cfg['sheet_name']);
    }

    private static function buildWorkbook(array $rows, string $sheetName): string
    {
        $sheetXml = self::buildSheetXml($rows, $sheetName);
        $workbookXml = self::buildWorkbookXml($sheetName);
        $relsXml = self::buildWorkbookRels();
        $contentTypes = self::buildContentTypes();
        $rootRels = self::buildRootRels();

        $files = [
            '[Content_Types].xml'          => $contentTypes,
            '_rels/.rels'                  => $rootRels,
            'xl/_rels/workbook.xml.rels'   => $relsXml,
            'xl/workbook.xml'              => $workbookXml,
            'xl/worksheets/sheet1.xml'     => $sheetXml,
        ];

        if (class_exists('\\ZipArchive')) {
            return self::buildWithZipArchive($files);
        }

        return self::buildZipFallback($files);
    }

    private static function buildSheetXml(array $rows, string $sheetName): string
    {
        $sheetName = self::sanitizeSheetName($sheetName);
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
        $xml .= '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" ';
        $xml .= 'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">';
        $xml .= '<sheetViews><sheetView workbookViewId="0"/></sheetViews>';
        $xml .= '<sheetFormatPr defaultRowHeight="15"/>';
        $xml .= '<sheetData>';

        foreach ($rows as $rowIndex => $cells) {
            $rowNumber = $rowIndex + 1;
            $xml .= '<row r="' . $rowNumber . '">';
            foreach ($cells as $colIndex => $value) {
                $colName = self::columnName($colIndex) . $rowNumber;
                $escaped = self::xmlEscape($value);
                $xml .= '<c r="' . $colName . '" t="inlineStr"><is><t xml:space="preserve">' . $escaped . '</t></is></c>';
            }
            $xml .= '</row>';
        }

        $xml .= '</sheetData>';
        $xml .= '<pageMargins left="0.7" right="0.7" top="0.75" bottom="0.75" header="0.3" footer="0.3"/>';
        $xml .= '</worksheet>';

        return $xml;
    }

    private static function buildWorkbookXml(string $sheetName): string
    {
        $sheetName = self::sanitizeSheetName($sheetName);
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n"
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" '
            . 'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<fileVersion appName="Calc"/><bookViews><workbookView/></bookViews>'
            . '<sheets><sheet name="' . $sheetName . '" sheetId="1" r:id="rId1"/></sheets>'
            . '</workbook>';
    }

    private static function buildWorkbookRels(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n"
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            . '</Relationships>';
    }

    private static function buildContentTypes(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n"
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            . '</Types>';
    }

    private static function buildRootRels(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n"
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>';
    }

    private static function buildWithZipArchive(array $files): string
    {
        $zip = new ZipArchive();
        $tmp = tempnam(sys_get_temp_dir(), 'xlsx');
        if ($tmp === false) {
            throw new RuntimeException('No se pudo preparar el archivo XLSX temporal.');
        }

        $opened = $zip->open($tmp, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        if ($opened !== true) {
            @unlink($tmp);
            throw new RuntimeException('No se pudo crear el archivo XLSX.');
        }

        foreach ($files as $path => $content) {
            $zip->addFromString($path, $content);
        }
        $zip->close();

        $data = file_get_contents($tmp);
        @unlink($tmp);

        if ($data === false) {
            throw new RuntimeException('No se pudo finalizar la exportación XLSX.');
        }

        return $data;
    }

    private static function buildZipFallback(array $files): string
    {
        $zipData = '';
        $centralDirectory = '';
        $offset = 0;
        $fileCount = 0;
        $timestamp = time();
        [$dosTime, $dosDate] = self::dosTimeDate($timestamp);

        foreach ($files as $name => $content) {
            $fileCount++;
            $name = str_replace('\\', '/', $name);
            $data = (string)$content;
            $crc = crc32($data);
            $len = strlen($data);
            $nameLen = strlen($name);

            $localHeader = pack(
                'VvvvvvVVVvv',
                0x04034b50,
                20,
                0,
                0,
                $dosTime,
                $dosDate,
                $crc,
                $len,
                $len,
                $nameLen,
                0
            );

            $zipData .= $localHeader . $name . $data;

            $centralDirectory .= pack(
                'VvvvvvvVVVvvvvvVV',
                0x02014b50,
                20,
                20,
                0,
                0,
                $dosTime,
                $dosDate,
                $crc,
                $len,
                $len,
                $nameLen,
                0,
                0,
                0,
                0,
                0,
                $offset
            ) . $name;

            $offset = strlen($zipData);
        }

        $centralSize = strlen($centralDirectory);
        $endRecord = pack(
            'VvvvvVVv',
            0x06054b50,
            0,
            0,
            $fileCount,
            $fileCount,
            $centralSize,
            $offset,
            0
        );

        return $zipData . $centralDirectory . $endRecord;
    }

    private static function dosTimeDate(int $timestamp): array
    {
        $dt = getdate($timestamp);
        $dosTime = (($dt['hours'] ?? 0) << 11)
            | (($dt['minutes'] ?? 0) << 5)
            | (int)(($dt['seconds'] ?? 0) / 2);
        $dosDate = ((($dt['year'] ?? 1980) - 1980) << 9)
            | (($dt['mon'] ?? 1) << 5)
            | ($dt['mday'] ?? 1);

        return [$dosTime, $dosDate];
    }

    private static function columnName(int $index): string
    {
        $n = $index;
        $name = '';
        do {
            $remainder = $n % 26;
            $name = chr(65 + $remainder) . $name;
            $n = intdiv($n, 26) - 1;
        } while ($n >= 0);
        return $name;
    }

    private static function sanitizeSheetName(string $name): string
    {
        $clean = preg_replace('/[\x00-\x1F\\/:?*[\]]/', ' ', $name);
        if ($clean === null) {
            $clean = $name;
        }
        $clean = trim($clean);
        if ($clean === '') {
            return 'Hoja1';
        }
        if (strlen($clean) > 28) {
            $clean = substr($clean, 0, 28);
        }
        return $clean;
    }

    private static function xmlEscape(string $value): string
    {
        $normalized = str_replace(["\r\n", "\r", "\n"], '&#10;', $value);
        return htmlspecialchars($normalized, ENT_QUOTES, 'UTF-8');
    }

    private static function stringify($value): string
    {
        if ($value === null) {
            return '';
        }
        $text = (string)$value;
        return trim(preg_replace('/\s+/u', ' ', $text) ?? $text);
    }

    private static function formatDateTime($value): string
    {
        if ($value === null || $value === '') {
            return '';
        }
        $timestamp = strtotime((string)$value);
        if ($timestamp === false) {
            return self::stringify($value);
        }
        return date(self::config()['date_format'], $timestamp);
    }

    private static function config(): array
    {
        $defaults = [
            'sheet_name'   => 'Tickets',
            'date_format'  => 'Y-m-d H:i',
            'header_label' => 'Reporte de tickets de Cumplimiento',
        ];

        $path = realpath(__DIR__ . '/../../config/lib/EXCEL/config.php') ?: (__DIR__ . '/../../config/lib/EXCEL/config.php');
        if (is_file($path)) {
            $cfg = require $path;
            if (is_array($cfg)) {
                return array_merge($defaults, $cfg);
            }
        }

        return $defaults;
    }
}
