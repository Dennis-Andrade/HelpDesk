<?php
declare(strict_types=1);

namespace App\Support\Export;

final class SimplePdfBuilder
{
    public static function tickets(array $rows, array $meta): string
    {
        $cfg = self::config();
        $pages = [];
        $current = '';
        $pageHeight = 842;         $margin = 40;
        $lineHeight = 16;
        $y = 0;

        $startPage = static function () use (&$current, &$y, $pageHeight): void {
            $current = '';
            $y = $pageHeight - 30;         };

        $closePage = static function () use (&$pages, &$current): void {
            $pages[] = $current;
        };

        $writeRect = static function (float $x, float $y, float $width, float $height, array $rgb) use (&$current): void {
            $current .= sprintf(
                "q %0.3f %0.3f %0.3f rg %0.2f %0.2f %0.2f %0.2f re f Q\n",
                $rgb[0],
                $rgb[1],
                $rgb[2],
                $x,
                $y,
                $width,
                $height
            );
        };

        $writeText = static function (string $text, int $size, array $rgb, float $x, float $y) use (&$current): void {
            $safe = self::escapeText($text);
            $current .= sprintf(
                "%0.3f %0.3f %0.3f rg\nBT /F1 %d Tf 1 0 0 1 %0.2f %0.2f Tm (%s) Tj ET\n",
                $rgb[0],
                $rgb[1],
                $rgb[2],
                $size,
                $x,
                $y,
                $safe
            );
        };

        $startPage();

        $writeText($cfg['header_title'], 16, [1, 0, 0], $margin, $y);
        $y -= $lineHeight + 10;
        $writeText('Generado: ' . date('Y-m-d H:i'), 11, [0, 0, 0], $margin, $y);
        $y -= $lineHeight;

        if ($meta !== []) {
            $writeText('Filtros aplicados:', 11, [0, 0, 0], $margin, $y);
            $y -= $lineHeight;
            foreach ($meta as $label => $value) {
                $writeText($label . ': ' . self::normalizeWhitespace($value), 10, [0, 0, 0], $margin + 6, $y);
                $y -= $lineHeight;
            }
        }

        if ($rows === []) {
            if ($y < $margin) {
                $closePage();
                $startPage();
            }
            $writeText('No existen registros para los filtros seleccionados.', 12, [0, 0, 0], $margin, $y);
            $closePage();
            return self::buildPdf($pages, $cfg);
        }
        $y -= 10;

        foreach ($rows as $row) {
            $fields = [
                'Estado'        => self::normalizeWhitespace($row['estado'] ?? 'Sin estado'),
                'Prioridad'     => self::normalizeWhitespace($row['prioridad'] ?? 'Sin prioridad'),
                'Categoría'     => self::normalizeWhitespace($row['categoria'] ?? 'Sin categoría'),
                'Cooperativa'   => self::normalizeWhitespace($row['cooperativa'] ?? 'Sin cooperativa'),
                'Apertura'      => self::formatDate($row['fecha_apertura'] ?? ''),
                'Cierre'        => self::formatDate($row['fecha_cierre'] ?? 'Pendiente'),
                'Reportado por' => self::normalizeWhitespace($row['reportado_por'] ?? 'N/A'),
                'Responsable'   => self::normalizeWhitespace($row['responsable'] ?? 'Sin asignar'),
            ];

            $descLines = self::countLines($row['descripcion'] ?? '', 95);
            $obsLines  = self::countLines($row['observaciones'] ?? '', 95);

            $linesTotal = 1 + count($fields);
            if (!empty($row['descripcion'])) {
                $linesTotal += 1 + $descLines;
            }
            if (!empty($row['observaciones'])) {
                $linesTotal += 1 + $obsLines;
            }

            $contentHeight = (int)($linesTotal * $lineHeight + 16);

            $paddingTop    = 8;
            $paddingBottom = 8;

            $ticketHeight = $contentHeight + $paddingTop + $paddingBottom;

            if ($y - $ticketHeight < $margin) {
                $closePage();
                $startPage();
            }

            $rectY = $y - $ticketHeight + $paddingBottom;
            $writeRect($margin - 4, $rectY, 520, $ticketHeight, $cfg['ticket_bg']);

            $asunto = self::normalizeWhitespace($row['asunto'] ?? '');
            $codigo = self::normalizeWhitespace($row['codigo'] ?? '');
            $header = ($codigo !== '' ? $codigo . ' · ' : '') . ($asunto !== '' ? $asunto : 'Sin asunto');

            $writeText($header, 12, [1, 0, 0], $margin, $y);
            $y -= $lineHeight;

            foreach ($fields as $label => $value) {
                $writeText($label . ': ' . ($value !== '' ? $value : 'N/A'), 10, [0, 0, 0], $margin, $y);
                $y -= $lineHeight;
            }

            $y = self::writeParagraph($writeText, $y, $margin, 'Descripción', $row['descripcion'] ?? '', $lineHeight, $cfg);
            $y = self::writeParagraph($writeText, $y, $margin, 'Observaciones', $row['observaciones'] ?? '', $lineHeight, $cfg);

            $y -= 6;
        }

        $closePage();
        return self::buildPdf($pages, $cfg);
    }

