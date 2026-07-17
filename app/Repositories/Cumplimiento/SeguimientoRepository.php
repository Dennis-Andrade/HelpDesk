<?php
declare(strict_types=1);

namespace App\Repositories\Cumplimiento;

use App\Repositories\BaseRepository;
use PDO;
use RuntimeException;
use Throwable;

final class SeguimientoRepository extends BaseRepository
{
    private const TABLE = 'public.cumplimiento_seguimientos';
    private const COOPS_TABLE = 'public.cooperativas';
    private const CONTACTS_TABLE = 'public.cumplimiento_contactos';
    private const USERS_TABLE = 'public.usuarios';
    private const TICKETS_TABLE = 'public.cumplimiento_tickets';
    private const ROLE_CUMPLIMIENTO = 5;

    public function paginate(array $filters, int $page, int $perPage): array
    {
        $page    = max(1, $page);
        $perPage = max(5, min(60, $perPage));
        $offset  = ($page - 1) * $perPage;

        $params = [];
        $where  = $this->buildFilters($filters, $params);

        $joins = $this->baseJoins();
        $countSql = 'SELECT COUNT(*) AS total FROM ' . self::TABLE . ' seg' . $joins . ($where !== '' ? ' ' . $where : '');

        try {
            $row = $this->db->fetch($countSql, $params);
        } catch (Throwable $e) {
            throw new RuntimeException('No se pudo contar el historial de Cumplimiento.', 0, $e);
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

        $sql = 'SELECT ' . $this->selectClause()
            . ' FROM ' . self::TABLE . ' seg'
            . $joins
            . ($where !== '' ? ' ' . $where : '')
            . ' ORDER BY seg.fecha_actividad DESC, seg.id DESC LIMIT :limit OFFSET :offset';

        try {
            $rows = $this->db->fetchAll($sql, $params);
        } catch (Throwable $e) {
            throw new RuntimeException('No se pudo obtener el historial de Cumplimiento.', 0, $e);
        }

        return [
            'items'   => array_map([$this, 'mapRow'], $rows),
            'total'   => $total,
            'page'    => $page,
            'perPage' => $perPage,
        ];
    }

    public function listadoPorTicket(int $ticketId): array
    {
        if ($ticketId <= 0) {
            return [];
        }

        $sql = 'SELECT ' . $this->selectClause()
            . ' FROM ' . self::TABLE . ' seg'
            . $this->baseJoins()
            . ' WHERE seg.ticket_id = :ticket'
            . ' ORDER BY seg.fecha_actividad DESC, seg.id DESC';

        try {
            $rows = $this->db->fetchAll($sql, [':ticket' => [$ticketId, PDO::PARAM_INT]]);
        } catch (Throwable $e) {
            throw new RuntimeException('No se pudo obtener el historial del ticket.', 0, $e);
        }

        return array_map([$this, 'mapRow'], $rows);
    }

    public function totalPorTicket(int $ticketId): int
    {
        if ($ticketId <= 0) {
            return 0;
        }

        $sql = 'SELECT COUNT(*) AS total FROM ' . self::TABLE . ' WHERE ticket_id = :ticket';
        try {
            $row = $this->db->fetch($sql, [':ticket' => [$ticketId, PDO::PARAM_INT]]);
        } catch (Throwable $e) {
            throw new RuntimeException('No se pudo contar los seguimientos del ticket.', 0, $e);
        }

        return $row ? (int)$row['total'] : 0;
    }

    public function create(array $data): int
    {
        $sql = 'INSERT INTO ' . self::TABLE . ' (
                id_cooperativa,
                fecha_actividad,
                fecha_finalizacion,
                tipo,
                canal,
                descripcion,
                observaciones,
                estado_gestion,
                responsable_id,
                ticket_id,
                id_contacto,
                datos_ticket,
                datos_contacto,
                archivo_path,
                archivo_nombre,
                archivo_tipo,
                creado_por,
                created_at
            ) VALUES (
                :id_cooperativa,
                :fecha_inicio,
                :fecha_fin,
                :tipo,
                :canal,
                :descripcion,
                :observaciones,
                :estado_gestion,
                :responsable_id,
                :ticket_id,
                :id_contacto,
                :datos_ticket,
                :datos_contacto,
                :archivo_path,
                :archivo_nombre,
                :archivo_tipo,
                :creado_por,
                NOW()
            ) RETURNING id';

        $params = [
            ':id_cooperativa' => [$data['id_cooperativa'], PDO::PARAM_INT],
            ':fecha_inicio'   => [$data['fecha_inicio'], PDO::PARAM_STR],
            ':fecha_fin'      => [$data['fecha_fin'] ?? null, $this->paramType($data['fecha_fin'] ?? null)],
            ':tipo'           => [$data['tipo'], PDO::PARAM_STR],
            ':canal'          => [$data['canal'] ?? null, $this->paramType($data['canal'] ?? null)],
            ':descripcion'    => [$data['descripcion'], PDO::PARAM_STR],
            ':observaciones'  => [$data['observaciones'] ?? null, $this->paramType($data['observaciones'] ?? null)],
            ':estado_gestion' => [$data['estado_gestion'] ?? 'En proceso', PDO::PARAM_STR],
            ':responsable_id' => [$data['responsable_id'] ?? null, $this->paramType($data['responsable_id'] ?? null, true)],
            ':ticket_id'      => [$data['ticket_id'] ?? null, $this->paramType($data['ticket_id'] ?? null, true)],
            ':id_contacto'    => [$data['id_contacto'] ?? null, $this->paramType($data['id_contacto'] ?? null, true)],
            ':datos_ticket'   => [$data['datos_ticket'] ?? null, $this->paramType($data['datos_ticket'] ?? null)],
            ':datos_contacto' => [$data['datos_contacto'] ?? null, $this->paramType($data['datos_contacto'] ?? null)],
            ':archivo_path'   => [$data['archivo_path'] ?? null, $this->paramType($data['archivo_path'] ?? null)],
            ':archivo_nombre' => [$data['archivo_nombre'] ?? null, $this->paramType($data['archivo_nombre'] ?? null)],
            ':archivo_tipo'   => [$data['archivo_tipo'] ?? null, $this->paramType($data['archivo_tipo'] ?? null)],
            ':creado_por'     => [$data['creado_por'] ?? null, $this->paramType($data['creado_por'] ?? null, true)],
        ];

        try {
            $rows = $this->db->execute($sql, $params);
        } catch (Throwable $e) {
            throw new RuntimeException('No se pudo registrar la gestión de Cumplimiento.', 0, $e);
        }

        $row = is_array($rows) && isset($rows[0]['id']) ? $rows[0] : null;
        return $row ? (int)$row['id'] : 0;
    }

