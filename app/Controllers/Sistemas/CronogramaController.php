<?php
declare(strict_types=1);

namespace App\Controllers\Sistemas;

use App\Repositories\Comercial\BitacoraRepository;
use App\Repositories\Sistemas\TicketRepository;
use App\Repositories\Contabilidad\InventarioRepository;
use App\Services\Shared\Breadcrumbs;
use App\Services\Shared\Pagination;
use App\Support\Logger;
use function redirect;
use function view;

final class CronogramaController
{
    private BitacoraRepository $bitacora;
    private TicketRepository $tickets;
    private InventarioRepository $inventario;

    public function __construct(
        ?BitacoraRepository $bitacora = null,
        ?TicketRepository $tickets = null,
        ?InventarioRepository $inventario = null
    ) {
        $this->bitacora = $bitacora ?? new BitacoraRepository();
        $this->tickets = $tickets ?? new TicketRepository();
        $this->inventario = $inventario ?? new InventarioRepository();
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

        $filters['modulo'] = 'sistemas';

        $pager = Pagination::fromRequest($filters, 1, 15, 0);
        $offset = ($pager->page - 1) * $pager->perPage;

        $items = $this->bitacora->listar($filters, $pager->perPage, $offset);
        $total = $this->bitacora->contarTotal($filters);

        view('sistemas/cronograma/index', [
            'layout' => 'layout_with_topbar',
            'title' => 'Cronograma de Sistemas',
            'crumbs' => Breadcrumbs::make([
                ['href' => '/sistemas', 'label' => 'Sistemas'],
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
            'extraScripts' => ['/js/sistemas-cronograma.js'],
        ]);
    }

    private function getAccionesDisponibles(): array
    {
        return [
            'ticket_creado' => 'Ticket creado',
            'ticket_actualizado' => 'Ticket actualizado',
            'ticket_cerrado' => 'Ticket finalizado',
            'seguimiento_ticket' => 'Seguimiento registrado',
            'inventario_creado' => 'Equipo registrado',
            'inventario_editado' => 'Equipo actualizado',
            'inventario_estado' => 'Cambio de estado de equipo',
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
                        'url' => '/sistemas/tickets/ver?id=' . $entidadId,
                    ];
                }
            } elseif ($entidadTipo === 'inventario') {
                $equipo = $this->inventario->find($entidadId);
                if ($equipo) {
                    return [
                        'tipo' => 'inventario',
                        'nombre' => $equipo['nombre'] ?? '',
                        'codigo' => $equipo['codigo'] ?? '',
                        'estado' => $equipo['estado'] ?? '',
                        'url' => '/sistemas/inventario/editar?id=' . $entidadId,
                    ];
                }
            }
        } catch (\Throwable $e) {
            Logger::error($e, 'Sistemas CronogramaController::obtenerDetallesEntidad');
        }

        return null;
    }

    public function update($id): void
    {
        $this->setToast('error', 'El cronograma es de solo lectura.');
        redirect('/sistemas/cronograma');
    }

    public function delete($id): void
    {
        $this->setToast('error', 'El cronograma es de solo lectura.');
        redirect('/sistemas/cronograma');
    }

    public function export(): void
    {
        $filters = is_array($_GET) ? $_GET : [];
        $filters['modulo'] = 'sistemas';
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
        header('Content-Disposition: attachment; filename="cronograma_sistemas_' . date('Ymd_His') . '.xlsx"');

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
        header('Content-Disposition: attachment; filename="cronograma_sistemas_' . date('Ymd_His') . '.txt"');

        echo "CRONOGRAMA DE SISTEMAS\n";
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
