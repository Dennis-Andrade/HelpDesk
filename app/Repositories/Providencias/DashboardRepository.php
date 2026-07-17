<?php
declare(strict_types=1);

namespace App\Repositories\Providencias;

use App\Repositories\BaseRepository;
use PDO;

final class DashboardRepository extends BaseRepository
{
    private const T_TICKETS = 'public.providencias_tickets';
    private const T_DIGITADORES = 'public.providencias_digitadores_archivos';

    public function totalTickets(): int
    {
        $sql = 'SELECT COUNT(*) AS total FROM ' . self::T_TICKETS;
        $row = $this->db->fetch($sql);

        return isset($row['total']) ? (int)$row['total'] : 0;
    }

    public function totalDigitadores(): int
    {
        $sql = 'SELECT COUNT(*) AS total FROM ' . self::T_DIGITADORES;
        $row = $this->db->fetch($sql);

        return isset($row['total']) ? (int)$row['total'] : 0;
    }

    public function ticketsPorEstado(): array
    {
        $sql = implode("\n", array(
            'SELECT',
            "    COUNT(*) FILTER (WHERE estado IN ('Nuevo', 'Abierto')) AS abiertos,",
            "    COUNT(*) FILTER (WHERE estado = 'Cerrado') AS cerrados,",
            "    COUNT(*) FILTER (WHERE estado = 'En progreso') AS en_progreso,",
            "    COUNT(*) FILTER (WHERE estado = 'Pendiente') AS pendientes",
            'FROM ' . self::T_TICKETS
        ));

        $row = $this->db->fetch($sql) ?: array();

        return array(
            'abiertos'     => isset($row['abiertos']) ? (int)$row['abiertos'] : 0,
            'cerrados'     => isset($row['cerrados']) ? (int)$row['cerrados'] : 0,
            'en_progreso'  => isset($row['en_progreso']) ? (int)$row['en_progreso'] : 0,
            'pendientes'   => isset($row['pendientes']) ? (int)$row['pendientes'] : 0,
        );
    }

    public function digitadoresPorEstado(): array
    {
        $sql = implode("\n", array(
            'SELECT',
            '    estado,',
            '    COUNT(*) AS cantidad',
            'FROM ' . self::T_DIGITADORES,
            'GROUP BY estado',
            'ORDER BY estado'
        ));

        $rows = $this->db->fetchAll($sql);

        $data = array();
        foreach ($rows as $row) {
            $estado = isset($row['estado']) ? (string)$row['estado'] : '';
            $cantidad = isset($row['cantidad']) ? (int)$row['cantidad'] : 0;
            $data[] = array(
                'estado'   => $estado,
                'cantidad' => $cantidad,
            );
        }

        return $data;
    }

    public function ticketsMensuales(int $months): array
    {
        $months = max(1, $months);

        $sql = implode("\n", array(
            'SELECT',
            "    to_char(date_trunc('month', fecha_apertura), 'YYYY-MM') AS mes,",
            '    COUNT(*) AS cantidad',
            'FROM ' . self::T_TICKETS,
            'WHERE fecha_apertura >= (CURRENT_DATE - make_interval(months => :months))',
            "GROUP BY date_trunc('month', fecha_apertura)",
            "ORDER BY date_trunc('month', fecha_apertura)"
        ));

        $rows = $this->db->fetchAll($sql, array(
            ':months' => array($months, PDO::PARAM_INT),
        ));

        $data = array();
        foreach ($rows as $row) {
            $mes = isset($row['mes']) ? (string)$row['mes'] : '';
            $cantidad = isset($row['cantidad']) ? (int)$row['cantidad'] : 0;
            if ($mes === '') {
                continue;
            }
            $data[] = array(
                'mes'      => $mes,
                'cantidad' => $cantidad,
            );
        }

        return $data;
    }

    public function digitadoresPorTipo(): array
    {
        $sql = implode("\n", array(
            'SELECT',
            '    tipo_archivo AS tipo,',
            '    COUNT(*) AS cantidad',
            'FROM ' . self::T_DIGITADORES,
            'GROUP BY tipo_archivo',
            'ORDER BY cantidad DESC'
        ));

        $rows = $this->db->fetchAll($sql);

        $data = array();
        foreach ($rows as $row) {
            $tipo = isset($row['tipo']) ? (string)$row['tipo'] : '';
            $cantidad = isset($row['cantidad']) ? (int)$row['cantidad'] : 0;
            $data[] = array(
                'tipo'     => $tipo,
                'cantidad' => $cantidad,
            );
        }

        return $data;
    }
}
