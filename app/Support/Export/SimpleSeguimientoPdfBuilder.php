<?php
declare(strict_types=1);

namespace App\Support\Export;

final class SimpleSeguimientoPdfBuilder
{
    public static function build(array $rows, array $meta): string
    {
        $titleColor = [1.0, 0.0, 0.0];
        $textColor = [0.0, 0.0, 0.0];
        $cardBg = [0.90, 0.95, 1.0];

        $pages = [];
        $current = '';
        $pageHeight = 842;
        $margin = 40;
        $lineHeight = 16;
        $y = 0;

        $startPage = static function () use (&$current, &$y, $pageHeight): void {
            $current = '';
            $y = $pageHeight - 30;
        };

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

        $writeText('Seguimiento de Cumplimiento', 16, $titleColor, $margin, $y);
        $y -= $lineHeight + 4;
        $writeText('Generado: ' . date('Y-m-d H:i'), 11, $textColor, $margin, $y);
        $y -= $lineHeight;
        foreach ($meta as $label => $value) {
            $writeText($label . ': ' . self::normalizeWhitespace($value), 10, $textColor, $margin, $y);
            $y -= $lineHeight;
        }

        if ($rows === []) {
            $writeText('No hay gestiones para los filtros aplicados.', 12, $textColor, $margin, $y);
            $closePage();
            return self::buildStream($pages);
        }

        $y -= 10;

        foreach ($rows as $row) {
            $estadoGestion = self::normalizeWhitespace($row['estado_gestion'] ?? '');
            $estadoBase = $estadoGestion !== '' ? $estadoGestion : self::normalizeWhitespace($row['ticket_estado'] ?? 'Sin estado');
            $fields = [
                'Estado'        => $estadoBase,
                'Prioridad'     => self::normalizeWhitespace($row['ticket_prioridad'] ?? 'Sin prioridad'),
                'Categoría'     => self::normalizeWhitespace($row['tipo'] ?? 'Sin categoría'),
                'Cooperativa'   => self::normalizeWhitespace($row['cooperativa'] ?? 'Sin cooperativa'),
                'Apertura'      => self::formatDate($row['fecha_actividad'] ?? ''),
                'Cierre'        => self::formatDate($row['fecha_finalizacion'] ?? 'Pendiente'),
                'Reportado por' => self::normalizeWhitespace($row['creador_nombre'] ?? 'N/A'),
                'Responsable'   => self::normalizeWhitespace($row['responsable'] ?? 'Sin asignar'),
            ];

            $descLines = self::countLinesWrapped($row['descripcion'] ?? '', 95);
            $obsLines  = self::countLinesWrapped($row['observaciones'] ?? '', 95);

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
            $writeRect($margin - 4, $rectY, 520, $ticketHeight, $cardBg);

            $asunto = self::normalizeWhitespace($row['ticket_titulo'] ?? '');
            $codigo = self::normalizeWhitespace($row['ticket_codigo'] ?? '');
            $header = ($codigo !== '' ? $codigo . ' · ' : '') . ($asunto !== '' ? $asunto : 'Seguimiento');
            $writeText($header, 12, $titleColor, $margin, $y);
            $y -= $lineHeight;

            foreach ($fields as $label => $value) {
                $writeText($label . ': ' . ($value !== '' ? $value : 'N/A'), 10, $textColor, $margin, $y);
                $y -= $lineHeight;
            }

            $y = self::writeParagraph($writeText, $y, $margin, 'Descripción', $row['descripcion'] ?? '', $lineHeight);
            $y = self::writeParagraph($writeText, $y, $margin, 'Observaciones', $row['observaciones'] ?? '', $lineHeight);

            $y -= 6;         }

        $closePage();
        return self::buildStream($pages);
    }

    private static function buildStream(array $pages): string
    {
        if ($pages === []) {
            $pages = ['BT /F1 12 Tf 0 0 0 rg 1 0 0 1 40 792 Tm (Sin contenido) Tj ET'];
        }

        $objects = [];
        $objects[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $objects[2] = '';
        $objects[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>';

        $kids = [];
        $objectIndex = 3;

        foreach ($pages as $pageContent) {
            $contentStream = (string)$pageContent;
            $contentObjNumber = ++$objectIndex;
            $objects[$contentObjNumber] = '<< /Length ' . strlen($contentStream) . " >>\nstream\n" . $contentStream . "\nendstream\n";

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

    private static function wrapText(string $text, int $maxChars): array
    {
        $normalized = self::normalizeWhitespace($text);
        if ($normalized === '') {
            return [];
        }
        $wrapped = wordwrap($normalized, $maxChars, "\n", true);
        return explode("\n", $wrapped);
    }

    private static function countLinesWrapped(string $text, int $maxChars): int
    {
        $lines = self::wrapText($text, $maxChars);
        return count($lines);
    }

    private static function normalizeWhitespace(string $text): string
    {
        $normalized = preg_replace('/\s+/u', ' ', $text);
        if ($normalized === null) {
            $normalized = $text;
        }
        return trim($normalized);
    }

    private static function escapeText(string $text): string
    {
        $safe = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $text);
        $decoded = function_exists('iconv') ? iconv('UTF-8', 'ISO-8859-1//TRANSLIT', $safe) : utf8_decode($safe);
        return $decoded !== false ? (string)$decoded : $safe;
    }

    private static function writeParagraph(callable $writer, float $y, float $margin, string $label, $value, int $lineHeight): float
    {
        $text = self::normalizeWhitespace((string)$value);
        if ($text === '') {
            return $y;
        }

        $writer($label . ':', 10, [0, 0, 0], $margin, $y);
        $y -= $lineHeight;

        $lines = self::wrapText($text, 95);
        foreach ($lines as $line) {
            $writer($line, 10, [0, 0, 0], $margin + 6, $y);
            $y -= $lineHeight;
        }

        return $y;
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
}
