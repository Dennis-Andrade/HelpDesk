<?php
declare(strict_types=1);

namespace App\Controllers\Providencias;

use App\Controllers\Shared\BaseSeguimientoController;
use App\Repositories\Providencias\SeguimientoRepository;
use App\Repositories\Providencias\TicketRepository;
use App\Support\EmptyContactRepository;

final class SeguimientoController extends BaseSeguimientoController
{
    public function __construct(
        ?SeguimientoRepository $repo = null,
        ?TicketRepository $tickets = null,
        $contactos = null
    ) {
        $this->repo = $repo ?? new SeguimientoRepository();
        $this->tickets = $tickets ?? new TicketRepository();
        $this->contactos = $contactos ?? new EmptyContactRepository();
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
        return 'providencias/seguimiento';
    }

    protected function getExtraStyles(): array
    {
        return [
            '/css/providencias-variables.css',
            '/css/comercial_style/seguimiento-style.css'
        ];
    }

    protected function getExtraScripts(): array
    {
        return [
            '/js/seguimiento-filtros.js',
            '/js/providencias-seguimiento.js',
            '/js/seguimiento-crud.js'
        ];
    }
}
