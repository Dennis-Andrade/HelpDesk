<?php
declare(strict_types=1);

namespace App\Repositories\Redes;

use App\Repositories\BaseRepository;
use PDO;
use RuntimeException;

final class ProyectoRepository extends BaseRepository
{
    private const T_PROYECTO = 'public.redes_proyectos';
    private const T_ENTIDAD = 'public.cooperativas';
    private const SEQ_CODIGO = 'public.redes_proyectos_codigo_seq';
    private const COL_ID = 'id';
    private const COL_CODIGO = 'codigo';
    private const COL_ENTIDAD_ID = 'id_cooperativa';
    private const COL_NOMBRE = 'nombre_proyecto';
    private const COL_DESCRIPCION = 'descripcion';
    private const COL_TIPO = 'tipo_contenido';
    private const COL_PLATAFORMA = 'plataforma';
    private const COL_PRIORIDAD = 'prioridad';
    private const COL_ESTADO = 'estado';
    private const COL_FECHA_INICIO = 'fecha_apertura';
    private const COL_FECHA_FIN = 'fecha_cierre';
    private const COL_FECHA_PUBLICACION = 'fecha_publicacion';
    private const COL_OBSERVACIONES = 'observaciones';
    private const COL_USUARIO_SOLICITA = 'id_usuario_solicita';
    private const COL_RESPONSABLE = 'responsable_id';
    private const COL_CREADO_POR = 'creado_por';
    private const COL_ACTUALIZADO_POR = 'actualizado_por';
    private const COL_CREATED = 'created_at';

