<?php
declare(strict_types=1);

namespace App\Services\Redes;

use App\Repositories\Redes\ProyectoRepository;
use App\Support\Export\SimplePdfBuilder;
use App\Support\Export\SimpleXlsxBuilder;

final class ProyectoExportService
{
    private ProyectoRepository $proyectos;

    public function __construct(?ProyectoRepository $proyectos = null)
    {
        $this->proyectos = $proyectos ?? new ProyectoRepository();
    }

    public function export(array $filters, string $format): array
    {
        $format = strtolower(trim($format));
        if ($format !== 'pdf' && $format !== 'xlsx') {
            $format = 'xlsx';
        }

        $result = $this->proyectos->paginate($filters, 1, 1000);
        $rows = $result['items'];
        $meta = $this->sanitizeFilters($filters);

        if ($format === 'pdf') {
            $body = SimplePdfBuilder::tickets($rows, $meta);
            return [
                'filename'    => 'proyectos-redes-' . date('Ymd') . '.pdf',
                'contentType' => 'application/pdf',
                'body'        => $body,
            ];
        }

        $body = SimpleXlsxBuilder::tickets($rows, $meta);
        return [
            'filename'    => 'proyectos-redes-' . date('Ymd') . '.xlsx',
            'contentType' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'body'        => $body,
        ];
    }

    private function sanitizeFilters(array $filters): array
    {
        $labels = [
            'estado'      => 'Estado',
            'tipo'        => 'Tipo',
            'entidad'     => 'Cliente',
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
