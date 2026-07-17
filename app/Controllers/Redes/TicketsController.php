<?php
declare(strict_types=1);

namespace App\Controllers\Redes;

use App\Controllers\Shared\BaseTicketController;
use App\Repositories\Redes\TicketRepository;
use App\Repositories\Redes\SeguimientoRepository;
use App\Services\Redes\TicketExportService;

final class TicketsController extends BaseTicketController
{
    private const DEPARTAMENTO_ID = 7;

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
        return 'Redes';
    }

    protected function getModuleRoute(): string
    {
        return '/redes';
    }

    protected function getViewPath(): string
    {
        return 'redes/tickets';
    }

    protected function getTitleSingular(): string
    {
        return 'Solicitud de Redes';
    }

    protected function getTitlePlural(): string
    {
        return 'Solicitudes de Redes';
    }

    protected function getDepartamentoId(): int
    {
        return self::DEPARTAMENTO_ID;
    }
}
