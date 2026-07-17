<?php
declare(strict_types=1);

namespace App\Controllers\RRHH;

use App\Controllers\Shared\BaseSeguimientoController;
use App\Repositories\Comercial\ContactoRepository;
use App\Repositories\RRHH\SeguimientoRepository;
use App\Repositories\RRHH\TicketRepository;

final class SeguimientoController extends BaseSeguimientoController
{
    public function __construct(
        ?SeguimientoRepository $repo = null,
        ?TicketRepository $tickets = null,
        ?ContactoRepository $contactos = null
    ) {
        $this->repo = $repo ?? new SeguimientoRepository();
        $this->tickets = $tickets ?? new TicketRepository();
        $this->contactos = $contactos ?? new ContactoRepository();
    }

    protected function getModuleName(): string
    {
        return 'RRHH';
    }

    protected function getModuleRoute(): string
    {
        return '/rrhh';
    }

    protected function getViewPath(): string
    {
        return 'rrhh/seguimiento';
    }

    protected function getExtraStyles(): array
    {
        return ['/css/comercial_style/seguimiento-style.css'];
    }

    protected function getExtraScripts(): array
    {
        return [
            '/js/rrhh-seguimiento.js',
            '/js/seguimiento-crud.js'
        ];
    }
}
