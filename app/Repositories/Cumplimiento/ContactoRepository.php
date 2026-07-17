<?php
declare(strict_types=1);

namespace App\Repositories\Cumplimiento;

use App\Repositories\BaseRepository;
use PDO;
use RuntimeException;
use Throwable;

final class ContactoRepository extends BaseRepository
{
    private const TABLE = 'public.cumplimiento_contactos';
    private const COOPS_TABLE = 'public.cooperativas';

    public function paginate(array $filters, int $page, int $perPage): array
    {
        $page    = max(1, $page);
        $perPage = max(5, min(60, $perPage));
        $offset  = ($page - 1) * $perPage;

        $params = [];
        $where  = $this->buildFilters($filters, $params);

        $countSql = 'SELECT COUNT(*) AS total FROM ' . self::TABLE . ' c'
            . ' INNER JOIN ' . self::COOPS_TABLE . ' coop ON coop.id_cooperativa = c.id_cooperativa'
            . ($where !== '' ? ' ' . $where : '');

        try {
            $row = $this->db->fetch($countSql, $params);
        } catch (Throwable $e) {
            throw new RuntimeException('No se pudo contar la agenda de Cumplimiento.', 0, $e);
        }

        $total = $row ? (int)$row['total'] : 0;
        if ($total === 0) {
            return [
                'items'   => [],
                'total'   => 0,
                'page'    => $page,
                'perPage' => $perPage,
            ];
        }

        $params[':limit']  = [$perPage, PDO::PARAM_INT];
        $params[':offset'] = [$offset, PDO::PARAM_INT];

        $sql = 'SELECT c.id, c.id_cooperativa, c.nombre, c.cargo, c.telefono, c.email, c.canal,'
            . ' c.notas, c.activo, c.created_at, c.updated_at, coop.nombre AS cooperativa'
            . ' FROM ' . self::TABLE . ' c'
            . ' INNER JOIN ' . self::COOPS_TABLE . ' coop ON coop.id_cooperativa = c.id_cooperativa'
            . ($where !== '' ? ' ' . $where : '')
            . ' ORDER BY c.nombre ASC LIMIT :limit OFFSET :offset';

        try {
            $rows = $this->db->fetchAll($sql, $params);
        } catch (Throwable $e) {
            throw new RuntimeException('No se pudo obtener la agenda de Cumplimiento.', 0, $e);
        }

        return [
            'items'   => array_map([$this, 'mapRow'], $rows),
            'total'   => $total,
            'page'    => $page,
            'perPage' => $perPage,
        ];
    }

    public function listadoEntidades(): array
    {
        $sql = 'SELECT id_cooperativa AS id, nombre FROM ' . self::COOPS_TABLE
            . ' WHERE activa = true ORDER BY nombre ASC';

        try {
            $rows = $this->db->fetchAll($sql);
        } catch (Throwable $e) {
            throw new RuntimeException('No se pudieron obtener las entidades.', 0, $e);
        }

        $items = [];
        foreach ($rows as $row) {
            if (!isset($row['id'], $row['nombre'])) {
                continue;
            }
            $items[] = [
                'id'     => (int)$row['id'],
                'nombre' => (string)$row['nombre'],
            ];
        }

        return $items;
    }

    public function todos(): array
    {
        $sql = 'SELECT c.id, c.nombre, coop.nombre AS cooperativa'
            . ' FROM ' . self::TABLE . ' c'
            . ' INNER JOIN ' . self::COOPS_TABLE . ' coop ON coop.id_cooperativa = c.id_cooperativa'
            . ' WHERE c.activo = true'
            . ' ORDER BY coop.nombre ASC, c.nombre ASC';

        $rows = $this->db->fetchAll($sql);

        $items = [];
        foreach ($rows as $row) {
            if (!isset($row['id'], $row['nombre'])) {
                continue;
            }
            $items[] = [
                'id'          => (int)$row['id'],
                'nombre'      => (string)$row['nombre'],
                'cooperativa' => isset($row['cooperativa']) ? (string)$row['cooperativa'] : '',
            ];
        }

        return $items;
    }

