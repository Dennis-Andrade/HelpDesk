<?php
declare(strict_types=1);
namespace App\Services\Comercial;
use App\Repositories\Comercial\ProspectoRepository;
use App\Services\Comercial\ActividadEconomicaService;
use App\Services\Shared\ValidationService;
final class CrearProspectoService
{
    private ProspectoRepository $repo;
    private ValidationService $val;
    private ActividadEconomicaService $actividades;
    private BitacoraService $bitacora;
    public function __construct(
        ?ProspectoRepository $repo = null,
        ?ValidationService $val = null,
        ?ActividadEconomicaService $actividades = null,
        ?BitacoraService $bitacora = null
    ) {
        $this->repo = $repo ?? new ProspectoRepository();
        $this->val = $val ?? new ValidationService();
        $this->actividades = $actividades ?? new ActividadEconomicaService();
        $this->bitacora = $bitacora ?? new BitacoraService();
    }
    public function crear(array $input): array
    {
        $v = $this->val->validarProspecto($input);
        if (!$v['ok']) {
            return ['ok' => false, 'errors' => $v['errors'], 'data' => $v['data']];
        }
        $resolved = $this->actividades->resolver($v['data']);
        if (!$resolved['ok']) {
            return ['ok' => false, 'errors' => ['actividad_economica' => $resolved['error']], 'data' => $v['data']];
        }
        $id = $this->repo->create($resolved['data']);
        $nombre = $resolved['data']['nombre'] ?? 'Prospecto';
        $this->bitacora->prospectoCreado($id, $nombre);
        return ['ok' => true, 'id' => $id];
    }
}