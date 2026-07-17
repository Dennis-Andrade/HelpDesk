<?php
declare(strict_types=1);

namespace App\Services\Cumplimiento;

use App\Repositories\Cumplimiento\DashboardRepository;
use RuntimeException;

final class DashboardService
{
    private DashboardRepository $repository;

    public function __construct(?DashboardRepository $repository = null)
    {
        $this->repository = $repository ?? new DashboardRepository();
    }

    public function resumen(): array
    {
        try {
            $contactos      = $this->repository->resumenContactos();
            $mensuales      = $this->repository->seguimientosMensuales(6);
            $tipos          = $this->repository->seguimientosPorTipo(5);
            $ticketsEstados = $this->repository->ticketsPorEstado();
        } catch (\Throwable $e) {
            throw new RuntimeException('No se pudieron obtener las métricas de Cumplimiento.', 0, $e);
        }

        $labels = [];
        $counts = [];
        $meses  = ['enero','febrero','marzo','abril','mayo','junio','julio','agosto','septiembre','octubre','noviembre','diciembre'];

        foreach ($mensuales as $row) {
            $mes = isset($row['mes']) ? (string)$row['mes'] : '';
            if ($mes === '' || strpos($mes, '-') === false) {
                continue;
            }
            [$yy, $mm] = explode('-', $mes);
            $index = (int)$mm - 1;
            if ($index < 0 || $index > 11) {
                continue;
            }
            $labels[] = $meses[$index] . ' ' . $yy;
            $counts[] = isset($row['cantidad']) ? (int)$row['cantidad'] : 0;
        }

        $ticketsTotal    = array_sum($ticketsEstados);
        $ticketsAbiertos = (int)($ticketsEstados['Abierto'] ?? 0);
        $ticketsProgreso = (int)($ticketsEstados['En progreso'] ?? 0);

        return [
            'cards' => [
                'contactos_totales' => (int)($contactos['total'] ?? 0),
                'contactos_activos' => (int)($contactos['activos'] ?? 0),
                'tickets_total'     => $ticketsTotal,
                'tickets_abiertos'  => $ticketsAbiertos,
                'tickets_progreso'  => $ticketsProgreso,
            ],
            'seguimientos' => [
                'labels' => $labels,
                'counts' => $counts,
            ],
            'tipos' => $tipos,
        ];
    }
}
