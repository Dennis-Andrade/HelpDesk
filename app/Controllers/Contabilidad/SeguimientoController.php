<?php
declare(strict_types=1);

namespace App\Controllers\Contabilidad;

use App\Controllers\Shared\BaseSeguimientoController;
use App\Repositories\Contabilidad\SeguimientoRepository;
use App\Repositories\Contabilidad\TicketRepository;
use App\Repositories\Cumplimiento\ContactoRepository;
use App\Services\Shared\Breadcrumbs;
use RuntimeException;
use function view;

final class SeguimientoController extends BaseSeguimientoController
{
    public function __construct(
        ?SeguimientoRepository $repo = null,
        ?TicketRepository $tickets = null,
        ?ContactoRepository $contactos = null
    ) {
        $this->repo = $repo ?? new SeguimientoRepository();
        $this->tickets = $tickets ?? new TicketRepository();
        $this->contactos = $contactos ?? new ContactoRepository();
    }

    protected function getModuleName(): string
    {
        return 'Contabilidad';
    }

    protected function getModuleRoute(): string
    {
        return '/contabilidad';
    }

    protected function getViewPath(): string
    {
        return 'contabilidad/seguimiento';
    }

    protected function getExtraStyles(): array
    {
        return ['/css/contabilidad_style/seguimiento-style.css'];
    }

    protected function getExtraScripts(): array
    {
        return [
            '/js/contabilidad-seguimiento.js',
            '/js/seguimiento-crud.js'
        ];
    }

    public function index(): void
    {
        $filters = is_array($_GET) ? $_GET : [];
        $mes  = isset($filters['mes'])  && (int)$filters['mes']  > 0 ? (int)$filters['mes']  : (int)date('n');
        $anio = isset($filters['anio']) && (int)$filters['anio'] > 0 ? (int)$filters['anio'] : (int)date('Y');
        $q    = isset($filters['q']) ? trim((string)$filters['q']) : '';

        $rows = $this->repo->reporteActividades(['mes' => $mes, 'anio' => $anio]);

        $grouped = [];
        foreach ($rows as $row) {
            $coopId = (int)($row['id_cooperativa'] ?? 0);
            if ($coopId <= 0) {
                continue;
            }
            if (!isset($grouped[$coopId])) {
                $grouped[$coopId] = [
                    'id_cooperativa' => $coopId,
                    'cooperativa'    => (string)($row['cooperativa'] ?? ''),
                    'activities'     => [],
                ];
            }
            $grouped[$coopId]['activities'][] = $row;
        }

        $grouped = array_values($grouped);

        if ($q !== '') {
            $grouped = array_values(array_filter($grouped, function ($g) use ($q) {
                return stripos((string)($g['cooperativa'] ?? ''), $q) !== false;
            }));
        }

        $crumbs = Breadcrumbs::make([
            ['href' => '/contabilidad', 'label' => 'Contabilidad'],
            ['label' => 'Reporte Actividades'],
        ]);

        view('contabilidad/seguimiento/index', [
            'layout'       => 'layout_with_topbar',
            'title'        => 'Reporte Actividades',
            'crumbs'       => $crumbs,
            'grouped'      => $grouped,
            'filters'      => $filters,
            'mes'          => $mes,
            'anio'         => $anio,
            'toast'        => $this->consumeToast(),
            'extraStyles'  => $this->getExtraStyles(),
            'extraScripts' => $this->getExtraScripts(),
        ]);
    }

    public function reporteHistorial(): void
    {
        header('Content-Type: application/json; charset=UTF-8');
        $coopId = isset($_GET['coop_id']) ? (int)$_GET['coop_id'] : 0;
        if ($coopId < 1) {
            http_response_code(400);
            echo json_encode(['ok' => false, 'errors' => ['Entidad no especificada']], JSON_UNESCAPED_UNICODE);
            return;
        }

        try {
            $items = $this->repo->reporteEntidadHistorial($coopId);
        } catch (RuntimeException $e) {
            http_response_code(500);
            echo json_encode(['ok' => false, 'errors' => [$e->getMessage()]], JSON_UNESCAPED_UNICODE);
            return;
        }

        echo json_encode(['ok' => true, 'items' => $items], JSON_UNESCAPED_UNICODE);
    }