    public function paginate(array $filters, int $page, int $perPage): array
    {
        $page = max(1, $page);
        $perPage = max(5, min(60, $perPage));
        $offset = ($page - 1) * $perPage;

        $params = [];
        $where = $this->buildFilters($filters, $params);

        $countSql = 'SELECT COUNT(*) AS total FROM ' . self::T_PROYECTO . ' p' . ($where !== '' ? ' ' . $where : '');

        try {
            $row = $this->db->fetch($countSql, $params);
        } catch (\Throwable $e) {
            throw new RuntimeException('Error al contar proyectos.', 0, $e);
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

        $sql = 'SELECT
                p.' . self::COL_ID . ' AS id,
                p.' . self::COL_CODIGO . ' AS codigo,
                p.' . self::COL_ENTIDAD_ID . ' AS entidad_id,
                e.nombre AS entidad_nombre,
                p.' . self::COL_NOMBRE . ' AS nombre,
                p.' . self::COL_DESCRIPCION . ' AS descripcion,
                p.' . self::COL_TIPO . ' AS tipo_proyecto,
                p.' . self::COL_PLATAFORMA . ' AS plataforma,
                p.' . self::COL_PRIORIDAD . ' AS prioridad,
                p.' . self::COL_ESTADO . ' AS estado,
                p.' . self::COL_FECHA_INICIO . '::date AS fecha_inicio,
                p.' . self::COL_FECHA_FIN . '::date AS fecha_fin,
                p.' . self::COL_FECHA_PUBLICACION . ' AS fecha_publicacion,
                p.' . self::COL_OBSERVACIONES . ' AS observaciones,
                p.' . self::COL_USUARIO_SOLICITA . ' AS id_usuario_solicita,
                p.' . self::COL_RESPONSABLE . ' AS responsable_id,
                p.' . self::COL_CREATED . ' AS created_at
            FROM ' . self::T_PROYECTO . ' p
            INNER JOIN ' . self::T_ENTIDAD . ' e ON e.id_cooperativa = p.' . self::COL_ENTIDAD_ID
            . ($where !== '' ? ' ' . $where : '')
            . ' ORDER BY p.' . self::COL_CREATED . ' DESC, p.' . self::COL_ID . ' DESC
            LIMIT :limit OFFSET :offset';

        try {
            $rows = $this->db->fetchAll($sql, $params);
        } catch (\Throwable $e) {
            throw new RuntimeException('Error al obtener proyectos.', 0, $e);
        }

        return [
            'items' => $rows,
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

        $sql = 'SELECT
                p.' . self::COL_ID . ' AS id,
                p.' . self::COL_CODIGO . ' AS codigo,
                p.' . self::COL_ENTIDAD_ID . ' AS entidad_id,
                e.nombre AS entidad_nombre,
                p.' . self::COL_NOMBRE . ' AS nombre,
                p.' . self::COL_DESCRIPCION . ' AS descripcion,
                p.' . self::COL_TIPO . ' AS tipo_proyecto,
                p.' . self::COL_PLATAFORMA . ' AS plataforma,
                p.' . self::COL_PRIORIDAD . ' AS prioridad,
                p.' . self::COL_ESTADO . ' AS estado,
                p.' . self::COL_FECHA_INICIO . '::date AS fecha_inicio,
                p.' . self::COL_FECHA_FIN . '::date AS fecha_fin,
                p.' . self::COL_FECHA_PUBLICACION . ' AS fecha_publicacion,
                p.' . self::COL_OBSERVACIONES . ' AS observaciones,
                p.' . self::COL_USUARIO_SOLICITA . ' AS id_usuario_solicita,
                p.' . self::COL_RESPONSABLE . ' AS responsable_id,
                p.' . self::COL_CREATED . ' AS created_at
            FROM ' . self::T_PROYECTO . ' p
            INNER JOIN ' . self::T_ENTIDAD . ' e ON e.id_cooperativa = p.' . self::COL_ENTIDAD_ID . '
            WHERE p.' . self::COL_ID . ' = :id
            LIMIT 1';

        try {
            $row = $this->db->fetch($sql, [':id' => [$id, PDO::PARAM_INT]]);
        } catch (\Throwable $e) {
            throw new RuntimeException('Error al obtener el proyecto.', 0, $e);
        }

        return $row ?: null;
    }

    public function create(array $d): int
    {
        $codigo = $this->generarCodigo();
        $fechaInicio = isset($d['fecha_inicio']) && $d['fecha_inicio'] !== '' ? $d['fecha_inicio'] : date('Y-m-d H:i:s');

        $sql = 'INSERT INTO ' . self::T_PROYECTO . ' (
                ' . self::COL_CODIGO . ',
                ' . self::COL_ENTIDAD_ID . ',
                ' . self::COL_NOMBRE . ',
                ' . self::COL_DESCRIPCION . ',
                ' . self::COL_TIPO . ',
                ' . self::COL_PLATAFORMA . ',
                ' . self::COL_PRIORIDAD . ',
                ' . self::COL_ESTADO . ',
                ' . self::COL_FECHA_PUBLICACION . ',
                ' . self::COL_OBSERVACIONES . ',
                ' . self::COL_USUARIO_SOLICITA . ',
                ' . self::COL_RESPONSABLE . ',
                ' . self::COL_FECHA_INICIO . ',
                ' . self::COL_FECHA_FIN . ',
                ' . self::COL_CREADO_POR . ',
                ' . self::COL_CREATED . '
            ) VALUES (
                :codigo,
                :entidad_id,
                :nombre,
                :descripcion,
                :tipo,
                :plataforma,
                :prioridad,
                :estado,
                :fecha_publicacion,
                :observaciones,
                :id_usuario_solicita,
                :responsable_id,
                :fecha_inicio,
                :fecha_fin,
                :creado_por,
                NOW()
            ) RETURNING ' . self::COL_ID . ' AS id';

        $params = [
            ':codigo' => [$codigo, PDO::PARAM_STR],
            ':entidad_id' => [(int)$d['entidad_id'], PDO::PARAM_INT],
            ':nombre' => [$d['nombre'], PDO::PARAM_STR],
            ':descripcion' => $this->nullableStringParam($d['descripcion'] ?? ''),
            ':tipo' => [$d['tipo_proyecto'] ?? 'Campaña', PDO::PARAM_STR],
            ':plataforma' => [$d['plataforma'] ?? 'Otro', PDO::PARAM_STR],
            ':prioridad' => [$d['prioridad'] ?? 'Media', PDO::PARAM_STR],
            ':estado' => [$d['estado'] ?? 'Planificación', PDO::PARAM_STR],
            ':fecha_publicacion' => $this->nullableStringParam($d['fecha_publicacion'] ?? ''),
            ':observaciones' => $this->nullableStringParam($d['observaciones'] ?? ''),
            ':id_usuario_solicita' => [(int)($d['id_usuario_solicita'] ?? 0), PDO::PARAM_INT],
            ':responsable_id' => $this->nullableIntParam($d['responsable_id'] ?? null),
            ':fecha_inicio' => [$fechaInicio, PDO::PARAM_STR],
            ':fecha_fin' => $this->nullableStringParam($d['fecha_fin'] ?? ''),
            ':creado_por' => $this->nullableIntParam($d['creado_por'] ?? null),
        ];

        try {
            $rows = $this->db->execute($sql, $params);
        } catch (\Throwable $e) {
            throw new RuntimeException('Error al crear el proyecto.', 0, $e);
        }

        $row = is_array($rows) && isset($rows[0]) ? $rows[0] : null;
        if (!$row || !isset($row['id'])) {
            throw new RuntimeException('INSERT proyectos no devolvió id');
        }

        return (int)$row['id'];
    }

    public function update(int $id, array $d): void
    {
        $sql = 'UPDATE ' . self::T_PROYECTO . ' SET
                ' . self::COL_ENTIDAD_ID . ' = :entidad_id,
                ' . self::COL_NOMBRE . ' = :nombre,
                ' . self::COL_DESCRIPCION . ' = :descripcion,
                ' . self::COL_TIPO . ' = :tipo,
                ' . self::COL_PLATAFORMA . ' = :plataforma,
                ' . self::COL_PRIORIDAD . ' = :prioridad,
                ' . self::COL_ESTADO . ' = :estado,
                ' . self::COL_FECHA_PUBLICACION . ' = :fecha_publicacion,
                ' . self::COL_OBSERVACIONES . ' = :observaciones,
                ' . self::COL_RESPONSABLE . ' = :responsable_id,
                ' . self::COL_FECHA_INICIO . ' = :fecha_inicio,
                ' . self::COL_FECHA_FIN . ' = :fecha_fin,
                ' . self::COL_ACTUALIZADO_POR . ' = :actualizado_por
            WHERE ' . self::COL_ID . ' = :id';

        $params = [
            ':id' => [$id, PDO::PARAM_INT],
            ':entidad_id' => [(int)$d['entidad_id'], PDO::PARAM_INT],
            ':nombre' => [$d['nombre'], PDO::PARAM_STR],
            ':descripcion' => $this->nullableStringParam($d['descripcion'] ?? ''),
            ':tipo' => [$d['tipo_proyecto'] ?? 'Campaña', PDO::PARAM_STR],
            ':plataforma' => [$d['plataforma'] ?? 'Otro', PDO::PARAM_STR],
            ':prioridad' => [$d['prioridad'] ?? 'Media', PDO::PARAM_STR],
            ':estado' => [$d['estado'] ?? 'Planificación', PDO::PARAM_STR],
            ':fecha_publicacion' => $this->nullableStringParam($d['fecha_publicacion'] ?? ''),
            ':observaciones' => $this->nullableStringParam($d['observaciones'] ?? ''),
            ':responsable_id' => $this->nullableIntParam($d['responsable_id'] ?? null),
            ':fecha_inicio' => $this->nullableStringParam($d['fecha_inicio'] ?? ''),
            ':fecha_fin' => $this->nullableStringParam($d['fecha_fin'] ?? ''),
            ':actualizado_por' => $this->nullableIntParam($d['actualizado_por'] ?? null),
        ];

        try {
            $this->db->execute($sql, $params);
        } catch (\Throwable $e) {
            throw new RuntimeException('Error al actualizar el proyecto.', 0, $e);
        }
    }

    public function delete(int $id): void
    {
        $sql = 'DELETE FROM ' . self::T_PROYECTO . ' WHERE ' . self::COL_ID . ' = :id';
        try {
            $this->db->execute($sql, [':id' => [$id, PDO::PARAM_INT]]);
        } catch (\Throwable $e) {
            throw new RuntimeException('Error al eliminar el proyecto.', 0, $e);
        }
    }

    public function actualizarEstado(int $id, string $estado): void
    {
        $sql = 'UPDATE ' . self::T_PROYECTO . ' SET ' . self::COL_ESTADO . ' = :estado WHERE ' . self::COL_ID . ' = :id';

        try {
            $this->db->execute($sql, [
                ':id' => [$id, PDO::PARAM_INT],
                ':estado' => [$estado, PDO::PARAM_STR],
            ]);
        } catch (\Throwable $e) {
            throw new RuntimeException('Error al actualizar el estado del proyecto.', 0, $e);
        }
    }

    public function total(): int
    {
        $sql = 'SELECT COUNT(*) AS total FROM ' . self::T_PROYECTO;
        try {
            $row = $this->db->fetch($sql);
        } catch (\Throwable $e) {
            return 0;
        }
        return $row ? (int)$row['total'] : 0;
    }

    public function generarCodigo(): string
    {
        $sql = "SELECT NEXTVAL('" . self::SEQ_CODIGO . "') AS num";

        try {
            $row = $this->db->fetch($sql);
        } catch (\Throwable $e) {
            throw new RuntimeException('Error al generar código de proyecto.', 0, $e);
        }

        if (!$row || !isset($row['num'])) {
            throw new RuntimeException('No se pudo obtener el siguiente número de secuencia.');
        }

        $num = (int)$row['num'];
        $year = date('Y');

        return sprintf('RD-%s-%04d', $year, $num);
    }

    private function buildFilters(array $filters, array &$params): string
    {
        $conditions = [];

        $entidad = isset($filters['entidad']) ? (int)$filters['entidad'] : 0;
        if ($entidad > 0) {
            $conditions[] = 'p.' . self::COL_ENTIDAD_ID . ' = :entidad';
            $params[':entidad'] = [$entidad, PDO::PARAM_INT];
        }

        $tipo = isset($filters['tipo']) ? trim((string)$filters['tipo']) : '';
        if ($tipo !== '') {
            $conditions[] = 'p.' . self::COL_TIPO . ' = :tipo';
            $params[':tipo'] = [$tipo, PDO::PARAM_STR];
        }

        $estado = isset($filters['estado']) ? trim((string)$filters['estado']) : '';
        if ($estado !== '') {
            $conditions[] = 'p.' . self::COL_ESTADO . ' = :estado';
            $params[':estado'] = [$estado, PDO::PARAM_STR];
        }

        $q = isset($filters['q']) ? trim((string)$filters['q']) : '';
        if ($q !== '') {
            $conditions[] = '(unaccent(lower(p.' . self::COL_NOMBRE . ')) LIKE unaccent(lower(:q))'
                . ' OR p.' . self::COL_CODIGO . ' LIKE :q)';
            $params[':q'] = ['%' . $q . '%', PDO::PARAM_STR];
        }

        return $conditions ? ' WHERE ' . implode(' AND ', $conditions) : '';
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

    private function nullableIntParam($value): array
    {
        if ($value === null || $value === '') {
            return [null, PDO::PARAM_NULL];
        }
        return [(int)$value, PDO::PARAM_INT];
    }
}
