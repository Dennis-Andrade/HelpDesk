<?php
declare(strict_types=1);
namespace App\Controllers\Comercial;
use App\Repositories\Comercial\BitacoraRepository;
use App\Repositories\Comercial\ProspectoRepository;
use App\Repositories\Comercial\TicketRepository;
use App\Services\Comercial\BitacoraService;
use App\Services\Shared\Pagination;
use App\Support\Logger;
use RuntimeException;
use function redirect;
use function view;
final class CronogramaController
{
    private BitacoraRepository $bitacora;
    private BitacoraService $bitacoraService;
    private TicketRepository $tickets;
    private ProspectoRepository $prospectos;
    public function __construct(
        ?BitacoraRepository $bitacora = null,
        ?BitacoraService $bitacoraService = null,
        ?TicketRepository $tickets = null,
        ?ProspectoRepository $prospectos = null
    ) {
        $this->bitacora = $bitacora ?? new BitacoraRepository();
        $this->bitacoraService = $bitacoraService ?? new BitacoraService();
        $this->tickets = $tickets ?? new TicketRepository();
        $this->prospectos = $prospectos ?? new ProspectoRepository();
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
        $filters['modulo'] = 'comercial';
        $pager = Pagination::fromRequest($filters, 1, 15, 0);
        $offset = ($pager->page - 1) * $pager->perPage;
        $items = $this->bitacora->listar($filters, $pager->perPage, $offset);
        $total = $this->bitacora->contarTotal($filters);
        view('comercial/seguimiento/index', [
            'layout' => 'layout_with_topbar',
            'title' => 'Cronograma Comercial',
            'items' => $items,
            'total' => $total,
            'page' => $pager->page,
            'perPage' => $pager->perPage,
            'filters' => $filters,
            'responsables' => $this->tickets->listadoUsuarios(),
            'acciones' => $this->getAccionesDisponibles(),
            'toast' => $this->consumeToast(),
            'extraStyles' => [],
            'extraScripts' => ['/js/comercial-cronograma.js'],
        ]);
    }
    private function getAccionesDisponibles(): array
    {
        return [
            'prospecto_creado' => 'Prospecto creado',
            'prospecto_editado' => 'Prospecto editado',
            'prospecto_convertido' => 'Prospecto convertido',
            'seguimiento_creado' => 'Seguimiento registrado',
            'propuesta_aprobada' => 'Propuesta aprobada',
            'propuesta_rechazada' => 'Propuesta rechazada',
            'contrato_cerrado' => 'Contrato cerrado',
            'contrato_cancelado' => 'Contrato cancelado',
            'entidad_creada' => 'Entidad creada',
            'entidad_editada' => 'Entidad editada',
            'entidad_eliminada' => 'Entidad eliminada',
            'ticket_creado' => 'Ticket creado',
            'ticket_cerrado' => 'Ticket cerrado',
            'contacto_creado' => 'Contacto creado',
            'contacto_editado' => 'Contacto editado',
            'contacto_eliminado' => 'Contacto eliminado',
        ];
    }
    public function createForm(): void
    {
        redirect('/comercial/gestion/crear');
    }
    public function store(): void
    {
        redirect('/comercial/gestion/crear');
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
            if ($entidadTipo === 'prospecto') {
                $prospecto = $this->prospectos->find($entidadId);
                if ($prospecto) {
                    return [
                        'tipo' => 'prospecto',
                        'nombre' => $prospecto['nombre'] ?? '',
                        'tipo_entidad' => $prospecto['tipo_entidad'] ?? '',
                        'ruc' => $prospecto['ruc'] ?? '',
                        'correo' => $prospecto['correo_empresarial'] ?? '',
                        'telefono' => $prospecto['telefono_movil'] ?? $prospecto['telefono_fijo'] ?? '',
                        'url' => '/comercial/prospectos/editar?id=' . $entidadId,
                    ];
                }
            } elseif ($entidadTipo === 'ticket') {
                $ticket = $this->tickets->find($entidadId);
                if ($ticket) {
                    return [
                        'tipo' => 'ticket',
                        'codigo' => $ticket['codigo'] ?? '',
                        'asunto' => $ticket['asunto'] ?? '',
                        'estado' => $ticket['estado'] ?? '',
                        'categoria' => $ticket['categoria'] ?? '',
                        'cooperativa' => $ticket['cooperativa'] ?? '',
                        'url' => '/comercial/gestion/ver?id=' . $entidadId,
                    ];
                }
            } elseif ($entidadTipo === 'entidad') {
                return [
                    'tipo' => 'entidad',
                    'url' => '/comercial/entidades/editar?id=' . $entidadId,
                ];
            }
        } catch (\Throwable $e) {
            Logger::error($e, 'CronogramaController::obtenerDetallesEntidad');
        }
        return null;
    }
    public function update($id): void
    {
        $this->setToast('error', 'El historial de actividades no se puede modificar.');
        redirect('/comercial/seguimiento');
    }
    public function delete($id): void
    {
        $this->setToast('error', 'El historial de actividades no se puede eliminar.');
        redirect('/comercial/seguimiento');
    }
    public function export(): void
    {
        $filters = is_array($_GET) ? $_GET : [];
        $filters['modulo'] = 'comercial';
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
        header('Content-Disposition: attachment; filename="cronograma_comercial_' . date('Ymd_His') . '.xlsx"');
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
        header('Content-Disposition: attachment; filename="cronograma_comercial_' . date('Ymd_His') . '.txt"');
        echo "CRONOGRAMA COMERCIAL\n";
        echo "Generado: " . date('d/m/Y H:i:s') . "\n";
        echo str_repeat('=', 60) . "\n\n";
        foreach ($items as $item) {
            echo "Fecha: " . ($item['created_at'] ?? '') . "\n";
            echo "Usuario: " . ($item['usuario_nombre'] ?? '') . "\n";
            echo "Acción: " . ($item['accion'] ?? '') . "\n";
            echo "Descripción: " . ($item['descripcion'] ?? '') . "\n";
            if (!empty($item['entidad_nombre'])) {
                echo "Entidad: " . $item['entidad_nombre'] . "\n";
            }
            echo str_repeat('-', 40) . "\n\n";
        }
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