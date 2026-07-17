<?php
declare(strict_types=1);

namespace App\Repositories\Redes;

use App\Repositories\BaseRepository;
use PDO;
use RuntimeException;

final class ComplianceRepository extends BaseRepository
{
    private const T_COMPLIANCE = 'public.redes_registros_compliance';
    private const COL_ID = 'id';
    private const COL_FECHA = 'fecha_registro';
    private const COL_TIPO = 'tipo_registro';
    private const COL_PEPS = 'cantidad_peps';
    private const COL_EMPRESAS = 'cantidad_empresas_fantasma';
    private const COL_HOMONIMOS = 'cantidad_homonimos';
    private const COL_OBSERVACIONES = 'observaciones';
    private const COL_ARCHIVO_PATH = 'archivo_excel_path';
    private const COL_ARCHIVO_NOMBRE = 'archivo_excel_nombre';
    private const COL_USUARIO = 'id_usuario';
    private const COL_CREATED = 'created_at';

    public function paginate(array $filters, int $page, int $perPage): array
    {
        $page = max(1, $page);
        $perPage = max(5, min(60, $perPage));
        $offset = ($page - 1) * $perPage;

        $params = [];
        $where = $this->buildFilters($filters, $params);

        $countSql = 'SELECT COUNT(*) AS total FROM ' . self::T_COMPLIANCE . ' c' . ($where !== '' ? ' ' . $where : '');

        try {
            $row = $this->db->fetch($countSql, $params);
        } catch (\Throwable $e) {
            throw new RuntimeException('Error al contar registros de compliance.', 0, $e);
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
                c.' . self::COL_ID . ' AS id,
                c.' . self::COL_FECHA . ' AS fecha_registro,
                c.' . self::COL_TIPO . ' AS tipo_registro,
                c.' . self::COL_PEPS . ' AS cantidad_peps,
                c.' . self::COL_EMPRESAS . ' AS cantidad_empresas_fantasma,
                c.' . self::COL_HOMONIMOS . ' AS cantidad_homonimos,
                c.' . self::COL_OBSERVACIONES . ' AS observaciones,
                c.' . self::COL_ARCHIVO_PATH . ' AS archivo_path,
                c.' . self::COL_ARCHIVO_NOMBRE . ' AS archivo_nombre,
                c.' . self::COL_USUARIO . ' AS id_usuario,
                c.' . self::COL_CREATED . ' AS created_at
            FROM ' . self::T_COMPLIANCE . ' c'
            . ($where !== '' ? ' ' . $where : '')
            . ' ORDER BY c.' . self::COL_FECHA . ' DESC, c.' . self::COL_ID . ' DESC
            LIMIT :limit OFFSET :offset';

        try {
            $rows = $this->db->fetchAll($sql, $params);
        } catch (\Throwable $e) {
            throw new RuntimeException('Error al obtener registros de compliance.', 0, $e);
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
                c.' . self::COL_ID . ' AS id,
                c.' . self::COL_FECHA . ' AS fecha_registro,
                c.' . self::COL_TIPO . ' AS tipo_registro,
                c.' . self::COL_PEPS . ' AS cantidad_peps,
                c.' . self::COL_EMPRESAS . ' AS cantidad_empresas_fantasma,
                c.' . self::COL_HOMONIMOS . ' AS cantidad_homonimos,
                c.' . self::COL_OBSERVACIONES . ' AS observaciones,
                c.' . self::COL_ARCHIVO_PATH . ' AS archivo_path,
                c.' . self::COL_ARCHIVO_NOMBRE . ' AS archivo_nombre,
                c.' . self::COL_USUARIO . ' AS id_usuario,
                c.' . self::COL_CREATED . ' AS created_at
            FROM ' . self::T_COMPLIANCE . ' c
            WHERE c.' . self::COL_ID . ' = :id
            LIMIT 1';

        try {
            $row = $this->db->fetch($sql, [':id' => [$id, PDO::PARAM_INT]]);
        } catch (\Throwable $e) {
            throw new RuntimeException('Error al obtener el registro de compliance.', 0, $e);
        }

        return $row ?: null;
    }

    public function create(array $d): int
    {
        $sql = 'INSERT INTO ' . self::T_COMPLIANCE . ' (
                ' . self::COL_FECHA . ',
                ' . self::COL_TIPO . ',
                ' . self::COL_PEPS . ',
                ' . self::COL_EMPRESAS . ',
                ' . self::COL_HOMONIMOS . ',
                ' . self::COL_OBSERVACIONES . ',
                ' . self::COL_ARCHIVO_PATH . ',
                ' . self::COL_ARCHIVO_NOMBRE . ',
                ' . self::COL_USUARIO . ',
                ' . self::COL_CREATED . '
            ) VALUES (
                :fecha,
                :tipo,
                :cantidad_peps,
                :cantidad_empresas_fantasma,
                :cantidad_homonimos,
                :observaciones,
                :archivo_path,
                :archivo_nombre,
                :id_usuario,
                NOW()
            ) RETURNING ' . self::COL_ID . ' AS id';

        $params = [
            ':fecha' => [$d['fecha_registro'] ?? date('Y-m-d'), PDO::PARAM_STR],
            ':tipo' => [$d['tipo_registro'], PDO::PARAM_STR],
            ':cantidad_peps' => [$d['cantidad_peps'], PDO::PARAM_INT],
            ':cantidad_empresas_fantasma' => [$d['cantidad_empresas_fantasma'], PDO::PARAM_INT],
            ':cantidad_homonimos' => [$d['cantidad_homonimos'], PDO::PARAM_INT],
            ':observaciones' => $this->nullableStringParam($d['observaciones'] ?? ''),
            ':archivo_path' => $this->nullableStringParam($d['archivo_path'] ?? ''),
            ':archivo_nombre' => $this->nullableStringParam($d['archivo_nombre'] ?? ''),
            ':id_usuario' => [$d['id_usuario'] ?? 0, PDO::PARAM_INT],
        ];

        try {
            $rows = $this->db->execute($sql, $params);
        } catch (\Throwable $e) {
            throw new RuntimeException('Error al crear el registro de compliance.', 0, $e);
        }

        $row = is_array($rows) && isset($rows[0]) ? $rows[0] : null;
        if (!$row || !isset($row['id'])) {
            throw new RuntimeException('INSERT compliance no devolvió id');
        }

        return (int)$row['id'];
    }

    public function registrarDiario(array $datos): int
    {
        $fecha = date('Y-m-d');

        $registro = [
            'fecha_registro' => $fecha,
            'tipo_registro' => $datos['tipo_registro'] ?? 'Registro diario',
            'cantidad_peps' => $datos['cantidad_peps'] ?? 0,
            'cantidad_empresas_fantasma' => $datos['cantidad_empresas_fantasma'] ?? 0,
            'cantidad_homonimos' => $datos['cantidad_homonimos'] ?? 0,
            'observaciones' => $datos['observaciones'] ?? '',
            'archivo_path' => $datos['archivo_path'] ?? '',
            'archivo_nombre' => $datos['archivo_nombre'] ?? '',
            'id_usuario' => $datos['id_usuario'] ?? 0,
        ];

        return $this->create($registro);
    }

    public function update(int $id, array $d): void
    {
        $sql = 'UPDATE ' . self::T_COMPLIANCE . ' SET
                ' . self::COL_FECHA . ' = :fecha,
                ' . self::COL_TIPO . ' = :tipo,
                ' . self::COL_PEPS . ' = :cantidad_peps,
                ' . self::COL_EMPRESAS . ' = :cantidad_empresas_fantasma,
                ' . self::COL_HOMONIMOS . ' = :cantidad_homonimos,
                ' . self::COL_OBSERVACIONES . ' = :observaciones,
                ' . self::COL_ARCHIVO_PATH . ' = :archivo_path,
                ' . self::COL_ARCHIVO_NOMBRE . ' = :archivo_nombre
            WHERE ' . self::COL_ID . ' = :id';

        $params = [
            ':id' => [$id, PDO::PARAM_INT],
            ':fecha' => [$d['fecha_registro'] ?? date('Y-m-d'), PDO::PARAM_STR],
            ':tipo' => [$d['tipo_registro'], PDO::PARAM_STR],
            ':cantidad_peps' => [$d['cantidad_peps'], PDO::PARAM_INT],
            ':cantidad_empresas_fantasma' => [$d['cantidad_empresas_fantasma'], PDO::PARAM_INT],
            ':cantidad_homonimos' => [$d['cantidad_homonimos'], PDO::PARAM_INT],
            ':observaciones' => $this->nullableStringParam($d['observaciones'] ?? ''),
            ':archivo_path' => $this->nullableStringParam($d['archivo_path'] ?? ''),
            ':archivo_nombre' => $this->nullableStringParam($d['archivo_nombre'] ?? ''),
        ];

        try {
            $this->db->execute($sql, $params);
        } catch (\Throwable $e) {
            throw new RuntimeException('Error al actualizar el registro de compliance.', 0, $e);
        }
    }

    public function delete(int $id): void
    {
        $sql = 'DELETE FROM ' . self::T_COMPLIANCE . ' WHERE ' . self::COL_ID . ' = :id';
        try {
            $this->db->execute($sql, [':id' => [$id, PDO::PARAM_INT]]);
        } catch (\Throwable $e) {
            throw new RuntimeException('Error al eliminar el registro de compliance.', 0, $e);
        }
    }

    public function estadisticasPorPeriodo(string $fechaInicio, string $fechaFin): array
    {
        $sql = 'SELECT
                c.' . self::COL_TIPO . ' AS tipo,
                COUNT(*) AS total,
                SUM(c.' . self::COL_PEPS . ') AS total_peps,
                SUM(c.' . self::COL_EMPRESAS . ') AS total_empresas_fantasma,
                SUM(c.' . self::COL_HOMONIMOS . ') AS total_homonimos
            FROM ' . self::T_COMPLIANCE . ' c
            WHERE c.' . self::COL_FECHA . ' BETWEEN :fecha_inicio AND :fecha_fin
            GROUP BY c.' . self::COL_TIPO . '
            ORDER BY total DESC';

        $params = [
            ':fecha_inicio' => [$fechaInicio, PDO::PARAM_STR],
            ':fecha_fin' => [$fechaFin, PDO::PARAM_STR],
        ];

        try {
            $rows = $this->db->fetchAll($sql, $params);
        } catch (\Throwable $e) {
            throw new RuntimeException('Error al obtener estadísticas de compliance.', 0, $e);
        }

        return $rows ?: [];
    }

    public function estadisticasSemanales(string $fechaInicio, string $fechaFin): array
    {
        $sql = 'SELECT
                (date_trunc(\'week\', c.' . self::COL_FECHA . ' + interval \'2 day\') + interval \'4 day\')::date AS semana_fin,
                SUM(c.' . self::COL_PEPS . ') AS total_peps,
                SUM(c.' . self::COL_EMPRESAS . ') AS total_empresas_fantasma,
                SUM(c.' . self::COL_HOMONIMOS . ') AS total_homonimos
            FROM ' . self::T_COMPLIANCE . ' c
            WHERE c.' . self::COL_FECHA . ' BETWEEN :fecha_inicio AND :fecha_fin
            GROUP BY semana_fin
            ORDER BY semana_fin ASC';

        $params = [
            ':fecha_inicio' => [$fechaInicio, PDO::PARAM_STR],
            ':fecha_fin' => [$fechaFin, PDO::PARAM_STR],
        ];

        try {
            $rows = $this->db->fetchAll($sql, $params);
        } catch (\Throwable $e) {
            throw new RuntimeException('Error al obtener estadísticas semanales.', 0, $e);
        }

        return $rows ?: [];
    }

    public function exportar(array $filters): array
    {
        $params = [];
        $where = $this->buildFilters($filters, $params);

        $sql = 'SELECT
                c.' . self::COL_ID . ' AS id,
                c.' . self::COL_FECHA . ' AS fecha,
                c.' . self::COL_TIPO . ' AS tipo,
                c.' . self::COL_PEPS . ' AS cantidad_peps,
                c.' . self::COL_EMPRESAS . ' AS cantidad_empresas_fantasma,
                c.' . self::COL_HOMONIMOS . ' AS cantidad_homonimos,
                c.' . self::COL_OBSERVACIONES . ' AS observaciones,
                c.' . self::COL_ARCHIVO_NOMBRE . ' AS archivo
            FROM ' . self::T_COMPLIANCE . ' c'
            . ($where !== '' ? ' ' . $where : '')
            . ' ORDER BY c.' . self::COL_FECHA . ' DESC';

        try {
            $rows = $this->db->fetchAll($sql, $params);
        } catch (\Throwable $e) {
            throw new RuntimeException('Error al exportar registros de compliance.', 0, $e);
        }

        return $rows ?: [];
    }

    private function buildFilters(array $filters, array &$params): string
    {
        $conditions = [];

        $tipo = isset($filters['tipo']) ? trim((string)$filters['tipo']) : '';
        if ($tipo !== '') {
            $conditions[] = 'c.' . self::COL_TIPO . ' = :tipo';
            $params[':tipo'] = [$tipo, PDO::PARAM_STR];
        }

        $desde = isset($filters['desde']) ? trim((string)$filters['desde']) : '';
        if ($desde !== '') {
            $conditions[] = 'c.' . self::COL_FECHA . ' >= :desde';
            $params[':desde'] = [$desde, PDO::PARAM_STR];
        }

        $hasta = isset($filters['hasta']) ? trim((string)$filters['hasta']) : '';
        if ($hasta !== '') {
            $conditions[] = 'c.' . self::COL_FECHA . ' <= :hasta';
            $params[':hasta'] = [$hasta, PDO::PARAM_STR];
        }

        $q = isset($filters['q']) ? trim((string)$filters['q']) : '';
        if ($q !== '') {
            $conditions[] = '('
                . 'unaccent(lower(COALESCE(c.' . self::COL_TIPO . ', \'\'))) LIKE unaccent(lower(:q))'
                . ' OR unaccent(lower(COALESCE(c.' . self::COL_OBSERVACIONES . ', \'\'))) LIKE unaccent(lower(:q))'
                . ')';
            $params[':q'] = ['%' . $q . '%', PDO::PARAM_STR];
        }

        $peps = isset($filters['peps']) ? trim((string)$filters['peps']) : '';
        if ($peps !== '' && is_numeric($peps)) {
            $conditions[] = 'c.' . self::COL_PEPS . ' >= :peps';
            $params[':peps'] = [(int)$peps, PDO::PARAM_INT];
        }

        $empresas = isset($filters['empresas_fantasma']) ? trim((string)$filters['empresas_fantasma']) : '';
        if ($empresas !== '' && is_numeric($empresas)) {
            $conditions[] = 'c.' . self::COL_EMPRESAS . ' >= :empresas';
            $params[':empresas'] = [(int)$empresas, PDO::PARAM_INT];
        }

        $homonimos = isset($filters['homonimos']) ? trim((string)$filters['homonimos']) : '';
        if ($homonimos !== '' && is_numeric($homonimos)) {
            $conditions[] = 'c.' . self::COL_HOMONIMOS . ' >= :homonimos';
            $params[':homonimos'] = [(int)$homonimos, PDO::PARAM_INT];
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

}
