<?php
declare(strict_types=1);

namespace App\Repositories\RRHH;

use App\Repositories\BaseRepository;
use RuntimeException;
use Throwable;

final class DashboardRepository extends BaseRepository
{
    public function getEstadisticas(): array
    {
        return [
            'cards' => $this->getCardData(),
            'empleados_por_tipo' => $this->getEmpleadosPorTipo(),
            'empleados_por_departamento' => $this->getEmpleadosPorDepartamento(),
            'tickets_por_estado' => $this->getTicketsPorEstado(),
            'tickets_por_tipo' => $this->getTicketsPorTipo(),
        ];
    }

    private function getCardData(): array
    {
        $sql = 'SELECT
                (SELECT COUNT(*) FROM public.rrhh_empleados WHERE activo = true) AS empleados_activos,
                (SELECT COUNT(*) FROM public.rrhh_empleados) AS empleados_total,
                (SELECT COUNT(*) FROM public.rrhh_tickets WHERE estado IN (\'Nuevo\', \'Abierto\', \'En progreso\')) AS tickets_abiertos,
                (SELECT COUNT(*) FROM public.rrhh_tickets) AS tickets_total,
                (SELECT COUNT(*) FROM public.rrhh_capacitaciones WHERE fecha_registro >= CURRENT_DATE - INTERVAL \'12 months\') AS capacitaciones_anio';

        try {
            $row = $this->db->fetch($sql);
        } catch (Throwable $e) {
            throw new RuntimeException('No se pudieron obtener las estadísticas principales.', 0, $e);
        }

        return [
            'empleados_activos'   => $row ? (int)$row['empleados_activos'] : 0,
            'empleados_total'     => $row ? (int)$row['empleados_total'] : 0,
            'tickets_abiertos'    => $row ? (int)$row['tickets_abiertos'] : 0,
            'tickets_total'       => $row ? (int)$row['tickets_total'] : 0,
            'capacitaciones_anio' => $row ? (int)$row['capacitaciones_anio'] : 0,
        ];
    }

    private function getEmpleadosPorTipo(): array
    {
        $sql = 'SELECT tipo_empleado, COUNT(*) AS cantidad
                FROM public.rrhh_empleados
                WHERE activo = true
                GROUP BY tipo_empleado
                ORDER BY tipo_empleado';

        try {
            $rows = $this->db->fetchAll($sql);
        } catch (Throwable $e) {
            return [];
        }

        $result = [];
        foreach ($rows as $row) {
            $result[] = [
                'tipo'     => isset($row['tipo_empleado']) ? (string)$row['tipo_empleado'] : '',
                'cantidad' => isset($row['cantidad']) ? (int)$row['cantidad'] : 0,
            ];
        }

        return $result;
    }

    private function getEmpleadosPorDepartamento(): array
    {
        $sql = 'SELECT d.nombre AS departamento, COUNT(e.id) AS cantidad
                FROM public.rrhh_empleados e
                LEFT JOIN public.departamentos d ON d.id = e.departamento_id
                WHERE e.activo = true
                GROUP BY d.nombre
                ORDER BY cantidad DESC
                LIMIT 10';

        try {
            $rows = $this->db->fetchAll($sql);
        } catch (Throwable $e) {
            return [];
        }

        $result = [];
        foreach ($rows as $row) {
            $result[] = [
                'departamento' => isset($row['departamento']) ? (string)$row['departamento'] : 'Sin asignar',
                'cantidad'     => isset($row['cantidad']) ? (int)$row['cantidad'] : 0,
            ];
        }

        return $result;
    }

    private function getTicketsPorEstado(): array
    {
        $sql = 'SELECT estado, COUNT(*) AS cantidad
                FROM public.rrhh_tickets
                GROUP BY estado
                ORDER BY estado';

        try {
            $rows = $this->db->fetchAll($sql);
        } catch (Throwable $e) {
            return [];
        }

        $result = [];
        foreach ($rows as $row) {
            $result[] = [
                'estado'   => isset($row['estado']) ? (string)$row['estado'] : '',
                'cantidad' => isset($row['cantidad']) ? (int)$row['cantidad'] : 0,
            ];
        }

        return $result;
    }

    private function getTicketsPorTipo(): array
    {
        $sql = 'SELECT tipo_ticket, COUNT(*) AS cantidad
                FROM public.rrhh_tickets
                GROUP BY tipo_ticket
                ORDER BY cantidad DESC';

        try {
            $rows = $this->db->fetchAll($sql);
        } catch (Throwable $e) {
            return [];
        }

        $result = [];
        foreach ($rows as $row) {
            $result[] = [
                'tipo'     => isset($row['tipo_ticket']) ? (string)$row['tipo_ticket'] : '',
                'cantidad' => isset($row['cantidad']) ? (int)$row['cantidad'] : 0,
            ];
        }

        return $result;
    }
}
