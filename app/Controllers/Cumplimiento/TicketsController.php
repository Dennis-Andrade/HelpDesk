<?php
declare(strict_types=1);

namespace App\Controllers\Cumplimiento;

use App\Controllers\Shared\BaseTicketController;
use App\Repositories\Cumplimiento\TicketRepository;
use App\Repositories\Cumplimiento\SeguimientoRepository;
use App\Services\Cumplimiento\TicketExportService;
use App\Services\Cumplimiento\CronogramaService;
use App\Repositories\Shared\NotificacionesRepository;
use RuntimeException;
use function redirect;

final class TicketsController extends BaseTicketController
{
    private const DEPARTAMENTO_ID = 4;
    private CronogramaService $cronograma;

    public function __construct(
        ?TicketRepository $repo = null,
        ?TicketExportService $exporter = null,
        ?SeguimientoRepository $seguimientos = null,
        ?CronogramaService $cronograma = null
    ) {
        $this->repo = $repo ?? new TicketRepository();
        $this->exporter = $exporter ?? new TicketExportService($this->repo);
        $this->seguimientos = $seguimientos ?? new SeguimientoRepository();
        $this->cronograma = $cronograma ?? new CronogramaService();
    }

    protected function getModuleName(): string
    {
        return 'Cumplimiento';
    }

    protected function getModuleRoute(): string
    {
        return '/cumplimiento';
    }

    protected function getViewPath(): string
    {
        return 'cumplimiento/tickets';
    }

    protected function getTitleSingular(): string
    {
        return 'Solicitud de asistencia';
    }

    protected function getTitlePlural(): string
    {
        return 'Solicitudes de asistencia';
    }

    protected function getDepartamentoId(): int
    {
        return self::DEPARTAMENTO_ID;
    }

    public function store(): void
    {
        $parsed = $this->parseInput($_POST);
        if ($parsed['errors']) {
            $this->setToast('error', implode(' ', $parsed['errors']));
            redirect($this->getModuleRoute() . '/tickets/crear');
            return;
        }

        $data = $parsed['data'];
        $data['id_usuario_reporta'] = $data['id_usuario_reporta'] ?: $this->currentUserId();
        $data['creado_por'] = $this->currentUserId();
        $destinoDepto = isset($data['destino_departamento_id']) ? (int)$data['destino_departamento_id'] : 0;
        $shouldForward = $destinoDepto > 0 && $destinoDepto !== $this->getDepartamentoId();
        $toastVariant = 'success';
        $toastMessage = 'Solicitud registrada correctamente.';

        try {
            $ticketId = $this->repo->create($data);
        } catch (RuntimeException $e) {
            $this->setToast('error', $e->getMessage());
            redirect($this->getModuleRoute() . '/tickets/crear');
            return;
        }

        if (isset($ticketId) && $ticketId > 0) {
            $ticket = $this->repo->find($ticketId);
            if ($ticket !== null && isset($ticket['responsable_id']) && (int)$ticket['responsable_id'] > 0) {
                $codigo = isset($ticket['codigo']) ? (string)$ticket['codigo'] : 'Ticket';
                $asunto = isset($ticket['asunto']) ? (string)$ticket['asunto'] : '';
                $mensaje = trim($codigo . ' · ' . $asunto);
                $url = '/tickets/ver?modulo=' . $this->moduleKeyFromRoute() . '&id=' . $ticketId;
                try {
                    $notificaciones = new NotificacionesRepository();
                    $notificaciones->crear((int)$ticket['responsable_id'], 'asignado', 'Solicitud asignada', $mensaje, $url);
                } catch (RuntimeException $e) {
                }
            }
            $asuntoRegistro = $ticket['asunto'] ?? $data['asunto'] ?? 'Solicitud';
            $entidadNombre = $ticket['cooperativa'] ?? null;
            $this->cronograma->ticketCreado($ticketId, (string)$asuntoRegistro, $entidadNombre !== '' ? (string)$entidadNombre : null, $this->currentUserId());
        }

        if ($shouldForward) {
            try {
                $this->forwardTicket($data, $destinoDepto);
                $toastMessage = 'Solicitud registrada y derivada correctamente.';
            } catch (RuntimeException $e) {
                $toastVariant = 'warning';
                $toastMessage = 'Solicitud creada, pero no se pudo derivar al módulo destino: ' . $e->getMessage();
            }
        }

        $this->setToast($toastVariant, $toastMessage);

        redirect($this->getModuleRoute() . '/tickets');
    }
}
