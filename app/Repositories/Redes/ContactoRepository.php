<?php
declare(strict_types=1);

namespace App\Repositories\Redes;

use App\Repositories\BaseRepository;
use PDO;
use RuntimeException;

final class ContactoRepository extends BaseRepository
{
    private const T_CONTACTO = 'public.redes_contactos';
    private const T_ENTIDAD = 'public.redes_entidades';
    private const COL_ID = 'id';
    private const COL_ENTIDAD_ID = 'id_cooperativa';
    private const COL_ENTIDAD_PK = 'id_cooperativa';
    private const COL_NOMBRE = 'nombre_contacto';
    private const COL_CARGO = 'cargo';
    private const COL_TELEFONO = 'telefono';
    private const COL_EMAIL = 'email';
    private const COL_ACTIVO = 'activo';
    private const COL_CREATED = 'created_at';

    public function todos(): array
    {
        $sql = 'SELECT
                c.' . self::COL_ID . ' AS id,
                c.' . self::COL_ENTIDAD_ID . ' AS entidad_id,
                e.nombre AS entidad_nombre,
                c.' . self::COL_NOMBRE . ' AS nombre,
                c.' . self::COL_CARGO . ' AS cargo,
                c.' . self::COL_TELEFONO . ' AS telefono,
                c.' . self::COL_EMAIL . ' AS email,
                c.' . self::COL_ACTIVO . ' AS activo,
                c.' . self::COL_CREATED . ' AS created_at
            FROM ' . self::T_CONTACTO . ' c
            INNER JOIN ' . self::T_ENTIDAD . ' e ON e.' . self::COL_ENTIDAD_PK . ' = c.' . self::COL_ENTIDAD_ID . '
            WHERE c.' . self::COL_ACTIVO . ' = true
            ORDER BY e.nombre ASC, c.' . self::COL_NOMBRE . ' ASC';

        try {
            $rows = $this->db->fetchAll($sql);
        } catch (\Throwable $e) {
            throw new RuntimeException('Error al obtener todos los contactos.', 0, $e);
        }

        return $rows ?: [];
    }

    public function porEntidad(int $entidadId): array
    {
        if ($entidadId <= 0) {
            return [];
        }

        $sql = 'SELECT
                ' . self::COL_ID . ' AS id,
                ' . self::COL_ENTIDAD_ID . ' AS entidad_id,
                ' . self::COL_NOMBRE . ' AS nombre,
                ' . self::COL_CARGO . ' AS cargo,
                ' . self::COL_TELEFONO . ' AS telefono,
                ' . self::COL_EMAIL . ' AS email,
                ' . self::COL_ACTIVO . ' AS activo,
                ' . self::COL_CREATED . ' AS created_at
            FROM ' . self::T_CONTACTO . '
            WHERE ' . self::COL_ENTIDAD_ID . ' = :entidad_id
                AND ' . self::COL_ACTIVO . ' = true
            ORDER BY ' . self::COL_NOMBRE . ' ASC';

        try {
            $rows = $this->db->fetchAll($sql, [':entidad_id' => [$entidadId, PDO::PARAM_INT]]);
        } catch (\Throwable $e) {
            throw new RuntimeException('Error al obtener contactos por entidad.', 0, $e);
        }

        return $rows ?: [];
    }

    public function find(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }

        $sql = 'SELECT
                c.' . self::COL_ID . ' AS id,
                c.' . self::COL_ENTIDAD_ID . ' AS entidad_id,
                e.nombre AS entidad_nombre,
                c.' . self::COL_NOMBRE . ' AS nombre,
                c.' . self::COL_CARGO . ' AS cargo,
                c.' . self::COL_TELEFONO . ' AS telefono,
                c.' . self::COL_EMAIL . ' AS email,
                c.' . self::COL_ACTIVO . ' AS activo,
                c.' . self::COL_CREATED . ' AS created_at
            FROM ' . self::T_CONTACTO . ' c
            INNER JOIN ' . self::T_ENTIDAD . ' e ON e.' . self::COL_ENTIDAD_PK . ' = c.' . self::COL_ENTIDAD_ID . '
            WHERE c.' . self::COL_ID . ' = :id
            LIMIT 1';

