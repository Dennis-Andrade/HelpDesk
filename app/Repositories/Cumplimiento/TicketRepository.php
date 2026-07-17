<?php
declare(strict_types=1);

namespace App\Repositories\Cumplimiento;

use App\Repositories\Shared\BaseTicketRepository;

final class TicketRepository extends BaseTicketRepository
{
    private const ROLE_CUMPLIMIENTO = 5;

    protected function getTableName(): string
    {
        return 'public.cumplimiento_tickets';
    }

    protected function getCoopsTableName(): string
    {
        return 'public.cooperativas';
    }

    protected function getUsersTableName(): string
    {
        return 'public.usuarios';
    }

    protected function getDepartamentosTableName(): string
    {
        return 'public.departamentos';
    }

    protected function getTiposDepartamentoTableName(): string
    {
        return 'public.tipos_incidencias_departamento';
    }

    protected function getRoleId(): int
    {
        return self::ROLE_CUMPLIMIENTO;
    }

    protected function getCodPrefix(): string
    {
        return 'CUMP';
    }

    protected function getCategorias(): array
    {
        return [
            'Asistencia',
            'Insumos',
            'Metodología',
            'Capacitación del sistema SISPLA',
            'Capacitación inicial',
            'Presentación de servicios financieros y no financieros',
            'Presentación de servicios a redes de integración (FECOAC, UPROCACH, UCACNOR)',
        ];
    }

    protected function getPrioridades(): array
    {
        return ['Bajo', 'Medio', 'Alto', 'Crítico'];
    }

    protected function getEstados(): array
    {
        return ['Abierto', 'En progreso', 'Cerrado', 'Rechazado'];
    }

    public function paginate(array $filters, int $page, int $perPage): array
    {
        $page    = max(1, $page);
        $perPage = max(5, min(60, $perPage));
        $offset  = ($page - 1) * $perPage;

        $bindings = [];
        $where = $this->buildFilters($filters, $bindings);

        $countSql = 'SELECT COUNT(*) AS total FROM ' . $this->getTableName() . ' t'
            . ' INNER JOIN ' . $this->getCoopsTableName() . ' coop ON coop.id_cooperativa = t.id_cooperativa'
            . ($where !== '' ? ' ' . $where : '');

        try {
            $row = $this->db->fetch($countSql, $bindings);
        } catch (\Throwable $e) {
            throw new \RuntimeException('No se pudieron contar las solicitudes de asistencia.', 0, $e);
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

        $bindings[':limit']  = [$perPage, \PDO::PARAM_INT];
        $bindings[':offset'] = [$offset, \PDO::PARAM_INT];

        $sql = 'SELECT t.id, t.codigo, t.id_cooperativa, coop.nombre AS cooperativa, t.asunto, t.categoria,'
            . ' t.prioridad, t.estado, t.descripcion, t.observaciones, t.fecha_apertura, t.fecha_cierre,'
            . ' t.id_usuario_reporta, rep.nombre_completo AS reportado_por, rep.email AS reportado_email,'
            . ' t.responsable_id, resp.nombre_completo AS responsable_nombre, resp.email AS responsable_email,'
            . ' t.destino_departamento_id, t.destino_tipo_id, seg.estado_gestion AS seguimiento_estado'
            . ' FROM ' . $this->getTableName() . ' t'
            . ' INNER JOIN ' . $this->getCoopsTableName() . ' coop ON coop.id_cooperativa = t.id_cooperativa'
            . ' LEFT JOIN ' . $this->getUsersTableName() . ' rep ON rep.id_usuario = t.id_usuario_reporta'
            . ' LEFT JOIN ' . $this->getUsersTableName() . ' resp ON resp.id_usuario = t.responsable_id'
            . ' LEFT JOIN LATERAL ('
            . '     SELECT s.estado_gestion'
            . '     FROM public.cumplimiento_seguimientos s'
            . '     WHERE s.ticket_id = t.id'
            . '     ORDER BY s.fecha_actividad DESC, s.id DESC'
            . '     LIMIT 1'
            . ' ) seg ON true'
            . ($where !== '' ? ' ' . $where : '')
            . ' ORDER BY t.fecha_apertura DESC, t.id DESC'
            . ' LIMIT :limit OFFSET :offset';

        try {
            $items = $this->db->fetchAll($sql, $bindings);
        } catch (\Throwable $e) {
            throw new \RuntimeException('No se pudo obtener el listado de tickets.', 0, $e);
        }

        return [
            'items'   => array_map([$this, 'mapRow'], $items),
            'total'   => $total,
            'page'    => $page,
            'perPage' => $perPage,
        ];
    }

    protected function mapRow(array $row): array
    {
        $base = parent::mapRow($row);
        $base['seguimiento_estado'] = isset($row['seguimiento_estado']) ? (string)$row['seguimiento_estado'] : '';
        return $base;
    }
}