    public function suggest(string $term, int $limit = 8): array
    {
        $term = trim($term);
        if ($term === '') {
            return [];
        }
        $limit = max(1, min(20, $limit));

        $sql = 'SELECT c.id, c.nombre, c.cargo, c.telefono, c.email, coop.nombre AS cooperativa'
            . ' FROM ' . self::TABLE . ' c'
            . ' INNER JOIN ' . self::COOPS_TABLE . ' coop ON coop.id_cooperativa = c.id_cooperativa'
            . ' WHERE c.activo = true'
            . ' AND (unaccent(lower(c.nombre)) LIKE unaccent(lower(:q))'
            . '      OR unaccent(lower(coop.nombre)) LIKE unaccent(lower(:q))'
            . '      OR COALESCE(c.email, \'\') ILIKE :q)'
            . ' ORDER BY c.nombre ASC LIMIT :limit';

        $params = [
            ':q'     => ['%' . $term . '%', PDO::PARAM_STR],
            ':limit' => [$limit, PDO::PARAM_INT],
        ];

        try {
            $rows = $this->db->fetchAll($sql, $params);
        } catch (Throwable $e) {
            throw new RuntimeException('No se pudieron obtener sugerencias de contactos.', 0, $e);
        }

        return array_map([$this, 'mapRow'], $rows);
    }

    public function find(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }

        $sql = 'SELECT c.id, c.id_cooperativa, c.nombre, c.cargo, c.telefono, c.email, c.canal,'
            . ' c.notas, c.activo, c.created_at, c.updated_at, coop.nombre AS cooperativa'
            . ' FROM ' . self::TABLE . ' c'
            . ' INNER JOIN ' . self::COOPS_TABLE . ' coop ON coop.id_cooperativa = c.id_cooperativa'
            . ' WHERE c.id = :id';

        try {
            $row = $this->db->fetch($sql, [':id' => [$id, PDO::PARAM_INT]]);
        } catch (Throwable $e) {
            throw new RuntimeException('No se pudo obtener el contacto solicitado.', 0, $e);
        }

