<?php
declare(strict_types=1);

namespace App\Controllers\Providencias;

use App\Services\Shared\Breadcrumbs;
use App\Services\Providencias\DashboardService;

final class DashboardController
{
    public function index(): void
    {
        $crumbs = Breadcrumbs::make(array(
            array('href'=>'/providencias', 'label'=>'Providencias'),
            array('label'=>'Dashboard')
        ));

        $service = new DashboardService();
        $error   = null;
        $stats   = array(
            'cards'              => array(),
            'digitadores_estado' => array(),
            'digitadores_tipo'   => array(),
            'tickets_estado'     => array(),
            'mensual'            => array('labels'=>array(), 'counts'=>array())
        );

        try {
            $stats = $service->obtenerEstadisticas();
        } catch (\Throwable $e) {
            $error = 'Error al cargar datos estadísticos: ' . $e->getMessage();
        }

        view('providencias/dashboard/index', array(
            'layout'       => 'layout_with_topbar',
            'title'        => 'Providencias · Dashboard',
            'crumbs'       => $crumbs,
            'stats'        => $stats,
            'error'        => $error,
            'extraStyles'  => array('/css/providencias-dashboard.css'),
            'extraScripts' => array(),
        ));
    }
}
