<?php
declare(strict_types=1);

namespace App\Repositories\Shared;

use App\Repositories\BaseRepository;
use PDO;
use RuntimeException;
use Throwable;

abstract class BaseSeguimientoRepository extends BaseRepository
{
    abstract protected function getTableName(): string;
    abstract protected function getCoopsTableName(): string;
    abstract protected function getContactsTableName(): string;
    abstract protected function getTicketsTableName(): string;
    abstract protected function getUsersTableName(): string;
    abstract protected function getRoleId(): int;
    abstract protected function getTipos(): array;
    abstract protected function getCanales(): array;
    abstract public function getStoragePath(): string;

    public function paginate(array $filters, int $page, int $perPage): array
    {
        $page    = max(1, $page);
        $perPage = max(5, min(60, $perPage));
        $offset  = ($page - 1) * $perPage;

        $params = [];
        $where  = $this->buildFilters($filters, $params);

        $joins = $this->baseJoins();
        $countSql = 'SELECT COUNT(*) AS total FROM ' . $this->getTableName() . ' seg' . $joins . ($where !== '' ? ' ' . $where : '');

        try {
            $row = $this->db->fetch($countSql, $params);
        } catch (Throwable $e) {
            throw new RuntimeException('No se pudo contar el historial.', 0, $e);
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
            . ' FROM ' . $this->getTableName() . ' seg'
            . $joins
            . ($where !== '' ? ' ' . $where : '')
            . ' ORDER BY seg.fecha_actividad DESC, seg.id DESC LIMIT :limit OFFSET :offset';

        try {
            $rows = $this->db->fetchAll($sql, $params);
        } catch (Throwable $e) {
            throw new RuntimeException('No se pudo obtener el historial.', 0, $e);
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
            . ' FROM ' . $this->getTableName() . ' seg'
            . $this->baseJoins()
            . ' WHERE seg.ticket_id = :ticket'
            . ' ORDER BY seg.fecha_actividad DESC, seg.id DESC';

        try {
            $rows = $this->db->fetchAll($sql, [':ticket' => [$ticketId, PDO::PARAM_INT]]);
        } catch (Throwable $e) {
            return [];
        }

        return array_map([$this, 'mapRow'], $rows);
    }

    public function totalPorTicket(int $ticketId): int
    {
        if ($ticketId <= 0) {
            return 0;
        }

        $sql = 'SELECT COUNT(*) AS total FROM ' . $this->getTableName() . ' WHERE ticket_id = :ticket';
        try {
            $row = $this->db->fetch($sql, [':ticket' => [$ticketId, PDO::PARAM_INT]]);
        } catch (Throwable $e) {
            throw new RuntimeException('No se pudo contar los seguimientos del ticket.', 0, $e);
        }

        return $row ? (int)$row['total'] : 0;
    }

    public function create(array $data): int
    {
        $sql = 'INSERT INTO ' . $this->getTableName() . ' (
                id_cooperativa,
                fecha_actividad,
                fecha_finalizacion,
                tipo,
                canal,
                descripcion,
                observaciones,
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
                :fecha_actividad,
                :fecha_finalizacion,
                :tipo,
                :canal,
                :descripcion,
                :observaciones,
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

        $fecha_finalizacion = isset($data['fecha_fin']) && $data['fecha_fin'] !== '' ? $data['fecha_fin'] : null;
        $canal = isset($data['canal']) && $data['canal'] !== '' ? $data['canal'] : null;
        $observaciones = isset($data['observaciones']) && $data['observaciones'] !== '' ? $data['observaciones'] : null;
        $responsable_id = isset($data['responsable_id']) && $data['responsable_id'] > 0 ? (int)$data['responsable_id'] : null;
        $ticket_id = isset($data['ticket_id']) && $data['ticket_id'] > 0 ? (int)$data['ticket_id'] : null;
        $id_contacto = isset($data['id_contacto']) && $data['id_contacto'] > 0 ? (int)$data['id_contacto'] : null;
        $archivo_path = isset($data['archivo_path']) && $data['archivo_path'] !== '' ? $data['archivo_path'] : null;
        $archivo_nombre = isset($data['archivo_nombre']) && $data['archivo_nombre'] !== '' ? $data['archivo_nombre'] : null;
        $archivo_tipo = isset($data['archivo_tipo']) && $data['archivo_tipo'] !== '' ? $data['archivo_tipo'] : null;
        $creado_por = isset($data['creado_por']) && $data['creado_por'] > 0 ? (int)$data['creado_por'] : null;

        $params = [
            ':id_cooperativa'     => [$data['id_cooperativa'], PDO::PARAM_INT],
            ':fecha_actividad'    => [$data['fecha_inicio'], PDO::PARAM_STR],
            ':fecha_finalizacion' => [$fecha_finalizacion, $fecha_finalizacion === null ? PDO::PARAM_NULL : PDO::PARAM_STR],
            ':tipo'               => [$data['tipo'], PDO::PARAM_STR],
            ':canal'              => [$canal, $canal === null ? PDO::PARAM_NULL : PDO::PARAM_STR],
            ':descripcion'        => [$data['descripcion'], PDO::PARAM_STR],
            ':observaciones'      => [$observaciones, $observaciones === null ? PDO::PARAM_NULL : PDO::PARAM_STR],
            ':responsable_id'     => [$responsable_id, $responsable_id === null ? PDO::PARAM_NULL : PDO::PARAM_INT],
            ':ticket_id'          => [$ticket_id, $ticket_id === null ? PDO::PARAM_NULL : PDO::PARAM_INT],
            ':id_contacto'        => [$id_contacto, $id_contacto === null ? PDO::PARAM_NULL : PDO::PARAM_INT],
            ':datos_ticket'       => [$data['datos_ticket'] ?? null, isset($data['datos_ticket']) ? PDO::PARAM_STR : PDO::PARAM_NULL],
            ':datos_contacto'     => [$data['datos_contacto'] ?? null, isset($data['datos_contacto']) ? PDO::PARAM_STR : PDO::PARAM_NULL],
            ':archivo_path'       => [$archivo_path, $archivo_path === null ? PDO::PARAM_NULL : PDO::PARAM_STR],
            ':archivo_nombre'     => [$archivo_nombre, $archivo_nombre === null ? PDO::PARAM_NULL : PDO::PARAM_STR],
            ':archivo_tipo'       => [$archivo_tipo, $archivo_tipo === null ? PDO::PARAM_NULL : PDO::PARAM_STR],
            ':creado_por'         => [$creado_por, $creado_por === null ? PDO::PARAM_NULL : PDO::PARAM_INT],
        ];

        try {
            $rows = $this->db->execute($sql, $params);
        } catch (Throwable $e) {
            throw new RuntimeException('No se pudo registrar la gestión.', 0, $e);
        }

        $row = is_array($rows) && isset($rows[0]['id']) ? $rows[0] : null;
        return $row ? (int)$row['id'] : 0;
    }

    public function findById(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }

        $sql = 'SELECT ' . $this->selectClause()
            . ' FROM ' . $this->getTableName() . ' seg'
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
            return false;
        }

        $sql = 'UPDATE ' . $this->getTableName() . ' SET
                id_cooperativa = :id_cooperativa,
                fecha_actividad = :fecha_actividad,
                fecha_finalizacion = :fecha_finalizacion,
                tipo = :tipo,
                canal = :canal,
                descripcion = :descripcion,
                observaciones = :observaciones,
                responsable_id = :responsable_id,
                ticket_id = :ticket_id,
                id_contacto = :id_contacto,
                datos_ticket = :datos_ticket,
                datos_contacto = :datos_contacto,
                archivo_path = :archivo_path,
                archivo_nombre = :archivo_nombre,
                archivo_tipo = :archivo_tipo,
                updated_at = CURRENT_TIMESTAMP
            WHERE id = :id';

        $fecha_finalizacion = isset($data['fecha_fin']) && $data['fecha_fin'] !== '' ? $data['fecha_fin'] : null;
        $canal = isset($data['canal']) && $data['canal'] !== '' ? $data['canal'] : null;
        $observaciones = isset($data['observaciones']) && $data['observaciones'] !== '' ? $data['observaciones'] : null;
        $responsable_id = isset($data['responsable_id']) && $data['responsable_id'] > 0 ? (int)$data['responsable_id'] : null;
        $ticket_id = isset($data['ticket_id']) && $data['ticket_id'] > 0 ? (int)$data['ticket_id'] : null;
        $id_contacto = isset($data['id_contacto']) && $data['id_contacto'] > 0 ? (int)$data['id_contacto'] : null;
        $archivo_path = isset($data['archivo_path']) && $data['archivo_path'] !== '' ? $data['archivo_path'] : null;
        $archivo_nombre = isset($data['archivo_nombre']) && $data['archivo_nombre'] !== '' ? $data['archivo_nombre'] : null;
        $archivo_tipo = isset($data['archivo_tipo']) && $data['archivo_tipo'] !== '' ? $data['archivo_tipo'] : null;

        $params = [
            ':id'                  => [$id, PDO::PARAM_INT],
            ':id_cooperativa'      => [$data['id_cooperativa'], PDO::PARAM_INT],
            ':fecha_actividad'     => [$data['fecha_inicio'], PDO::PARAM_STR],
            ':fecha_finalizacion'  => [$fecha_finalizacion, $fecha_finalizacion === null ? PDO::PARAM_NULL : PDO::PARAM_STR],
            ':tipo'                => [$data['tipo'], PDO::PARAM_STR],
            ':canal'               => [$canal, $canal === null ? PDO::PARAM_NULL : PDO::PARAM_STR],
            ':descripcion'         => [$data['descripcion'], PDO::PARAM_STR],
            ':observaciones'       => [$observaciones, $observaciones === null ? PDO::PARAM_NULL : PDO::PARAM_STR],
            ':responsable_id'      => [$responsable_id, $responsable_id === null ? PDO::PARAM_NULL : PDO::PARAM_INT],
            ':ticket_id'           => [$ticket_id, $ticket_id === null ? PDO::PARAM_NULL : PDO::PARAM_INT],
            ':id_contacto'         => [$id_contacto, $id_contacto === null ? PDO::PARAM_NULL : PDO::PARAM_INT],
            ':datos_ticket'        => [$data['datos_ticket'] ?? null, isset($data['datos_ticket']) ? PDO::PARAM_STR : PDO::PARAM_NULL],
            ':datos_contacto'      => [$data['datos_contacto'] ?? null, isset($data['datos_contacto']) ? PDO::PARAM_STR : PDO::PARAM_NULL],
            ':archivo_path'        => [$archivo_path, $archivo_path === null ? PDO::PARAM_NULL : PDO::PARAM_STR],
            ':archivo_nombre'      => [$archivo_nombre, $archivo_nombre === null ? PDO::PARAM_NULL : PDO::PARAM_STR],
            ':archivo_tipo'        => [$archivo_tipo, $archivo_tipo === null ? PDO::PARAM_NULL : PDO::PARAM_STR],
        ];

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
            return false;
        }

