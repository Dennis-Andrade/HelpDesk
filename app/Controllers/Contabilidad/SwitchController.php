<?php
declare(strict_types=1);

namespace App\Controllers\Contabilidad;

use App\Services\Contabilidad\SwitchService;
use App\Services\Shared\Breadcrumbs;
use App\Support\Logger;
use function view;
use function json_encode;

final class SwitchController
{
    private SwitchService $service;

    public function __construct(?SwitchService $service = null)
    {
        $this->service = $service ?? new SwitchService();
    }

    public function index(): void
    {
        $result = $this->service->listar();
        $items = isset($result['items']) && is_array($result['items']) ? $result['items'] : [];
        $activos = 0;
        foreach ($items as $item) {
            $accesos = isset($item['accesos']) && is_array($item['accesos']) ? $item['accesos'] : [];
            if (!empty($accesos['pj']) || !empty($accesos['sispla']) || !empty($item['acceso'])) {
                $activos++;
            }
        }

        view('contabilidad/switch/index', [
            'layout'       => 'layout_with_topbar',
            'title'        => 'Switch',
            'crumbs'       => Breadcrumbs::make([
                ['href' => '/contabilidad', 'label' => 'Contabilidad'],
                ['label' => 'Switch'],
            ]),
            'items'        => $items,
            'summary'      => [
                'total' => count($items),
                'activos' => $activos,
                'inactivos' => count($items) - $activos,
            ],
            'loadError'    => $result['ok'] ? '' : (string)($result['message'] ?? 'No se pudo cargar el listado remoto.'),
            'extraStyles'  => ['/css/contabilidad_style/switch-style.css'],
            'extraScripts' => ['/js/contabilidad-switch.js'],
        ]);
    }

    public function change(): void
    {
        header('Content-Type: application/json; charset=UTF-8');

        $token = isset($_POST['_csrf']) ? (string)$_POST['_csrf'] : null;
        if (!csrf_verify($token)) {
            http_response_code(419);
            echo json_encode([
                'ok' => false,
                'message' => 'Token CSRF inválido.',
            ], JSON_UNESCAPED_UNICODE);
            return;
        }

        $empresa = isset($_POST['empresa']) ? trim((string)$_POST['empresa']) : '';
        $acceso = $this->parseAccessValue($_POST['acceso'] ?? null);

        if ($empresa === '') {
            http_response_code(422);
            echo json_encode([
                'ok' => false,
                'message' => 'Empresa obligatoria.',
            ], JSON_UNESCAPED_UNICODE);
            return;
        }

        if ($acceso === null) {
            http_response_code(422);
            echo json_encode([
                'ok' => false,
                'message' => 'Valor de acceso inválido.',
            ], JSON_UNESCAPED_UNICODE);
            return;
        }

        try {
            $result = $this->service->cambiar($empresa, $acceso);
        } catch (\Throwable $e) {
            Logger::error($e, 'SwitchController::change');
            http_response_code(500);
            echo json_encode([
                'ok' => false,
                'message' => 'Ocurrió un error interno al procesar el cambio.',
            ], JSON_UNESCAPED_UNICODE);
            return;
        }

        if (!($result['ok'] ?? false)) {
            http_response_code(502);
            echo json_encode([
                'ok' => false,
                'message' => (string)($result['message'] ?? 'No se pudo actualizar el acceso remoto.'),
            ], JSON_UNESCAPED_UNICODE);
            return;
        }

        echo json_encode([
            'ok' => true,
            'message' => (string)($result['message'] ?? 'Acceso actualizado correctamente.'),
            'item' => $result['item'] ?? null,
        ], JSON_UNESCAPED_UNICODE);
    }

    private function parseAccessValue($value): ?bool
    {
        if (is_bool($value)) {
            return $value;
        }

        if ($value === null) {
            return null;
        }

        $normalized = strtolower(trim((string)$value));
        if (in_array($normalized, ['1', 'true', 'on', 'si', 'sí'], true)) {
            return true;
        }

        if (in_array($normalized, ['0', 'false', 'off', 'no'], true)) {
            return false;
        }

        return null;
    }
}
