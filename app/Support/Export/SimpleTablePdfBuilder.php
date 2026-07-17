<?php
declare(strict_types=1);

namespace App\Support\Export;

final class SimpleTablePdfBuilder
{
    public static function build(string $title, array $headers, array $rows, string $generatedLabel = ''): string
    {
        $lines = [];
        $lines[] = $title;
        if ($generatedLabel !== '') {
            $lines[] = $generatedLabel . ': ' . date('Y-m-d H:i');
        }
        $lines[] = str_repeat('-', 120);

        if ($headers !== []) {
            $lines[] = self::formatRow($headers);
            $lines[] = str_repeat('-', 120);
        }

        if ($rows === []) {
            $lines[] = 'No hay datos para los filtros seleccionados.';
        } else {
            foreach ($rows as $row) {
                $lines[] = self::formatRow($row);
            }
        }

        return self::buildPdf($lines);
    }

    private static function buildPdf(array $lines): string
    {
        $pages = self::paginateLines($lines, 842, 60, 16);
        if ($pages === []) {
            $pages = [['Sin contenido']];
        }

        $objects = [];
        $objects[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $objects[2] = '';         $objects[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>';

        $kids = [];
        $objectIndex = 3;

        foreach ($pages as $pageLines) {
            $contentStream = self::buildPageContent($pageLines);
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

    private static function paginateLines(array $lines, int $pageHeight, int $margin, int $lineHeight): array
    {
        $usable = $pageHeight - ($margin * 2);
        $maxLines = (int)floor($usable / $lineHeight);
        if ($maxLines < 1) {
            $maxLines = 40;
        }

        $pages = [];
        $current = [];
        $count = 0;

        foreach ($lines as $line) {
            if ($count >= $maxLines) {
                $pages[] = $current;
                $current = [];
                $count = 0;
            }
            $current[] = $line;
            $count++;
        }

        if ($current !== []) {
            $pages[] = $current;
        }

        return $pages;
    }

    private static function buildPageContent(array $lines): string
    {
        $y = 842 - 60;
        $lineHeight = 16;
        $buffer = '';

        foreach ($lines as $line) {
            $hex = self::textToHex($line);
            $buffer .= 'BT 1 0 0 1 40 ' . $y . ' Tm <' . $hex . "> Tj ET\n";
            $y -= $lineHeight;
        }

        return $buffer;
    }

    private static function textToHex(string $text): string
    {
        $clean = preg_replace('/[\x00-\x09\x0B\x0C\x0E-\x1F]/u', ' ', $text);
        if ($clean === null) {
            $clean = $text;
        }
        $utf16 = iconv('UTF-8', 'UTF-16BE', $clean);
        if ($utf16 === false) {
            $utf16 = iconv('UTF-8', 'UTF-16BE', '');
        }
        $binary = "\xFE\xFF" . ($utf16 ?: '');
        return strtoupper(bin2hex($binary));
    }

    private static function formatRow(array $row): string
    {
        $parts = [];
        foreach ($row as $value) {
            $parts[] = self::normalizeWhitespace((string)($value ?? ''));
        }
        return implode(' | ', $parts);
    }

    private static function normalizeWhitespace(string $text): string
    {
        $normalized = preg_replace('/\s+/u', ' ', $text);
        if ($normalized === null) {
            $normalized = $text;
        }
        return trim($normalized);
    }
}
