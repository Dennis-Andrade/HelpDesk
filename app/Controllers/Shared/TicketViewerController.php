<?php
declare(strict_types=1);

namespace App\Controllers\Shared;

use App\Repositories\Comercial\TicketRepository as ComercialTicketRepository;
use App\Repositories\Contabilidad\TicketRepository as ContabilidadTicketRepository;
use App\Repositories\Cumplimiento\TicketRepository as CumplimientoTicketRepository;
use App\Repositories\Providencias\TicketRepository as ProvidenciasTicketRepository;
use App\Repositories\RRHH\TicketRepository as RRHHTicketRepository;
use App\Repositories\Redes\TicketRepository as RedesTicketRepository;
use App\Repositories\Sistemas\TicketRepository as SistemasTicketRepository;
use App\Repositories\Comercial\SeguimientoRepository as ComercialSeguimientoRepository;
use App\Repositories\Contabilidad\SeguimientoRepository as ContabilidadSeguimientoRepository;
use App\Repositories\Cumplimiento\SeguimientoRepository as CumplimientoSeguimientoRepository;
use App\Repositories\Providencias\SeguimientoRepository as ProvidenciasSeguimientoRepository;
use App\Repositories\RRHH\SeguimientoRepository as RRHHSeguimientoRepository;
use App\Repositories\Redes\SeguimientoRepository as RedesSeguimientoRepository;
use App\Repositories\Sistemas\SeguimientoRepository as SistemasSeguimientoRepository;
use function redirect;
use function view;

final class TicketViewerController
{
    public function show(): void
    {
        $modulo = isset($_GET['modulo']) ? strtolower(trim((string)$_GET['modulo'])) : '';
        $id = (int)($_GET['id'] ?? 0);
        if ($modulo === '' || $id < 1) {
            redirect('/');
            return;
        }

        $ticketRepo = $this->ticketRepo($modulo);
        $seguimientoRepo = $this->seguimientoRepo($modulo);

        if ($ticketRepo === null) {
            redirect('/');
            return;
        }

        $ticket = $ticketRepo->find($id);
        if ($ticket === null) {
            redirect('/');
            return;
        }

        if (!$this->canAccessTicket($ticket, $modulo)) {
            redirect('/');
            return;
        }

        $historial = [];
        if ($seguimientoRepo !== null) {
            try {
                $historial = $seguimientoRepo->listadoPorTicket($id);
            } catch (\Throwable $e) {
                $historial = [];
            }
        }

        view('shared/tickets/show', [
            'layout' => 'layout_with_topbar',
            'title' => 'Detalle del ticket',
            'ticket' => $ticket,
            'historial' => $historial,
            'modulo' => $this->moduleLabel($modulo),
            'extraStyles' => [],
            'extraScripts' => [],
        ]);
    }

    private function ticketRepo(string $modulo)
    {
        if ($modulo === 'comercial') {
            return new ComercialTicketRepository();
        }
        if ($modulo === 'contabilidad') {
            return new ContabilidadTicketRepository();
        }
        if ($modulo === 'cumplimiento') {
            return new CumplimientoTicketRepository();
        }
        if ($modulo === 'providencias') {
            return new ProvidenciasTicketRepository();
        }
        if ($modulo === 'rrhh') {
            return new RRHHTicketRepository();
        }
        if ($modulo === 'redes') {
            return new RedesTicketRepository();
        }
        if ($modulo === 'sistemas') {
            return new SistemasTicketRepository();
        }
        return null;
    }

    private function seguimientoRepo(string $modulo)
    {
        if ($modulo === 'comercial') {
            return new ComercialSeguimientoRepository();
        }
        if ($modulo === 'contabilidad') {
            return new ContabilidadSeguimientoRepository();
        }
        if ($modulo === 'cumplimiento') {
            return new CumplimientoSeguimientoRepository();
        }
        if ($modulo === 'providencias') {
            return new ProvidenciasSeguimientoRepository();
        }
        if ($modulo === 'rrhh') {
            return new RRHHSeguimientoRepository();
        }
        if ($modulo === 'redes') {
            return new RedesSeguimientoRepository();
        }
        if ($modulo === 'sistemas') {
            return new SistemasSeguimientoRepository();
        }
        return null;
    }

    private function moduleLabel(string $modulo): string
    {
        $map = [
            'comercial' => 'Comercial',
            'contabilidad' => 'Contabilidad',
            'cumplimiento' => 'Cumplimiento',
            'providencias' => 'Providencias',
            'rrhh' => 'Talento Humano',
            'redes' => 'Redes Sociales',
            'sistemas' => 'Sistemas',
        ];
        return $map[$modulo] ?? 'Tickets';
    }

    private function canAccessTicket(array $ticket, string $modulo): bool
    {
        if ($this->isPrivilegedRole($modulo)) {
            return true;
        }
        $responsableId = isset($ticket['responsable_id']) ? (int)$ticket['responsable_id'] : 0;
        $reportaId = isset($ticket['id_usuario_reporta']) ? (int)$ticket['id_usuario_reporta'] : 0;
        $current = $this->currentUserId();
        return ($responsableId > 0 && $responsableId === $current) || ($reportaId > 0 && $reportaId === $current);
    }

    private function isPrivilegedRole(string $modulo): bool
    {
        $role = strtolower((string)($_SESSION['auth']['role'] ?? ''));
        if (in_array($role, ['administrador', 'superusuario', 'gerencia'], true)) {
            return true;
        }
        return $role === $modulo;
    }

    private function currentUserId(): int
    {
        return isset($_SESSION['auth']['id']) ? (int)$_SESSION['auth']['id'] : 0;
    }
}
