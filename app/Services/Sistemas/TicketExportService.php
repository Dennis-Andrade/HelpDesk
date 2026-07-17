<?php
declare(strict_types=1);

namespace App\Services\Sistemas;

use App\Repositories\Sistemas\TicketRepository;
use App\Support\Export\SimplePdfBuilder;
use App\Support\Export\SimpleXlsxBuilder;

final class TicketExportService
{
    private TicketRepository $tickets;

    public function __construct(?TicketRepository $tickets = null)
    {
        $this->tickets = $tickets ?? new TicketRepository();
    }

    public function export(array $filters, string $format): array
    {
        $format = strtolower(trim($format));
        if ($format !== 'pdf' && $format !== 'xlsx') {
            $format = 'xlsx';
        }

        $rows = $this->tickets->listadoParaExportar($filters);
        $meta = $this->sanitizeFilters($filters);

        if ($format === 'pdf') {
            $body = SimplePdfBuilder::tickets($rows, $meta);
            return [
                'filename'    => 'tickets-sistemas-' . date('Ymd') . '.pdf',
                'contentType' => 'application/pdf',
                'body'        => $body,
            ];
        }

        $body = SimpleXlsxBuilder::tickets($rows, $meta);
        return [
            'filename'    => 'tickets-sistemas-' . date('Ymd') . '.xlsx',
            'contentType' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'body'        => $body,
        ];
    }

    private function sanitizeFilters(array $filters): array
    {
        $labels = [
            'estado'      => 'Estado',
            'prioridad'   => 'Prioridad',
            'desde'       => 'Desde',
            'hasta'       => 'Hasta',
            'responsable' => 'Responsable',
            'reporta'     => 'Reportado por',
            'categoria'   => 'Categoría',
            'equipo'      => 'Equipo',
            'entidad'     => 'Entidad',
            'q'           => 'Texto',
        ];

        $meta = [];
        foreach ($labels as $key => $label) {
            if (!isset($filters[$key])) {
                continue;
            }
            $value = trim((string)$filters[$key]);
            if ($value === '') {
                continue;
            }
            $meta[$label] = $value;
        }

        return $meta;
    }
}
