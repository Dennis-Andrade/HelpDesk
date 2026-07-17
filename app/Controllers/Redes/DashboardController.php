<?php
declare(strict_types=1);

namespace App\Controllers\Redes;

use App\Services\Shared\Breadcrumbs;
use App\Repositories\Redes\TicketRepository;
use App\Repositories\Redes\SeguimientoRepository;
use function view;

final class DashboardController
{
    private TicketRepository $tickets;
    private SeguimientoRepository $seguimientos;

    public function __construct(
        ?TicketRepository $tickets = null,
        ?SeguimientoRepository $seguimientos = null
    ) {
        $this->tickets = $tickets ?? new TicketRepository();
        $this->seguimientos = $seguimientos ?? new SeguimientoRepository();
    }

    public function index(): void
    {
        $crumbs = Breadcrumbs::make([
            ['href' => '/redes', 'label' => 'Redes Sociales'],
            ['label' => 'Dashboard'],
        ]);

        $stats = [
            'total_entidades' => count($this->tickets->listadoCooperativas()),
            'total_tickets' => $this->tickets->total(),
            'total_seguimientos' => $this->seguimientos->total(),
        ];

        view('redes/dashboard/index', [
            'layout' => 'layout_with_topbar',
            'title' => 'Redes Sociales · Dashboard',
            'crumbs' => $crumbs,
            'stats' => $stats,
            'extraStyles' => [
                '/css/redes.css',
                '/css/redes_style/dashboard-style.css',
            ],
            'extraScripts' => [],
        ]);
    }
}
