<?php
declare(strict_types=1);

namespace App\Repositories\RRHH;

use App\Repositories\BaseRepository;
use PDO;
use RuntimeException;
use Throwable;

final class HistorialPagosRepository extends BaseRepository
{
    private const TABLE = 'public.rrhh_historial_pagos';
    private const EMPLEADOS_TABLE = 'public.rrhh_empleados';

    public function paginate(array $filters, int $page, int $perPage): array
    {
        $page    = max(1, $page);
        $perPage = max(5, min(60, $perPage));
        $offset  = ($page - 1) * $perPage;

        $params = [];
        $where  = $this->buildFilters($filters, $params);

        $countSql = 'SELECT COUNT(*) AS total FROM ' . self::TABLE . ' h'
            . ' INNER JOIN ' . self::EMPLEADOS_TABLE . ' e ON e.id = h.empleado_id'
            . ($where !== '' ? ' ' . $where : '');

        try {
            $row = $this->db->fetch($countSql, $params);
        } catch (Throwable $e) {
            throw new RuntimeException('No se pudo contar el historial de pagos.', 0, $e);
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

        $sql = 'SELECT h.id, h.empleado_id, h.tipo_transaccion, h.monto, h.periodo,'
            . ' h.fecha_transaccion, h.metodo_pago, h.descripcion, h.comprobante_archivo,'
            . ' h.created_at, e.nombre_completo AS empleado_nombre, e.identificacion AS empleado_identificacion'
            . ' FROM ' . self::TABLE . ' h'
            . ' INNER JOIN ' . self::EMPLEADOS_TABLE . ' e ON e.id = h.empleado_id'
            . ($where !== '' ? ' ' . $where : '')
            . ' ORDER BY h.fecha_transaccion DESC, h.id DESC'
            . ' LIMIT :limit OFFSET :offset';

        try {
            $rows = $this->db->fetchAll($sql, $params);
        } catch (Throwable $e) {
            throw new RuntimeException('No se pudo obtener el historial de pagos.', 0, $e);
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
        $sql = 'SELECT h.id, h.empleado_id, h.tipo_transaccion, h.monto, h.periodo,'
            . ' h.fecha_transaccion, h.metodo_pago, h.descripcion, h.comprobante_archivo, h.created_at'
            . ' FROM ' . self::TABLE . ' h'
            . ' WHERE h.empleado_id = :empleado_id'
            . ' ORDER BY h.fecha_transaccion DESC, h.id DESC'
            . ' LIMIT :limit';

        $params = [
            ':empleado_id' => [$empleadoId, PDO::PARAM_INT],
            ':limit'       => [$limit, PDO::PARAM_INT],
        ];

        try {
            $rows = $this->db->fetchAll($sql, $params);
        } catch (Throwable $e) {
            throw new RuntimeException('No se pudo obtener el historial del empleado.', 0, $e);
        }

        return array_map([$this, 'mapRow'], $rows);
    }

    public function find(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }

        $sql = 'SELECT h.id, h.empleado_id, h.tipo_transaccion, h.monto, h.periodo,'
            . ' h.fecha_transaccion, h.metodo_pago, h.descripcion, h.comprobante_archivo,'
            . ' h.created_at, e.nombre_completo AS empleado_nombre'
            . ' FROM ' . self::TABLE . ' h'
            . ' INNER JOIN ' . self::EMPLEADOS_TABLE . ' e ON e.id = h.empleado_id'
            . ' WHERE h.id = :id';

        try {
            $row = $this->db->fetch($sql, [':id' => [$id, PDO::PARAM_INT]]);
        } catch (Throwable $e) {
            throw new RuntimeException('No se pudo obtener el registro solicitado.', 0, $e);
        }

        return $row ? $this->mapRow($row) : null;
    }

    public function create(array $data): int
    {
        $sql = 'INSERT INTO ' . self::TABLE . ' (
                empleado_id, tipo_transaccion, monto, periodo, fecha_transaccion,
                metodo_pago, descripcion, comprobante_archivo, usuario_registro, created_at
            ) VALUES (
                :empleado_id, :tipo_transaccion, :monto, :periodo, :fecha_transaccion,
                :metodo_pago, :descripcion, :comprobante_archivo, :usuario_registro, NOW()
            ) RETURNING id';

        $params = [
            ':empleado_id'         => [$data['empleado_id'], PDO::PARAM_INT],
            ':tipo_transaccion'    => [$data['tipo_transaccion'], PDO::PARAM_STR],
            ':monto'               => [$data['monto'], PDO::PARAM_STR],
            ':periodo'             => [$data['periodo'], PDO::PARAM_STR],
            ':fecha_transaccion'   => [$data['fecha_transaccion'], PDO::PARAM_STR],
            ':metodo_pago'         => [$data['metodo_pago'] ?? null, $this->nullableStr($data['metodo_pago'] ?? null)],
            ':descripcion'         => [$data['descripcion'] ?? null, $this->nullableStr($data['descripcion'] ?? null)],
            ':comprobante_archivo' => [$data['comprobante_archivo'] ?? null, $this->nullableStr($data['comprobante_archivo'] ?? null)],
            ':usuario_registro'    => [$data['usuario_registro'] ?? null, $this->nullableInt($data['usuario_registro'] ?? null)],
        ];

        try {
            $rows = $this->db->execute($sql, $params);
        } catch (Throwable $e) {
            throw new RuntimeException('No se pudo registrar la transacción.', 0, $e);
        }

        $row = is_array($rows) && isset($rows[0]['id']) ? $rows[0] : null;
        return $row ? (int)$row['id'] : 0;
    }

