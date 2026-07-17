<?php
declare(strict_types=1);
namespace App\Services\Comercial;
use App\Repositories\Comercial\TicketRepository;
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
        $result = $this->tickets->paginate($filters, 1, 1000);
        $rows = $result['items'];
        $meta = $this->sanitizeFilters($filters);
        if ($format === 'pdf') {
            $body = SimplePdfBuilder::tickets($rows, $meta);
            return [
                'filename'    => 'solicitudes-comerciales-' . date('Ymd') . '.pdf',
                'contentType' => 'application/pdf',
                'body'        => $body,
            ];
        }
        $body = SimpleXlsxBuilder::tickets($rows, $meta);
        return [
            'filename'    => 'solicitudes-comerciales-' . date('Ymd') . '.xlsx',
            'contentType' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'body'        => $body,
        ];
    }
    private function sanitizeFilters(array $filters): array
    {
        $labels = [
            'estado'      => 'Estado',
            'prioridad'   => 'Prioridad',
            'categoria'   => 'Categoría',
            'entidad'     => 'Entidad',
            'responsable' => 'Responsable',
            'reporta'     => 'Reportado por',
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
            if ($key === 'entidad') {
                if (strpos($value, 'coop:') === 0) {
                    $value = 'Entidad #' . substr($value, 5);
                } elseif (strpos($value, 'prospecto:') === 0) {
                    $value = 'Prospecto #' . substr($value, 10);
                }
            }
            $meta[$label] = $value;
        }
        return $meta;
    }
}