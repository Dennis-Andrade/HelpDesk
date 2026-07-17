<?php
declare(strict_types=1);

namespace App\Services\Sistemas;

use App\Repositories\Sistemas\TicketRepository;

final class DashboardService
{
    private TicketRepository $tickets;

    public function __construct(?TicketRepository $tickets = null)
    {
        $this->tickets = $tickets ?? new TicketRepository();
    }

    public function overview(): array
    {
        $summary = $this->tickets->resumenDashboard();
        $activity = $this->tickets->actividadMensual(6);
        $typeBreakdown = $this->tickets->tiposPorCategoria();

        return [
            'cards' => [
                [
                    'label'   => 'Tickets activos',
                    'icon'    => 'support_agent',
                    'hint'    => 'Abiertos, en progreso o pendientes',
                    'value'   => (int)($summary['abiertos'] ?? 0),
                    'variant' => 'activos',
                ],
                [
                    'label'   => 'Total registrados',
                    'icon'    => 'assignment',
                    'hint'    => 'Histórico del módulo',
                    'value'   => (int)($summary['total'] ?? 0),
                    'variant' => 'total',
                ],
                [
                    'label'   => 'Cerrados este mes',
                    'icon'    => 'done_all',
                    'hint'    => 'Gestionados en el mes en curso',
                    'value'   => (int)($summary['cerrados_mes'] ?? 0),
                    'variant' => 'cerrados',
                ],
                [
                    'label'   => 'Críticos abiertos',
                    'icon'    => 'warning',
                    'hint'    => 'Incidentes críticos sin resolver',
                    'value'   => (int)($summary['criticos_abiertos'] ?? 0),
                    'variant' => 'criticos',
                ],
            ],
            'activity' => $activity,
            'types'    => $typeBreakdown,
        ];
    }
}
