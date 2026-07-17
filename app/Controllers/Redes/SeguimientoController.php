<?php
declare(strict_types=1);

namespace App\Controllers\Redes;

use App\Controllers\Shared\BaseSeguimientoController;
use App\Repositories\Comercial\ContactoRepository;
use App\Repositories\Redes\SeguimientoRepository;
use App\Repositories\Redes\TicketRepository;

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
        return 'Redes';
    }

    protected function getModuleRoute(): string
    {
        return '/redes';
    }

    protected function getViewPath(): string
    {
        return 'redes/seguimiento';
    }

    protected function getExtraStyles(): array
    {
        return [
            '/css/comercial_style/seguimiento-style.css',
            '/css/redes-seguimiento-modal.css',
        ];
    }

    protected function getExtraScripts(): array
    {
        return [
            '/js/redes-seguimiento.js',
            '/js/redes-seguimiento-modal.js'
        ];
    }
}
