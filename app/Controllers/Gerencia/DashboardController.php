<?php
declare(strict_types=1);

namespace App\Controllers\Gerencia;

use App\Repositories\Gerencia\TicketsRepository;
use function view;

final class DashboardController
{
    private TicketsRepository $repo;

    public function __construct(?TicketsRepository $repo = null)
    {
        $this->repo = $repo ?? new TicketsRepository();
    }

    public function index(): void
    {
        $resumen = $this->repo->resumen();

        view('gerencia/dashboard', [
            'layout' => 'layout_with_topbar',
            'title' => 'Gerencia · Dashboard',
            'resumen' => $resumen,
            'extraStyles' => ['/css/gerencia_style/gerencia.css'],
            'extraScripts' => [],
        ]);
    }
}