    public function buscarEntidades(): void
    {
        header('Content-Type: application/json; charset=UTF-8');
        $q = isset($_GET['q']) ? trim((string)$_GET['q']) : '';
        if (mb_strlen($q, 'UTF-8') < 2) {
            echo json_encode(['ok' => true, 'items' => []], JSON_UNESCAPED_UNICODE);
            return;
        }
        $items = $this->repo->buscarCooperativas($q);
        echo json_encode(['ok' => true, 'items' => $items], JSON_UNESCAPED_UNICODE);
    }

    public function exportarEntidad(): void
    {
        $coopId = isset($_GET['coop_id']) ? (int)$_GET['coop_id'] : 0;
        if ($coopId < 1) {
            http_response_code(400);
            echo 'Entidad no especificada';
            return;
        }

        try {
            $items = $this->repo->reporteEntidadHistorial($coopId);
        } catch (RuntimeException $e) {
            http_response_code(500);
            echo 'Error al obtener datos';
            return;
        }

        $coopNombre = !empty($items) ? (string)($items[0]['cooperativa'] ?? '') : 'Entidad';
        $html = $this->buildExportHtml($coopNombre, $items);
        $filename = 'reporte_' . preg_replace('/[^a-z0-9]+/i', '_', $coopNombre) . '_' . date('Ymd') . '.html';

        header('Content-Type: text/html; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        echo $html;
        exit;
    }

    private function buildExportHtml(string $coopNombre, array $items): string
    {
        $eh = static function (string $v): string {
            return htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
        };

        $rows = '';
        foreach ($items as $item) {
            $modulo       = (string)($item['modulo'] ?? '');
            $tipo         = (string)($item['tipo'] ?? '');
            $descripcion  = (string)($item['descripcion'] ?? '');
            $fecha        = (string)($item['fecha'] ?? '');
            $referencia   = (string)($item['referencia'] ?? '');
            $estado       = (string)($item['estado'] ?? '');
            $tipoRegistro = (string)($item['tipo_registro'] ?? '');

            $meta = [];
            if ($referencia !== '') {
                $meta[] = 'Ref: ' . $eh($referencia);
            }
            if ($estado !== '') {
                $meta[] = $eh($estado);
            }
            if ($fecha !== '') {
                $meta[] = $eh($fecha);
            }

            $rows .= '<div class="actividad">';
            $rows .= '<div class="actividad-dept">(' . $eh($modulo) . ') ' . $eh($tipo);
            if ($tipoRegistro !== '') {
                $rows .= ' &mdash; ' . $eh(ucfirst($tipoRegistro));
            }
            $rows .= '</div>';
            if ($descripcion !== '') {
                $rows .= '<div class="actividad-content">' . $eh($descripcion);
                if (!empty($meta)) {
                    $rows .= '<span class="actividad-meta"> | ' . implode(' | ', $meta) . '</span>';
                }
                $rows .= '</div>';
            }
            $rows .= '</div>';
        }

        return '<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Reporte &mdash; ' . $eh($coopNombre) . '</title>
<style>
  body { font-family: Arial, sans-serif; margin: 2.5rem; color: #000; }
  .entity-name { font-size: 16px; color: #dc2626; font-weight: bold; margin-bottom: 2rem; letter-spacing: 0.01em; }
  .actividad {
    border-left: 3px solid #f97316;
    padding: 0.5rem 0 0.5rem 0.875rem;
    margin-bottom: 0;
  }
  .actividad + .actividad {
    margin-top: 0.75rem;
  }
  .actividad-dept { font-size: 12px; color: #1e3a5f; font-weight: 600; margin-bottom: 0.2rem; }
  .actividad-content { font-size: 10px; color: #000; line-height: 1.6; }
  .actividad-meta { color: #555; }
  @media print {
    body { margin: 1.5cm; }
  }
</style>
</head>
<body>
<div class="entity-name">' . $eh($coopNombre) . '</div>
' . $rows . '
</body>
</html>';
    }
}
