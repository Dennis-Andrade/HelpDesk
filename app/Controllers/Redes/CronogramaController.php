<?php
declare(strict_types=1);

namespace App\Controllers\Redes;

use App\Repositories\Comercial\BitacoraRepository;
use App\Repositories\Redes\TicketRepository;
use App\Repositories\Redes\ComplianceRepository;
use App\Repositories\Redes\LlamadasRepository;
use App\Services\Shared\Breadcrumbs;
use App\Services\Shared\Pagination;
use App\Services\Shared\DocumentacionService;
use App\Support\Logger;
use function redirect;
use function view;

final class CronogramaController
{
    private BitacoraRepository $bitacora;
    private TicketRepository $tickets;
    private ComplianceRepository $compliance;
    private LlamadasRepository $llamadas;
    private DocumentacionService $documentos;

    public function __construct(
        ?BitacoraRepository $bitacora = null,
        ?TicketRepository $tickets = null,
        ?ComplianceRepository $compliance = null,
        ?LlamadasRepository $llamadas = null,
        ?DocumentacionService $documentos = null
    ) {
        $this->bitacora = $bitacora ?? new BitacoraRepository();
        $this->tickets = $tickets ?? new TicketRepository();
        $this->compliance = $compliance ?? new ComplianceRepository();
        $this->llamadas = $llamadas ?? new LlamadasRepository();
        $this->documentos = $documentos ?? new DocumentacionService('redes');
    }

    public function index(): void
    {
        $filters = is_array($_GET) ? $_GET : [];
        if (isset($filters['q'])) {
            $term = trim((string)$filters['q']);
            if (mb_strlen($term) < 3) {
                unset($filters['q']);
            } else {
                $filters['q'] = $term;
            }
        }

        $filters['modulo'] = 'redes';

        $pager = Pagination::fromRequest($filters, 1, 15, 0);
        $offset = ($pager->page - 1) * $pager->perPage;

        $items = $this->bitacora->listar($filters, $pager->perPage, $offset);
        $total = $this->bitacora->contarTotal($filters);

        view('redes/cronograma/index', [
            'layout' => 'layout_with_topbar',
            'title' => 'Cronograma de Redes',
            'crumbs' => Breadcrumbs::make([
                ['href' => '/redes', 'label' => 'Redes'],
                ['label' => 'Cronograma'],
            ]),
            'items' => $items,
            'total' => $total,
            'page' => $pager->page,
            'perPage' => $pager->perPage,
            'filters' => $filters,
            'responsables' => $this->tickets->listadoUsuarios(),
            'acciones' => $this->getAccionesDisponibles(),
            'toast' => $this->consumeToast(),
            'extraStyles' => [],
            'extraScripts' => ['/js/redes-cronograma.js'],
        ]);
    }

    private function getAccionesDisponibles(): array
    {
        return [
            'peps_creado' => 'Monitoreo PEPs registrado',
            'peps_actualizado' => 'Monitoreo PEPs actualizado',
            'peps_eliminado' => 'Monitoreo PEPs eliminado',
            'llamada_registrada' => 'Llamada registrada',
            'llamada_actualizada' => 'Llamada actualizada',
            'llamada_eliminada' => 'Llamada eliminada',
            'documento_subido' => 'Documento subido',
            'documento_eliminado' => 'Documento eliminado',
        ];
    }

    public function show($id): void
    {
        header('Content-Type: application/json; charset=UTF-8');
        $id = (int)$id;
        if ($id < 1) {
            http_response_code(400);
            echo json_encode(['ok' => false, 'errors' => ['ID inválido']], JSON_UNESCAPED_UNICODE);
            return;
        }

        $items = $this->bitacora->listar(['id' => $id], 1, 0);
        $item = !empty($items) ? $items[0] : null;

        if ($item === null) {
            http_response_code(404);
            echo json_encode(['ok' => false, 'errors' => ['Registro no encontrado']], JSON_UNESCAPED_UNICODE);
            return;
        }

        $detalles = $this->obtenerDetallesEntidad($item);
        $item['detalles'] = $detalles;

        echo json_encode(['ok' => true, 'item' => $item], JSON_UNESCAPED_UNICODE);
    }

