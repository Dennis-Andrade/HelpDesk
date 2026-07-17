<?php
declare(strict_types=1);

namespace App\Services\Shared;

use App\Repositories\Shared\UbicacionesRepository;

final class UbicacionesService
{
    private $repo;

    public function __construct(?UbicacionesRepository $repo = null)
    {
        $this->repo = $repo ?: new UbicacionesRepository();
    }

    public function provincias(): array
    {
        return $this->repo->provincias();
    }

    public function cantones(int $provinciaId): array
    {
        if ($provinciaId <= 0) return [];
        return $this->repo->cantonesPorProvincia($provinciaId);
    }
}
