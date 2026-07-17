<?php
declare(strict_types=1);

namespace App\Repositories\Shared;

use App\Repositories\BaseRepository;
use DateTimeImmutable;
use PDO;
use RuntimeException;
use Throwable;

abstract class BaseTicketRepository extends BaseRepository
{
    abstract protected function getTableName(): string;
    abstract protected function getCoopsTableName(): string;
    abstract protected function getUsersTableName(): string;
    abstract protected function getDepartamentosTableName(): string;
    abstract protected function getTiposDepartamentoTableName(): string;
    abstract protected function getRoleId(): int;
    abstract protected function getCodPrefix(): string;
    abstract protected function getCategorias(): array;
    abstract protected function getPrioridades(): array;
    abstract protected function getEstados(): array;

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
            . ' t.destino_departamento_id, t.destino_tipo_id'
            . ' FROM ' . $this->getTableName() . ' t'
            . ' INNER JOIN ' . $this->getCoopsTableName() . ' coop ON coop.id_cooperativa = t.id_cooperativa'
            . ' LEFT JOIN ' . $this->getUsersTableName() . ' rep ON rep.id_usuario = t.id_usuario_reporta'
            . ' LEFT JOIN ' . $this->getUsersTableName() . ' resp ON resp.id_usuario = t.responsable_id'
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

    public function delete(int $id): void
    {
        try {
            $this->db->execute('DELETE FROM ' . $this->getTableName() . ' WHERE id = :id', [':id' => [$id, PDO::PARAM_INT]]);
        } catch (Throwable $e) {
            throw new RuntimeException('No se pudo eliminar el ticket.', 0, $e);
        }
    }

    public function find(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }

        $sql = 'SELECT t.*, coop.nombre AS cooperativa, rep.nombre_completo AS reportado_por,'
            . ' resp.nombre_completo AS responsable_nombre'
            . ' FROM ' . $this->getTableName() . ' t'
            . ' INNER JOIN ' . $this->getCoopsTableName() . ' coop ON coop.id_cooperativa = t.id_cooperativa'
            . ' LEFT JOIN ' . $this->getUsersTableName() . ' rep ON rep.id_usuario = t.id_usuario_reporta'
            . ' LEFT JOIN ' . $this->getUsersTableName() . ' resp ON resp.id_usuario = t.responsable_id'
            . ' WHERE t.id = :id';

        try {
            $row = $this->db->fetch($sql, [':id' => [$id, PDO::PARAM_INT]]);
        } catch (Throwable $e) {
            throw new RuntimeException('No se pudo obtener el ticket solicitado.', 0, $e);
        }