        $sql = 'DELETE FROM ' . $this->getTableName() . ' WHERE id = :id';

        try {
            $this->db->execute($sql, [':id' => [$id, PDO::PARAM_INT]]);
        } catch (Throwable $e) {
            throw new RuntimeException('No se pudo eliminar la gestión.', 0, $e);
        }

        return true;
    }

    public function listadoCooperativas(): array
    {
        $sql = 'SELECT id_cooperativa AS id, nombre FROM ' . $this->getCoopsTableName()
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

    public function cooperativaPorId(int $id): ?array
    {
        if ($id < 1) {
            return null;
        }

        $sql = 'SELECT id_cooperativa AS id, nombre FROM ' . $this->getCoopsTableName()
            . ' WHERE id_cooperativa = :id LIMIT 1';

        try {
            $row = $this->db->fetch($sql, [':id' => [$id, \PDO::PARAM_INT]]);
        } catch (Throwable $e) {
            return null;
        }

        if (!$row || !isset($row['id'])) {
            return null;
        }

        return [
            'id' => (int)$row['id'],
            'nombre' => (string)($row['nombre'] ?? ''),
        ];
    }

    public function catalogoTipos(): array
    {
        return $this->getTipos();
    }

    public function catalogoCanales(): array
    {
        return $this->getCanales();
    }

    public function listadoResponsables(): array
    {
        $sql = 'SELECT id_usuario AS id, nombre_completo AS nombre'
            . ' FROM ' . $this->getUsersTableName()
            . ' WHERE id_rol = :rol AND activo = true'
            . ' ORDER BY nombre_completo ASC';

        try {
            $rows = $this->db->fetchAll($sql, [':rol' => [$this->getRoleId(), PDO::PARAM_INT]]);
        } catch (Throwable $e) {
            throw new RuntimeException('No se pudieron obtener los responsables.', 0, $e);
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
            . ' FROM ' . $this->getContactsTableName()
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
            . ' FROM ' . $this->getContactsTableName()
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

        $sql = 'SELECT t.id, t.codigo, t.asunto, t.categoria, t.prioridad, t.estado,'
            . ' coop.nombre AS cooperativa'
            . ' FROM ' . $this->getTicketsTableName() . ' t'
            . ' LEFT JOIN ' . $this->getCoopsTableName() . ' coop ON coop.id_cooperativa = t.id_cooperativa'
            . ' WHERE ('
            . '   unaccent(lower(t.codigo)) LIKE unaccent(lower(:term))'
            . '   OR unaccent(lower(t.asunto)) LIKE unaccent(lower(:term))'
            . '   OR unaccent(lower(t.descripcion)) LIKE unaccent(lower(:term))'
            . ' )'
            . ' AND t.estado != :cerrado'
            . ' ORDER BY t.fecha_apertura DESC LIMIT 15';

        try {
            $rows = $this->db->fetchAll($sql, [
                ':term' => ['%' . $term . '%', PDO::PARAM_STR],
                ':cerrado' => ['Cerrado', PDO::PARAM_STR],
            ]);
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
                'cooperativa' => (string)($row['cooperativa'] ?? ''),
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
            . ' FROM ' . $this->getTicketsTableName()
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
            . ' FROM ' . $this->getTableName() . ' seg'
            . ' INNER JOIN ' . $this->getCoopsTableName() . ' coop ON coop.id_cooperativa = seg.id_cooperativa'
            . ' WHERE seg.fecha_actividad BETWEEN :desde AND :hasta'
            . ' ORDER BY seg.fecha_actividad ASC, seg.id ASC';

        $params = [
            ':desde' => [$desde, PDO::PARAM_STR],
            ':hasta' => [$hasta, PDO::PARAM_STR],
        ];

        try {
            return $this->db->fetchAll($sql, $params);
        } catch (Throwable $e) {
            throw new RuntimeException('No se pudo obtener el calendario.', 0, $e);
        }
    }

    protected function mapRow(array $row): array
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

    protected function buildFilters(array $filters, array &$params): string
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

    protected function baseJoins(): string
    {
        return ' INNER JOIN ' . $this->getCoopsTableName() . ' coop ON coop.id_cooperativa = seg.id_cooperativa'
            . ' LEFT JOIN ' . $this->getUsersTableName() . ' creador ON creador.id_usuario = seg.creado_por'
            . ' LEFT JOIN ' . $this->getUsersTableName() . ' resp ON resp.id_usuario = seg.responsable_id'
            . ' LEFT JOIN ' . $this->getContactsTableName() . ' contact ON contact.' . $this->getContactsPkColumn() . ' = seg.id_contacto'
            . ' LEFT JOIN ' . $this->getTicketsTableName() . ' tic ON tic.id = seg.ticket_id';
    }

    protected function selectClause(): string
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
            'contact.nombre_contacto AS contacto_nombre',
            'contact.telefono AS contacto_telefono',
            'contact.email AS contacto_email',
            'tic.codigo AS ticket_codigo',
            'tic.asunto AS ticket_titulo',
            'tic.prioridad AS ticket_prioridad',
            'tic.estado AS ticket_estado',
        ]);
    }

    protected function getContactsPkColumn(): string
    {
        return 'id';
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

    protected function decodeJson($value): ?array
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
