<?php
declare(strict_types=1);

namespace App\Controllers\Sistemas;

use App\Controllers\Shared\BaseSeguimientoController;
use App\Repositories\Sistemas\SeguimientoRepository;
use App\Repositories\Sistemas\TicketRepository;
use App\Repositories\Cumplimiento\ContactoRepository;
use App\Repositories\Contabilidad\InventarioRepository;
use App\Services\Sistemas\CronogramaService;
use RuntimeException;
use function redirect;

final class SeguimientoController extends BaseSeguimientoController
{
    private CronogramaService $cronograma;
    private InventarioRepository $inventario;

    public function __construct(
        ?SeguimientoRepository $repo = null,
        ?TicketRepository $tickets = null,
        ?ContactoRepository $contactos = null,
        ?CronogramaService $cronograma = null,
        ?InventarioRepository $inventario = null
    ) {
        $this->repo = $repo ?? new SeguimientoRepository();
        $this->tickets = $tickets ?? new TicketRepository();
        $this->contactos = $contactos ?? new ContactoRepository();
        $this->cronograma = $cronograma ?? new CronogramaService();
        $this->inventario = $inventario ?? new InventarioRepository();
    }

    protected function getModuleName(): string
    {
        return 'Sistemas';
    }

    protected function getModuleRoute(): string
    {
        return '/sistemas';
    }

    protected function getViewPath(): string
    {
        return 'sistemas/seguimiento';
    }

    protected function getExtraStyles(): array
    {
        return ['/css/sistemas_style/seguimiento-style.css'];
    }

    protected function getExtraScripts(): array
    {
        return [
            '/js/sistemas-seguimiento.js',
            '/js/seguimiento-crud.js'
        ];
    }

    protected function parseInput(array $source): array
    {
        $parsed = parent::parseInput($source);
        $data = $parsed['data'];
        $errors = $parsed['errors'];

        $estado = isset($source['estado_gestion']) ? trim((string)$source['estado_gestion']) : '';
        $validos = ['En proceso', 'Cerrado', 'Cancelado'];
        if (!in_array($estado, $validos, true)) {
            $estado = 'En proceso';
        }
        $data['estado_gestion'] = $estado;

        if ($estado === 'En proceso') {
            $data['fecha_fin'] = '';
        } else {
            if ($data['fecha_fin'] === '') {
                $data['fecha_fin'] = date('Y-m-d');
            }
        }

        return [
            'data' => $data,
            'errors' => $errors,
        ];
    }

    public function store(): void
    {
        $redirectTarget = isset($_POST['redirect_to']) ? trim((string)$_POST['redirect_to']) : '';
        $successRedirect = $redirectTarget !== '' ? $redirectTarget : $this->getModuleRoute() . '/seguimiento';
        $errorRedirect   = $redirectTarget !== '' ? $redirectTarget : $this->getModuleRoute() . '/seguimiento/crear';

        $parsed = $this->parseInput($_POST);
        if ($parsed['errors']) {
            $this->setToast('error', implode(' ', $parsed['errors']));
            redirect($errorRedirect);
            return;
        }

        $data = $parsed['data'];
        $data['creado_por'] = $this->currentUserId();
        if (empty($data['responsable_id'])) {
            $data['responsable_id'] = $this->currentUserId();
        }

        $seguimientosPrevios = 0;
        if (!empty($data['ticket_id'])) {
            try {
                $seguimientosPrevios = $this->repo->totalPorTicket((int)$data['ticket_id']);
            } catch (RuntimeException $e) {
                $seguimientosPrevios = 0;
            }
        }

        $attachment = $this->handleAttachment($_FILES['adjunto'] ?? null);
        if ($attachment['error'] !== null) {
            $this->setToast('error', $attachment['error']);
            redirect($errorRedirect);
            return;
        }
        $data['archivo_path'] = $attachment['path'];
        $data['archivo_nombre'] = $attachment['nombre'];
        $data['archivo_tipo'] = $attachment['tipo'];

        $ticket = null;
        if ($data['ticket_id']) {
            try {
                $ticket = $this->repo->ticketPorId((int)$data['ticket_id']);
            } catch (RuntimeException $e) {
                $ticket = null;
            }
            if ($ticket !== null) {
                $data['datos_ticket'] = json_encode($ticket, JSON_UNESCAPED_UNICODE);
                if ($data['id_cooperativa'] <= 0 && isset($ticket['id_cooperativa'])) {
                    $data['id_cooperativa'] = (int)$ticket['id_cooperativa'];
                }
            }
        }

        if ($data['id_contacto']) {
            try {
                $contact = $this->repo->contactoPorId((int)$data['id_contacto']);
            } catch (RuntimeException $e) {
                $contact = null;
            }
            if ($contact !== null) {
                $data['datos_contacto'] = json_encode([
                    'nombre'   => $contact['nombre'] ?? '',
                    'telefono' => $contact['telefono'] ?? '',
                    'email'    => $contact['email'] ?? '',
                ], JSON_UNESCAPED_UNICODE);
            }
        } elseif (!empty($data['contacto_manual'])) {
            $data['datos_contacto'] = json_encode($data['contacto_manual'], JSON_UNESCAPED_UNICODE);
        }
        unset($data['contacto_manual']);

        if ($data['id_cooperativa'] <= 0) {
            $this->setToast('error', 'Selecciona la entidad relacionada.');
            redirect($errorRedirect);
            return;
        }

        $seguimientoId = 0;
        try {
            $seguimientoId = $this->repo->create($data);
            $this->setToast('success', 'Gestión registrada correctamente.');
        } catch (RuntimeException $e) {
            $previous = $e->getPrevious();
            $errorMsg = $e->getMessage();
            if ($previous !== null) {
                $errorMsg .= ' - Detalle: ' . $previous->getMessage();
            }
            $this->setToast('error', $errorMsg);
            redirect($errorRedirect);
            return;
        }

        if (!empty($data['ticket_id'])) {
            $this->actualizarEstadoTicketPorGestion(
                (int)$data['ticket_id'],
                (string)($data['estado_gestion'] ?? ''),
                (string)($data['fecha_fin'] ?? ''),
                $seguimientosPrevios
            );
            $this->actualizarInventarioPorTicket((int)$data['ticket_id'], (string)($data['estado_gestion'] ?? ''));
        }

        if (!empty($data['ticket_id'])) {
            $entidadNombre = $ticket['cooperativa'] ?? '';
            $this->cronograma->seguimientoCreado(
                (int)$data['ticket_id'],
                (string)($data['tipo'] ?? ''),
                (string)($data['estado_gestion'] ?? ''),
                $entidadNombre !== '' ? (string)$entidadNombre : null,
                $this->currentUserId()
            );
        }

        redirect($successRedirect);
    }

