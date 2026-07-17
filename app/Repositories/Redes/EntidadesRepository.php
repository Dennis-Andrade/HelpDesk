<?php
declare(strict_types=1);

namespace App\Repositories\Redes;

use App\Repositories\BaseRepository;
use PDO;
use RuntimeException;

final class EntidadesRepository extends BaseRepository
{
    private const T_ENTIDAD = 'public.cooperativas';
    private const COL_ID = 'id_cooperativa';
    private const COL_NOMBRE = 'nombre';
    private const COL_RUC = 'ruc';
    private const COL_TELEFONO = 'telefono';
    private const COL_EMAIL = 'email';
    private const COL_DIRECCION = 'direccion_calle';
    private const COL_TIPO = 'tipo_entidad';
    private const COL_ACTIVA = 'activa';
    private const COL_CREATED = 'fecha_registro';

    public function search(string $q, int $page, int $perPage, array $filters = []): array
    {
        $page = max(1, $page);
        $perPage = max(1, min(60, $perPage));
        $offset = ($page - 1) * $perPage;

        $q = trim($q);
        $hasQ = $q !== '' ? 1 : 0;
        $qLike = '%' . $q . '%';

        $bindings = [
            ':has_q' => [$hasQ, PDO::PARAM_INT],
            ':q_like' => [$qLike, PDO::PARAM_STR],
        ];

        $conditions = [
            '('
            . ' :has_q = 0'
            . ' OR ('
            . '     unaccent(lower(' . self::COL_NOMBRE . ')) LIKE unaccent(lower(:q_like))'
            . '     OR ' . self::COL_RUC . ' LIKE :q_like'
            . ' )'
            . ')',
        ];

        if (isset($filters['tipo']) && trim((string)$filters['tipo']) !== '') {
            $conditions[] = self::COL_TIPO . ' = :tipo';
            $bindings[':tipo'] = [trim((string)$filters['tipo']), PDO::PARAM_STR];
        }

        if (isset($filters['activa'])) {
            $conditions[] = self::COL_ACTIVA . ' = :activa';
            $bindings[':activa'] = [(bool)$filters['activa'], PDO::PARAM_BOOL];
        }

        $whereSql = implode(' AND ', $conditions);

        $countSql = 'SELECT COUNT(*) AS total FROM ' . self::T_ENTIDAD . ' WHERE ' . $whereSql;

        try {
            $countRow = $this->db->fetch($countSql, $bindings);
        } catch (\Throwable $e) {
            throw new RuntimeException('Error al contar entidades.', 0, $e);
        }

        $total = $countRow ? (int)$countRow['total'] : 0;

        if ($total === 0) {
            return [
                'items' => [],
                'total' => 0,
                'page' => $page,
                'perPage' => $perPage,
            ];
        }

        $sql = 'SELECT
                ' . self::COL_ID . ' AS id,
                ' . self::COL_NOMBRE . ' AS nombre,
                ' . self::COL_RUC . ' AS ruc,
                ' . self::COL_TELEFONO . ' AS telefono,
                ' . self::COL_EMAIL . ' AS email,
                ' . self::COL_DIRECCION . ' AS direccion,
                ' . self::COL_TIPO . ' AS tipo_entidad,
                ' . self::COL_ACTIVA . ' AS activa,
                ' . self::COL_CREATED . ' AS created_at
            FROM ' . self::T_ENTIDAD . '
            WHERE ' . $whereSql . '
            ORDER BY ' . self::COL_NOMBRE . ' ASC
            LIMIT :limit OFFSET :offset';

        $queryParams = $bindings;
        $queryParams[':limit'] = [$perPage, PDO::PARAM_INT];
        $queryParams[':offset'] = [$offset, PDO::PARAM_INT];

        try {
            $items = $this->db->fetchAll($sql, $queryParams);
        } catch (\Throwable $e) {
            throw new RuntimeException('Error al buscar entidades.', 0, $e);
        }

        return [
            'items' => $items,
            'total' => $total,
            'page' => $page,
            'perPage' => $perPage,
        ];
    }

    public function find(int $id): ?array
    {
        $sql = 'SELECT
                ' . self::COL_ID . ' AS id,
                ' . self::COL_NOMBRE . ' AS nombre,
                ' . self::COL_RUC . ' AS ruc,
                ' . self::COL_TELEFONO . ' AS telefono,
                ' . self::COL_EMAIL . ' AS email,
                ' . self::COL_DIRECCION . ' AS direccion,
                ' . self::COL_TIPO . ' AS tipo_entidad,
                ' . self::COL_ACTIVA . ' AS activa,
                ' . self::COL_CREATED . ' AS created_at
            FROM ' . self::T_ENTIDAD . '
            WHERE ' . self::COL_ID . ' = :id
            LIMIT 1';

        try {
            $row = $this->db->fetch($sql, [':id' => [$id, PDO::PARAM_INT]]);
        } catch (\Throwable $e) {
            throw new RuntimeException('Error al obtener la entidad.', 0, $e);
        }

        return $row ?: null;
    }