        return $row ? $this->mapRow($row) : null;
    }

    public function create(array $data): int
    {
        $sql = 'INSERT INTO ' . self::TABLE . ' (
                id_cooperativa,
                nombre,
                cargo,
                telefono,
                email,
                canal,
                notas,
                activo,
                creado_por,
                created_at
            ) VALUES (
                :id_cooperativa,
                :nombre,
                :cargo,
                :telefono,
                :email,
                :canal,
                :notas,
                :activo,
                :creado_por,
                NOW()
            ) RETURNING id';

        $params = [
            ':id_cooperativa' => [$data['id_cooperativa'], PDO::PARAM_INT],
            ':nombre'         => [$data['nombre'], PDO::PARAM_STR],
            ':cargo'          => [$data['cargo'] ?? null, $this->nullableStr($data['cargo'] ?? null)],
            ':telefono'       => [$data['telefono'] ?? null, $this->nullableStr($data['telefono'] ?? null)],
            ':email'          => [$data['email'] ?? null, $this->nullableStr($data['email'] ?? null)],
            ':canal'          => [$data['canal'] ?? null, $this->nullableStr($data['canal'] ?? null)],
            ':notas'          => [$data['notas'] ?? null, $this->nullableStr($data['notas'] ?? null)],
            ':activo'         => [isset($data['activo']) ? (bool)$data['activo'] : true, PDO::PARAM_BOOL],
            ':creado_por'     => [$data['creado_por'] ?? null, $this->nullableInt($data['creado_por'] ?? null)],
        ];

        try {
            $rows = $this->db->execute($sql, $params);
        } catch (Throwable $e) {
            throw new RuntimeException('No se pudo registrar el contacto de Cumplimiento.', 0, $e);
        }

        $row = is_array($rows) && isset($rows[0]['id']) ? $rows[0] : null;
        return $row ? (int)$row['id'] : 0;
    }

    public function update(int $id, array $data): void
    {
        $sql = 'UPDATE ' . self::TABLE . ' SET
                id_cooperativa = :id_cooperativa,
                nombre = :nombre,
                cargo = :cargo,
                telefono = :telefono,
                email = :email,
                canal = :canal,
                notas = :notas,
                activo = :activo,
                actualizado_por = :actualizado_por,
                updated_at = NOW()
            WHERE id = :id';

        $params = [
            ':id_cooperativa' => [$data['id_cooperativa'], PDO::PARAM_INT],
            ':nombre'         => [$data['nombre'], PDO::PARAM_STR],
            ':cargo'          => [$data['cargo'] ?? null, $this->nullableStr($data['cargo'] ?? null)],
            ':telefono'       => [$data['telefono'] ?? null, $this->nullableStr($data['telefono'] ?? null)],
            ':email'          => [$data['email'] ?? null, $this->nullableStr($data['email'] ?? null)],
            ':canal'          => [$data['canal'] ?? null, $this->nullableStr($data['canal'] ?? null)],
            ':notas'          => [$data['notas'] ?? null, $this->nullableStr($data['notas'] ?? null)],
            ':activo'         => [isset($data['activo']) ? (bool)$data['activo'] : true, PDO::PARAM_BOOL],
            ':actualizado_por'=> [$data['actualizado_por'] ?? null, $this->nullableInt($data['actualizado_por'] ?? null)],
            ':id'             => [$id, PDO::PARAM_INT],
        ];

        try {
            $this->db->execute($sql, $params);
        } catch (Throwable $e) {
            throw new RuntimeException('No se pudo actualizar el contacto.', 0, $e);
        }
    }

    public function delete(int $id): void
    {
        $sql = 'UPDATE ' . self::TABLE . ' SET activo = false, updated_at = NOW() WHERE id = :id';
        try {
            $this->db->execute($sql, [':id' => [$id, PDO::PARAM_INT]]);
        } catch (Throwable $e) {
            throw new RuntimeException('No se pudo desactivar el contacto.', 0, $e);
        }
    }

    private function mapRow(array $row): array
    {
        return [
            'id'             => isset($row['id']) ? (int)$row['id'] : 0,
            'id_cooperativa' => isset($row['id_cooperativa']) ? (int)$row['id_cooperativa'] : null,
            'cooperativa'    => isset($row['cooperativa']) ? (string)$row['cooperativa'] : null,
            'nombre'         => isset($row['nombre']) ? (string)$row['nombre'] : '',
            'cargo'          => isset($row['cargo']) ? (string)$row['cargo'] : '',
            'telefono'       => isset($row['telefono']) ? (string)$row['telefono'] : '',
            'email'          => isset($row['email']) ? (string)$row['email'] : '',
            'canal'          => isset($row['canal']) ? (string)$row['canal'] : '',
            'notas'          => isset($row['notas']) ? (string)$row['notas'] : '',
            'activo'         => isset($row['activo']) ? (bool)$row['activo'] : true,
            'created_at'     => isset($row['created_at']) ? (string)$row['created_at'] : null,
            'updated_at'     => isset($row['updated_at']) ? (string)$row['updated_at'] : null,
        ];
    }

    private function buildFilters(array $filters, array &$params): string
    {
        $conditions = [];

        $q = isset($filters['q']) ? trim((string)$filters['q']) : '';
        if ($q !== '') {
            $conditions[] = '('
                . 'unaccent(lower(c.nombre)) LIKE unaccent(lower(:q))'
                . ' OR unaccent(lower(coop.nombre)) LIKE unaccent(lower(:q))'
                . ' OR COALESCE(c.email, \'\') ILIKE :q'
                . ' OR COALESCE(c.cargo, \'\') ILIKE :q'
                . ')';
            $params[':q'] = ['%' . $q . '%', PDO::PARAM_STR];
        }

        $coop = isset($filters['coop']) ? (int)$filters['coop'] : 0;
        if ($coop > 0) {
            $conditions[] = 'c.id_cooperativa = :coop';
            $params[':coop'] = [$coop, PDO::PARAM_INT];
        }

        $estado = isset($filters['estado']) ? trim((string)$filters['estado']) : '';
        if ($estado === 'activos') {
            $conditions[] = 'c.activo = true';
        } elseif ($estado === 'inactivos') {
            $conditions[] = 'c.activo = false';
        }

        return $conditions ? ' WHERE ' . implode(' AND ', $conditions) : '';
    }

    private function nullableStr($value): int
    {
        return ($value === null || $value === '') ? PDO::PARAM_NULL : PDO::PARAM_STR;
    }

    private function nullableInt($value): int
    {
        return ($value === null || $value === '' || (int)$value <= 0) ? PDO::PARAM_NULL : PDO::PARAM_INT;
    }
}
