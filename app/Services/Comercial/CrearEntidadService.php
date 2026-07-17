<?php
declare(strict_types=1);
namespace App\Services\Comercial;
use App\Repositories\Comercial\EntidadRepository;
use App\Repositories\Comercial\ProspectoRepository;
use App\Services\Shared\ContactoSyncService;
use App\Services\Shared\ValidationService;
final class CrearEntidadService
{
    private EntidadRepository $repo;
    private ValidationService $val;
    private ProspectoRepository $prospectoRepo;
    private ContactoSyncService $contactoSync;
    public function __construct(
        ?EntidadRepository $repo = null,
        ?ValidationService $val = null,
        ?ProspectoRepository $prospectoRepo = null,
        ?ContactoSyncService $contactoSync = null
    ) {
        $this->repo = $repo ?? new EntidadRepository();
        $this->val = $val ?? new ValidationService();
        $this->prospectoRepo = $prospectoRepo ?? new ProspectoRepository();
        $this->contactoSync = $contactoSync ?? new ContactoSyncService();
    }
    public function crear(array $input, ?int $prospectoId = null, ?int $userId = null): array
    {
        $v = $this->val->validarEntidad($input);
        if (!$v['ok']) {
            return ['ok' => false, 'errors' => $v['errors'], 'data' => $v['data']];
        }
        $id = $this->repo->create($v['data']);
        $contactosResult = null;
        if ($prospectoId !== null && $prospectoId > 0 && $id > 0) {
            $contactosResult = $this->sincronizarContactosDeProspecto($id, $prospectoId, $userId);
        }
        return [
            'ok' => true,
            'id' => $id,
            'contactos' => $contactosResult,
        ];
    }
    public function crearDesdeProspecto(int $prospectoId, array $overrides = [], ?int $userId = null): array
    {
        $prospecto = $this->prospectoRepo->find($prospectoId);
        if ($prospecto === null) {
            return ['ok' => false, 'errors' => ['prospecto' => 'Prospecto no encontrado']];
        }
        $entidadData = $this->mapearProspectoAEntidad($prospecto, $overrides);
        return $this->crear($entidadData, $prospectoId, $userId);
    }
    public function sincronizarContactosDeProspecto(int $idCooperativa, int $prospectoId, ?int $userId = null): ?array
    {
        $prospecto = $this->prospectoRepo->find($prospectoId);
        if ($prospecto === null) {
            return null;
        }
        $contactoNombre = trim((string)($prospecto['contacto_nombre'] ?? ''));
        if ($contactoNombre === '') {
            return null;
        }
        return $this->contactoSync->sincronizarContactoDeProspecto($idCooperativa, $prospecto, $userId);
    }
    private function mapearProspectoAEntidad(array $prospecto, array $overrides): array
    {
        $data = [
            'nombre' => $prospecto['nombre'] ?? '',
            'nit' => $prospecto['ruc'] ?? null,
            'telefono_fijo' => $prospecto['telefono_fijo'] ?? null,
            'telefono_movil' => $prospecto['telefono_movil'] ?? null,
            'email' => $prospecto['correo_empresarial'] ?? ($prospecto['correo'] ?? null),
            'provincia_id' => $prospecto['provincia_id'] ?? null,
            'canton_id' => $prospecto['canton_id'] ?? null,
            'tipo_entidad' => $prospecto['tipo_entidad'] ?? 'cooperativa',
            'id_segmento' => $prospecto['segmento_id'] ?? null,
            'grupo_entidad' => $prospecto['grupo_entidad'] ?? null,
            'red' => $prospecto['red'] ?? null,
            'activa' => true,
        ];
        return array_merge($data, $overrides);
    }
}