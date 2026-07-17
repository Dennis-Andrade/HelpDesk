<?php
namespace App\Controllers\Sistemas;

use App\Services\Shared\Breadcrumbs;
use App\Services\Sistemas\DashboardService;

final class DashboardController
{
  public function index(): void
  {
    $crumbs = Breadcrumbs::make([
      ['href' => '/sistemas', 'label' => 'Sistemas'],
      ['label' => 'Dashboard'],
    ]);

    $service = new DashboardService();
    $overview = $service->overview();

    view('sistemas/dashboard/index', [
      'layout' => 'layout_with_topbar',
      'title'   => 'Sistemas · Dashboard',
      'crumbs'  => $crumbs,
      'cards'   => $overview['cards'] ?? [],
      'activity'=> $overview['activity'] ?? ['labels' => [], 'counts' => []],
      'types'   => $overview['types'] ?? ['labels' => [], 'counts' => []],
                'extraStyles'  => [],
            'extraScripts' => [],
        ]);
  }
}
