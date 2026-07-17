<?php
declare(strict_types=1);

namespace App\Services\Providencias;

use App\Repositories\Providencias\TicketRepository;

final class TicketExportService
{
    private TicketRepository $repository;

    public function __construct(?TicketRepository $repository = null)
    {
        $this->repository = $repository ?? new TicketRepository();
    }

    public function exportarCSV(array $filtros = array()): void
    {
        $tickets = $this->repository->paginate($filtros, 1, 10000);

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="providencias_tickets_' . date('Y-m-d_His') . '.csv"');

        $output = fopen('php://output', 'w');

        if ($output === false) {
            return;
        }

        fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

        fputcsv($output, array(
            'Código',
            'Cooperativa',
            'Asunto',
            'Categoría',
            'Prioridad',
            'Estado',
            'Fecha Apertura',
            'Fecha Cierre',
            'Reportado Por',
            'Responsable',
        ));

        foreach ($tickets['items'] as $ticket) {
            fputcsv($output, array(
                isset($ticket['codigo']) ? $ticket['codigo'] : '',
                isset($ticket['cooperativa']) ? $ticket['cooperativa'] : '',
                isset($ticket['asunto']) ? $ticket['asunto'] : '',
                isset($ticket['categoria']) ? $ticket['categoria'] : '',
                isset($ticket['prioridad']) ? $ticket['prioridad'] : '',
                isset($ticket['estado']) ? $ticket['estado'] : '',
                isset($ticket['fecha_apertura']) ? $ticket['fecha_apertura'] : '',
                isset($ticket['fecha_cierre']) ? $ticket['fecha_cierre'] : '',
                isset($ticket['reportado_por']) ? $ticket['reportado_por'] : '',
                isset($ticket['responsable_nombre']) ? $ticket['responsable_nombre'] : '',
            ));
        }

        fclose($output);
    }
}
