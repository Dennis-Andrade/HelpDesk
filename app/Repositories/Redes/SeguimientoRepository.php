<?php
declare(strict_types=1);

namespace App\Repositories\Redes;

use App\Repositories\Shared\BaseSeguimientoRepository;
use PDO;
use RuntimeException;

final class SeguimientoRepository extends BaseSeguimientoRepository
{
    private const ROLE_REDES = 9;

    protected function getTableName(): string
    {
        return 'public.redes_seguimientos';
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
        return 'public.redes_tickets';
    }

    protected function getUsersTableName(): string
    {
        return 'public.usuarios';
    }

    protected function getRoleId(): int
    {
        return self::ROLE_REDES;
    }

    protected function getTipos(): array
    {
        return [
            'Diseño grafico',
            'Publicaciones',
            'Cobertura de eventos',
        ];
    }

    protected function getCanales(): array
    {
        return [
            'Correo',
            'Llamada',
            'Videollamada',
            'WhatsApp',
            'Reunion presencial',
            'Plataforma interna',
            'Otro',
        ];
    }

    public function getStoragePath(): string
    {
        return 'redes/seguimientos';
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

    public function total(): int
    {
        $sql = 'SELECT COUNT(*) AS total FROM ' . $this->getTableName();
        try {
            $row = $this->db->fetch($sql);
        } catch (\Throwable $e) {
            return 0;
        }
        return $row ? (int)$row['total'] : 0;
    }
}