    public function create(array $d): int
    {
        $sql = 'INSERT INTO ' . self::T_ENTIDAD . ' (
                ' . self::COL_NOMBRE . ',
                ' . self::COL_RUC . ',
                ' . self::COL_TELEFONO . ',
                ' . self::COL_EMAIL . ',
                ' . self::COL_DIRECCION . ',
                ' . self::COL_TIPO . ',
                ' . self::COL_ACTIVA . ',
                ' . self::COL_CREATED . '
            ) VALUES (
                :nombre,
                :ruc,
                :telefono,
                :email,
                :direccion,
                :tipo,
                :activa,
                NOW()
            ) RETURNING ' . self::COL_ID . ' AS id';

        $params = [
            ':nombre' => [$d['nombre'], PDO::PARAM_STR],
            ':ruc' => $this->nullableStringParam($d['ruc'] ?? ''),
            ':telefono' => $this->nullableStringParam($d['telefono'] ?? ''),
            ':email' => $this->nullableStringParam($d['email'] ?? ''),
            ':direccion' => $this->nullableStringParam($d['direccion'] ?? ''),
            ':tipo' => [$d['tipo_entidad'] ?? 'Entidad', PDO::PARAM_STR],
            ':activa' => [isset($d['activa']) ? (bool)$d['activa'] : true, PDO::PARAM_BOOL],
        ];

        try {
            $rows = $this->db->execute($sql, $params);
        } catch (\Throwable $e) {
            throw new RuntimeException('Error al crear la entidad.', 0, $e);
        }

        $row = is_array($rows) && isset($rows[0]) ? $rows[0] : null;
        if (!$row || !isset($row['id'])) {
            throw new RuntimeException('INSERT entidades no devolvió id');
        }

        return (int)$row['id'];
    }

    public function update(int $id, array $d): void
    {
        $sql = 'UPDATE ' . self::T_ENTIDAD . ' SET
                ' . self::COL_NOMBRE . ' = :nombre,
                ' . self::COL_RUC . ' = :ruc,
                ' . self::COL_TELEFONO . ' = :telefono,
                ' . self::COL_EMAIL . ' = :email,
                ' . self::COL_DIRECCION . ' = :direccion,
                ' . self::COL_TIPO . ' = :tipo,
                ' . self::COL_ACTIVA . ' = :activa
            WHERE ' . self::COL_ID . ' = :id';

        $params = [
            ':id' => [$id, PDO::PARAM_INT],
            ':nombre' => [$d['nombre'], PDO::PARAM_STR],
            ':ruc' => $this->nullableStringParam($d['ruc'] ?? ''),
            ':telefono' => $this->nullableStringParam($d['telefono'] ?? ''),
            ':email' => $this->nullableStringParam($d['email'] ?? ''),
            ':direccion' => $this->nullableStringParam($d['direccion'] ?? ''),
            ':tipo' => [$d['tipo_entidad'] ?? 'Cliente', PDO::PARAM_STR],
            ':activa' => [isset($d['activa']) ? (bool)$d['activa'] : true, PDO::PARAM_BOOL],
        ];

        try {
            $this->db->execute($sql, $params);
        } catch (\Throwable $e) {
            throw new RuntimeException('Error al actualizar la entidad.', 0, $e);
        }
    }

    public function totalActivas(): int
    {
        $sql = 'SELECT COUNT(*) AS total FROM ' . self::T_ENTIDAD . ' WHERE ' . self::COL_ACTIVA . ' = true';
        try {
            $row = $this->db->fetch($sql);
        } catch (\Throwable $e) {
            return 0;
        }

        return $row ? (int)$row['total'] : 0;
    }

    public function delete(int $id): void
    {
        $sql = 'DELETE FROM ' . self::T_ENTIDAD . ' WHERE ' . self::COL_ID . ' = :id';
        try {
            $this->db->execute($sql, [':id' => [$id, PDO::PARAM_INT]]);
        } catch (\Throwable $e) {
            throw new RuntimeException('Error al eliminar la entidad.', 0, $e);
        }
    }

    public function listadoActivas(): array
    {
        $sql = 'SELECT
                ' . self::COL_ID . ' AS id,
                ' . self::COL_NOMBRE . ' AS nombre
            FROM ' . self::T_ENTIDAD . '
            WHERE ' . self::COL_ACTIVA . ' = true
            ORDER BY ' . self::COL_NOMBRE . ' ASC';

        try {
            $rows = $this->db->fetchAll($sql);
        } catch (\Throwable $e) {
            throw new RuntimeException('Error al obtener entidades activas.', 0, $e);
        }

        $items = [];
        foreach ($rows as $row) {
            if (!isset($row['id'], $row['nombre'])) {
                continue;
            }
            $items[] = [
                'id' => (int)$row['id'],
                'nombre' => (string)$row['nombre'],
            ];
        }

        return $items;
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
