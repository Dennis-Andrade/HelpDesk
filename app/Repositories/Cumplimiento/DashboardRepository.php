<?php
declare(strict_types=1);

namespace App\Repositories\Cumplimiento;

use App\Repositories\BaseRepository;
use PDO;

final class DashboardRepository extends BaseRepository
{
    public function resumenContactos(): array
    {
        $sql = 'SELECT
                    COUNT(*) AS total,
                    COUNT(*) FILTER (WHERE activo = true) AS activos
                FROM public.cumplimiento_contactos';

        $row = $this->db->fetch($sql) ?: [];

        return [
            'total'   => isset($row['total']) ? (int)$row['total'] : 0,
            'activos' => isset($row['activos']) ? (int)$row['activos'] : 0,
        ];
    }

    public function ticketsPorEstado(): array
    {
        $sql = 'SELECT estado, COUNT(*) AS total FROM public.cumplimiento_tickets GROUP BY estado';
        $rows = $this->db->fetchAll($sql);

        $stats = ['Abierto' => 0, 'En progreso' => 0, 'Cerrado' => 0];
        foreach ($rows as $row) {
            $estado = isset($row['estado']) ? (string)$row['estado'] : '';
            $total  = isset($row['total']) ? (int)$row['total'] : 0;
            if ($estado === '') {
                continue;
            }
            $stats[$estado] = $total;
        }

        return $stats;
    }

    public function seguimientosMensuales(int $months): array
    {
        $months = max(1, min(12, $months));
        $sql = "
            SELECT
                to_char(date_trunc('month', fecha_actividad), 'YYYY-MM') AS mes,
                COUNT(*) AS cantidad
            FROM public.cumplimiento_seguimientos
            WHERE fecha_actividad >= (CURRENT_DATE - make_interval(months => :months))
            GROUP BY date_trunc('month', fecha_actividad)
            ORDER BY date_trunc('month', fecha_actividad)
        ";

        $rows = $this->db->fetchAll($sql, [
            ':months' => [$months, PDO::PARAM_INT],
        ]);

        $data = [];
        foreach ($rows as $row) {
            $mes = isset($row['mes']) ? (string)$row['mes'] : '';
            $cantidad = isset($row['cantidad']) ? (int)$row['cantidad'] : 0;
            if ($mes === '') {
                continue;
            }
            $data[] = [
                'mes'      => $mes,
                'cantidad' => $cantidad,
            ];
        }

        return $data;
    }

    public function seguimientosPorTipo(int $limit = 5): array
    {
        $limit = max(1, min(10, $limit));
        $sql = "
            SELECT tipo, COUNT(*) AS total
            FROM public.cumplimiento_seguimientos
            GROUP BY tipo
            ORDER BY total DESC
            LIMIT :limit
        ";

        $rows = $this->db->fetchAll($sql, [
            ':limit' => [$limit, PDO::PARAM_INT],
        ]);

        $items = [];
        foreach ($rows as $row) {
            if (empty($row['tipo'])) {
                continue;
            }
            $items[] = [
                'tipo'  => (string)$row['tipo'],
                'total' => isset($row['total']) ? (int)$row['total'] : 0,
            ];
        }

        return $items;
    }

    public function ticketsRecientes(int $limit = 5): array
    {
        $limit = max(1, min(10, $limit));
        $sql = '
            SELECT id, codigo, asunto, estado, fecha_apertura
            FROM public.cumplimiento_tickets
            ORDER BY fecha_apertura DESC
            LIMIT :limit
        ';

        $rows = $this->db->fetchAll($sql, [
            ':limit' => [$limit, PDO::PARAM_INT],
        ]);

        $items = [];
        foreach ($rows as $row) {
            if (!isset($row['id'])) {
                continue;
            }
            $items[] = [
                'id'             => (int)$row['id'],
                'codigo'         => isset($row['codigo']) ? (string)$row['codigo'] : '',
                'asunto'         => isset($row['asunto']) ? (string)$row['asunto'] : '',
                'estado'         => isset($row['estado']) ? (string)$row['estado'] : '',
                'fecha_apertura' => isset($row['fecha_apertura']) ? (string)$row['fecha_apertura'] : null,
            ];
        }

        return $items;
    }
}
