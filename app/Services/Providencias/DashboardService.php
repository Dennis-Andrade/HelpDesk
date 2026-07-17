<?php
declare(strict_types=1);

namespace App\Services\Providencias;

use App\Repositories\Providencias\DashboardRepository;
use RuntimeException;

final class DashboardService
{
    private DashboardRepository $repository;

    public function __construct(?DashboardRepository $repository = null)
    {
        $this->repository = $repository ?? new DashboardRepository();
    }

    public function obtenerEstadisticas(): array
    {
        try {
            $totalTickets      = $this->repository->totalTickets();
            $totalDigitadores  = $this->repository->totalDigitadores();
            $ticketsEstado     = $this->repository->ticketsPorEstado();
            $digitadoresEstado = $this->repository->digitadoresPorEstado();
            $digitadoresTipo   = $this->repository->digitadoresPorTipo();
            $ticketsMensual    = $this->repository->ticketsMensuales(6);
        } catch (\Throwable $e) {
            throw new RuntimeException('Error al obtener métricas del dashboard', 0, $e);
        }

        $mensualLabels = array();
        $mensualCounts = array();
        $meses = array('enero','febrero','marzo','abril','mayo','junio','julio','agosto','septiembre','octubre','noviembre','diciembre');

        foreach ($ticketsMensual as $row) {
            $mesRaw  = isset($row['mes']) ? (string)$row['mes'] : '';
            $cantidad = isset($row['cantidad']) ? (int)$row['cantidad'] : 0;
            if ($mesRaw === '' || strpos($mesRaw, '-') === false) {
                continue;
            }
            $parts = explode('-', $mesRaw);
            if (count($parts) !== 2) {
                continue;
            }
            $yy = $parts[0];
            $mm = (int)$parts[1];
            $indice = $mm >= 1 && $mm <= 12 ? $mm - 1 : null;
            if ($indice === null) {
                continue;
            }
            $mensualLabels[] = $meses[$indice] . ' ' . $yy;
            $mensualCounts[] = $cantidad;
        }

        return array(
            'cards' => array(
                'total_tickets'      => $totalTickets,
                'total_digitadores'  => $totalDigitadores,
                'abiertos'           => $ticketsEstado['abiertos'],
                'cerrados'           => $ticketsEstado['cerrados'],
                'en_progreso'        => $ticketsEstado['en_progreso'],
                'pendientes'         => $ticketsEstado['pendientes'],
            ),
            'digitadores_estado' => $digitadoresEstado,
            'digitadores_tipo'   => $digitadoresTipo,
            'tickets_estado'     => $ticketsEstado,
            'mensual'            => array(
                'labels' => $mensualLabels,
                'counts' => $mensualCounts,
            ),
        );
    }
}