    public function update(int $id, array $data): void
    {
        if ($id <= 0) {
            throw new RuntimeException('ID de pago inválido.');
        }

        $sql = 'UPDATE ' . self::TABLE . ' SET
                empleado_id = :empleado_id,
                tipo_transaccion = :tipo_transaccion,
                monto = :monto,
                periodo = :periodo,
                fecha_transaccion = :fecha_transaccion,
                metodo_pago = :metodo_pago,
                descripcion = :descripcion';

        if (isset($data['comprobante_archivo'])) {
            $sql .= ', comprobante_archivo = :comprobante_archivo';
        }

        $sql .= ', updated_at = NOW()
                WHERE id = :id';

        $params = [
            ':id'                  => [$id, PDO::PARAM_INT],
            ':empleado_id'         => [$data['empleado_id'], PDO::PARAM_INT],
            ':tipo_transaccion'    => [$data['tipo_transaccion'], PDO::PARAM_STR],
            ':monto'               => [$data['monto'], PDO::PARAM_STR],
            ':periodo'             => [$data['periodo'], PDO::PARAM_STR],
            ':fecha_transaccion'   => [$data['fecha_transaccion'], PDO::PARAM_STR],
            ':metodo_pago'         => [$data['metodo_pago'] ?? null, $this->nullableStr($data['metodo_pago'] ?? null)],
            ':descripcion'         => [$data['descripcion'] ?? null, $this->nullableStr($data['descripcion'] ?? null)],
        ];

        if (isset($data['comprobante_archivo'])) {
            $params[':comprobante_archivo'] = [$data['comprobante_archivo'], PDO::PARAM_STR];
        }

        try {
            $this->db->execute($sql, $params);
        } catch (Throwable $e) {
            throw new RuntimeException('No se pudo actualizar la transacción.', 0, $e);
        }
    }

    public function delete(int $id): void
    {
        $sql = 'DELETE FROM ' . self::TABLE . ' WHERE id = :id';
        try {
            $this->db->execute($sql, [':id' => [$id, PDO::PARAM_INT]]);
        } catch (Throwable $e) {
            throw new RuntimeException('No se pudo eliminar el registro.', 0, $e);
        }
    }

    public function getTotalesPorEmpleado(int $empleadoId, string $periodo): array
    {
        $sql = 'SELECT tipo_transaccion, SUM(monto) AS total'
            . ' FROM ' . self::TABLE
            . ' WHERE empleado_id = :empleado_id AND periodo = :periodo'
            . ' GROUP BY tipo_transaccion';

        $params = [
            ':empleado_id' => [$empleadoId, PDO::PARAM_INT],
            ':periodo'     => [$periodo, PDO::PARAM_STR],
        ];

        try {
            $rows = $this->db->fetchAll($sql, $params);
        } catch (Throwable $e) {
            return [];
        }

        $totales = [];
        foreach ($rows as $row) {
            $tipo = isset($row['tipo_transaccion']) ? (string)$row['tipo_transaccion'] : '';
            $total = isset($row['total']) ? (float)$row['total'] : 0.0;
            $totales[$tipo] = $total;
        }

        return $totales;
    }

    private function mapRow(array $row): array
    {
        return [
            'id'                      => isset($row['id']) ? (int)$row['id'] : 0,
            'empleado_id'             => isset($row['empleado_id']) ? (int)$row['empleado_id'] : 0,
            'empleado_nombre'         => isset($row['empleado_nombre']) ? (string)$row['empleado_nombre'] : '',
            'empleado_identificacion' => isset($row['empleado_identificacion']) ? (string)$row['empleado_identificacion'] : '',
            'tipo_transaccion'        => isset($row['tipo_transaccion']) ? (string)$row['tipo_transaccion'] : '',
            'monto'                   => isset($row['monto']) ? (string)$row['monto'] : '0.00',
            'periodo'                 => isset($row['periodo']) ? (string)$row['periodo'] : '',
            'fecha_transaccion'       => isset($row['fecha_transaccion']) ? (string)$row['fecha_transaccion'] : null,
            'metodo_pago'             => isset($row['metodo_pago']) ? (string)$row['metodo_pago'] : '',
            'descripcion'             => isset($row['descripcion']) ? (string)$row['descripcion'] : '',
            'comprobante_archivo'     => isset($row['comprobante_archivo']) ? (string)$row['comprobante_archivo'] : '',
            'created_at'              => isset($row['created_at']) ? (string)$row['created_at'] : null,
        ];
    }

    private function buildFilters(array $filters, array &$params): string
    {
        $conditions = [];

        $empleado = isset($filters['empleado_id']) ? (int)$filters['empleado_id'] : 0;
        if ($empleado > 0) {
            $conditions[] = 'h.empleado_id = :empleado_id';
            $params[':empleado_id'] = [$empleado, PDO::PARAM_INT];
        }

        $tipo = isset($filters['tipo']) ? trim((string)$filters['tipo']) : '';
        if ($tipo !== '') {
            $conditions[] = 'h.tipo_transaccion = :tipo';
            $params[':tipo'] = [$tipo, PDO::PARAM_STR];
        }

        $periodo = isset($filters['periodo']) ? trim((string)$filters['periodo']) : '';
        if ($periodo !== '') {
            $conditions[] = 'h.periodo = :periodo';
            $params[':periodo'] = [$periodo, PDO::PARAM_STR];
        }

        $q = isset($filters['q']) ? trim((string)$filters['q']) : '';
        if ($q !== '') {
            $conditions[] = '(unaccent(lower(e.nombre_completo)) LIKE unaccent(lower(:q)) OR e.identificacion ILIKE :q)';
            $params[':q'] = ['%' . $q . '%', PDO::PARAM_STR];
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
