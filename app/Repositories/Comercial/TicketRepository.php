<?php
declare(strict_types=1);
namespace App\Repositories\Comercial;
use App\Repositories\Shared\BaseTicketRepository;
use PDO;
use RuntimeException;
final class TicketRepository extends BaseTicketRepository
{
    private const ROLE_COMERCIAL = 2;
    private const PROSPECTOS_TABLE = 'public.comercial_prospectos';
    protected function getTableName(): string
    {
        return 'public.comercial_tickets';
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
        return self::ROLE_COMERCIAL;
    }
    protected function getCodPrefix(): string
    {
        return 'COM';
    }
    protected function getCategorias(): array
    {
        return [
            'Contrato',
            'Propuesta',
        ];
    }
    protected function getPrioridades(): array
    {
        return ['Bajo', 'Medio', 'Alto', 'Crítico'];
    }
    protected function getEstados(): array
    {
        return ['Nuevo', 'En progreso', 'Cerrado'];
    }
    public function paginate(array $filters, int $page, int $perPage): array
    {
        $page = max(1, $page);
        $perPage = max(5, min(60, $perPage));
        $offset = ($page - 1) * $perPage;
        $bindings = [];
        $where = $this->buildFilters($filters, $bindings);
        $countSql = 'SELECT COUNT(*) AS total FROM ' . $this->getTableName() . ' t
            LEFT JOIN ' . $this->getCoopsTableName() . ' coop ON coop.id_cooperativa = t.id_cooperativa
            LEFT JOIN ' . self::PROSPECTOS_TABLE . ' pro ON pro.id = t.prospecto_id
            LEFT JOIN ' . $this->getUsersTableName() . ' rep ON rep.id_usuario = t.id_usuario_reporta
            LEFT JOIN ' . $this->getUsersTableName() . ' resp ON resp.id_usuario = t.responsable_id'
            . ($where !== '' ? ' ' . $where : '');
        try {
            $row = $this->db->fetch($countSql, $bindings);
        } catch (\Throwable $e) {
            throw new RuntimeException('No se pudieron contar las solicitudes de asistencia.', 0, $e);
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
        $bindings[':limit'] = [$perPage, PDO::PARAM_INT];
        $bindings[':offset'] = [$offset, PDO::PARAM_INT];
        $sql = 'SELECT
                t.id,
                t.codigo,
                t.id_cooperativa,
                t.prospecto_id,
                COALESCE(coop.nombre, pro.nombre) AS cooperativa,
                t.asunto,
                t.categoria,
                t.prioridad,
                t.estado,
                t.descripcion,
                t.observaciones,
                t.fecha_apertura,
                t.fecha_cierre,
                t.id_usuario_reporta,
                rep.nombre_completo AS reportado_por,
                rep.email AS reportado_email,
                t.responsable_id,
                resp.nombre_completo AS responsable_nombre,
                resp.email AS responsable_email,
                t.destino_departamento_id,
                t.destino_tipo_id,
                CASE WHEN t.prospecto_id IS NOT NULL THEN true ELSE false END AS es_prospecto,
                pro.propuesta_fecha,
                pro.propuesta_enviada
            FROM ' . $this->getTableName() . ' t
            LEFT JOIN ' . $this->getCoopsTableName() . ' coop ON coop.id_cooperativa = t.id_cooperativa
            LEFT JOIN ' . self::PROSPECTOS_TABLE . ' pro ON pro.id = t.prospecto_id
            LEFT JOIN ' . $this->getUsersTableName() . ' rep ON rep.id_usuario = t.id_usuario_reporta
            LEFT JOIN ' . $this->getUsersTableName() . ' resp ON resp.id_usuario = t.responsable_id'
            . ($where !== '' ? ' ' . $where : '')
            . ' ORDER BY t.fecha_apertura DESC, t.id DESC LIMIT :limit OFFSET :offset';
        try {
            $items = $this->db->fetchAll($sql, $bindings);
        } catch (\Throwable $e) {
            throw new RuntimeException('No se pudo obtener el listado de tickets.', 0, $e);
        }
        return [
            'items' => array_map([$this, 'mapRow'], $items),
            'total' => $total,
            'page' => $page,
            'perPage' => $perPage,
        ];
    }
    public function create(array $data): int
    {
        $sql = 'INSERT INTO ' . $this->getTableName() . ' (
                codigo,
                id_cooperativa,
                prospecto_id,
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
                creado_por,
                created_at
            ) VALUES (
                :codigo,
                :id_cooperativa,
                :prospecto_id,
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
                :creado_por,
                NOW()
            ) RETURNING id';
        $params = $this->buildTicketParams($data);
        $params[':codigo'] = [$this->generateCodigo(), PDO::PARAM_STR];
        try {
            $rows = $this->db->execute($sql, $params);
        } catch (\Throwable $e) {
            throw new RuntimeException('No se pudo registrar la solicitud de asistencia.', 0, $e);
        }
        $row = is_array($rows) && isset($rows[0]['id']) ? $rows[0] : null;
        return $row ? (int)$row['id'] : 0;
    }
    public function update(int $id, array $data): void
    {
        $sql = 'UPDATE ' . $this->getTableName() . ' SET
                id_cooperativa = :id_cooperativa,
                prospecto_id = :prospecto_id,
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
                actualizado_por = :creado_por,
                updated_at = NOW()
            WHERE id = :id';
        $params = $this->buildTicketParams($data);
        $params[':id'] = [$id, PDO::PARAM_INT];
        try {
            $this->db->execute($sql, $params);
        } catch (\Throwable $e) {
            throw new RuntimeException('No se pudo actualizar el ticket.', 0, $e);
        }
    }
    public function find(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }
        $sql = 'SELECT
                t.*,
                t.prospecto_id,
                COALESCE(coop.nombre, pro.nombre) AS cooperativa,
                rep.nombre_completo AS reportado_por,
                resp.nombre_completo AS responsable_nombre,
                CASE WHEN t.prospecto_id IS NOT NULL THEN true ELSE false END AS es_prospecto,
                pro.propuesta_fecha,
                pro.propuesta_enviada
            FROM ' . $this->getTableName() . ' t
            LEFT JOIN ' . $this->getCoopsTableName() . ' coop ON coop.id_cooperativa = t.id_cooperativa
            LEFT JOIN ' . self::PROSPECTOS_TABLE . ' pro ON pro.id = t.prospecto_id
            LEFT JOIN ' . $this->getUsersTableName() . ' rep ON rep.id_usuario = t.id_usuario_reporta
            LEFT JOIN ' . $this->getUsersTableName() . ' resp ON resp.id_usuario = t.responsable_id
            WHERE t.id = :id';
        try {
            $row = $this->db->fetch($sql, [':id' => [$id, PDO::PARAM_INT]]);
        } catch (\Throwable $e) {
            throw new RuntimeException('No se pudo obtener el ticket solicitado.', 0, $e);
        }
        return $row ? $this->mapRow($row) : null;
    }
    protected function buildFilters(array $filters, array &$bindings): string
    {
        $conditions = [];
        if (!empty($filters['origen'])) {
            $origin = trim((string)$filters['origen']);
            if ($origin === 'prospecto') {
                $conditions[] = 't.prospecto_id IS NOT NULL';
            } elseif ($origin === 'entidad') {
                $conditions[] = 't.prospecto_id IS NULL';
            }
        }
        if (!empty($filters['estado'])) {
            $conditions[] = 't.estado = :estado';
            $bindings[':estado'] = [$filters['estado'], PDO::PARAM_STR];
        }
        if (!empty($filters['prioridad'])) {
            $conditions[] = 't.prioridad = :prioridad';
            $bindings[':prioridad'] = [$filters['prioridad'], PDO::PARAM_STR];
        }
        if (!empty($filters['categoria'])) {
            $conditions[] = 't.categoria = :categoria';
            $bindings[':categoria'] = [$filters['categoria'], PDO::PARAM_STR];
        }
        if (!empty($filters['entidad']) || !empty($filters['coop'])) {
            $raw = !empty($filters['entidad']) ? (string)$filters['entidad'] : (string)$filters['coop'];
            $raw = trim($raw);
            if (strpos($raw, 'prospecto:') === 0) {
                $pid = (int)substr($raw, 10);
                $conditions[] = 't.prospecto_id = :prospecto_id';
                $bindings[':prospecto_id'] = [$pid, PDO::PARAM_INT];
            } elseif (strpos($raw, 'coop:') === 0) {
                $cid = (int)substr($raw, 5);
                $conditions[] = 't.id_cooperativa = :coop';
                $bindings[':coop'] = [$cid, PDO::PARAM_INT];
            } elseif (is_numeric($raw)) {
                $conditions[] = 't.id_cooperativa = :coop';
                $bindings[':coop'] = [(int)$raw, PDO::PARAM_INT];
            }
        }
        if (!empty($filters['responsable'])) {
            $conditions[] = 't.responsable_id = :responsable';
            $bindings[':responsable'] = [(int)$filters['responsable'], PDO::PARAM_INT];
        }
        if (!empty($filters['scope_user'])) {
            $conditions[] = '(t.responsable_id = :scope_user OR t.id_usuario_reporta = :scope_user)';
            $bindings[':scope_user'] = [(int)$filters['scope_user'], PDO::PARAM_INT];
        }
        if (!empty($filters['reporta'])) {
            $conditions[] = 't.id_usuario_reporta = :reporta';
            $bindings[':reporta'] = [(int)$filters['reporta'], PDO::PARAM_INT];
        }
        if (!empty($filters['q'])) {
            $conditions[] = '(t.codigo ILIKE :q OR t.asunto ILIKE :q OR t.descripcion ILIKE :q OR COALESCE(coop.nombre, pro.nombre) ILIKE :q OR COALESCE(resp.nombre_completo, \'\') ILIKE :q OR COALESCE(rep.nombre_completo, \'\') ILIKE :q)';
            $bindings[':q'] = ['%' . $filters['q'] . '%', PDO::PARAM_STR];
        }
        if (!empty($filters['desde'])) {
            $conditions[] = 't.fecha_apertura >= :desde';
            $bindings[':desde'] = [$filters['desde'], PDO::PARAM_STR];
        }
        if (!empty($filters['hasta'])) {
            $conditions[] = 't.fecha_apertura <= :hasta';
            $bindings[':hasta'] = [$filters['hasta'], PDO::PARAM_STR];
        }
        return $conditions ? ' WHERE ' . implode(' AND ', $conditions) : '';
    }
    protected function mapRow(array $row): array
    {
        $mapped = parent::mapRow($row);
        $mapped['prospecto_id'] = isset($row['prospecto_id']) ? (int)$row['prospecto_id'] : null;
        $mapped['es_prospecto'] = !empty($row['es_prospecto']);
        $mapped['propuesta_fecha'] = isset($row['propuesta_fecha']) ? (string)$row['propuesta_fecha'] : null;
        $mapped['propuesta_enviada'] = isset($row['propuesta_enviada']) ? (string)$row['propuesta_enviada'] : null;
        return $mapped;
    }
    public function asociarEntidad(int $ticketId, int $entidadId, bool $limpiarProspecto = false): bool
    {
        if ($ticketId <= 0 || $entidadId <= 0) {
            return false;
        }
        $sql = 'UPDATE ' . $this->getTableName() . ' SET id_cooperativa = :entidad';
        if ($limpiarProspecto) {
            $sql .= ', prospecto_id = NULL';
        }
        $sql .= ' WHERE id = :id';
        try {
            $this->db->execute($sql, [
                ':entidad' => [$entidadId, PDO::PARAM_INT],
                ':id' => [$ticketId, PDO::PARAM_INT],
            ]);
        } catch (\Throwable $e) {
            throw new RuntimeException('No se pudo asociar la entidad al ticket.', 0, $e);
        }
        return true;
    }
    public function actualizarCategoria(int $ticketId, string $categoria): bool
    {
        if ($ticketId <= 0 || trim($categoria) === '') {
            return false;
        }
        $sql = 'UPDATE ' . $this->getTableName() . ' SET categoria = :categoria WHERE id = :id';
        try {
            $this->db->execute($sql, [
                ':categoria' => [$categoria, PDO::PARAM_STR],
                ':id' => [$ticketId, PDO::PARAM_INT],
            ]);
        } catch (\Throwable $e) {
            throw new RuntimeException('No se pudo actualizar la categoría del ticket.', 0, $e);
        }
        return true;
    }
    public function cerrarTicket(int $ticketId): bool
    {
        if ($ticketId <= 0) {
            return false;
        }
        $sql = 'UPDATE ' . $this->getTableName() . ' SET estado = :estado, fecha_cierre = NOW() WHERE id = :id';
        try {
            $this->db->execute($sql, [
                ':estado' => ['Cerrado', PDO::PARAM_STR],
                ':id' => [$ticketId, PDO::PARAM_INT],
            ]);
        } catch (\Throwable $e) {
            throw new RuntimeException('No se pudo cerrar el ticket.', 0, $e);
        }
        return true;
    }
    private function buildTicketParams(array $data): array
    {
        return [
            ':id_cooperativa' => [$data['id_cooperativa'] ?? null, $this->nullableInt($data['id_cooperativa'] ?? null)],
            ':prospecto_id' => [$data['prospecto_id'] ?? null, $this->nullableInt($data['prospecto_id'] ?? null)],
            ':asunto' => [$data['asunto'], PDO::PARAM_STR],
            ':categoria' => [$data['categoria'] ?? '', PDO::PARAM_STR],
            ':prioridad' => [$data['prioridad'], PDO::PARAM_STR],
            ':estado' => [$data['estado'], PDO::PARAM_STR],
            ':descripcion' => [$data['descripcion'], PDO::PARAM_STR],
            ':observaciones' => [$data['observaciones'] ?? null, $this->nullableStr($data['observaciones'] ?? null)],
            ':id_usuario_reporta' => [$data['id_usuario_reporta'], PDO::PARAM_INT],
            ':responsable_id' => [$data['responsable_id'] ?? null, $this->nullableInt($data['responsable_id'] ?? null)],
            ':fecha_apertura' => [$data['fecha_apertura'], PDO::PARAM_STR],
            ':fecha_cierre' => [$data['fecha_cierre'] ?? null, $this->nullableStr($data['fecha_cierre'] ?? null)],
            ':destino_departamento_id' => [$data['destino_departamento_id'] ?? null, $this->nullableInt($data['destino_departamento_id'] ?? null)],
            ':destino_tipo_id' => [$data['destino_tipo_id'] ?? null, $this->nullableInt($data['destino_tipo_id'] ?? null)],
            ':creado_por' => [$data['creado_por'] ?? null, $this->nullableInt($data['creado_por'] ?? null)],
        ];
    }
}