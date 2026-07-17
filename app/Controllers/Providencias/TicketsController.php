<?php
declare(strict_types=1);

namespace App\Controllers\Providencias;

use App\Controllers\Shared\BaseTicketController;
use App\Repositories\Providencias\TicketRepository;
use App\Repositories\Providencias\SeguimientoRepository;
use App\Services\Providencias\TicketExportService;

final class TicketsController extends BaseTicketController
{
    private const DEPARTAMENTO_ID = 6;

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
        return 'Providencias';
    }

    protected function getModuleRoute(): string
    {
        return '/providencias';
    }

    protected function getViewPath(): string
    {
        return 'providencias/tickets';
    }

    protected function getTitleSingular(): string
    {
        return 'Requerimiento';
    }

    protected function getTitlePlural(): string
    {
        return 'Requerimientos';
    }

    protected function getDepartamentoId(): int
    {
        return self::DEPARTAMENTO_ID;
    }
}
