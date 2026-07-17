<?php
declare(strict_types=1);

namespace App\Services\Contabilidad;

final class SwitchService
{
    private const REMOTE_ORIGIN = 'helpdesk';
    public function listar(): array
    {
        $response = $this->request([
            'token' => $this->token(),
            'action' => 'listar',
        ]);

        if (!($response['success'] ?? false)) {
            return [
                'ok' => false,
                'items' => [],
                'message' => (string)($response['message'] ?? 'No se pudo obtener el listado remoto.'),
            ];
        }

        $items = [];
        $rows = isset($response['data']) && is_array($response['data']) ? $response['data'] : [];
        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }
            $items[] = $this->normalizeRow($row);
        }

        return [
            'ok' => true,
            'items' => $items,
            'message' => '',
        ];
    }

    public function cambiar(string $empresa, bool $acceso): array
    {
        $empresa = trim($empresa);
        if ($empresa === '') {
            return [
                'ok' => false,
                'message' => 'Empresa obligatoria.',
            ];
        }

        $response = $this->request([
            'token' => $this->token(),
            'action' => 'cambiar',
            'empresa' => $empresa,
            'acceso' => $acceso,
            'usuario' => $this->remoteUser(),
            'origen' => self::REMOTE_ORIGIN,
        ]);

        if (!($response['success'] ?? false)) {
            return [
                'ok' => false,
                'message' => (string)($response['message'] ?? 'No se pudo actualizar el acceso remoto.'),
            ];
        }

        return [
            'ok' => true,
            'message' => (string)($response['message'] ?? 'Acceso actualizado correctamente.'),
            'item' => [
                'empresa' => $empresa,
                'acceso' => $acceso,
                'usuario' => $this->remoteUser(),
                'origen' => self::REMOTE_ORIGIN,
            ],
        ];
    }

    private function request(array $payload): array
    {
        if (!function_exists('curl_init')) {
            return [
                'success' => false,
                'message' => 'La extensión CURL no está disponible en el servidor.',
            ];
        }

        $json = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($json === false) {
            return [
                'success' => false,
                'message' => 'No se pudo serializar la solicitud al servicio remoto.',
            ];
        }

        if (($payload['token'] ?? '') === '') {
            return [
                'success' => false,
                'message' => 'El token del servicio remoto no está configurado.',
            ];
        }

        $apiUrl = $this->apiUrl();
        if ($apiUrl === '') {
            return [
                'success' => false,
                'message' => 'La URL del servicio remoto no está configurada.',
            ];
        }

        $ch = curl_init($apiUrl);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'Accept: application/json',
            ],
            CURLOPT_POSTFIELDS => $json,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT => 30,
        ]);

        $response = curl_exec($ch);
        if ($response === false) {
            $error = curl_error($ch);
            curl_close($ch);
            return [
                'success' => false,
                'message' => 'Error de conexión con el servicio remoto: ' . $error,
            ];
        }

        $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        $decoded = json_decode($response, true);
        if (!is_array($decoded)) {
            return [
                'success' => false,
                'message' => 'La respuesta del servicio remoto no es válida.',
                'http_code' => $httpCode,
            ];
        }

        if (!isset($decoded['success'])) {
            $decoded['success'] = $httpCode >= 200 && $httpCode < 300;
        }

        if (!isset($decoded['message']) && !($decoded['success'] ?? false)) {
            $decoded['message'] = 'El servicio remoto respondió con un error.';
        }

        $decoded['http_code'] = $httpCode;
        return $decoded;
    }

    private function apiUrl(): string
    {
        return trim((string)(getenv('SWITCH_API_URL') ?: ''));
    }

    private function token(): string
    {
        return trim((string)(getenv('SWITCH_API_TOKEN') ?: ''));
    }

    private function remoteUser(): string
    {
        return trim((string)(getenv('SWITCH_REMOTE_USER') ?: 'admin_helpdesk'));
    }

    private function normalizeRow(array $row): array
    {
        $accesoBase = $this->toBool($row['acceso'] ?? false);
        $accesos = [
            'pj' => $this->extractChannelAccess($row, ['acceso_pj', 'pj_acceso', 'pj']) ?? $accesoBase,
            'sispla' => $this->extractChannelAccess($row, ['acceso_sispla', 'sispla_acceso', 'sispla']) ?? $accesoBase,
        ];

        return [
            'empresa' => trim((string)($row['empresa'] ?? '')),
            'usuario' => trim((string)($row['usuario'] ?? '')),
            'fecha' => trim((string)($row['fecha'] ?? '')),
            'acceso' => $accesoBase,
            'accesos' => $accesos,
        ];
    }

    private function extractChannelAccess(array $row, array $keys): ?bool
    {
        foreach ($keys as $key) {
            if (array_key_exists($key, $row)) {
                return $this->toBool($row[$key]);
            }
        }

        return null;
    }

    private function toBool($value): bool
    {
        if (is_bool($value)) {
            return $value;
        }

        if (is_int($value) || is_float($value)) {
            return (int)$value === 1;
        }

        $normalized = strtolower(trim((string)$value));
        return in_array($normalized, ['1', 'true', 't', 'si', 'sí', 'activo', 'activa', 'on'], true);
    }
}
