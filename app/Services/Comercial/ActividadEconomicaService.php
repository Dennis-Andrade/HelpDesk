<?php
declare(strict_types=1);
namespace App\Services\Comercial;
use App\Repositories\Comercial\ActividadEconomicaRepository;
final class ActividadEconomicaService
{
    private ActividadEconomicaRepository $repo;
    public function __construct(?ActividadEconomicaRepository $repo = null)
    {
        $this->repo = $repo ?? new ActividadEconomicaRepository();
    }
    public function resolver(array $data): array
    {
        $id = isset($data['actividad_economica_id']) ? (int)$data['actividad_economica_id'] : 0;
        $nueva = isset($data['actividad_economica_nueva']) ? trim((string)$data['actividad_economica_nueva']) : '';
        if ($id > 0 || $nueva === '') {
            $data['actividad_economica_nueva'] = null;
            return ['ok' => true, 'data' => $data, 'error' => null];
        }
        try {
            $nuevoId = $this->repo->createIfNotExists($nueva);
        } catch (\Throwable $e) {
            return ['ok' => false, 'data' => $data, 'error' => $e->getMessage()];
        }
        if ($nuevoId <= 0) {
            return ['ok' => false, 'data' => $data, 'error' => 'No se pudo registrar la actividad económica.'];
        }
        $data['actividad_economica_id'] = $nuevoId;
        $data['actividad_economica_nueva'] = null;
        return ['ok' => true, 'data' => $data, 'error' => null];
    }
}