    private function obtenerDetallesEntidad(array $item): ?array
    {
        $entidadTipo = $item['entidad_tipo'] ?? '';
        $entidadId = isset($item['entidad_id']) ? (int)$item['entidad_id'] : 0;

        if ($entidadId <= 0) {
            return null;
        }

        try {
            if ($entidadTipo === 'monitoreo_peps') {
                $registro = $this->compliance->find($entidadId);
                if ($registro) {
                    return [
                        'tipo' => 'monitoreo_peps',
                        'fecha' => $registro['fecha_registro'] ?? '',
                        'tipo_registro' => $registro['tipo_registro'] ?? '',
                        'cantidad_peps' => $registro['cantidad_peps'] ?? '',
                        'archivo' => $registro['archivo_nombre'] ?? '',
                        'url' => '/redes/compliance/editar?id=' . $entidadId,
                    ];
                }
            } elseif ($entidadTipo === 'llamada') {
                $llamada = $this->llamadas->find($entidadId);
                if ($llamada) {
                    return [
                        'tipo' => 'llamada',
                        'entidad' => $llamada['entidad_nombre'] ?? '',
                        'contacto' => $llamada['contacto_nombre'] ?? '',
                        'fecha' => $llamada['fecha_llamada'] ?? '',
                        'url' => '/redes/llamadas/editar?id=' . $entidadId,
                    ];
                }
            } elseif ($entidadTipo === 'documento') {
                $doc = $this->documentos->obtener($entidadId);
                if ($doc) {
                    return [
                        'tipo' => 'documento',
                        'titulo' => $doc['titulo'] ?? '',
                        'servicio' => $doc['nombre_servicio'] ?? '',
                        'url' => '/redes/documentacion',
                    ];
                }
            }
        } catch (\Throwable $e) {
            Logger::error($e, 'Redes CronogramaController::obtenerDetallesEntidad');
        }

        return null;
    }

    public function update($id): void
    {
        $this->setToast('error', 'El cronograma es de solo lectura.');
        redirect('/redes/cronograma');
    }

    public function delete($id): void
    {
        $this->setToast('error', 'El cronograma es de solo lectura.');
        redirect('/redes/cronograma');
    }

    public function export(): void
    {
        $filters = is_array($_GET) ? $_GET : [];
        $filters['modulo'] = 'redes';
        $format = isset($filters['format']) ? (string)$filters['format'] : 'xlsx';

        $items = $this->bitacora->listar($filters, 1000, 0);

        if ($format === 'pdf') {
            $this->exportPdf($items);
        } else {
            $this->exportExcel($items);
        }
    }

    private function exportExcel(array $items): void
    {
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="cronograma_redes_' . date('Ymd_His') . '.xlsx"');

        $output = fopen('php://output', 'w');
        fputcsv($output, ['Fecha', 'Usuario', 'Acción', 'Descripción', 'Entidad']);
        foreach ($items as $item) {
            fputcsv($output, [
                $item['created_at'] ?? '',
                $item['usuario_nombre'] ?? '',
                $item['accion'] ?? '',
                $item['descripcion'] ?? '',
                $item['entidad_nombre'] ?? '',
            ]);
        }
        fclose($output);
    }

    private function exportPdf(array $items): void
    {
        header('Content-Type: text/plain');
        header('Content-Disposition: attachment; filename="cronograma_redes_' . date('Ymd_His') . '.txt"');

        echo "CRONOGRAMA DE REDES\n";
        echo "Generado: " . date('d/m/Y H:i:s') . "\n";
        echo str_repeat('=', 60) . "\n\n";

        foreach ($items as $item) {
            echo "Fecha: " . ($item['created_at'] ?? '') . "\n";
            echo "Usuario: " . ($item['usuario_nombre'] ?? 'Sistema') . "\n";
            echo "Acción: " . ($item['accion'] ?? '') . "\n";
            echo "Descripción: " . ($item['descripcion'] ?? '') . "\n";
            echo "Entidad: " . ($item['entidad_nombre'] ?? '') . "\n";
            echo str_repeat('-', 40) . "\n";
        }
        exit;
    }

    private function setToast(string $variant, string $message): void
    {
        $_SESSION['flash_toast'] = [
            'variant' => $variant,
            'message' => $message,
        ];
    }

    private function consumeToast(): ?array
    {
        if (!isset($_SESSION['flash_toast']) || !is_array($_SESSION['flash_toast'])) {
            return null;
        }
        $toast = $_SESSION['flash_toast'];
        unset($_SESSION['flash_toast']);
        return $toast;
    }
}
