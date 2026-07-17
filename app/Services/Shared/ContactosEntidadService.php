<?php
declare(strict_types=1);

namespace App\Services\Shared;

use App\Repositories\Shared\ContactosEntidadRepository;

final class ContactosEntidadService
{
    private ContactosEntidadRepository $repo;

    public function __construct(?ContactosEntidadRepository $repo = null)
    {
        $this->repo = $repo ?? new ContactosEntidadRepository();
    }

    public function listar(string $modulo, string $tipoEntidad, int $entidadId): array
    {
        return $this->repo->listarPorEntidad($modulo, $tipoEntidad, $entidadId);
    }

    public function guardar(string $modulo, string $tipoEntidad, int $entidadId, string $rol, array $data, ?int $userId = null): int
    {
        $payload = [
            'modulo' => $modulo,
            'tipo_entidad' => $tipoEntidad,
            'entidad_id' => $entidadId,
            'rol' => $rol,
            'nombre' => $data['nombre'] ?? '',
            'telefono' => $data['telefono'] ?? null,
            'correo' => $data['correo'] ?? null,
            'cargo' => $data['cargo'] ?? null,
            'whatsapp' => $data['whatsapp'] ?? null,
            'notas' => $data['notas'] ?? null,
            'creado_por' => $userId,
            'actualizado_por' => $userId,
        ];

        return $this->repo->upsert($payload);
    }

    public function copiarContactos(string $modulo, string $tipoOrigen, int $idOrigen, string $tipoDestino, int $idDestino, ?int $userId = null): void
    {
        if ($idOrigen <= 0 || $idDestino <= 0) {
            return;
        }

        $contactos = $this->repo->listarPorEntidad($modulo, $tipoOrigen, $idOrigen);
        foreach ($contactos as $rol => $contacto) {
            if (!is_array($contacto)) {
                continue;
            }
            $this->guardar($modulo, $tipoDestino, $idDestino, $rol, $contacto, $userId);
        }
    }
}
