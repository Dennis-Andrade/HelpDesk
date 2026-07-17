<?php
declare(strict_types=1);

namespace App\Repositories\Redes;

use App\Repositories\BaseRepository;
use PDO;
use RuntimeException;

final class LlamadasRepository extends BaseRepository
{
    private const T_LLAMADAS = 'public.redes_llamadas';

    public function paginate(array $filters, int $page, int $perPage, ?int $userId = null): array
    {
        $page = max(1, $page);
        $perPage = max(5, min(60, $perPage));
        $offset = ($page - 1) * $perPage;

        $params = [];
        $where = $this->buildFilters($filters, $params, $userId);

        $countSql = 'SELECT COUNT(*) AS total FROM ' . self::T_LLAMADAS . ($where !== '' ? ' ' . $where : '');

        try {
            $row = $this->db->fetch($countSql, $params);
        } catch (\Throwable $e) {
            throw new RuntimeException('No se pudo contar el registro de llamadas.', 0, $e);
        }

        $total = $row ? (int)$row['total'] : 0;
        if ($total === 0) {
            return [
                'items' => [],
                'total' => 0,
                'page' => $page,
                'perPage' => $perPage,
            ];
        }

        $params[':limit'] = [$perPage, PDO::PARAM_INT];
        $params[':offset'] = [$offset, PDO::PARAM_INT];

        $sql = 'SELECT l.id, l.tipo_entidad, l.entidad_nombre, l.contacto_nombre, l.contacto_celular, l.contacto_fijo, l.observaciones, l.fecha_llamada, l.fecha_reprogramacion, l.creado_por, l.created_at, l.actualizado_por, l.updated_at, u.nombre_completo AS usuario_nombre'
            . ' FROM ' . self::T_LLAMADAS . ' l'
            . ' LEFT JOIN public.usuarios u ON l.creado_por = u.id_usuario'
            . ($where !== '' ? ' ' . $where : '')
            . ' ORDER BY l.fecha_llamada DESC, l.id DESC'
            . ' LIMIT :limit OFFSET :offset';

        try {
            $items = $this->db->fetchAll($sql, $params);
        } catch (\Throwable $e) {
            throw new RuntimeException('No se pudo obtener el registro de llamadas.', 0, $e);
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
        if ($id <= 0) {
            return null;
        }

        $sql = 'SELECT id, tipo_entidad, entidad_nombre, contacto_nombre, contacto_celular, contacto_fijo, observaciones, fecha_llamada, creado_por, created_at, actualizado_por, updated_at'
            . ' FROM ' . self::T_LLAMADAS
            . ' WHERE id = :id'
            . ' LIMIT 1';

        try {
            $row = $this->db->fetch($sql, [':id' => [$id, PDO::PARAM_INT]]);
        } catch (\Throwable $e) {
            throw new RuntimeException('No se pudo obtener la llamada.', 0, $e);
        }

        return $row ?: null;
    }

    public function create(array $data): int
    {
        $sql = 'INSERT INTO ' . self::T_LLAMADAS . ' (
                tipo_entidad,
                entidad_nombre,
                contacto_nombre,
                contacto_celular,
                contacto_fijo,
                observaciones,
                fecha_llamada,
                fecha_reprogramacion,
                creado_por,
                created_at
            ) VALUES (
                :tipo_entidad,
                :entidad_nombre,
                :contacto_nombre,
                :contacto_celular,
                :contacto_fijo,
                :observaciones,
                :fecha_llamada,
                :fecha_reprogramacion,
                :creado_por,
                NOW()
            ) RETURNING id';

        $params = $this->buildParams($data);

        try {
            $rows = $this->db->execute($sql, $params);
        } catch (\Throwable $e) {
            throw new RuntimeException('No se pudo registrar la llamada.', 0, $e);
        }

        $row = is_array($rows) && isset($rows[0]['id']) ? $rows[0] : null;
        return $row ? (int)$row['id'] : 0;
    }

    public function update(int $id, array $data): void
    {
        $sql = 'UPDATE ' . self::T_LLAMADAS . ' SET
                tipo_entidad = :tipo_entidad,
                entidad_nombre = :entidad_nombre,
                contacto_nombre = :contacto_nombre,
                contacto_celular = :contacto_celular,
                contacto_fijo = :contacto_fijo,
                observaciones = :observaciones,
                fecha_llamada = :fecha_llamada,
                fecha_reprogramacion = :fecha_reprogramacion,
                actualizado_por = :actualizado_por,
                updated_at = NOW()
            WHERE id = :id';

        $params = $this->buildParams($data);
        $params[':actualizado_por'] = [$data['actualizado_por'] ?? null, $this->nullableInt($data['actualizado_por'] ?? null)];
        $params[':id'] = [$id, PDO::PARAM_INT];

        try {
            $this->db->execute($sql, $params);
        } catch (\Throwable $e) {
            throw new RuntimeException('No se pudo actualizar la llamada.', 0, $e);
        }
    }

    public function delete(int $id): void
    {
        try {
            $this->db->execute('DELETE FROM ' . self::T_LLAMADAS . ' WHERE id = :id', [':id' => [$id, PDO::PARAM_INT]]);
        } catch (\Throwable $e) {
            throw new RuntimeException('No se pudo eliminar la llamada.', 0, $e);
        }
    }

