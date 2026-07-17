<?php
declare(strict_types=1);

namespace App\Controllers\Gerencia;

use App\Repositories\Gerencia\TicketsRepository;
use App\Repositories\Shared\NotificacionesRepository;
use App\Repositories\Comercial\SeguimientoRepository as ComercialSeguimientoRepository;
use App\Repositories\Contabilidad\SeguimientoRepository as ContabilidadSeguimientoRepository;
use App\Repositories\Cumplimiento\SeguimientoRepository as CumplimientoSeguimientoRepository;
use App\Repositories\Providencias\SeguimientoRepository as ProvidenciasSeguimientoRepository;
use App\Repositories\RRHH\SeguimientoRepository as RRHHSeguimientoRepository;
use App\Repositories\Redes\SeguimientoRepository as RedesSeguimientoRepository;
use App\Repositories\Sistemas\SeguimientoRepository as SistemasSeguimientoRepository;
use App\Services\Shared\Pagination;
use function redirect;
use function view;

final class AdministracionController
{
    private TicketsRepository $repo;
    private NotificacionesRepository $notificaciones;

    public function __construct(?TicketsRepository $repo = null, ?NotificacionesRepository $notificaciones = null)
    {
        $this->repo = $repo ?? new TicketsRepository();
        $this->notificaciones = $notificaciones ?? new NotificacionesRepository();
    }

    public function index(): void
    {
        $filters = is_array($_GET) ? $_GET : [];
        $pager = Pagination::fromRequest($filters, 1, 12, 0);

        $result = $this->repo->buscar($filters, $pager->page, $pager->perPage);

        view('gerencia/administracion/index', [
            'layout' => 'layout_with_topbar',
            'title' => 'Gerencia · Administracion',
            'filters' => $filters,
            'items' => $result['items'],
            'total' => $result['total'],
            'page' => $result['page'],
            'perPage' => $result['perPage'],
            'departamentos' => $this->repo->listadoDepartamentos(),
            'toast' => $this->consumeToast(),
            'extraStyles' => ['/css/gerencia_style/gerencia.css'],
            'extraScripts' => [],
        ]);
    }

    public function notificar(): void
    {
        $departamento = isset($_POST['departamento']) ? trim((string)$_POST['departamento']) : '';
        $ticketId = (int)($_POST['ticket_id'] ?? 0);
        $nota = isset($_POST['nota']) ? trim((string)$_POST['nota']) : '';

        if ($departamento === '' || $ticketId < 1 || $nota === '') {
            $this->setToast('error', 'Completa el departamento, ticket y nota para enviar la notificacion.');
            redirect('/gerencia/administracion');
            return;
        }

        $ticket = $this->repo->buscarTicket($departamento, $ticketId);
        if ($ticket === null) {
            $this->setToast('error', 'No se encontro el ticket seleccionado.');
            redirect('/gerencia/administracion?departamento=' . urlencode($departamento));
            return;
        }

        $responsableId = isset($ticket['responsable_id']) ? (int)$ticket['responsable_id'] : 0;
        if ($responsableId < 1) {
            $this->setToast('error', 'El ticket no tiene responsable asignado.');
            redirect('/gerencia/administracion?departamento=' . urlencode($departamento));
            return;
        }

        $titulo = 'Nota de gerencia';
        $codigo = isset($ticket['codigo']) ? (string)$ticket['codigo'] : 'Ticket';
        $asunto = isset($ticket['asunto']) ? (string)$ticket['asunto'] : '';
        $mensaje = trim($codigo . ' · ' . $asunto . ' · ' . $nota);
        $url = '/tickets/ver?modulo=' . $departamento . '&id=' . $ticketId;

        try {
            $this->notificaciones->crear($responsableId, 'gerencia', $titulo, $mensaje, $url);
            $this->registrarSeguimientoNota($departamento, $ticket, $nota);
        } catch (\RuntimeException $e) {
            $this->setToast('error', 'No se pudo enviar la notificacion.');
            redirect('/gerencia/administracion?departamento=' . urlencode($departamento));
            return;
        }
        $this->setToast('success', 'Notificacion enviada correctamente.');
        redirect('/gerencia/administracion?departamento=' . urlencode($departamento));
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

    private function registrarSeguimientoNota(string $departamento, array $ticket, string $nota): void
    {
        $repo = $this->seguimientoRepo($departamento);
        if ($repo === null) {
            return;
        }
        $ticketId = isset($ticket['id']) ? (int)$ticket['id'] : 0;
        $cooperativaId = isset($ticket['id_cooperativa']) ? (int)$ticket['id_cooperativa'] : 0;
        $responsableId = isset($ticket['responsable_id']) ? (int)$ticket['responsable_id'] : 0;
        if ($ticketId < 1 || $cooperativaId < 1) {
            return;
        }
        $repo->create([
            'id_cooperativa' => $cooperativaId,
            'fecha_inicio' => date('Y-m-d'),
            'tipo' => 'Nota de gerencia',
            'descripcion' => $nota,
            'observaciones' => null,
            'responsable_id' => $responsableId > 0 ? $responsableId : null,
            'ticket_id' => $ticketId,
            'creado_por' => $this->currentUserId(),
        ]);
    }

    private function seguimientoRepo(string $departamento)
    {
        if ($departamento === 'comercial') {
            return new ComercialSeguimientoRepository();
        }
        if ($departamento === 'contabilidad') {
            return new ContabilidadSeguimientoRepository();
        }
        if ($departamento === 'cumplimiento') {
            return new CumplimientoSeguimientoRepository();
        }
        if ($departamento === 'providencias') {
            return new ProvidenciasSeguimientoRepository();
        }
        if ($departamento === 'rrhh') {
            return new RRHHSeguimientoRepository();
        }
        if ($departamento === 'redes') {
            return new RedesSeguimientoRepository();
        }
        if ($departamento === 'sistemas') {
            return new SistemasSeguimientoRepository();
        }
        return null;
    }

    private function currentUserId(): int
    {
        return isset($_SESSION['auth']['id']) ? (int)$_SESSION['auth']['id'] : 0;
    }
}
