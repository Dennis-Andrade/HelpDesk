<?php
declare(strict_types=1);
namespace App\Services\Comercial;
final class ProspectoContratoService
{
    public function build(array $prospecto, array $serviciosCatalogo, array $adjuntos = [], string $storagePath = ''): array
    {
        $data = $this->normalizeData($prospecto, $serviciosCatalogo);
        $body = $this->renderHtml($data);
        if (!empty($adjuntos) && $storagePath !== '') {
            $body = $this->fusionarAdjuntos($body, $adjuntos, $storagePath);
        }
        return [
            'contentType' => 'application/msword',
            'filename' => $data['filename'],
            'body' => $body,
        ];
    }
    private function normalizeData(array $prospecto, array $serviciosCatalogo): array
    {
        $nombre = trim((string)($prospecto['nombre'] ?? ''));
        if ($nombre === '') {
            $nombre = 'Prospecto';
        }
        $repNombre = trim((string)($prospecto['representante_legal_nombre'] ?? ''));
        if ($repNombre === '') {
            $repNombre = 'No registrado';
        }
        $repId = trim((string)($prospecto['representante_legal_cedula'] ?? ''));
        if ($repId === '') {
            $repId = trim((string)($prospecto['ruc'] ?? ''));
        }
        if ($repId === '') {
            $repId = 'No registrado';
        }
        $duracion = trim((string)($prospecto['duracion_contrato'] ?? ''));
        if ($duracion === '') {
            $duracion = trim((string)($prospecto['observaciones_propuesta'] ?? ''));
        }
        if ($duracion === '') {
            $duracion = 'Por definir';
        }
        $productos = $this->normalizeProductos($prospecto['productos_ofertados'] ?? []);
        $catalogo = $this->buildCatalogo($serviciosCatalogo);
        $servicios = [];
        foreach ($productos as $id) {
            $nombreServicio = $catalogo[$id] ?? ('Servicio ' . $id);
            $precioServicio = $this->resolvePrecio($nombreServicio, $prospecto);
            $servicios[] = [
                'nombre' => $nombreServicio,
                'precio' => $precioServicio,
            ];
        }
        if (!$servicios) {
            $servicios[] = [
                'nombre' => 'Servicio pendiente',
                'precio' => null,
            ];
        }
        $total = $this->resolveTotal($prospecto, $servicios);
        $fecha = date('d/m/Y');
        $id = isset($prospecto['id']) ? (int)$prospecto['id'] : 0;
        $filename = 'contrato_prospecto_' . ($id > 0 ? $id : 'nuevo') . '.doc';
        return [
            'nombre' => $nombre,
            'representante' => $repNombre,
            'identificacion' => $repId,
            'duracion' => $duracion,
            'servicios' => $servicios,
            'total' => $total,
            'fecha' => $fecha,
            'filename' => $filename,
        ];
    }
    private function normalizeProductos($value): array
    {
        if (is_array($value)) {
            return $this->uniqueIds($value);
        }
        if (is_string($value) && $value !== '') {
            $decoded = json_decode($value, true);
            if (is_array($decoded)) {
                return $this->uniqueIds($decoded);
            }
        }
        return [];
    }
    private function uniqueIds(array $items): array
    {
        $ids = [];
        foreach ($items as $entry) {
            $id = (int)$entry;
            if ($id > 0 && !in_array($id, $ids, true)) {
                $ids[] = $id;
            }
        }
        return $ids;
    }
    private function buildCatalogo(array $serviciosCatalogo): array
    {
        $map = [];
        foreach ($serviciosCatalogo as $servicio) {
            $id = isset($servicio['id_servicio']) ? (int)$servicio['id_servicio'] : (int)($servicio['id'] ?? 0);
            $nombre = isset($servicio['nombre_servicio']) ? (string)$servicio['nombre_servicio'] : (string)($servicio['nombre'] ?? '');
            $nombre = trim($nombre);
            if ($id > 0 && $nombre !== '') {
                $map[$id] = $nombre;
            }
        }
        return $map;
    }
    private function resolvePrecio(string $nombreServicio, array $prospecto): ?float
    {
        $key = $this->normalizeKey($nombreServicio);
        if ($key === '') {
            return null;
        }
        if (strpos($key, 'matrix') !== false) {
            return $this->toFloat($prospecto['matrix_precio'] ?? null);
        }
        if ($key === 'pj' || strpos($key, 'providencia') !== false || strpos($key, 'pj') !== false) {
            return $this->toFloat($prospecto['pj_precio'] ?? null);
        }
        if (strpos($key, 'sic') !== false) {
            $licPago = (int)($prospecto['sic_licencias_pago'] ?? 0);
            $licPrecio = $this->toFloat($prospecto['sic_licencias_pago_precio'] ?? null) ?? 0.0;
            $corePrecio = $this->toFloat($prospecto['sic_core_precio'] ?? null) ?? 0.0;
            $subtotal = 0.0;
            if ($licPago > 0 && $licPrecio > 0) {
                $subtotal += $licPago * $licPrecio;
            }
            if ($corePrecio > 0) {
                $subtotal += $corePrecio;
            }
            return $subtotal > 0 ? $subtotal : null;
        }
        if (strpos($key, 'sispla') !== false) {
            return $this->toFloat($prospecto['sispla_precio'] ?? null);
        }
        if (strpos($key, 'core') !== false) {
            return $this->toFloat($prospecto['corefin_precio'] ?? null);
        }
        if (strpos($key, 'riesgo') !== false) {
            return $this->toFloat($prospecto['riesgos_precio'] ?? null);
        }
        if (strpos($key, 'dato') !== false || strpos($key, 'prote') !== false) {
            return $this->toFloat($prospecto['protecdatos_precio'] ?? null);
        }
        return null;
    }
    private function resolveTotal(array $prospecto, array $servicios): ?float
    {
        $total = $this->toFloat($prospecto['total_propuesta'] ?? null);
        if ($total !== null && $total > 0) {
            return $total;
        }
        $sum = 0.0;
        $count = 0;
        foreach ($servicios as $servicio) {
            if (!isset($servicio['precio']) || $servicio['precio'] === null) {
                continue;
            }
            $sum += (float)$servicio['precio'];
            $count += 1;
        }
        return $count > 0 ? $sum : null;
    }
    private function toFloat($value): ?float
    {
        if ($value === null || $value === '') {
            return null;
        }
        return (float)$value;
    }
    private function normalizeKey(string $value): string
    {
        $value = strtolower(trim($value));
        $value = preg_replace('/[^a-z0-9]+/', '', $value);
        return $value ?? '';
    }
    private function renderHtml(array $data): string
    {
        $h = static function ($value): string {
            return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
        };
        $rows = '';
        foreach ($data['servicios'] as $servicio) {
            $precio = $servicio['precio'] !== null
                ? '$' . number_format((float)$servicio['precio'], 2, '.', '')
                : 'Por definir';
            $rows .= '<tr><td style="padding:6px 8px;">' . $h($servicio['nombre']) . '</td><td style="padding:6px 8px;">' . $h($precio) . '</td></tr>';
        }
        $total = $data['total'] !== null
            ? '$' . number_format((float)$data['total'], 2, '.', '')
            : 'Por definir';
        $html = '<!doctype html><html><head><meta charset="UTF-8"></head><body style="font-family:Calibri,Arial,sans-serif;font-size:12pt;color:#111;">';
        $html .= '<h1 style="text-align:center;margin-bottom:10px;">Contrato de Servicio</h1>';
        $html .= '<p style="margin:0 0 12px 0;">Este documento es un borrador simple para revisar y completar en Word.</p>';
        $html .= '<p><strong>Cliente:</strong> ' . $h($data['nombre']) . '</p>';
        $html .= '<p><strong>Representante legal:</strong> ' . $h($data['representante']) . '</p>';
        $html .= '<p><strong>Identificacion:</strong> ' . $h($data['identificacion']) . '</p>';
        $html .= '<p><strong>Duracion del contrato:</strong> ' . $h($data['duracion']) . '</p>';
        $html .= '<h3 style="margin-top:16px;">Servicios y valores</h3>';
        $html .= '<table style="width:100%;border-collapse:collapse;" border="1" cellspacing="0" cellpadding="0">';
        $html .= '<thead><tr><th style="text-align:left;padding:6px 8px;">Servicio</th><th style="text-align:left;padding:6px 8px;">Precio</th></tr></thead>';
        $html .= '<tbody>' . $rows . '</tbody>';
        $html .= '</table>';
        $html .= '<p style="margin-top:12px;"><strong>Total estimado:</strong> ' . $h($total) . '</p>';
        $html .= '<p><strong>Fecha:</strong> ' . $h($data['fecha']) . '</p>';
        $html .= '<p style="margin-top:18px;">Firma cliente: ____________________________</p>';
        $html .= '<p>Firma proveedor: __________________________</p>';
        $html .= '</body></html>';
        return $html;
    }
    private function fusionarAdjuntos(string $htmlBase, array $adjuntos, string $storagePath): string
    {
        $fragmentos = [];
        foreach ($adjuntos as $adjunto) {
            $ruta = isset($adjunto['ruta_relativa']) ? (string)$adjunto['ruta_relativa'] : '';
            $nombre = isset($adjunto['nombre_original']) ? (string)$adjunto['nombre_original'] : '';
            if ($ruta === '') {
                continue;
            }
            $fullPath = $storagePath . '/' . ltrim($ruta, '/');
            if (!is_file($fullPath)) {
                continue;
            }
            $ext = strtolower(pathinfo($fullPath, PATHINFO_EXTENSION));
            if ($ext === 'docx') {
                $texto = $this->extraerTextoDocx($fullPath);
                if ($texto !== '') {
                    $fragmentos[] = [
                        'nombre' => $nombre,
                        'tipo' => 'html',
                        'contenido' => $this->textoAHtml($texto),
                    ];
                }
            } elseif ($ext === 'doc') {
                $contenido = @file_get_contents($fullPath);
                if ($contenido === false) {
                    continue;
                }
                $bodyContent = $this->extraerBodyHtml($contenido);
                if ($bodyContent === '') {
                    $texto = $this->extraerTextoDoc($contenido);
                    if ($texto !== '') {
                        $bodyContent = $this->textoAHtml($texto);
                    }
                }
                if ($bodyContent !== '') {
                    $fragmentos[] = [
                        'nombre' => $nombre,
                        'tipo' => 'html',
                        'contenido' => $bodyContent,
                    ];
                }
            } elseif ($ext === 'pdf') {
                $contenido = @file_get_contents($fullPath);
                if ($contenido === false) {
                    continue;
                }
                $fragmentos[] = [
                    'nombre' => $nombre,
                    'tipo' => 'pdf',
                    'contenido' => $contenido,
                ];
            }
        }
        if (empty($fragmentos)) {
            return $htmlBase;
        }
        $insertHtml = '<br style="page-break-before:always;">';
        $insertHtml .= '<div style="border-top:3px solid #1e3a5f;margin-top:30px;padding-top:15px;">';
        $insertHtml .= '<h2 style="color:#1e3a5f;margin:0 0 15px 0;">Anexos del Contrato</h2>';
        $insertHtml .= '</div>';
        $anexoNum = 1;
        foreach ($fragmentos as $fragmento) {
            $h = htmlspecialchars($fragmento['nombre'], ENT_QUOTES, 'UTF-8');
            $insertHtml .= '<div style="margin-bottom:20px;padding:15px;border:1px solid #e5e7eb;border-radius:4px;">';
            $insertHtml .= '<h3 style="color:#374151;margin:0 0 10px 0;font-size:11pt;">Anexo ' . $anexoNum . ': ' . $h . '</h3>';
            if ($fragmento['tipo'] === 'html') {
                $insertHtml .= $fragmento['contenido'];
            } else {
                $base64 = base64_encode($fragmento['contenido']);
                $insertHtml .= '<object data="data:application/pdf;base64,' . $base64 . '" type="application/pdf" width="100%" height="800px">';
                $insertHtml .= '<p style="color:#6b7280;font-style:italic;">El documento PDF "' . $h . '" se encuentra adjunto a este contrato.</p>';
                $insertHtml .= '</object>';
                $insertHtml .= '<p style="color:#6b7280;font-size:10pt;margin-top:8px;">Si el visor no se muestra en Word, descarga el anexo desde el sistema.</p>';
            }
            $insertHtml .= '</div>';
            $anexoNum++;
        }
        $pos = strripos($htmlBase, '</body>');
        if ($pos !== false) {
            return substr($htmlBase, 0, $pos) . $insertHtml . substr($htmlBase, $pos);
        }
        return $htmlBase . $insertHtml;
    }
    private function extraerBodyHtml(string $html): string
    {
        $bodyStart = stripos($html, '<body');
        if ($bodyStart !== false) {
            $bodyTagEnd = strpos($html, '>', $bodyStart);
            if ($bodyTagEnd !== false) {
                $bodyEnd = stripos($html, '</body>', $bodyTagEnd);
                if ($bodyEnd !== false) {
                    return trim(substr($html, $bodyTagEnd + 1, $bodyEnd - $bodyTagEnd - 1));
                }
                return trim(substr($html, $bodyTagEnd + 1));
            }
        }
        $cleaned = preg_replace('/<head[^>]*>.*?<\/head>/is', '', $html);
        $cleaned = preg_replace('/<\/?html[^>]*>/i', '', $cleaned);
        $cleaned = preg_replace('/<\/?body[^>]*>/i', '', $cleaned);
        $cleaned = preg_replace('/<!doctype[^>]*>/i', '', $cleaned);
        return trim($cleaned);
    }
    private function extraerTextoDocx(string $path): string
    {
        if (!class_exists('\\ZipArchive')) {
            return '';
        }
        $zip = new \ZipArchive();
        if ($zip->open($path) !== true) {
            return '';
        }
        $xml = $zip->getFromName('word/document.xml');
        $zip->close();
        if ($xml === false || $xml === null) {
            return '';
        }
        $xml = str_replace(['</w:p>', '</w:tr>'], "\n", $xml);
        $xml = preg_replace('/<w:tab[^>]*>/', "\t", $xml);
        $xml = preg_replace('/<w:br[^>]*>/', "\n", $xml);
        $xml = preg_replace('/<[^>]+>/', '', $xml);
        $text = html_entity_decode($xml, ENT_QUOTES, 'UTF-8');
        $text = preg_replace("/[\\r\\n]+/", "\n", $text);
        return trim((string)$text);
    }
    private function extraerTextoDoc(string $content): string
    {
        $text = preg_replace('/[\\x00-\\x08\\x0B\\x0C\\x0E-\\x1F\\x7F]/', ' ', $content);
        $text = preg_replace('/\\s+/', ' ', (string)$text);
        return trim((string)$text);
    }
    private function textoAHtml(string $texto): string
    {
        $lines = preg_split('/\\r\\n|\\r|\\n/', $texto);
        if (!$lines) {
            return '';
        }
        $out = '';
        foreach ($lines as $line) {
            $line = trim((string)$line);
            if ($line === '') {
                continue;
            }
            $out .= '<p style="margin:0 0 8px 0;">' . htmlspecialchars($line, ENT_QUOTES, 'UTF-8') . '</p>';
        }
        return $out;
    }
}