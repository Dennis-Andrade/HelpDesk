<?php
declare(strict_types=1);

namespace App\Repositories\Sistemas;

use App\Repositories\Shared\BaseTicketRepository;
use PDO;
use RuntimeException;
use Throwable;

final class TicketRepository extends BaseTicketRepository
{
    private const ROLE_SISTEMAS = 4;

    protected function getTableName(): string
    {
        return 'public.sistemas_tickets';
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
        return self::ROLE_SISTEMAS;
    }

    protected function getCodPrefix(): string
    {
        return 'SIS';
    }

    protected function getCategorias(): array
    {
        return [
            'Soporte técnico',
            'Infraestructura',
            'Redes',
            'Hardware',
            'Software',
            'Seguridad',
            'Bases de datos',
            'Desarrollo',
            'Mantenimiento',
            'Capacitación',
            'Otro',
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
        } catch (Throwable $e) {
            throw new RuntimeException('No se pudieron contar las solicitudes de asistencia.', 0, $e);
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

        $bindings[':limit']  = [$perPage, PDO::PARAM_INT];
        $bindings[':offset'] = [$offset, PDO::PARAM_INT];

        $sql = 'SELECT t.id, t.codigo, t.id_cooperativa, coop.nombre AS cooperativa, t.asunto, t.categoria,'
            . ' t.prioridad, t.estado, t.descripcion, t.observaciones, t.fecha_apertura, t.fecha_cierre,'
            . ' t.id_usuario_reporta, rep.nombre_completo AS reportado_por, rep.email AS reportado_email,'
            . ' t.responsable_id, resp.nombre_completo AS responsable_nombre, resp.email AS responsable_email,'
            . ' t.destino_departamento_id, t.destino_tipo_id, t.inventario_id, seg.estado_gestion AS seguimiento_estado'
            . ' FROM ' . $this->getTableName() . ' t'
            . ' INNER JOIN ' . $this->getCoopsTableName() . ' coop ON coop.id_cooperativa = t.id_cooperativa'
            . ' LEFT JOIN ' . $this->getUsersTableName() . ' rep ON rep.id_usuario = t.id_usuario_reporta'
            . ' LEFT JOIN ' . $this->getUsersTableName() . ' resp ON resp.id_usuario = t.responsable_id'
            . ' LEFT JOIN LATERAL ('
            . '     SELECT s.estado_gestion'
            . '     FROM public.sistemas_seguimientos s'
            . '     WHERE s.ticket_id = t.id'
            . '     ORDER BY s.fecha_actividad DESC, s.id DESC'
            . '     LIMIT 1'
            . ' ) seg ON true'
            . ($where !== '' ? ' ' . $where : '')
            . ' ORDER BY t.fecha_apertura DESC, t.id DESC'
            . ' LIMIT :limit OFFSET :offset';

        try {
            $items = $this->db->fetchAll($sql, $bindings);
        } catch (Throwable $e) {
            throw new RuntimeException('No se pudo obtener el listado de tickets.', 0, $e);
        }

        return [
            'items'   => array_map([$this, 'mapRow'], $items),
            'total'   => $total,
            'page'    => $page,
            'perPage' => $perPage,
        ];
    }

    public function create(array $data): int
    {
        $sql = 'INSERT INTO ' . $this->getTableName() . ' (
                codigo,
                id_cooperativa,
                asunto,
                categoria,
                prioridad,
                estado,
                descripcion,
                observaciones,
                id_usuario_reporta,
                responsable_id,
                fecha_apertura,
                fecha_cierre,
                destino_departamento_id,
                destino_tipo_id,
                inventario_id,
                creado_por,
                created_at
            ) VALUES (
                :codigo,
                :id_cooperativa,
                :asunto,
                :categoria,
                :prioridad,
                :estado,
                :descripcion,
                :observaciones,
                :id_usuario_reporta,
                :responsable_id,
                :fecha_apertura,
                :fecha_cierre,
                :destino_departamento_id,
                :destino_tipo_id,
                :inventario_id,
                :creado_por,
                NOW()
            ) RETURNING id';

        $params = $this->buildParams($data);
        $params[':codigo'] = [$this->generateCodigo(), PDO::PARAM_STR];

        try {
            $rows = $this->db->execute($sql, $params);
        } catch (Throwable $e) {
            throw new RuntimeException('No se pudo registrar la solicitud de asistencia.', 0, $e);
        }

        $row = is_array($rows) && isset($rows[0]['id']) ? $rows[0] : null;
        return $row ? (int)$row['id'] : 0;
    }

    public function update(int $id, array $data): void
    {
        $sql = 'UPDATE ' . $this->getTableName() . ' SET
                id_cooperativa = :id_cooperativa,
                asunto = :asunto,
                categoria = :categoria,
                prioridad = :prioridad,
                estado = :estado,
                descripcion = :descripcion,
                observaciones = :observaciones,
                id_usuario_reporta = :id_usuario_reporta,
                responsable_id = :responsable_id,
                fecha_apertura = :fecha_apertura,
                fecha_cierre = :fecha_cierre,
                destino_departamento_id = :destino_departamento_id,
                destino_tipo_id = :destino_tipo_id,
                inventario_id = :inventario_id,
                actualizado_por = :creado_por,
                updated_at = NOW()
            WHERE id = :id';

        $params = $this->buildParams($data);
        $params[':id'] = [$id, PDO::PARAM_INT];

        try {
            $this->db->execute($sql, $params);
        } catch (Throwable $e) {
            throw new RuntimeException('No se pudo actualizar el ticket.', 0, $e);
        }
    }

    protected function buildParams(array $data): array
    {
        $params = parent::buildParams($data);
        $params[':inventario_id'] = [$data['inventario_id'] ?? null, $this->nullableInt($data['inventario_id'] ?? null)];
        return $params;
    }

    protected function mapRow(array $row): array
    {
        $base = parent::mapRow($row);
        $base['inventario_id'] = isset($row['inventario_id']) ? (int)$row['inventario_id'] : null;
        $base['seguimiento_estado'] = isset($row['seguimiento_estado']) ? (string)$row['seguimiento_estado'] : '';
        return $base;
    }

    public function findActivoPorInventario(int $inventarioId): ?array
    {
        if ($inventarioId <= 0) {
            return null;
        }

        $sql = 'SELECT id, estado FROM ' . $this->getTableName()
            . ' WHERE inventario_id = :inventario_id AND estado NOT IN (\'Cerrado\', \'Rechazado\')'
            . ' ORDER BY id DESC LIMIT 1';

        try {
            $row = $this->db->fetch($sql, [':inventario_id' => [$inventarioId, PDO::PARAM_INT]]);
        } catch (Throwable $e) {
            return null;
        }

        return $row ?: null;
    }
}
