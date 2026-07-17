<?php
declare(strict_types=1);
namespace App\Repositories\Comercial;
use App\Repositories\BaseRepository;
use PDO;
use RuntimeException;
final class PendientesRepository extends BaseRepository
{
    private const TABLE = 'public.comercial_pendientes';
    private const TIPOS_TABLE = 'public.comercial_pendientes_tipos';
    private const USERS = 'public.usuarios';
    private const TICKETS = 'public.comercial_tickets';
    public function paginate(array $filters, int $page, int $perPage): array
    {
        $page = max(1, $page);
        $perPage = max(5, min(100, $perPage));
        $offset = ($page - 1) * $perPage;
        $bindings = [];
        $where = $this->buildFilters($filters, $bindings);
        $countSql = 'SELECT COUNT(*) AS total FROM ' . self::TABLE . ' p
            LEFT JOIN ' . self::USERS . ' resp ON resp.id_usuario = p.responsable_id
            LEFT JOIN ' . self::USERS . ' creador ON creador.id_usuario = p.creado_por'
            . ($where !== '' ? ' ' . $where : '');
        try {
            $row = $this->db->fetch($countSql, $bindings);
        } catch (\Throwable $e) {
            throw new RuntimeException('No se pudo contar los pendientes.', 0, $e);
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
        $sql = $this->selectClause()
            . ($where !== '' ? ' ' . $where : '') . '
            ORDER BY p.fecha_evento ASC, p.hora_inicio ASC, p.id DESC
            LIMIT :limit OFFSET :offset';
        try {
            $rows = $this->db->fetchAll($sql, $bindings);
        } catch (\Throwable $e) {
            throw new RuntimeException('No se pudo obtener los pendientes.', 0, $e);
        }
        return [
            'items' => array_map([$this, 'mapRow'], $rows),
            'total' => $total,
            'page' => $page,
            'perPage' => $perPage,
        ];
    }
    public function findByDateRange(string $desde, string $hasta, array $filters = []): array
    {
        $bindings = [
            ':desde' => [$desde, PDO::PARAM_STR],
            ':hasta' => [$hasta, PDO::PARAM_STR],
        ];
        $conditions = ['p.fecha_evento >= :desde', 'p.fecha_evento <= :hasta'];
        if (!empty($filters['responsable'])) {
            $conditions[] = 'p.responsable_id = :responsable';
            $bindings[':responsable'] = [(int)$filters['responsable'], PDO::PARAM_INT];
        }
        if (!empty($filters['tipo'])) {
            $conditions[] = 'p.tipo = :tipo';
            $bindings[':tipo'] = [$filters['tipo'], PDO::PARAM_STR];
        }
        if (!empty($filters['estado'])) {
            $conditions[] = 'p.estado = :estado';
            $bindings[':estado'] = [$filters['estado'], PDO::PARAM_STR];
        }
        $where = 'WHERE ' . implode(' AND ', $conditions);
        $sql = $this->selectClause() . ' ' . $where . '
            ORDER BY p.fecha_evento ASC, p.hora_inicio ASC, p.id ASC';
        try {
            $rows = $this->db->fetchAll($sql, $bindings);
        } catch (\Throwable $e) {
            throw new RuntimeException('No se pudo obtener los pendientes por rango.', 0, $e);
        }
        return array_map([$this, 'mapRow'], $rows);
    }
    public function findByDate(string $fecha, array $filters = []): array
    {
        return $this->findByDateRange($fecha, $fecha, $filters);
    }
    public function find(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }
        $sql = $this->selectClause() . ' WHERE p.id = :id LIMIT 1';
        try {
            $row = $this->db->fetch($sql, [':id' => [$id, PDO::PARAM_INT]]);
        } catch (\Throwable $e) {
            throw new RuntimeException('No se pudo obtener el pendiente.', 0, $e);
        }
        return $row ? $this->mapRow($row) : null;
    }
    public function create(array $data): int
    {
        $sql = 'INSERT INTO ' . self::TABLE . ' (
                titulo,
                descripcion,
                tipo,
                fecha_evento,
                fecha_fin,
                hora_inicio,
                hora_fin,
                ubicacion,
                responsable_id,
                ticket_id,
                estado,
                prioridad,
                recordatorio_minutos,
                notas,
                creado_por,
                created_at
            ) VALUES (
                :titulo,
                :descripcion,
                :tipo,
                :fecha_evento,
                :fecha_fin,
                :hora_inicio,
                :hora_fin,
                :ubicacion,
                :responsable_id,
                :ticket_id,
                :estado,
                :prioridad,
                :recordatorio_minutos,
                :notas,
                :creado_por,
                NOW()
            ) RETURNING id';
        $fechaFin = isset($data['fecha_fin']) && $data['fecha_fin'] !== '' ? $data['fecha_fin'] : null;
        $horaInicio = isset($data['hora_inicio']) && $data['hora_inicio'] !== '' ? $data['hora_inicio'] : null;
        $horaFin = isset($data['hora_fin']) && $data['hora_fin'] !== '' ? $data['hora_fin'] : null;
        $ubicacion = isset($data['ubicacion']) && $data['ubicacion'] !== '' ? $data['ubicacion'] : null;
        $responsableId = isset($data['responsable_id']) && $data['responsable_id'] > 0 ? (int)$data['responsable_id'] : null;
        $ticketId = isset($data['ticket_id']) && $data['ticket_id'] > 0 ? (int)$data['ticket_id'] : null;
        $recordatorio = isset($data['recordatorio_minutos']) && $data['recordatorio_minutos'] !== '' ? (int)$data['recordatorio_minutos'] : null;
        $notas = isset($data['notas']) && $data['notas'] !== '' ? $data['notas'] : null;
        $creadoPor = isset($data['creado_por']) && $data['creado_por'] > 0 ? (int)$data['creado_por'] : null;
        $params = [
            ':titulo' => [$data['titulo'], PDO::PARAM_STR],
            ':descripcion' => [$data['descripcion'] ?? '', PDO::PARAM_STR],
            ':tipo' => [$data['tipo'] ?? 'reunion', PDO::PARAM_STR],
            ':fecha_evento' => [$data['fecha_evento'], PDO::PARAM_STR],
            ':fecha_fin' => [$fechaFin, $fechaFin === null ? PDO::PARAM_NULL : PDO::PARAM_STR],
            ':hora_inicio' => [$horaInicio, $horaInicio === null ? PDO::PARAM_NULL : PDO::PARAM_STR],
            ':hora_fin' => [$horaFin, $horaFin === null ? PDO::PARAM_NULL : PDO::PARAM_STR],
            ':ubicacion' => [$ubicacion, $ubicacion === null ? PDO::PARAM_NULL : PDO::PARAM_STR],
            ':responsable_id' => [$responsableId, $responsableId === null ? PDO::PARAM_NULL : PDO::PARAM_INT],
            ':ticket_id' => [$ticketId, $ticketId === null ? PDO::PARAM_NULL : PDO::PARAM_INT],
            ':estado' => [$data['estado'] ?? 'pendiente', PDO::PARAM_STR],
            ':prioridad' => [$data['prioridad'] ?? 'normal', PDO::PARAM_STR],
            ':recordatorio_minutos' => [$recordatorio, $recordatorio === null ? PDO::PARAM_NULL : PDO::PARAM_INT],
            ':notas' => [$notas, $notas === null ? PDO::PARAM_NULL : PDO::PARAM_STR],
            ':creado_por' => [$creadoPor, $creadoPor === null ? PDO::PARAM_NULL : PDO::PARAM_INT],
        ];
        try {
            $rows = $this->db->execute($sql, $params);
        } catch (\Throwable $e) {
            throw new RuntimeException('No se pudo crear el pendiente.', 0, $e);
        }
        $row = is_array($rows) && isset($rows[0]['id']) ? $rows[0] : null;
        return $row ? (int)$row['id'] : 0;
    }
    public function update(int $id, array $data): bool
    {
        if ($id <= 0) {
            return false;
        }
        $fechaFin = isset($data['fecha_fin']) && $data['fecha_fin'] !== '' ? $data['fecha_fin'] : null;
        $horaInicio = isset($data['hora_inicio']) && $data['hora_inicio'] !== '' ? $data['hora_inicio'] : null;
        $horaFin = isset($data['hora_fin']) && $data['hora_fin'] !== '' ? $data['hora_fin'] : null;
        $ubicacion = isset($data['ubicacion']) && $data['ubicacion'] !== '' ? $data['ubicacion'] : null;
        $responsableId = isset($data['responsable_id']) && $data['responsable_id'] > 0 ? (int)$data['responsable_id'] : null;
        $ticketId = isset($data['ticket_id']) && $data['ticket_id'] > 0 ? (int)$data['ticket_id'] : null;
        $recordatorio = isset($data['recordatorio_minutos']) && $data['recordatorio_minutos'] !== '' ? (int)$data['recordatorio_minutos'] : null;
        $notas = isset($data['notas']) && $data['notas'] !== '' ? $data['notas'] : null;
        $sql = 'UPDATE ' . self::TABLE . ' SET
                titulo = :titulo,
                descripcion = :descripcion,
                tipo = :tipo,
                fecha_evento = :fecha_evento,
                fecha_fin = :fecha_fin,
                hora_inicio = :hora_inicio,
                hora_fin = :hora_fin,
                ubicacion = :ubicacion,
                responsable_id = :responsable_id,
                ticket_id = :ticket_id,
                estado = :estado,
                prioridad = :prioridad,
                recordatorio_minutos = :recordatorio_minutos,
                notas = :notas,
                updated_at = NOW()
            WHERE id = :id';
        $params = [
            ':id' => [$id, PDO::PARAM_INT],
            ':titulo' => [$data['titulo'], PDO::PARAM_STR],
            ':descripcion' => [$data['descripcion'] ?? '', PDO::PARAM_STR],
            ':tipo' => [$data['tipo'] ?? 'reunion', PDO::PARAM_STR],
            ':fecha_evento' => [$data['fecha_evento'], PDO::PARAM_STR],
            ':fecha_fin' => [$fechaFin, $fechaFin === null ? PDO::PARAM_NULL : PDO::PARAM_STR],
            ':hora_inicio' => [$horaInicio, $horaInicio === null ? PDO::PARAM_NULL : PDO::PARAM_STR],
            ':hora_fin' => [$horaFin, $horaFin === null ? PDO::PARAM_NULL : PDO::PARAM_STR],
            ':ubicacion' => [$ubicacion, $ubicacion === null ? PDO::PARAM_NULL : PDO::PARAM_STR],
            ':responsable_id' => [$responsableId, $responsableId === null ? PDO::PARAM_NULL : PDO::PARAM_INT],
            ':ticket_id' => [$ticketId, $ticketId === null ? PDO::PARAM_NULL : PDO::PARAM_INT],
            ':estado' => [$data['estado'] ?? 'pendiente', PDO::PARAM_STR],
            ':prioridad' => [$data['prioridad'] ?? 'normal', PDO::PARAM_STR],
            ':recordatorio_minutos' => [$recordatorio, $recordatorio === null ? PDO::PARAM_NULL : PDO::PARAM_INT],
            ':notas' => [$notas, $notas === null ? PDO::PARAM_NULL : PDO::PARAM_STR],
        ];
        try {
            $this->db->execute($sql, $params);
        } catch (\Throwable $e) {
            throw new RuntimeException('No se pudo actualizar el pendiente.', 0, $e);
        }
        return true;
    }
    public function updateEstado(int $id, string $estado): bool
    {
        if ($id <= 0) {
            return false;
        }
        $sql = 'UPDATE ' . self::TABLE . ' SET estado = :estado, updated_at = NOW() WHERE id = :id';
        $params = [
            ':id' => [$id, PDO::PARAM_INT],
            ':estado' => [$estado, PDO::PARAM_STR],
        ];
        try {
            $this->db->execute($sql, $params);
        } catch (\Throwable $e) {
            throw new RuntimeException('No se pudo actualizar el estado del pendiente.', 0, $e);
        }
        return true;
    }
    public function delete(int $id): bool
    {
        if ($id <= 0) {
            return false;
        }
        try {
            $this->db->execute('DELETE FROM ' . self::TABLE . ' WHERE id = :id', [':id' => [$id, PDO::PARAM_INT]]);
        } catch (\Throwable $e) {
            throw new RuntimeException('No se pudo eliminar el pendiente.', 0, $e);
        }
        return true;
    }
    public function getTipos(): array
    {
        $sql = 'SELECT id, nombre, color, icono FROM ' . self::TIPOS_TABLE . ' WHERE activo = true ORDER BY nombre ASC';
        try {
            $rows = $this->db->fetchAll($sql, []);
        } catch (\Throwable $e) {
            return $this->getTiposDefault();
        }
        if (empty($rows)) {
            return $this->getTiposDefault();
        }
        $tipos = [];
        foreach ($rows as $row) {
            $tipos[] = [
                'id' => (int)$row['id'],
                'nombre' => (string)$row['nombre'],
                'color' => (string)($row['color'] ?? '#6b7280'),
                'icono' => (string)($row['icono'] ?? 'event'),
            ];
        }
        return $tipos;
    }
    public function getTiposDefault(): array
    {
        return [
            ['id' => 0, 'nombre' => 'Reunión', 'color' => '#3b82f6', 'icono' => 'groups'],
            ['id' => 0, 'nombre' => 'Llamada', 'color' => '#8b5cf6', 'icono' => 'call'],
            ['id' => 0, 'nombre' => 'Visita', 'color' => '#10b981', 'icono' => 'directions_walk'],
            ['id' => 0, 'nombre' => 'Presentación', 'color' => '#f59e0b', 'icono' => 'slideshow'],
            ['id' => 0, 'nombre' => 'Capacitación', 'color' => '#06b6d4', 'icono' => 'school'],
            ['id' => 0, 'nombre' => 'Seguimiento', 'color' => '#6366f1', 'icono' => 'trending_up'],
            ['id' => 0, 'nombre' => 'Entrega', 'color' => '#84cc16', 'icono' => 'package_2'],
            ['id' => 0, 'nombre' => 'Evento', 'color' => '#ec4899', 'icono' => 'celebration'],
            ['id' => 0, 'nombre' => 'Otro', 'color' => '#6b7280', 'icono' => 'event'],
        ];
    }
    public function getTiposForSelect(): array
    {
        $tipos = $this->getTipos();
        $result = [];
        foreach ($tipos as $tipo) {
            $result[$tipo['nombre']] = $tipo['nombre'];
        }
        return $result;
    }
    public function findTipo(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }
        $sql = 'SELECT id, nombre, color, icono, activo FROM ' . self::TIPOS_TABLE . ' WHERE id = :id LIMIT 1';
        try {
            $row = $this->db->fetch($sql, [':id' => [$id, PDO::PARAM_INT]]);
        } catch (\Throwable $e) {
            return null;
        }
        if (!$row) {
            return null;
        }
        return [
            'id' => (int)$row['id'],
            'nombre' => (string)$row['nombre'],
            'color' => (string)($row['color'] ?? '#6b7280'),
            'icono' => (string)($row['icono'] ?? 'event'),
            'activo' => (bool)$row['activo'],
        ];
    }
    public function createTipo(array $data): int
    {
        $sql = 'INSERT INTO ' . self::TIPOS_TABLE . ' (nombre, color, icono, activo, created_at)
                VALUES (:nombre, :color, :icono, true, NOW())
                RETURNING id';
        $params = [
            ':nombre' => [$data['nombre'], PDO::PARAM_STR],
            ':color' => [$data['color'] ?? '#6b7280', PDO::PARAM_STR],
            ':icono' => [$data['icono'] ?? 'event', PDO::PARAM_STR],
        ];
        try {
            $rows = $this->db->execute($sql, $params);
        } catch (\Throwable $e) {
            throw new RuntimeException('No se pudo crear el tipo.', 0, $e);
        }
        $row = is_array($rows) && isset($rows[0]['id']) ? $rows[0] : null;
        return $row ? (int)$row['id'] : 0;
    }
    public function updateTipo(int $id, array $data): bool
    {
        if ($id <= 0) {
            return false;
        }
        $sql = 'UPDATE ' . self::TIPOS_TABLE . ' SET
                nombre = :nombre,
                color = :color,
                icono = :icono
            WHERE id = :id';
        $params = [
            ':id' => [$id, PDO::PARAM_INT],
            ':nombre' => [$data['nombre'], PDO::PARAM_STR],
            ':color' => [$data['color'] ?? '#6b7280', PDO::PARAM_STR],
            ':icono' => [$data['icono'] ?? 'event', PDO::PARAM_STR],
        ];
        try {
            $this->db->execute($sql, $params);
        } catch (\Throwable $e) {
            throw new RuntimeException('No se pudo actualizar el tipo.', 0, $e);
        }
        return true;
    }
    public function deleteTipo(int $id): bool
    {
        if ($id <= 0) {
            return false;
        }
        $sql = 'UPDATE ' . self::TIPOS_TABLE . ' SET activo = false WHERE id = :id';
        try {
            $this->db->execute($sql, [':id' => [$id, PDO::PARAM_INT]]);
        } catch (\Throwable $e) {
            throw new RuntimeException('No se pudo eliminar el tipo.', 0, $e);
        }
        return true;
    }
    public function getIconosDisponibles(): array
    {
        return [
            'event' => 'Evento',
            'groups' => 'Reunión',
            'call' => 'Llamada',
            'directions_walk' => 'Visita',
            'slideshow' => 'Presentación',
            'school' => 'Capacitación',
            'trending_up' => 'Seguimiento',
            'package_2' => 'Entrega',
            'celebration' => 'Celebración',
            'handshake' => 'Negociación',
            'videocam' => 'Videollamada',
            'mail' => 'Correo',
            'description' => 'Documento',
            'task' => 'Tarea',
            'flag' => 'Hito',
            'star' => 'Importante',
            'bookmark' => 'Marcador',
            'work' => 'Trabajo',
            'flight' => 'Viaje',
            'restaurant' => 'Comida',
        ];
    }
    public function getEstados(): array
    {
        return [
            'pendiente' => 'Pendiente',
            'confirmado' => 'Confirmado',
            'en_progreso' => 'En progreso',
            'completado' => 'Completado',
            'cancelado' => 'Cancelado',
            'pospuesto' => 'Pospuesto',
        ];
    }
    public function getPrioridades(): array
    {
        return [
            'baja' => 'Baja',
            'normal' => 'Normal',
            'alta' => 'Alta',
            'urgente' => 'Urgente',
        ];
    }
    public function getRecordatorios(): array
    {
        return [
            0 => 'Sin recordatorio',
            15 => '15 minutos antes',
            30 => '30 minutos antes',
            60 => '1 hora antes',
            120 => '2 horas antes',
            1440 => '1 día antes',
            2880 => '2 días antes',
        ];
    }
    public function fechasConPendientes(string $mes, array $filters = []): array
    {
        $inicio = $mes . '-01';
        $fin = date('Y-m-t', strtotime($inicio));
        $bindings = [
            ':desde' => [$inicio, PDO::PARAM_STR],
            ':hasta' => [$fin, PDO::PARAM_STR],
        ];
        $conditions = ['p.fecha_evento >= :desde', 'p.fecha_evento <= :hasta'];
        if (!empty($filters['responsable'])) {
            $conditions[] = 'p.responsable_id = :responsable';
            $bindings[':responsable'] = [(int)$filters['responsable'], PDO::PARAM_INT];
        }
        $where = 'WHERE ' . implode(' AND ', $conditions);
        $sql = "SELECT fecha_evento::date AS fecha, COUNT(*) AS total,
                SUM(CASE WHEN estado = 'completado' THEN 1 ELSE 0 END) AS completados,
                SUM(CASE WHEN estado = 'cancelado' THEN 1 ELSE 0 END) AS cancelados,
                SUM(CASE WHEN estado NOT IN ('completado', 'cancelado') THEN 1 ELSE 0 END) AS activos
            FROM " . self::TABLE . " p
            {$where}
            GROUP BY fecha_evento::date
            ORDER BY fecha ASC";
        try {
            $rows = $this->db->fetchAll($sql, $bindings);
        } catch (\Throwable $e) {
            return [];
        }
        $fechas = [];
        foreach ($rows as $row) {
            if (isset($row['fecha'])) {
                $fechas[(string)$row['fecha']] = [
                    'total' => (int)($row['total'] ?? 0),
                    'completados' => (int)($row['completados'] ?? 0),
                    'cancelados' => (int)($row['cancelados'] ?? 0),
                    'activos' => (int)($row['activos'] ?? 0),
                ];
            }
        }
        return $fechas;
    }
    public function pendientesProximos(int $dias = 7, ?int $responsableId = null): array
    {
        $hoy = date('Y-m-d');
        $hasta = date('Y-m-d', strtotime("+{$dias} days"));
        $bindings = [
            ':desde' => [$hoy, PDO::PARAM_STR],
            ':hasta' => [$hasta, PDO::PARAM_STR],
        ];
        $conditions = [
            'p.fecha_evento >= :desde',
            'p.fecha_evento <= :hasta',
            "p.estado NOT IN ('completado', 'cancelado')",
        ];
        if ($responsableId !== null && $responsableId > 0) {
            $conditions[] = 'p.responsable_id = :responsable';
            $bindings[':responsable'] = [$responsableId, PDO::PARAM_INT];
        }
        $where = 'WHERE ' . implode(' AND ', $conditions);
        $sql = $this->selectClause() . ' ' . $where . '
            ORDER BY p.fecha_evento ASC, p.hora_inicio ASC
            LIMIT 50';
        try {
            $rows = $this->db->fetchAll($sql, $bindings);
        } catch (\Throwable $e) {
            return [];
        }
        return array_map([$this, 'mapRow'], $rows);
    }
    public function contarPorEstado(?int $responsableId = null): array
    {
        $bindings = [];
        $conditions = [];
        if ($responsableId !== null && $responsableId > 0) {
            $conditions[] = 'responsable_id = :responsable';
            $bindings[':responsable'] = [$responsableId, PDO::PARAM_INT];
        }
        $where = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';
        $sql = "SELECT estado, COUNT(*) AS total FROM " . self::TABLE . " {$where} GROUP BY estado";
        try {
            $rows = $this->db->fetchAll($sql, $bindings);
        } catch (\Throwable $e) {
            return [];
        }
        $conteo = [];
        foreach ($rows as $row) {
            if (isset($row['estado'])) {
                $conteo[(string)$row['estado']] = (int)($row['total'] ?? 0);
            }
        }
        return $conteo;
    }
    private function selectClause(): string
    {
        return 'SELECT
            p.id,
            p.titulo,
            p.descripcion,
            p.tipo,
            p.fecha_evento::date AS fecha_evento,
            p.fecha_fin::date AS fecha_fin,
            p.hora_inicio,
            p.hora_fin,
            p.ubicacion,
            p.responsable_id,
            p.ticket_id,
            p.estado,
            p.prioridad,
            p.recordatorio_minutos,
            p.notas,
            p.creado_por,
            p.created_at,
            p.updated_at,
            COALESCE(resp.nombre_completo, resp.username, \'\') AS responsable_nombre,
            COALESCE(creador.nombre_completo, creador.username, \'\') AS creador_nombre,
            t.codigo AS ticket_codigo,
            t.asunto AS ticket_asunto
        FROM ' . self::TABLE . ' p
        LEFT JOIN ' . self::USERS . ' resp ON resp.id_usuario = p.responsable_id
        LEFT JOIN ' . self::USERS . ' creador ON creador.id_usuario = p.creado_por
        LEFT JOIN ' . self::TICKETS . ' t ON t.id = p.ticket_id';
    }
    private function buildFilters(array $filters, array &$bindings): string
    {
        $conditions = [];
        if (!empty($filters['q'])) {
            $conditions[] = '(p.titulo ILIKE :q OR p.descripcion ILIKE :q OR p.ubicacion ILIKE :q)';
            $bindings[':q'] = ['%' . $filters['q'] . '%', PDO::PARAM_STR];
        }
        if (!empty($filters['fecha'])) {
            $conditions[] = 'p.fecha_evento::date = :fecha';
            $bindings[':fecha'] = [$filters['fecha'], PDO::PARAM_STR];
        }
        if (!empty($filters['desde'])) {
            $conditions[] = 'p.fecha_evento >= :desde';
            $bindings[':desde'] = [$filters['desde'], PDO::PARAM_STR];
        }
        if (!empty($filters['hasta'])) {
            $conditions[] = 'p.fecha_evento <= :hasta';
            $bindings[':hasta'] = [$filters['hasta'], PDO::PARAM_STR];
        }
        if (!empty($filters['responsable'])) {
            $conditions[] = 'p.responsable_id = :responsable';
            $bindings[':responsable'] = [(int)$filters['responsable'], PDO::PARAM_INT];
        }
        if (!empty($filters['tipo'])) {
            $conditions[] = 'p.tipo = :tipo';
            $bindings[':tipo'] = [$filters['tipo'], PDO::PARAM_STR];
        }
        if (!empty($filters['estado'])) {
            $conditions[] = 'p.estado = :estado';
            $bindings[':estado'] = [$filters['estado'], PDO::PARAM_STR];
        }
        if (!empty($filters['prioridad'])) {
            $conditions[] = 'p.prioridad = :prioridad';
            $bindings[':prioridad'] = [$filters['prioridad'], PDO::PARAM_STR];
        }
        return $conditions ? ' WHERE ' . implode(' AND ', $conditions) : '';
    }
    private function mapRow(array $row): array
    {
        return [
            'id' => isset($row['id']) ? (int)$row['id'] : 0,
            'titulo' => isset($row['titulo']) ? (string)$row['titulo'] : '',
            'descripcion' => isset($row['descripcion']) ? (string)$row['descripcion'] : '',
            'tipo' => isset($row['tipo']) ? (string)$row['tipo'] : '',
            'fecha_evento' => isset($row['fecha_evento']) ? (string)$row['fecha_evento'] : '',
            'fecha_fin' => isset($row['fecha_fin']) ? (string)$row['fecha_fin'] : '',
            'hora_inicio' => isset($row['hora_inicio']) ? (string)$row['hora_inicio'] : '',
            'hora_fin' => isset($row['hora_fin']) ? (string)$row['hora_fin'] : '',
            'ubicacion' => isset($row['ubicacion']) ? (string)$row['ubicacion'] : '',
            'responsable_id' => isset($row['responsable_id']) ? (int)$row['responsable_id'] : null,
            'ticket_id' => isset($row['ticket_id']) ? (int)$row['ticket_id'] : null,
            'estado' => isset($row['estado']) ? (string)$row['estado'] : '',
            'prioridad' => isset($row['prioridad']) ? (string)$row['prioridad'] : '',
            'recordatorio_minutos' => isset($row['recordatorio_minutos']) ? (int)$row['recordatorio_minutos'] : null,
            'notas' => isset($row['notas']) ? (string)$row['notas'] : '',
            'creado_por' => isset($row['creado_por']) ? (int)$row['creado_por'] : null,
            'created_at' => isset($row['created_at']) ? (string)$row['created_at'] : '',
            'updated_at' => isset($row['updated_at']) ? (string)$row['updated_at'] : '',
            'responsable_nombre' => isset($row['responsable_nombre']) ? (string)$row['responsable_nombre'] : '',
            'creador_nombre' => isset($row['creador_nombre']) ? (string)$row['creador_nombre'] : '',
            'ticket_codigo' => isset($row['ticket_codigo']) ? (string)$row['ticket_codigo'] : '',
            'ticket_asunto' => isset($row['ticket_asunto']) ? (string)$row['ticket_asunto'] : '',
        ];
    }
}