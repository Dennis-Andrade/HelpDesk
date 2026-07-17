<?php
declare(strict_types=1);

namespace App\Controllers\RRHH;

use App\Repositories\RRHH\DashboardRepository;
use App\Services\Shared\Breadcrumbs;
use RuntimeException;
use function view;

final class DashboardController
{
    private DashboardRepository $repo;

    public function __construct(?DashboardRepository $repo = null)
    {
        $this->repo = $repo ?? new DashboardRepository();
    }

    public function index(): void
    {
        try {
            $stats = $this->repo->getEstadisticas();
        } catch (RuntimeException $e) {
            $stats = [];
            $error = 'Error al cargar las estadísticas: ' . $e->getMessage();
        }

        $crumbs = Breadcrumbs::make([
            ['href' => '/rrhh', 'label' => 'Recursos Humanos'],
            ['label' => 'Dashboard'],
        ]);

        view('rrhh/dashboard/index', [
            'layout'       => 'layout_with_topbar',
            'title'        => 'RRHH · Dashboard',
            'crumbs'       => $crumbs,
            'stats'        => $stats,
            'error'        => $error ?? null,
            'styles'  => ['/css/cumplimiento.css'],
            'scripts' => [],
        ]);
    }
}
