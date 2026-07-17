<?php
declare(strict_types=1);
namespace App\Services\Comercial;
use App\Repositories\Comercial\ProspectoRepository;
final class EliminarProspectoService
{
    private ProspectoRepository $repo;
    public function __construct(?ProspectoRepository $repo = null)
    {
        $this->repo = $repo ?? new ProspectoRepository();
    }
    public function eliminar(int $id): bool
    {
        return $this->repo->delete($id);
    }
}