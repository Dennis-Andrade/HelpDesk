<?php
declare(strict_types=1);

namespace App\Controllers\Cumplimiento;

use App\Repositories\Comercial\BitacoraRepository;
use App\Repositories\Cumplimiento\TicketRepository;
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
    private DocumentacionService $documentos;

    public function __construct(
        ?BitacoraRepository $bitacora = null,
        ?TicketRepository $tickets = null,
        ?DocumentacionService $documentos = null
    ) {
        $this->bitacora = $bitacora ?? new BitacoraRepository();
        $this->tickets = $tickets ?? new TicketRepository();
        $this->documentos = $documentos ?? new DocumentacionService('cumplimiento');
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

        $filters['modulo'] = 'cumplimiento';

        $pager = Pagination::fromRequest($filters, 1, 15, 0);
        $offset = ($pager->page - 1) * $pager->perPage;

        $items = $this->bitacora->listar($filters, $pager->perPage, $offset);
        $total = $this->bitacora->contarTotal($filters);

        view('cumplimiento/cronograma/index', [
            'layout' => 'layout_with_topbar',
            'title' => 'Cronograma de Cumplimiento',
            'crumbs' => Breadcrumbs::make([
                ['href' => '/cumplimiento', 'label' => 'Cumplimiento'],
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
            'extraScripts' => ['/js/cumplimiento-cronograma.js'],
        ]);
    }

    private function getAccionesDisponibles(): array
    {
        return [
            'ticket_creado' => 'Solicitud registrada',
            'ticket_actualizado' => 'Solicitud actualizada',
            'ticket_cerrado' => 'Solicitud finalizada',
            'seguimiento_ticket' => 'Seguimiento registrado',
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
            if ($entidadTipo === 'ticket') {
                $ticket = $this->tickets->find($entidadId);
                if ($ticket) {
                    return [
                        'tipo' => 'ticket',
                        'codigo' => $ticket['codigo'] ?? '',
                        'asunto' => $ticket['asunto'] ?? '',
                        'estado' => $ticket['estado'] ?? '',
                        'categoria' => $ticket['categoria'] ?? '',
                        'cooperativa' => $ticket['cooperativa'] ?? '',
                        'url' => '/cumplimiento/tickets/ver?id=' . $entidadId,
                    ];
                }
            } elseif ($entidadTipo === 'documento') {
                $doc = $this->documentos->obtener($entidadId);
                if ($doc) {
                    return [
                        'tipo' => 'documento',
                        'titulo' => $doc['titulo'] ?? '',
                        'servicio' => $doc['nombre_servicio'] ?? '',
                        'url' => '/cumplimiento/documentacion',
                    ];
                }
            }
        } catch (\Throwable $e) {
            Logger::error($e, 'Cumplimiento CronogramaController::obtenerDetallesEntidad');
        }

        return null;
    }

    public function update($id): void
    {
        $this->setToast('error', 'El cronograma es de solo lectura.');
        redirect('/cumplimiento/cronograma');
    }

    public function delete($id): void
    {
        $this->setToast('error', 'El cronograma es de solo lectura.');
        redirect('/cumplimiento/cronograma');
    }

    public function export(): void
    {
        $filters = is_array($_GET) ? $_GET : [];
        $filters['modulo'] = 'cumplimiento';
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
        header('Content-Disposition: attachment; filename="cronograma_cumplimiento_' . date('Ymd_His') . '.xlsx"');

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
        header('Content-Disposition: attachment; filename="cronograma_cumplimiento_' . date('Ymd_His') . '.txt"');

        echo "CRONOGRAMA DE CUMPLIMIENTO\n";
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
