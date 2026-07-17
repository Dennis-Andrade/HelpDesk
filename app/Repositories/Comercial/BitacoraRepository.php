<?php
declare(strict_types=1);
namespace App\Repositories\Comercial;
use App\Repositories\BaseRepository;
use PDO;
use RuntimeException;
final class BitacoraRepository extends BaseRepository
{
    private const TABLE = 'public.comercial_bitacora';
    private const USERS = 'public.usuarios';
    private const PROSPECTOS = 'public.comercial_prospectos';
    private const ENTIDADES = 'public.cooperativas';
    public function registrar(array $data): int
    {
        $sql = 'INSERT INTO ' . self::TABLE . ' (
            usuario_id,
            accion,
            modulo,
            entidad_tipo,
            entidad_id,
            entidad_nombre,
            descripcion,
            datos_adicionales,
            ip_address,
            created_at
        ) VALUES (
            :usuario_id,
            :accion,
            :modulo,
            :entidad_tipo,
            :entidad_id,
            :entidad_nombre,
            :descripcion,
            :datos_adicionales,
            :ip_address,
            NOW()
        ) RETURNING id';
        $params = [
            ':usuario_id' => [$data['usuario_id'] ?? null, $this->nullableInt($data['usuario_id'] ?? null)],
            ':accion' => [$data['accion'] ?? '', PDO::PARAM_STR],
            ':modulo' => [$data['modulo'] ?? 'comercial', PDO::PARAM_STR],
            ':entidad_tipo' => [$data['entidad_tipo'] ?? null, $this->nullableStr($data['entidad_tipo'] ?? null)],
            ':entidad_id' => [$data['entidad_id'] ?? null, $this->nullableInt($data['entidad_id'] ?? null)],
            ':entidad_nombre' => [$data['entidad_nombre'] ?? null, $this->nullableStr($data['entidad_nombre'] ?? null)],
            ':descripcion' => [$data['descripcion'] ?? '', PDO::PARAM_STR],
            ':datos_adicionales' => [$data['datos_adicionales'] ?? null, $this->nullableStr($data['datos_adicionales'] ?? null)],
            ':ip_address' => [$data['ip_address'] ?? null, $this->nullableStr($data['ip_address'] ?? null)],
        ];
        try {
            $rows = $this->db->execute($sql, $params);
        } catch (\Throwable $e) {
            throw new RuntimeException('No se pudo registrar la actividad en la bitácora.', 0, $e);
        }
        $row = is_array($rows) && isset($rows[0]['id']) ? $rows[0] : null;
        return $row ? (int)$row['id'] : 0;
    }
    public function listar(array $filters, int $limit = 50, int $offset = 0): array
    {
        $bindings = [];
        $where = $this->buildFilters($filters, $bindings);
        $bindings[':limit'] = [$limit, PDO::PARAM_INT];
        $bindings[':offset'] = [$offset, PDO::PARAM_INT];
        $sql = 'SELECT
                b.id,
                b.usuario_id,
                u.nombre_completo AS usuario_nombre,
                b.accion,
                b.modulo,
                b.entidad_tipo,
                b.entidad_id,
                b.entidad_nombre,
                b.descripcion,
                b.datos_adicionales,
                b.ip_address,
                b.created_at
            FROM ' . self::TABLE . ' b
            LEFT JOIN ' . self::USERS . ' u ON u.id_usuario = b.usuario_id'
            . ($where !== '' ? ' ' . $where : '') . '
            ORDER BY b.created_at DESC
            LIMIT :limit OFFSET :offset';
        try {
            $rows = $this->db->fetchAll($sql, $bindings);
        } catch (\Throwable $e) {
            throw new RuntimeException('No se pudo obtener la bitácora.', 0, $e);
        }
        return array_map([$this, 'mapRow'], $rows);
    }
    public function contarTotal(array $filters): int
    {
        $bindings = [];
        $where = $this->buildFilters($filters, $bindings);
        $sql = 'SELECT COUNT(*) AS total FROM ' . self::TABLE . ' b'
            . ($where !== '' ? ' ' . $where : '');
        try {
            $row = $this->db->fetch($sql, $bindings);
        } catch (\Throwable $e) {
            return 0;
        }
        return $row ? (int)$row['total'] : 0;
    }
    public function listarPorEntidad(string $entidadTipo, int $entidadId, int $limit = 20): array
    {
        if ($entidadId <= 0) {
            return [];
        }
        $sql = 'SELECT
                b.id,
                b.usuario_id,
                u.nombre_completo AS usuario_nombre,
                b.accion,
                b.modulo,
                b.entidad_tipo,
                b.entidad_id,
                b.entidad_nombre,
                b.descripcion,
                b.created_at
            FROM ' . self::TABLE . ' b
            LEFT JOIN ' . self::USERS . ' u ON u.id_usuario = b.usuario_id
            WHERE b.entidad_tipo = :entidad_tipo AND b.entidad_id = :entidad_id
            ORDER BY b.created_at DESC
            LIMIT :limit';
        try {
            $rows = $this->db->fetchAll($sql, [
                ':entidad_tipo' => [$entidadTipo, PDO::PARAM_STR],
                ':entidad_id' => [$entidadId, PDO::PARAM_INT],
                ':limit' => [$limit, PDO::PARAM_INT],
            ]);
        } catch (\Throwable $e) {
            return [];
        }
        return array_map([$this, 'mapRow'], $rows);
    }
    private function buildFilters(array $filters, array &$bindings): string
    {
        $conditions = [];
        if (!empty($filters['id'])) {
            $conditions[] = 'b.id = :id';
            $bindings[':id'] = [(int)$filters['id'], PDO::PARAM_INT];
        }
        if (!empty($filters['usuario_id'])) {
            $conditions[] = 'b.usuario_id = :usuario_id';
            $bindings[':usuario_id'] = [(int)$filters['usuario_id'], PDO::PARAM_INT];
        }
        if (!empty($filters['accion'])) {
            $conditions[] = 'b.accion = :accion';
            $bindings[':accion'] = [$filters['accion'], PDO::PARAM_STR];
        }
        if (!empty($filters['modulo'])) {
            $conditions[] = 'b.modulo = :modulo';
            $bindings[':modulo'] = [$filters['modulo'], PDO::PARAM_STR];
        }
        if (!empty($filters['entidad_tipo'])) {
            $conditions[] = 'b.entidad_tipo = :entidad_tipo';
            $bindings[':entidad_tipo'] = [$filters['entidad_tipo'], PDO::PARAM_STR];
        }
        if (!empty($filters['desde'])) {
            $conditions[] = 'b.created_at >= :desde';
            $bindings[':desde'] = [$filters['desde'], PDO::PARAM_STR];
        }
        if (!empty($filters['hasta'])) {
            $conditions[] = 'b.created_at <= :hasta';
            $bindings[':hasta'] = [$filters['hasta'], PDO::PARAM_STR];
        }
        if (!empty($filters['q'])) {
            $conditions[] = '(b.descripcion ILIKE :q OR b.entidad_nombre ILIKE :q OR u.nombre_completo ILIKE :q)';
            $bindings[':q'] = ['%' . $filters['q'] . '%', PDO::PARAM_STR];
        }
        return $conditions ? ' WHERE ' . implode(' AND ', $conditions) : '';
    }
    private function mapRow(array $row): array
    {
        return [
            'id' => isset($row['id']) ? (int)$row['id'] : 0,
            'usuario_id' => isset($row['usuario_id']) ? (int)$row['usuario_id'] : null,
            'usuario_nombre' => isset($row['usuario_nombre']) ? (string)$row['usuario_nombre'] : '',
            'accion' => isset($row['accion']) ? (string)$row['accion'] : '',
            'modulo' => isset($row['modulo']) ? (string)$row['modulo'] : '',
            'entidad_tipo' => isset($row['entidad_tipo']) ? (string)$row['entidad_tipo'] : '',
            'entidad_id' => isset($row['entidad_id']) ? (int)$row['entidad_id'] : null,
            'entidad_nombre' => isset($row['entidad_nombre']) ? (string)$row['entidad_nombre'] : '',
            'descripcion' => isset($row['descripcion']) ? (string)$row['descripcion'] : '',
            'datos_adicionales' => isset($row['datos_adicionales']) ? (string)$row['datos_adicionales'] : '',
            'ip_address' => isset($row['ip_address']) ? (string)$row['ip_address'] : '',
            'created_at' => isset($row['created_at']) ? (string)$row['created_at'] : '',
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
}