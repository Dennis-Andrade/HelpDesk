<?php
declare(strict_types=1);

namespace App\Controllers\Shared;

use App\Services\Shared\UbicacionesService;

final class UbicacionesController
{
    private $svc;

    public function __construct()
    {
        $this->svc = new UbicacionesService();
    }

    public function cantones(): void
    {
        $prov = (int)($_GET['provincia_id'] ?? 0);
        $data = $prov > 0 ? $this->svc->cantones($prov) : [];
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data);
    }
}
