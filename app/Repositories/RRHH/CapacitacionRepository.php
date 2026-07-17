<?php
declare(strict_types=1);

namespace App\Repositories\RRHH;

use App\Repositories\BaseRepository;
use PDO;
use RuntimeException;
use Throwable;

final class CapacitacionRepository extends BaseRepository
{
    private const TABLE = 'public.rrhh_capacitaciones';
    private const EMPLEADOS_TABLE = 'public.rrhh_empleados';

    public function paginate(array $filters, int $page, int $perPage): array
    {
        $page    = max(1, $page);
        $perPage = max(5, min(60, $perPage));
        $offset  = ($page - 1) * $perPage;

        $params = [];
        $where  = $this->buildFilters($filters, $params);

        $countSql = 'SELECT COUNT(*) AS total FROM ' . self::TABLE . ' c'
            . ' INNER JOIN ' . self::EMPLEADOS_TABLE . ' e ON e.id = c.empleado_id'
            . ($where !== '' ? ' ' . $where : '');

        try {
            $row = $this->db->fetch($countSql, $params);
        } catch (Throwable $e) {
            throw new RuntimeException('No se pudo contar las capacitaciones.', 0, $e);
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

        $sql = 'SELECT c.id, c.empleado_id, c.fecha_registro, c.asunto, c.descripcion,'
            . ' c.duracion_horas, c.institucion, c.certificado_obtenido, c.documento_archivo,'
            . ' c.created_at, e.nombre_completo AS empleado_nombre, e.identificacion AS empleado_identificacion'
            . ' FROM ' . self::TABLE . ' c'
            . ' INNER JOIN ' . self::EMPLEADOS_TABLE . ' e ON e.id = c.empleado_id'
            . ($where !== '' ? ' ' . $where : '')
            . ' ORDER BY c.fecha_registro DESC, c.id DESC'
            . ' LIMIT :limit OFFSET :offset';

        try {
            $rows = $this->db->fetchAll($sql, $params);
        } catch (Throwable $e) {
            throw new RuntimeException('No se pudieron obtener las capacitaciones.', 0, $e);
        }

        return [
            'items'   => array_map([$this, 'mapRow'], $rows),
            'total'   => $total,
            'page'    => $page,
            'perPage' => $perPage,
        ];
    }

    public function findByEmpleado(int $empleadoId, int $limit = 50): array
    {
        $sql = 'SELECT c.id, c.empleado_id, c.fecha_registro, c.asunto, c.descripcion,'
            . ' c.duracion_horas, c.institucion, c.certificado_obtenido, c.documento_archivo, c.created_at'
            . ' FROM ' . self::TABLE . ' c'
            . ' WHERE c.empleado_id = :empleado_id'
            . ' ORDER BY c.fecha_registro DESC, c.id DESC'
            . ' LIMIT :limit';

        $params = [
            ':empleado_id' => [$empleadoId, PDO::PARAM_INT],
            ':limit'       => [$limit, PDO::PARAM_INT],
        ];

        try {
            $rows = $this->db->fetchAll($sql, $params);
        } catch (Throwable $e) {
            throw new RuntimeException('No se pudieron obtener las capacitaciones del empleado.', 0, $e);
        }

        return array_map([$this, 'mapRow'], $rows);
    }

    public function find(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }

        $sql = 'SELECT c.id, c.empleado_id, c.fecha_registro, c.asunto, c.descripcion,'
            . ' c.duracion_horas, c.institucion, c.certificado_obtenido, c.documento_archivo,'
            . ' c.created_at, e.nombre_completo AS empleado_nombre'
            . ' FROM ' . self::TABLE . ' c'
            . ' INNER JOIN ' . self::EMPLEADOS_TABLE . ' e ON e.id = c.empleado_id'
            . ' WHERE c.id = :id';

        try {
            $row = $this->db->fetch($sql, [':id' => [$id, PDO::PARAM_INT]]);
        } catch (Throwable $e) {
            throw new RuntimeException('No se pudo obtener la capacitación solicitada.', 0, $e);
        }

        return $row ? $this->mapRow($row) : null;
    }

    public function create(array $data): int
    {
        $sql = 'INSERT INTO ' . self::TABLE . ' (
                empleado_id, fecha_registro, asunto, descripcion, duracion_horas,
                institucion, certificado_obtenido, documento_archivo, usuario_registro, created_at
            ) VALUES (
                :empleado_id, :fecha_registro, :asunto, :descripcion, :duracion_horas,
                :institucion, :certificado_obtenido, :documento_archivo, :usuario_registro, NOW()
            ) RETURNING id';

        $params = [
            ':empleado_id'          => [$data['empleado_id'], PDO::PARAM_INT],
            ':fecha_registro'       => [$data['fecha_registro'], PDO::PARAM_STR],
            ':asunto'               => [$data['asunto'], PDO::PARAM_STR],
            ':descripcion'          => [$data['descripcion'] ?? null, $this->nullableStr($data['descripcion'] ?? null)],
            ':duracion_horas'       => [$data['duracion_horas'] ?? null, $this->nullableInt($data['duracion_horas'] ?? null)],
            ':institucion'          => [$data['institucion'] ?? null, $this->nullableStr($data['institucion'] ?? null)],
            ':certificado_obtenido' => [isset($data['certificado_obtenido']) ? (bool)$data['certificado_obtenido'] : false, PDO::PARAM_BOOL],
            ':documento_archivo'    => [$data['documento_archivo'] ?? null, $this->nullableStr($data['documento_archivo'] ?? null)],
            ':usuario_registro'     => [$data['usuario_registro'] ?? null, $this->nullableInt($data['usuario_registro'] ?? null)],
        ];