        return $row ? $this->mapRow($row) : null;
    }

    public function listadoCooperativas(): array
    {
        $sql = 'SELECT id_cooperativa AS id, nombre FROM ' . $this->getCoopsTableName()
            . ' WHERE activa = true ORDER BY nombre ASC';

        try {
            $rows = $this->db->fetchAll($sql);
        } catch (Throwable $e) {
            throw new RuntimeException('No se pudieron obtener las cooperativas.', 0, $e);
        }

        $items = [];
        foreach ($rows as $row) {
            if (!isset($row['id'], $row['nombre'])) {
                continue;
            }
            $items[] = [
                'id'     => (int)$row['id'],
                'nombre' => (string)$row['nombre'],
            ];
        }

        return $items;
    }

    public function listadoUsuarios(): array
    {
        $sql = 'SELECT id_usuario AS id, nombre_completo AS nombre, email'
            . ' FROM ' . $this->getUsersTableName()
            . ' WHERE id_rol = :rol AND activo = true'
            . ' ORDER BY nombre_completo ASC';

        try {
            $rows = $this->db->fetchAll($sql, [':rol' => [$this->getRoleId(), PDO::PARAM_INT]]);
        } catch (Throwable $e) {
            throw new RuntimeException('No se pudieron obtener los usuarios del módulo.', 0, $e);
        }

        $items = [];
        foreach ($rows as $row) {
            if (!isset($row['id'], $row['nombre'])) {
                continue;
            }
            $items[] = [
                'id'    => (int)$row['id'],
                'nombre'=> (string)$row['nombre'],
                'email' => isset($row['email']) ? (string)$row['email'] : null,
            ];
        }

        return $items;
    }

    public function catalogoPrioridades(): array
    {
        return $this->getPrioridades();
    }

    public function catalogoEstados(): array
    {
        return $this->getEstados();
    }

    public function catalogoCategorias(): array
    {
        return $this->getCategorias();
    }

    public function sugerenciasBusqueda(string $term, int $limit = 10, ?int $responsableId = null): array
    {
        $term = trim($term);
        if ($term === '') {
            return [];
        }
        $limit = max(1, min(25, $limit));

        $sql = 'SELECT id, codigo, asunto, estado, prioridad'
            . ' FROM ' . $this->getTableName()
            . ' WHERE (codigo ILIKE :term OR asunto ILIKE :term)';

        if ($responsableId !== null && $responsableId > 0) {
            $sql .= ' AND (responsable_id = :responsable OR id_usuario_reporta = :responsable)';
        }

        $sql .= ' ORDER BY fecha_apertura DESC LIMIT :limit';

        $params = [
            ':term'  => ['%' . $term . '%', PDO::PARAM_STR],
            ':limit' => [$limit, PDO::PARAM_INT],
        ];
        if ($responsableId !== null && $responsableId > 0) {
            $params[':responsable'] = [$responsableId, PDO::PARAM_INT];
        }

        try {
            $rows = $this->db->fetchAll($sql, $params);
        } catch (Throwable $e) {
            throw new RuntimeException('No se pudieron obtener sugerencias de tickets.', 0, $e);
        }

        $items = [];
        foreach ($rows as $row) {
            if (!isset($row['id'])) {
                continue;
            }
            $items[] = [
                'id'    => (string)$row['id'],
                'term'  => (string)($row['codigo'] ?? ''),
                'label' => sprintf(
                    '%s · %s · %s',
                    $row['codigo'] ?? 'Ticket',
                    $row['asunto'] ?? '',
                    $row['estado'] ?? ''
                ),
            ];
        }

        return $items;
    }

    public function listadoDepartamentos(): array
    {
        $sql = 'SELECT id, nombre, clave FROM ' . $this->getDepartamentosTableName() . ' ORDER BY nombre ASC';

        try {
            $rows = $this->db->fetchAll($sql);
        } catch (Throwable $e) {
            throw new RuntimeException('No se pudieron obtener los departamentos.', 0, $e);
        }

        $items = [];
        foreach ($rows as $row) {
            if (!isset($row['id'], $row['nombre'], $row['clave'])) {
                continue;
            }
            $items[] = [
                'id'     => (int)$row['id'],
                'nombre' => (string)$row['nombre'],
                'clave'  => (string)$row['clave'],
            ];
        }

        return $items;
    }

    public function tiposPorDepartamento(): array
    {
        $sql = 'SELECT id, departamento_id, nombre, referencia_id'
            . ' FROM ' . $this->getTiposDepartamentoTableName()
            . ' ORDER BY departamento_id ASC, orden ASC, nombre ASC';

        try {
            $rows = $this->db->fetchAll($sql);
        } catch (Throwable $e) {
            throw new RuntimeException('No se pudieron obtener los tipos de soporte por departamento.', 0, $e);
        }

        $items = [];
        foreach ($rows as $row) {
            if (!isset($row['departamento_id'], $row['id'], $row['nombre'])) {
                continue;
            }
            $deptId = (int)$row['departamento_id'];
            if (!isset($items[$deptId])) {
                $items[$deptId] = [];
            }
            $items[$deptId][] = [
                'id'         => (int)$row['id'],
                'nombre'     => (string)$row['nombre'],
                'referencia' => isset($row['referencia_id']) ? (int)$row['referencia_id'] : null,
            ];
        }

        return $items;
    }

    public function actualizarEstado(int $id, string $estado, ?string $fechaCierre): void
    {
        $sql = 'UPDATE ' . $this->getTableName() . ' SET estado = :estado, fecha_cierre = :fecha_cierre, updated_at = NOW() WHERE id = :id';
        $params = [
            ':estado'      => [$estado, PDO::PARAM_STR],
            ':fecha_cierre'=> [$fechaCierre, $this->nullableStr($fechaCierre)],
            ':id'          => [$id, PDO::PARAM_INT],
        ];

        try {
            $this->db->execute($sql, $params);
        } catch (Throwable $e) {
            throw new RuntimeException('No se pudo actualizar el estado del ticket.', 0, $e);
        }
    }

    protected function buildFilters(array $filters, array &$bindings): string
    {
        $conditions = [];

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
        if (!empty($filters['coop']) || !empty($filters['entidad'])) {
            $coopValue = !empty($filters['entidad']) ? (int)$filters['entidad'] : (int)$filters['coop'];
            $conditions[] = 't.id_cooperativa = :coop';
            $bindings[':coop'] = [$coopValue, PDO::PARAM_INT];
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
            $conditions[] = '(t.codigo ILIKE :q OR t.asunto ILIKE :q OR t.descripcion ILIKE :q)';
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

    protected function buildParams(array $data): array
    {
        return [
            ':id_cooperativa'         => [$data['id_cooperativa'], PDO::PARAM_INT],
            ':asunto'                 => [$data['asunto'], PDO::PARAM_STR],
            ':categoria'              => [$data['categoria'] ?? '', PDO::PARAM_STR],
            ':prioridad'              => [$data['prioridad'], PDO::PARAM_STR],
            ':estado'                 => [$data['estado'], PDO::PARAM_STR],
            ':descripcion'            => [$data['descripcion'], PDO::PARAM_STR],
            ':observaciones'          => [$data['observaciones'] ?? null, $this->nullableStr($data['observaciones'] ?? null)],
            ':id_usuario_reporta'     => [$data['id_usuario_reporta'], PDO::PARAM_INT],
            ':responsable_id'         => [$data['responsable_id'] ?? null, $this->nullableInt($data['responsable_id'] ?? null)],
            ':fecha_apertura'         => [$data['fecha_apertura'], PDO::PARAM_STR],
            ':fecha_cierre'           => [$data['fecha_cierre'] ?? null, $this->nullableStr($data['fecha_cierre'] ?? null)],
            ':destino_departamento_id'=> [$data['destino_departamento_id'] ?? null, $this->nullableInt($data['destino_departamento_id'] ?? null)],
            ':destino_tipo_id'        => [$data['destino_tipo_id'] ?? null, $this->nullableInt($data['destino_tipo_id'] ?? null)],
            ':creado_por'             => [$data['creado_por'] ?? null, $this->nullableInt($data['creado_por'] ?? null)],
        ];
    }

    protected function nullableStr($value): int
    {
        return ($value === null || $value === '') ? PDO::PARAM_NULL : PDO::PARAM_STR;
    }

    protected function nullableInt($value): int
    {
        return ($value === null || $value === '' || (int)$value <= 0) ? PDO::PARAM_NULL : PDO::PARAM_INT;
    }

    protected function generateCodigo(): string
    {
        $year = date('Y');
        $sql = 'SELECT COALESCE(MAX(id), 0) + 1 AS next_id FROM ' . $this->getTableName()
            . ' WHERE EXTRACT(YEAR FROM fecha_apertura) = :year';

        try {
            $row = $this->db->fetch($sql, [':year' => [$year, PDO::PARAM_STR]]);
        } catch (Throwable $e) {
            throw new RuntimeException('No se pudo generar el código del ticket.', 0, $e);
        }

        $next = $row ? (int)$row['next_id'] : 1;
        return sprintf('%s-%s-%05d', $this->getCodPrefix(), $year, $next);
    }

    protected function mapRow(array $row): array
    {
        return [
            'id'                      => isset($row['id']) ? (int)$row['id'] : 0,
            'codigo'                  => (string)($row['codigo'] ?? ''),
            'id_cooperativa'          => isset($row['id_cooperativa']) ? (int)$row['id_cooperativa'] : null,
            'cooperativa'             => isset($row['cooperativa']) ? (string)$row['cooperativa'] : null,
            'asunto'                  => isset($row['asunto']) ? (string)$row['asunto'] : '',
            'categoria'               => isset($row['categoria']) ? (string)$row['categoria'] : '',
            'prioridad'               => isset($row['prioridad']) ? (string)$row['prioridad'] : '',
            'estado'                  => isset($row['estado']) ? (string)$row['estado'] : '',
            'descripcion'             => isset($row['descripcion']) ? (string)$row['descripcion'] : '',
            'observaciones'           => isset($row['observaciones']) ? (string)$row['observaciones'] : '',
            'fecha_apertura'          => isset($row['fecha_apertura']) ? (string)$row['fecha_apertura'] : '',
            'fecha_cierre'            => isset($row['fecha_cierre']) ? (string)$row['fecha_cierre'] : '',
            'id_usuario_reporta'      => isset($row['id_usuario_reporta']) ? (int)$row['id_usuario_reporta'] : null,
            'reportado_por'           => isset($row['reportado_por']) ? (string)$row['reportado_por'] : '',
            'responsable_id'          => isset($row['responsable_id']) ? (int)$row['responsable_id'] : null,
            'responsable'             => isset($row['responsable_nombre']) ? (string)$row['responsable_nombre'] : '',
            'destino_departamento_id' => isset($row['destino_departamento_id']) ? (int)$row['destino_departamento_id'] : null,
            'destino_tipo_id'         => isset($row['destino_tipo_id']) ? (int)$row['destino_tipo_id'] : null,
        ];
    }

    public function resumenDashboard(): array
    {
        $sql = '
            SELECT
                COUNT(*) AS total,
                COUNT(*) FILTER (WHERE estado <> \'Cerrado\') AS abiertos,
                COUNT(*) FILTER (
                    WHERE estado = \'Cerrado\' AND fecha_cierre >= date_trunc(\'month\', now())
                ) AS cerrados_mes,
                COUNT(*) FILTER (
                    WHERE prioridad = \'Crítica\' AND estado <> \'Cerrado\'
                ) AS criticos_abiertos
            FROM ' . $this->getTableName();

        try {
            $row = $this->db->fetch($sql);
        } catch (Throwable $e) {
            throw new RuntimeException('No se pudieron calcular los indicadores de tickets.', 0, $e);
        }

        return [
            'total'             => isset($row['total']) ? (int)$row['total'] : 0,
            'abiertos'          => isset($row['abiertos']) ? (int)$row['abiertos'] : 0,
            'cerrados_mes'      => isset($row['cerrados_mes']) ? (int)$row['cerrados_mes'] : 0,
            'criticos_abiertos' => isset($row['criticos_abiertos']) ? (int)$row['criticos_abiertos'] : 0,
        ];
    }

    public function actividadMensual(int $months = 6): array
    {
        $months = max(1, min(18, $months));
        $from = new DateTimeImmutable('first day of this month 00:00:00');
        $from = $from->modify('-' . ($months - 1) . ' months');
        $desde = $from ? $from->format('Y-m-d H:i:s') : date('Y-m-01 00:00:00');

        $sql = '
            SELECT
                to_char(date_trunc(\'month\', fecha_apertura), \'YYYY-MM\') AS periodo,
                COUNT(*) AS total
            FROM ' . $this->getTableName() . '
            WHERE fecha_apertura >= :desde
            GROUP BY date_trunc(\'month\', fecha_apertura)
            ORDER BY date_trunc(\'month\', fecha_apertura) ASC
        ';

        try {
            $rows = $this->db->fetchAll($sql, [':desde' => [$desde, PDO::PARAM_STR]]);
        } catch (Throwable $e) {
            throw new RuntimeException('No se pudo obtener la actividad mensual de tickets.', 0, $e);
        }

        $labels = [];
        $counts = [];
        foreach ($rows as $row) {
            $labels[] = isset($row['periodo']) ? (string)$row['periodo'] : '';
            $counts[] = isset($row['total']) ? (int)$row['total'] : 0;
        }

        return ['labels' => $labels, 'counts' => $counts];
    }

    public function tiposPorCategoria(): array
    {
        $sql = '
            SELECT
                COALESCE(NULLIF(categoria, \'\'), \'Sin categoría\') AS categoria,
                COUNT(*) AS total
            FROM ' . $this->getTableName() . '
            GROUP BY categoria
            ORDER BY total DESC, categoria ASC
        ';

        try {
            $rows = $this->db->fetchAll($sql);
        } catch (Throwable $e) {
            throw new RuntimeException('No se pudo obtener la distribución de tickets por tipo.', 0, $e);
        }

        $labels = [];
        $counts = [];
        foreach ($rows as $row) {
            $labels[] = isset($row['categoria']) ? (string)$row['categoria'] : 'Sin categoría';
            $counts[] = isset($row['total']) ? (int)$row['total'] : 0;
        }

        return ['labels' => $labels, 'counts' => $counts];
    }

    protected function paramType($value, bool $forceInt = false)
    {
        if ($value === null || $value === '') {
            return PDO::PARAM_NULL;
        }

        if ($forceInt) {
            return PDO::PARAM_INT;
        }

        return PDO::PARAM_STR;
    }
}
