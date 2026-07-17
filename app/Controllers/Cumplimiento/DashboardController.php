<?php
declare(strict_types=1);

namespace App\Controllers\Cumplimiento;

use App\Services\Cumplimiento\DashboardService;
use App\Services\Shared\Breadcrumbs;
use App\Support\Logger;
use function view;

final class DashboardController
{
    private DashboardService $dashboard;

    public function __construct(?DashboardService $dashboard = null)
    {
        $this->dashboard = $dashboard ?? new DashboardService();
    }

    public function index(): void
    {
        $crumbs = Breadcrumbs::make([
            ['href' => '/cumplimiento', 'label' => 'Cumplimiento'],
            ['label' => 'Dashboard'],
        ]);

        $stats = [
            'cards'        => ['contactos_totales' => 0, 'contactos_activos' => 0],
            'seguimientos' => ['labels' => [], 'counts' => []],
            'tipos'        => [],
        ];
        $error = null;

        try {
            $stats = $this->dashboard->resumen();
        } catch (\Throwable $e) {
            $error = 'No se pudo cargar el resumen del módulo.';
            Logger::error($e, 'Cumplimiento\\DashboardController::index');
        }

        view('cumplimiento/dashboard/index', [
            'title'        => 'Cumplimiento · Dashboard',
            'crumbs'       => $crumbs,
            'stats'        => $stats,
            'error'        => $error,
            'layout'       => 'layout_with_topbar',
            'extraStyles'  => ['/css/cumplimiento.css'],
            'extraScripts' => [],
        ]);
    }
}