    private static function writeParagraph(callable $writer, float $y, float $margin, string $label, $value, int $lineHeight, array $cfg): float
    {
        $text = self::normalizeWhitespace((string)$value);
        if ($text === '') {
            return $y;
        }

        $writer($label . ':', 10, $cfg['label_color'], $margin, $y);
        $y -= $lineHeight;

        $lines = self::wrapText($text, 95);
        foreach ($lines as $line) {
            $writer($line, 10, $cfg['value_color'], $margin + 6, $y);
            $y -= $lineHeight;
        }

        return $y;
    }

    private static function buildPdf(array $pages, array $cfg): string
    {
        if ($pages === []) {
            $pages = ['BT /F1 12 Tf 1 0 0 1 50 792 Tm (Sin contenido) Tj ET'];
        }

        $objects = [];
        $objects[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $objects[2] = '';         $objects[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /' . $cfg['font'] . ' >>';

        $kids = [];
        $objectIndex = 3;

        foreach ($pages as $contentStream) {
            $contentStream = (string)$contentStream;
            $contentObjNumber = ++$objectIndex;
            $objects[$contentObjNumber] = '<< /Length ' . strlen($contentStream) . " >>\nstream\n" . $contentStream . "endstream\n";

            $pageObjNumber = ++$objectIndex;
            $objects[$pageObjNumber] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] '
                . '/Contents ' . $contentObjNumber . ' 0 R /Resources << /Font << /F1 3 0 R >> >> >>';
            $kids[] = $pageObjNumber . ' 0 R';
        }

        $objects[2] = '<< /Type /Pages /Count ' . count($kids) . ' /Kids [' . implode(' ', $kids) . '] >>';

        $pdf = "%PDF-1.4\n";
        $offsets = [0];

        for ($i = 1; $i <= count($objects); $i++) {
            if (!isset($objects[$i]) || $objects[$i] === '') {
                continue;
            }
            $offsets[$i] = strlen($pdf);
            $pdf .= $i . " 0 obj\n" . $objects[$i] . "\nendobj\n";
        }

        $xrefPosition = strlen($pdf);
        $pdf .= "xref\n0 " . (count($objects) + 1) . "\n";
        $pdf .= "0000000000 65535 f \n";
        for ($i = 1; $i <= count($objects); $i++) {
            if (!isset($objects[$i]) || $objects[$i] === '') {
                continue;
            }
            $offset = $offsets[$i] ?? 0;
            $pdf .= str_pad((string)$offset, 10, '0', STR_PAD_LEFT) . " 00000 n \n";
        }
        $pdf .= "trailer\n<< /Size " . (count($objects) + 1) . " /Root 1 0 R >>\n";
        $pdf .= "startxref\n" . $xrefPosition . "\n%%EOF";

        return $pdf;
    }

    private static function escapeText(string $text): string
    {
        $safe = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $text);
        $decoded = function_exists('iconv') ? iconv('UTF-8', 'ISO-8859-1//TRANSLIT', $safe) : utf8_decode($safe);
        return $decoded !== false ? (string)$decoded : $safe;
    }

    private static function normalizeWhitespace(string $text): string
    {
        $normalized = preg_replace('/\s+/u', ' ', $text);
        if ($normalized === null) {
            $normalized = $text;
        }
        return trim($normalized);
    }

    private static function wrapText(string $text, int $maxChars): array
    {
        $wrapped = wordwrap($text, $maxChars, "\n", true);
        return explode("\n", $wrapped);
    }

    private static function countLines(string $text, int $maxChars): int
    {
        $text = self::normalizeWhitespace($text);
        if ($text === '') {
            return 0;
        }
        $wrapped = self::wrapText($text, $maxChars);
        return count($wrapped);
    }

    private static function formatDate($value): string
    {
        if ($value === null || $value === '') {
            return '';
        }
        $timestamp = strtotime((string)$value);
        if ($timestamp === false) {
            return self::normalizeWhitespace((string)$value);
        }
        return date('Y-m-d H:i', $timestamp);
    }

    private static function config(): array
    {
        $defaults = [
            'header_title'    => 'Reporte de Solicitudes de Asistencia',
            'header_color'    => [1.0, 0.0, 0.0],
            'subheader_color' => [0.0, 0.0, 0.0],
            'ticket_bar'      => [0.80, 0.08, 0.08],
            'label_color'     => [0.0, 0.0, 0.0],
            'value_color'     => [0.0, 0.0, 0.0],
            'box_fill'        => [1.0, 1.0, 1.0],
            'box_border'      => [0.78, 0.82, 0.90],
            'ticket_bg'       => [0.85, 0.92, 1.0],
            'font'            => 'Helvetica',
        ];

        $path = realpath(__DIR__ . '/../../../config/lib/PDF/config.php') ?: (__DIR__ . '/../../../config/lib/PDF/config.php');
        if (is_file($path)) {
            $cfg = require $path;
            if (is_array($cfg)) {
                return array_merge($defaults, $cfg);
            }
        }

        return $defaults;
    }
}
