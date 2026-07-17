<?php
declare(strict_types=1);

namespace App\Controllers\Contabilidad;

use App\Controllers\Shared\BaseTicketController;
use App\Repositories\Contabilidad\TicketRepository;
use App\Repositories\Contabilidad\SeguimientoRepository;
use App\Services\Contabilidad\TicketExportService;

final class TicketsController extends BaseTicketController
{
    private const DEPARTAMENTO_ID = 2;

    public function __construct(
        ?TicketRepository $repo = null,
        ?TicketExportService $exporter = null,
        ?SeguimientoRepository $seguimientos = null
    ) {
        $this->repo = $repo ?? new TicketRepository();
        $this->exporter = $exporter ?? new TicketExportService($this->repo);
        $this->seguimientos = $seguimientos ?? new SeguimientoRepository();
    }

    protected function getModuleName(): string
    {
        return 'Contabilidad';
    }

    protected function getModuleRoute(): string
    {
        return '/contabilidad';
    }

    protected function getViewPath(): string
    {
        return 'contabilidad/tickets';
    }

    protected function getTitleSingular(): string
    {
        return 'Solicitud';
    }

    protected function getTitlePlural(): string
    {
        return 'Solicitudes';
    }

    protected function getDepartamentoId(): int
    {
        return self::DEPARTAMENTO_ID;
    }
}