    public function listadoCooperativas(): array
    {
        $sql = 'SELECT id_cooperativa AS id, nombre FROM ' . self::COOPS_TABLE
            . ' WHERE activa = true ORDER BY nombre ASC';

        try {
            $rows = $this->db->fetchAll($sql);
        } catch (Throwable $e) {
            throw new RuntimeException('No se pudieron obtener las entidades.', 0, $e);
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

    public function catalogoTipos(): array
    {
        return [
            'Gestión diaria',
            'Actualización metodológica',
            'Resoluciones y normativa',
            'Atención a cooperativas',
            'Envío de archivos',
            'Manual SISPLA',
            'Manual general',
            'Capacitación',
        ];
    }

    public function catalogoCanales(): array
    {
        return ['Correo', 'Llamada', 'Reunión', 'Virtual', 'Presencial', 'Otro'];
    }

    public function listadoResponsables(): array
    {
        $sql = 'SELECT id_usuario AS id, nombre_completo AS nombre'
            . ' FROM ' . self::USERS_TABLE
            . ' WHERE id_rol = :rol AND activo = true'
            . ' ORDER BY nombre_completo ASC';

        try {
            $rows = $this->db->fetchAll($sql, [':rol' => [self::ROLE_CUMPLIMIENTO, PDO::PARAM_INT]]);
        } catch (Throwable $e) {
            throw new RuntimeException('No se pudieron obtener los responsables de Cumplimiento.', 0, $e);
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

    public function contactosPorEntidad(int $entidadId): array
    {
        if ($entidadId <= 0) {
            return [];
        }

        $sql = 'SELECT id AS id, nombre, telefono, email'
            . ' FROM ' . self::CONTACTS_TABLE
            . ' WHERE id_cooperativa = :id AND activo = true'
            . ' ORDER BY nombre ASC';

        try {
            $rows = $this->db->fetchAll($sql, [':id' => [$entidadId, PDO::PARAM_INT]]);
        } catch (Throwable $e) {
            throw new RuntimeException('No se pudieron obtener los contactos de la entidad.', 0, $e);
        }

        $items = [];
        foreach ($rows as $row) {
            if (!isset($row['id'], $row['nombre'])) {
                continue;
            }
            $items[] = [
                'id'       => (int)$row['id'],
                'nombre'   => (string)$row['nombre'],
                'telefono' => isset($row['telefono']) ? (string)$row['telefono'] : null,
                'email'    => isset($row['email']) ? (string)$row['email'] : null,
            ];
        }

        return $items;
    }

    public function contactoPorId(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }

        $sql = 'SELECT id, nombre, telefono, email'
            . ' FROM ' . self::CONTACTS_TABLE
            . ' WHERE id = :id';

        try {
            $row = $this->db->fetch($sql, [':id' => [$id, PDO::PARAM_INT]]);
        } catch (Throwable $e) {
            throw new RuntimeException('No se pudo obtener el contacto seleccionado.', 0, $e);
        }

        return $row ?: null;
    }

    public function buscarTickets(string $term): array
    {
        $term = trim($term);
        if ($term === '') {
            return [];
        }

        $sql = 'SELECT id, codigo, asunto, categoria, prioridad, estado'
            . ' FROM ' . self::TICKETS_TABLE
            . ' WHERE codigo ILIKE :term OR asunto ILIKE :term'
            . ' ORDER BY fecha_apertura DESC LIMIT 10';

        try {
            $rows = $this->db->fetchAll($sql, [':term' => ['%' . $term . '%', PDO::PARAM_STR]]);
        } catch (Throwable $e) {
            throw new RuntimeException('No se pudieron buscar las solicitudes de asistencia.', 0, $e);
        }

        $items = [];
        foreach ($rows as $row) {
            if (!isset($row['id'])) {
                continue;
            }
            $items[] = [
                'id'        => (int)$row['id'],
                'codigo'    => (string)($row['codigo'] ?? ''),
                'titulo'    => (string)($row['asunto'] ?? ''),
                'tipo'      => (string)($row['categoria'] ?? ''),
                'prioridad' => (string)($row['prioridad'] ?? ''),
                'estado'    => (string)($row['estado'] ?? ''),
            ];
        }

        return $items;
    }

    public function ticketPorId(int $ticketId): ?array
    {
        if ($ticketId <= 0) {
            return null;
        }

        $sql = 'SELECT id, codigo, asunto, categoria, prioridad, estado, id_cooperativa'
            . ' FROM ' . self::TICKETS_TABLE
            . ' WHERE id = :id LIMIT 1';

        try {
            $row = $this->db->fetch($sql, [':id' => [$ticketId, PDO::PARAM_INT]]);
        } catch (Throwable $e) {
            throw new RuntimeException('No se pudo obtener el ticket solicitado.', 0, $e);
        }

        return $row ?: null;
    }

    public function eventosCalendario(string $desde, string $hasta): array
    {
        $sql = 'SELECT seg.id, seg.id_cooperativa, coop.nombre AS cooperativa, seg.tipo, seg.canal, seg.descripcion,'
            . ' seg.fecha_actividad, seg.fecha_finalizacion'
            . ' FROM ' . self::TABLE . ' seg'
            . ' INNER JOIN ' . self::COOPS_TABLE . ' coop ON coop.id_cooperativa = seg.id_cooperativa'
            . ' WHERE seg.fecha_actividad BETWEEN :desde AND :hasta'
            . ' ORDER BY seg.fecha_actividad ASC, seg.id ASC';

        $params = [
            ':desde' => [$desde, PDO::PARAM_STR],
            ':hasta' => [$hasta, PDO::PARAM_STR],
        ];

        try {
            return $this->db->fetchAll($sql, $params);
        } catch (Throwable $e) {
            throw new RuntimeException('No se pudo obtener el calendario de Cumplimiento.', 0, $e);
        }
    }

    private function mapRow(array $row): array
    {
        $datosTicket = $this->decodeJson($row['datos_ticket'] ?? null);
        if ($datosTicket === null && !empty($row['ticket_codigo'])) {
            $datosTicket = [
                'codigo' => (string)$row['ticket_codigo'],
                'titulo' => (string)($row['ticket_titulo'] ?? ''),
                'prioridad' => (string)($row['ticket_prioridad'] ?? ''),
                'estado' => (string)($row['ticket_estado'] ?? ''),
            ];
        }

        $datosContacto = $this->decodeJson($row['datos_contacto'] ?? null);
        if ($datosContacto === null && isset($row['contacto_nombre'])) {
            $datosContacto = [
                'nombre'   => (string)$row['contacto_nombre'],
                'telefono' => isset($row['contacto_telefono']) ? (string)$row['contacto_telefono'] : null,
                'email'    => isset($row['contacto_email']) ? (string)$row['contacto_email'] : null,
            ];
        }

        return [
            'id'              => isset($row['id']) ? (int)$row['id'] : 0,
            'id_cooperativa'  => isset($row['id_cooperativa']) ? (int)$row['id_cooperativa'] : null,
            'cooperativa'     => isset($row['cooperativa']) ? (string)$row['cooperativa'] : '',
            'fecha_actividad' => isset($row['fecha_actividad']) ? (string)$row['fecha_actividad'] : '',
            'fecha_finalizacion' => isset($row['fecha_finalizacion']) ? (string)$row['fecha_finalizacion'] : null,
            'tipo'            => isset($row['tipo']) ? (string)$row['tipo'] : '',
            'canal'           => isset($row['canal']) ? (string)$row['canal'] : '',
            'descripcion'     => isset($row['descripcion']) ? (string)$row['descripcion'] : '',
            'observaciones'   => isset($row['observaciones']) ? (string)$row['observaciones'] : '',
            'estado_gestion'  => isset($row['estado_gestion']) ? (string)$row['estado_gestion'] : '',
            'ticket_id'       => isset($row['ticket_id']) ? (int)$row['ticket_id'] : null,
            'responsable_id'  => isset($row['responsable_id']) ? (int)$row['responsable_id'] : null,
            'responsable'     => isset($row['responsable_nombre']) ? (string)$row['responsable_nombre'] : '',
            'id_contacto'     => isset($row['id_contacto']) ? (int)$row['id_contacto'] : null,
            'archivo_path'    => isset($row['archivo_path']) ? (string)$row['archivo_path'] : '',
            'archivo_nombre'  => isset($row['archivo_nombre']) ? (string)$row['archivo_nombre'] : '',
            'archivo_tipo'    => isset($row['archivo_tipo']) ? (string)$row['archivo_tipo'] : '',
            'datos_ticket'    => $datosTicket,
            'datos_contacto'  => $datosContacto,
            'creado_por'      => isset($row['creado_por']) ? (int)$row['creado_por'] : null,
            'creador_nombre'  => isset($row['creador_nombre']) ? (string)$row['creador_nombre'] : '',
            'created_at'      => isset($row['created_at']) ? (string)$row['created_at'] : '',
        ];
    }

    private function buildFilters(array $filters, array &$params): string
    {
        $conditions = [];

        $fecha = isset($filters['fecha']) ? trim((string)$filters['fecha']) : '';
        if ($fecha !== '') {
            $conditions[] = 'seg.fecha_actividad = :fecha';
            $params[':fecha'] = [$fecha, PDO::PARAM_STR];
        } else {
            $desde = isset($filters['desde']) ? trim((string)$filters['desde']) : '';
            if ($desde !== '') {
                $conditions[] = 'seg.fecha_actividad >= :desde';
                $params[':desde'] = [$desde, PDO::PARAM_STR];
            }
            $hasta = isset($filters['hasta']) ? trim((string)$filters['hasta']) : '';
            if ($hasta !== '') {
                $conditions[] = 'seg.fecha_actividad <= :hasta';
                $params[':hasta'] = [$hasta, PDO::PARAM_STR];
            }
        }

        $coop = isset($filters['coop']) ? (int)$filters['coop'] : 0;
        if ($coop > 0) {
            $conditions[] = 'seg.id_cooperativa = :coop';
            $params[':coop'] = [$coop, PDO::PARAM_INT];
        }

        $tipo = isset($filters['tipo']) ? trim((string)$filters['tipo']) : '';
        if ($tipo !== '') {
            $conditions[] = 'seg.tipo = :tipo';
            $params[':tipo'] = [$tipo, PDO::PARAM_STR];
        }

        $canal = isset($filters['canal']) ? trim((string)$filters['canal']) : '';
        if ($canal !== '') {
            $conditions[] = 'seg.canal = :canal';
            $params[':canal'] = [$canal, PDO::PARAM_STR];
        }

        $responsable = isset($filters['responsable']) ? (int)$filters['responsable'] : 0;
        if ($responsable > 0) {
            $conditions[] = 'seg.responsable_id = :responsable';
            $params[':responsable'] = [$responsable, PDO::PARAM_INT];
        }

        $ticket = isset($filters['ticket']) ? trim((string)$filters['ticket']) : '';
        if ($ticket !== '') {
            $conditions[] = '(CAST(seg.ticket_id AS TEXT) ILIKE :ticket'
                . ' OR COALESCE(tic.codigo, \'\') ILIKE :ticket'
                . ' OR COALESCE(tic.asunto, \'\') ILIKE :ticket)';
            $params[':ticket'] = ['%' . $ticket . '%', PDO::PARAM_STR];
        }

        $texto = isset($filters['q']) ? trim((string)$filters['q']) : '';
        if ($texto !== '') {
            $conditions[] = '(seg.descripcion ILIKE :texto OR COALESCE(seg.observaciones, \'\') ILIKE :texto)';
            $params[':texto'] = ['%' . $texto . '%', PDO::PARAM_STR];
        }

        return $conditions ? ' WHERE ' . implode(' AND ', $conditions) : '';
    }

    private function baseJoins(): string
    {
        return ' INNER JOIN ' . self::COOPS_TABLE . ' coop ON coop.id_cooperativa = seg.id_cooperativa'
            . ' LEFT JOIN ' . self::USERS_TABLE . ' creador ON creador.id_usuario = seg.creado_por'
            . ' LEFT JOIN ' . self::USERS_TABLE . ' resp ON resp.id_usuario = seg.responsable_id'
            . ' LEFT JOIN ' . self::CONTACTS_TABLE . ' contact ON contact.id = seg.id_contacto'
            . ' LEFT JOIN ' . self::TICKETS_TABLE . ' tic ON tic.id = seg.ticket_id';
    }

    private function selectClause(): string
    {
        return implode(', ', [
            'seg.id',
            'seg.id_cooperativa',
            'coop.nombre AS cooperativa',
            'seg.fecha_actividad::date AS fecha_actividad',
            'seg.fecha_finalizacion::date AS fecha_finalizacion',
            'seg.tipo',
            'seg.canal',
            'seg.descripcion',
            'seg.observaciones',
            'seg.estado_gestion',
            'seg.ticket_id',
            'seg.responsable_id',
            'seg.id_contacto',
            'seg.datos_ticket',
            'seg.datos_contacto',
            'seg.archivo_path',
            'seg.archivo_nombre',
            'seg.archivo_tipo',
            'seg.creado_por',
            'seg.created_at',
            "COALESCE(creador.nombre_completo, creador.username, '') AS creador_nombre",
            "COALESCE(resp.nombre_completo, resp.username, '') AS responsable_nombre",
            'contact.nombre AS contacto_nombre',
            'contact.telefono AS contacto_telefono',
            'contact.email AS contacto_email',
            'tic.codigo AS ticket_codigo',
            'tic.asunto AS ticket_titulo',
            'tic.prioridad AS ticket_prioridad',
            'tic.estado AS ticket_estado',
        ]);
    }

    private function paramType($value, bool $forceInt = false)
    {
        if ($value === null || $value === '') {
            return PDO::PARAM_NULL;
        }

        if ($forceInt) {
            return PDO::PARAM_INT;
        }

        return PDO::PARAM_STR;
    }

    public function findById(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }

        $sql = 'SELECT ' . $this->selectClause()
            . ' FROM ' . self::TABLE . ' seg'
            . $this->baseJoins()
            . ' WHERE seg.id = :id LIMIT 1';

        try {
            $row = $this->db->fetch($sql, [':id' => [$id, PDO::PARAM_INT]]);
        } catch (Throwable $e) {
            throw new RuntimeException('No se pudo obtener la gestión solicitada.', 0, $e);
        }

        return $row ? $this->mapRow($row) : null;
    }

    public function update(int $id, array $data): bool
    {
        if ($id <= 0) {
            throw new RuntimeException('ID de gestión inválido.');
        }

        $fields = [];
        $params = [':id' => [$id, PDO::PARAM_INT]];

        if (isset($data['id_cooperativa'])) {
            $fields[] = 'id_cooperativa = :id_cooperativa';
            $params[':id_cooperativa'] = [(int)$data['id_cooperativa'], PDO::PARAM_INT];
        }
        if (isset($data['fecha_inicio'])) {
            $fields[] = 'fecha_actividad = :fecha_inicio';
            $params[':fecha_inicio'] = [$data['fecha_inicio'], $this->paramType($data['fecha_inicio'])];
        }
        if (isset($data['fecha_fin'])) {
            $fields[] = 'fecha_finalizacion = :fecha_fin';
            $params[':fecha_fin'] = [$data['fecha_fin'], $this->paramType($data['fecha_fin'])];
        }
        if (isset($data['tipo'])) {
            $fields[] = 'tipo = :tipo';
            $params[':tipo'] = [$data['tipo'], $this->paramType($data['tipo'])];
        }
        if (isset($data['canal'])) {
            $fields[] = 'canal = :canal';
            $params[':canal'] = [$data['canal'], $this->paramType($data['canal'])];
        }
        if (isset($data['descripcion'])) {
            $fields[] = 'descripcion = :descripcion';
            $params[':descripcion'] = [$data['descripcion'], $this->paramType($data['descripcion'])];
        }
        if (isset($data['observaciones'])) {
            $fields[] = 'observaciones = :observaciones';
            $params[':observaciones'] = [$data['observaciones'], $this->paramType($data['observaciones'])];
        }
        if (isset($data['estado_gestion'])) {
            $fields[] = 'estado_gestion = :estado_gestion';
            $params[':estado_gestion'] = [$data['estado_gestion'], $this->paramType($data['estado_gestion'])];
        }
        if (isset($data['responsable_id'])) {
            $fields[] = 'responsable_id = :responsable_id';
            $val = $data['responsable_id'] !== null && $data['responsable_id'] !== '' ? (int)$data['responsable_id'] : null;
            $params[':responsable_id'] = [$val, $this->paramType($val, true)];
        }
        if (isset($data['ticket_id'])) {
            $fields[] = 'ticket_id = :ticket_id';
            $val = $data['ticket_id'] !== null && $data['ticket_id'] !== '' ? (int)$data['ticket_id'] : null;
            $params[':ticket_id'] = [$val, $this->paramType($val, true)];
        }
        if (isset($data['id_contacto'])) {
            $fields[] = 'id_contacto = :id_contacto';
            $val = $data['id_contacto'] !== null && $data['id_contacto'] !== '' ? (int)$data['id_contacto'] : null;
            $params[':id_contacto'] = [$val, $this->paramType($val, true)];
        }
        if (isset($data['datos_ticket'])) {
            $fields[] = 'datos_ticket = :datos_ticket';
            $params[':datos_ticket'] = [$data['datos_ticket'], $this->paramType($data['datos_ticket'])];
        }
        if (isset($data['datos_contacto'])) {
            $fields[] = 'datos_contacto = :datos_contacto';
            $params[':datos_contacto'] = [$data['datos_contacto'], $this->paramType($data['datos_contacto'])];
        }
        if (isset($data['archivo_path'])) {
            $fields[] = 'archivo_path = :archivo_path';
            $params[':archivo_path'] = [$data['archivo_path'], $this->paramType($data['archivo_path'])];
        }
        if (isset($data['archivo_nombre'])) {
            $fields[] = 'archivo_nombre = :archivo_nombre';
            $params[':archivo_nombre'] = [$data['archivo_nombre'], $this->paramType($data['archivo_nombre'])];
        }
        if (isset($data['archivo_tipo'])) {
            $fields[] = 'archivo_tipo = :archivo_tipo';
            $params[':archivo_tipo'] = [$data['archivo_tipo'], $this->paramType($data['archivo_tipo'])];
        }

        $fields[] = 'updated_at = CURRENT_TIMESTAMP';

        if (empty($fields)) {
            return true;
        }

        $sql = 'UPDATE ' . self::TABLE . ' SET ' . implode(', ', $fields) . ' WHERE id = :id';

        try {
            $this->db->execute($sql, $params);
        } catch (Throwable $e) {
            throw new RuntimeException('No se pudo actualizar la gestión.', 0, $e);
        }

        return true;
    }

    public function delete(int $id): bool
    {
        if ($id <= 0) {
            throw new RuntimeException('ID de gestión inválido.');
        }

        $sql = 'DELETE FROM ' . self::TABLE . ' WHERE id = :id';

        try {
            $this->db->execute($sql, [':id' => [$id, PDO::PARAM_INT]]);
        } catch (Throwable $e) {
            throw new RuntimeException('No se pudo eliminar la gestión.', 0, $e);
        }

        return true;
    }

    private function decodeJson($value): ?array
    {
        if ($value === null || $value === '') {
            return null;
        }
        if (is_array($value)) {
            return $value;
        }
        $decoded = json_decode((string)$value, true);
        return json_last_error() === JSON_ERROR_NONE && is_array($decoded) ? $decoded : null;
    }
}