    public function listadoEntidades(): array
    {
        $sql = 'SELECT DISTINCT entidad_nombre AS nombre'
            . ' FROM ' . self::T_LLAMADAS
            . ' WHERE entidad_nombre IS NOT NULL AND entidad_nombre <> \''
            . ' ORDER BY entidad_nombre ASC';

        try {
            $rows = $this->db->fetchAll($sql);
        } catch (\Throwable $e) {
            return [];
        }

        $items = [];
        foreach ($rows as $row) {
            if (!isset($row['nombre'])) {
                continue;
            }
            $items[] = (string)$row['nombre'];
        }

        return $items;
    }

    public function listadoTipos(): array
    {
        $sql = 'SELECT DISTINCT tipo_entidad AS nombre'
            . ' FROM ' . self::T_LLAMADAS
            . ' WHERE tipo_entidad IS NOT NULL AND tipo_entidad <> \''
            . ' ORDER BY tipo_entidad ASC';

        try {
            $rows = $this->db->fetchAll($sql);
        } catch (\Throwable $e) {
            return [];
        }

        $items = [];
        foreach ($rows as $row) {
            if (!isset($row['nombre'])) {
                continue;
            }
            $items[] = (string)$row['nombre'];
        }

        return $items;
    }

    private function buildFilters(array $filters, array &$params, ?int $userId = null): string
    {
        $clauses = [];

        if ($userId !== null && $userId > 0) {
            $clauses[] = 'creado_por = :usuario_id';
            $params[':usuario_id'] = [$userId, PDO::PARAM_INT];
        }

        $q = isset($filters['q']) ? trim((string)$filters['q']) : '';
        if ($q !== '') {
            $clauses[] = '(entidad_nombre ILIKE :q OR contacto_nombre ILIKE :q OR contacto_celular ILIKE :q OR contacto_fijo ILIKE :q OR observaciones ILIKE :q OR tipo_entidad ILIKE :q)';
            $params[':q'] = ['%' . $q . '%', PDO::PARAM_STR];
        }

        $desde = isset($filters['desde']) ? trim((string)$filters['desde']) : '';
        if ($desde !== '') {
            $clauses[] = 'fecha_llamada >= :desde';
            $params[':desde'] = [$desde, PDO::PARAM_STR];
        }

        $hasta = isset($filters['hasta']) ? trim((string)$filters['hasta']) : '';
        if ($hasta !== '') {
            $clauses[] = 'fecha_llamada <= :hasta';
            $params[':hasta'] = [$hasta, PDO::PARAM_STR];
        }

        $entidad = isset($filters['entidad']) ? trim((string)$filters['entidad']) : '';
        if ($entidad !== '') {
            $clauses[] = 'entidad_nombre = :entidad';
            $params[':entidad'] = [$entidad, PDO::PARAM_STR];
        }

        $tipo = isset($filters['tipo']) ? trim((string)$filters['tipo']) : '';
        if ($tipo !== '') {
            $clauses[] = 'tipo_entidad = :tipo';
            $params[':tipo'] = [$tipo, PDO::PARAM_STR];
        }

        if (!$clauses) {
            return '';
        }

        return 'WHERE ' . implode(' AND ', $clauses);
    }

    private function buildParams(array $data): array
    {
        return [
            ':tipo_entidad' => [$data['tipo_entidad'], PDO::PARAM_STR],
            ':entidad_nombre' => [$data['entidad_nombre'], PDO::PARAM_STR],
            ':contacto_nombre' => [$data['contacto_nombre'], PDO::PARAM_STR],
            ':contacto_celular' => [$data['contacto_celular'], PDO::PARAM_STR],
            ':contacto_fijo' => [$data['contacto_fijo'], PDO::PARAM_STR],
            ':observaciones' => [$data['observaciones'] ?? null, $this->nullableStr($data['observaciones'] ?? null)],
            ':fecha_llamada' => [$data['fecha_llamada'], PDO::PARAM_STR],
            ':fecha_reprogramacion' => [$data['fecha_reprogramacion'] ?? null, $this->nullableStr($data['fecha_reprogramacion'] ?? null)],
            ':creado_por' => [$data['creado_por'] ?? null, $this->nullableInt($data['creado_por'] ?? null)],
        ];
    }

    private function nullableStr($value): int
    {
        return ($value === null || $value === '') ? PDO::PARAM_NULL : PDO::PARAM_STR;
    }

    private function nullableInt($value): int
    {
        return ($value === null || $value === '' || (int)$value <= 0) ? PDO::PARAM_NULL : PDO::PARAM_INT;
    }

    public function obtenerNotificacionesPendientes(int $userId): array
    {
        if ($userId <= 0) {
            return [];
        }

        $sql = 'SELECT id, tipo_entidad, entidad_nombre, contacto_nombre, contacto_celular, fecha_llamada, fecha_reprogramacion'
            . ' FROM ' . self::T_LLAMADAS
            . ' WHERE creado_por = :usuario_id'
            . ' AND fecha_reprogramacion IS NOT NULL'
            . ' AND fecha_reprogramacion <= NOW()'
            . ' ORDER BY fecha_reprogramacion ASC'
            . ' LIMIT 20';

        try {
            $rows = $this->db->fetchAll($sql, [':usuario_id' => [$userId, PDO::PARAM_INT]]);
        } catch (\Throwable $e) {
            return [];
        }

        return $rows ?: [];
    }
}