        try {
            $rows = $this->db->execute($sql, $params);
        } catch (Throwable $e) {
            throw new RuntimeException('No se pudo registrar la capacitación.', 0, $e);
        }

        $row = is_array($rows) && isset($rows[0]['id']) ? $rows[0] : null;
        return $row ? (int)$row['id'] : 0;
    }

    public function update(int $id, array $data): void
    {
        if ($id <= 0) {
            throw new RuntimeException('ID de capacitación inválido.');
        }

        $sql = 'UPDATE ' . self::TABLE . ' SET
                empleado_id = :empleado_id,
                fecha_registro = :fecha_registro,
                asunto = :asunto,
                descripcion = :descripcion,
                duracion_horas = :duracion_horas,
                institucion = :institucion,
                certificado_obtenido = :certificado_obtenido';

        if (isset($data['documento_archivo'])) {
            $sql .= ', documento_archivo = :documento_archivo';
        }

        $sql .= ', updated_at = NOW()
                WHERE id = :id';

        $params = [
            ':id'                   => [$id, PDO::PARAM_INT],
            ':empleado_id'          => [$data['empleado_id'], PDO::PARAM_INT],
            ':fecha_registro'       => [$data['fecha_registro'], PDO::PARAM_STR],
            ':asunto'               => [$data['asunto'], PDO::PARAM_STR],
            ':descripcion'          => [$data['descripcion'] ?? null, $this->nullableStr($data['descripcion'] ?? null)],
            ':duracion_horas'       => [$data['duracion_horas'] ?? null, $this->nullableInt($data['duracion_horas'] ?? null)],
            ':institucion'          => [$data['institucion'] ?? null, $this->nullableStr($data['institucion'] ?? null)],
            ':certificado_obtenido' => [isset($data['certificado_obtenido']) ? (bool)$data['certificado_obtenido'] : false, PDO::PARAM_BOOL],
        ];

        if (isset($data['documento_archivo'])) {
            $params[':documento_archivo'] = [$data['documento_archivo'], PDO::PARAM_STR];
        }

        try {
            $this->db->execute($sql, $params);
        } catch (Throwable $e) {
            throw new RuntimeException('No se pudo actualizar la capacitación.', 0, $e);
        }
    }

    public function delete(int $id): void
    {
        $sql = 'DELETE FROM ' . self::TABLE . ' WHERE id = :id';
        try {
            $this->db->execute($sql, [':id' => [$id, PDO::PARAM_INT]]);
        } catch (Throwable $e) {
            throw new RuntimeException('No se pudo eliminar la capacitación.', 0, $e);
        }
    }

    private function mapRow(array $row): array
    {
        return [
            'id'                      => isset($row['id']) ? (int)$row['id'] : 0,
            'empleado_id'             => isset($row['empleado_id']) ? (int)$row['empleado_id'] : 0,
            'empleado_nombre'         => isset($row['empleado_nombre']) ? (string)$row['empleado_nombre'] : '',
            'empleado_identificacion' => isset($row['empleado_identificacion']) ? (string)$row['empleado_identificacion'] : '',
            'fecha_registro'          => isset($row['fecha_registro']) ? (string)$row['fecha_registro'] : null,
            'asunto'                  => isset($row['asunto']) ? (string)$row['asunto'] : '',
            'descripcion'             => isset($row['descripcion']) ? (string)$row['descripcion'] : '',
            'duracion_horas'          => isset($row['duracion_horas']) ? (int)$row['duracion_horas'] : null,
            'institucion'             => isset($row['institucion']) ? (string)$row['institucion'] : '',
            'certificado_obtenido'    => isset($row['certificado_obtenido']) ? (bool)$row['certificado_obtenido'] : false,
            'documento_archivo'       => isset($row['documento_archivo']) ? (string)$row['documento_archivo'] : '',
            'created_at'              => isset($row['created_at']) ? (string)$row['created_at'] : null,
        ];
    }

    private function buildFilters(array $filters, array &$params): string
    {
        $conditions = [];

        $empleado = isset($filters['empleado_id']) ? (int)$filters['empleado_id'] : 0;
        if ($empleado > 0) {
            $conditions[] = 'c.empleado_id = :empleado_id';
            $params[':empleado_id'] = [$empleado, PDO::PARAM_INT];
        }

        $q = isset($filters['q']) ? trim((string)$filters['q']) : '';
        if ($q !== '') {
            $conditions[] = '('
                . 'unaccent(lower(e.nombre_completo)) LIKE unaccent(lower(:q))'
                . ' OR e.identificacion ILIKE :q'
                . ' OR unaccent(lower(c.asunto)) LIKE unaccent(lower(:q))'
                . ')';
            $params[':q'] = ['%' . $q . '%', PDO::PARAM_STR];
        }

        $certificado = isset($filters['certificado']) ? trim((string)$filters['certificado']) : '';
        if ($certificado === 'con_certificado') {
            $conditions[] = 'c.certificado_obtenido = true';
        } elseif ($certificado === 'sin_certificado') {
            $conditions[] = 'c.certificado_obtenido = false';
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
