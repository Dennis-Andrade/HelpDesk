<?php
declare(strict_types=1);

namespace App\Repositories\RRHH;

use App\Repositories\Shared\BaseSeguimientoRepository;
use PDO;
use RuntimeException;

final class SeguimientoRepository extends BaseSeguimientoRepository
{
    private const ROLE_RRHH = 8;

    protected function getTableName(): string
    {
        return 'public.rrhh_seguimientos';
    }

    protected function getCoopsTableName(): string
    {
        return 'public.cooperativas';
    }

    protected function getContactsTableName(): string
    {
        return 'public.contactos_cooperativa';
    }

    protected function getContactsPkColumn(): string
    {
        return 'id_contacto';
    }

    protected function getTicketsTableName(): string
    {
        return 'public.rrhh_tickets';
    }

    protected function getUsersTableName(): string
    {
        return 'public.usuarios';
    }

    protected function getRoleId(): int
    {
        return self::ROLE_RRHH;
    }

    protected function getTipos(): array
    {
        return [
            'Capacitacion',
            'Evaluacion de desempeno',
            'Reunion',
            'Seguimiento',
            'Permiso',
            'Vacaciones',
            'Otro',
        ];
    }

    protected function getCanales(): array
    {
        return [
            'Presencial',
            'Correo',
            'Llamada',
            'WhatsApp',
            'Videollamada',
            'Otro',
        ];
    }

    public function getStoragePath(): string
    {
        return 'rrhh/seguimientos';
    }

    public function contactosPorEntidad(int $entidadId): array
    {
        if ($entidadId <= 0) {
            return [];
        }

        $sql = 'SELECT id_contacto AS id, nombre_contacto AS nombre, telefono, email'
            . ' FROM ' . $this->getContactsTableName()
            . ' WHERE id_cooperativa = :id AND activo = true'
            . ' ORDER BY nombre_contacto ASC';

        try {
            $rows = $this->db->fetchAll($sql, [':id' => [$entidadId, PDO::PARAM_INT]]);
        } catch (\Throwable $e) {
            throw new RuntimeException('No se pudieron obtener los contactos de la entidad.', 0, $e);
        }

        $items = [];
        foreach ($rows as $row) {
            if (!isset($row['id'], $row['nombre'])) {
                continue;
            }
            $items[] = [
                'id'       => (int)$row['id'],
                'nombre'   => (string)$row['nombre'],
                'telefono' => isset($row['telefono']) ? (string)$row['telefono'] : null,
                'email'    => isset($row['email']) ? (string)$row['email'] : null,
            ];
        }

        return $items;
    }

    public function contactoPorId(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }

        $sql = 'SELECT id_contacto AS id, nombre_contacto AS nombre, telefono, email'
            . ' FROM ' . $this->getContactsTableName()
            . ' WHERE id_contacto = :id';

        try {
            $row = $this->db->fetch($sql, [':id' => [$id, PDO::PARAM_INT]]);
        } catch (\Throwable $e) {
            throw new RuntimeException('No se pudo obtener el contacto seleccionado.', 0, $e);
        }

        return $row ?: null;
    }
}