        try {
            $row = $this->db->fetch($sql, [':id' => [$id, PDO::PARAM_INT]]);
        } catch (\Throwable $e) {
            throw new RuntimeException('Error al obtener el contacto.', 0, $e);
        }

        return $row ?: null;
    }

    public function create(array $d): int
    {
        $sql = 'INSERT INTO ' . self::T_CONTACTO . ' (
                ' . self::COL_ENTIDAD_ID . ',
                ' . self::COL_NOMBRE . ',
                ' . self::COL_CARGO . ',
                ' . self::COL_TELEFONO . ',
                ' . self::COL_EMAIL . ',
                ' . self::COL_ACTIVO . ',
                ' . self::COL_CREATED . '
            ) VALUES (
                :entidad_id,
                :nombre,
                :cargo,
                :telefono,
                :email,
                :activo,
                NOW()
            ) RETURNING ' . self::COL_ID . ' AS id';

        $params = [
            ':entidad_id' => [(int)$d['entidad_id'], PDO::PARAM_INT],
            ':nombre' => [$d['nombre'], PDO::PARAM_STR],
            ':cargo' => $this->nullableStringParam($d['cargo'] ?? ''),
            ':telefono' => $this->nullableStringParam($d['telefono'] ?? ''),
            ':email' => $this->nullableStringParam($d['email'] ?? ''),
            ':activo' => [isset($d['activo']) ? (bool)$d['activo'] : true, PDO::PARAM_BOOL],
        ];

        try {
            $rows = $this->db->execute($sql, $params);
        } catch (\Throwable $e) {
            throw new RuntimeException('Error al crear el contacto.', 0, $e);
        }

        $row = is_array($rows) && isset($rows[0]) ? $rows[0] : null;
        if (!$row || !isset($row['id'])) {
            throw new RuntimeException('INSERT contactos no devolvió id');
        }

        return (int)$row['id'];
    }

    public function update(int $id, array $d): void
    {
        $sql = 'UPDATE ' . self::T_CONTACTO . ' SET
                ' . self::COL_ENTIDAD_ID . ' = :entidad_id,
                ' . self::COL_NOMBRE . ' = :nombre,
                ' . self::COL_CARGO . ' = :cargo,
                ' . self::COL_TELEFONO . ' = :telefono,
                ' . self::COL_EMAIL . ' = :email,
                ' . self::COL_ACTIVO . ' = :activo
            WHERE ' . self::COL_ID . ' = :id';

        $params = [
            ':id' => [$id, PDO::PARAM_INT],
            ':entidad_id' => [(int)$d['entidad_id'], PDO::PARAM_INT],
            ':nombre' => [$d['nombre'], PDO::PARAM_STR],
            ':cargo' => $this->nullableStringParam($d['cargo'] ?? ''),
            ':telefono' => $this->nullableStringParam($d['telefono'] ?? ''),
            ':email' => $this->nullableStringParam($d['email'] ?? ''),
            ':activo' => [isset($d['activo']) ? (bool)$d['activo'] : true, PDO::PARAM_BOOL],
        ];

        try {
            $this->db->execute($sql, $params);
        } catch (\Throwable $e) {
            throw new RuntimeException('Error al actualizar el contacto.', 0, $e);
        }
    }

    public function delete(int $id): void
    {
        $sql = 'DELETE FROM ' . self::T_CONTACTO . ' WHERE ' . self::COL_ID . ' = :id';
        try {
            $this->db->execute($sql, [':id' => [$id, PDO::PARAM_INT]]);
        } catch (\Throwable $e) {
            throw new RuntimeException('Error al eliminar el contacto.', 0, $e);
        }
    }

    private function nullableStringParam($value): array
    {
        if ($value === null) {
            return [null, PDO::PARAM_NULL];
        }
        $value = (string)$value;
        if ($value === '') {
            return [null, PDO::PARAM_NULL];
        }
        return [$value, PDO::PARAM_STR];
    }
}