    private function actualizarEstadoTicketPorGestion(int $ticketId, string $estadoGestion, string $fechaFin, int $seguimientosPrevios): void
    {
        if ($ticketId <= 0) {
            return;
        }

        $estadoGestion = trim($estadoGestion);
        $estadoTicket = '';
        $fechaCierre = null;

        if ($estadoGestion === 'Cerrado') {
            $estadoTicket = 'Cerrado';
            $fechaCierre = $this->normalizarFechaHora($fechaFin);
        } elseif ($estadoGestion === 'Cancelado') {
            $estadoTicket = 'Rechazado';
            $fechaCierre = $this->normalizarFechaHora($fechaFin);
        } else {
            $estadoTicket = 'En progreso';
        }

        if ($estadoTicket === '' && $seguimientosPrevios === 0) {
            $estadoTicket = 'En progreso';
        }

        if ($estadoTicket === '') {
            return;
        }

        try {
            $this->tickets->actualizarEstado($ticketId, $estadoTicket, $fechaCierre);
            $this->notificarCambioEstado($ticketId, $estadoTicket);
            if ($estadoTicket === 'Cerrado' || $estadoTicket === 'Rechazado') {
                $this->cronograma->ticketCerrado($ticketId, $estadoTicket, $this->currentUserId());
            } else {
                $this->cronograma->ticketActualizado($ticketId, $estadoTicket, $this->currentUserId());
            }
        } catch (RuntimeException $e) {
            $this->setToast('warning', 'No se pudo actualizar el estado del ticket.');
        }
    }

    private function actualizarInventarioPorTicket(int $ticketId, string $estadoGestion): void
    {
        $estadoGestion = trim($estadoGestion);
        if ($ticketId <= 0) {
            return;
        }

        if (!in_array($estadoGestion, ['Cerrado', 'Cancelado'], true)) {
            return;
        }

        try {
            $ticket = $this->tickets->find($ticketId);
        } catch (RuntimeException $e) {
            $ticket = null;
        }
        if ($ticket === null) {
            return;
        }

        $inventarioId = isset($ticket['inventario_id']) ? (int)$ticket['inventario_id'] : 0;
        if ($inventarioId <= 0) {
            return;
        }

        $nuevoEstado = $estadoGestion === 'Cerrado' ? 'Reparado' : 'Baja';

        try {
            $this->inventario->updateEstado($inventarioId, $nuevoEstado);
            $this->cronograma->inventarioEstado($inventarioId, $nuevoEstado, $this->currentUserId());
        } catch (RuntimeException $e) {
            $this->setToast('warning', 'No se pudo actualizar el inventario asociado.');
        }
    }
}
