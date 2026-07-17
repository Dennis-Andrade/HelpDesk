<?php
declare(strict_types=1);
namespace App\Repositories\Comercial;
use App\Repositories\Shared\BaseSeguimientoRepository;
final class SeguimientoRepository extends BaseSeguimientoRepository
{
    private const ROLE_COMERCIAL = 2;
    protected function getTableName(): string
    {
        return 'public.comercial_seguimientos';
    }
    protected function getCoopsTableName(): string
    {
        return 'public.cooperativas';
    }
    protected function getContactsTableName(): string
    {
        return 'public.contactos_cooperativa';
    }
    protected function getContactsPkColumn(): string
    {
        return 'id_contacto';
    }
    protected function getTicketsTableName(): string
    {
        return 'public.comercial_tickets';
    }
    protected function getUsersTableName(): string
    {
        return 'public.usuarios';
    }
    protected function getRoleId(): int
    {
        return self::ROLE_COMERCIAL;
    }
    protected function getTipos(): array
    {
        return [
            'Propuesta',
            'Contrato',
        ];
    }
    protected function getCanales(): array
    {
        return [
            'Correo',
            'Llamada',
            'Reunión',
            'Virtual',
            'Presencial',
            'WhatsApp',
            'Otro',
        ];
    }
    public function getStoragePath(): string
    {
        return 'comercial/seguimientos';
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
                titulo,
                estado_gestion,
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
                :titulo,
                :estado_gestion,
                NOW()
            ) RETURNING id';
        $fechaFinal = isset($data['fecha_fin']) && $data['fecha_fin'] !== '' ? $data['fecha_fin'] : null;
        $canal = isset($data['canal']) && $data['canal'] !== '' ? $data['canal'] : null;
        $observaciones = isset($data['observaciones']) && $data['observaciones'] !== '' ? $data['observaciones'] : null;
        $responsableId = isset($data['responsable_id']) && $data['responsable_id'] > 0 ? (int)$data['responsable_id'] : null;
        $ticketId = isset($data['ticket_id']) && $data['ticket_id'] > 0 ? (int)$data['ticket_id'] : null;
        $idContacto = isset($data['id_contacto']) && $data['id_contacto'] > 0 ? (int)$data['id_contacto'] : null;
        $cooperativaId = isset($data['id_cooperativa']) && $data['id_cooperativa'] > 0 ? (int)$data['id_cooperativa'] : null;
        $archivoPath = isset($data['archivo_path']) && $data['archivo_path'] !== '' ? $data['archivo_path'] : null;
        $archivoNombre = isset($data['archivo_nombre']) && $data['archivo_nombre'] !== '' ? $data['archivo_nombre'] : null;
        $archivoTipo = isset($data['archivo_tipo']) && $data['archivo_tipo'] !== '' ? $data['archivo_tipo'] : null;
        $creadoPor = isset($data['creado_por']) && $data['creado_por'] > 0 ? (int)$data['creado_por'] : null;
        $params = [
            ':id_cooperativa' => [$cooperativaId, $cooperativaId === null ? \PDO::PARAM_NULL : \PDO::PARAM_INT],
            ':fecha_actividad' => [$data['fecha_inicio'], \PDO::PARAM_STR],
            ':fecha_finalizacion' => [$fechaFinal, $fechaFinal === null ? \PDO::PARAM_NULL : \PDO::PARAM_STR],
            ':tipo' => [$data['tipo'], \PDO::PARAM_STR],
            ':canal' => [$canal, $canal === null ? \PDO::PARAM_NULL : \PDO::PARAM_STR],
            ':descripcion' => [$data['descripcion'], \PDO::PARAM_STR],
            ':observaciones' => [$observaciones, $observaciones === null ? \PDO::PARAM_NULL : \PDO::PARAM_STR],
            ':responsable_id' => [$responsableId, $responsableId === null ? \PDO::PARAM_NULL : \PDO::PARAM_INT],
            ':ticket_id' => [$ticketId, $ticketId === null ? \PDO::PARAM_NULL : \PDO::PARAM_INT],
            ':id_contacto' => [$idContacto, $idContacto === null ? \PDO::PARAM_NULL : \PDO::PARAM_INT],
            ':datos_ticket' => [$data['datos_ticket'] ?? null, isset($data['datos_ticket']) ? \PDO::PARAM_STR : \PDO::PARAM_NULL],
            ':datos_contacto' => [$data['datos_contacto'] ?? null, isset($data['datos_contacto']) ? \PDO::PARAM_STR : \PDO::PARAM_NULL],
            ':archivo_path' => [$archivoPath, $archivoPath === null ? \PDO::PARAM_NULL : \PDO::PARAM_STR],
            ':archivo_nombre' => [$archivoNombre, $archivoNombre === null ? \PDO::PARAM_NULL : \PDO::PARAM_STR],
            ':archivo_tipo' => [$archivoTipo, $archivoTipo === null ? \PDO::PARAM_NULL : \PDO::PARAM_STR],
            ':creado_por' => [$creadoPor, $creadoPor === null ? \PDO::PARAM_NULL : \PDO::PARAM_INT],
            ':titulo' => [$data['titulo'] ?? null, isset($data['titulo']) && $data['titulo'] !== '' ? \PDO::PARAM_STR : \PDO::PARAM_NULL],
            ':estado_gestion' => [$data['estado_gestion'] ?? null, isset($data['estado_gestion']) && $data['estado_gestion'] !== '' ? \PDO::PARAM_STR : \PDO::PARAM_NULL],
        ];
        try {
            $rows = $this->db->execute($sql, $params);
        } catch (\Throwable $e) {
            throw new \RuntimeException('No se pudo registrar la gestión.', 0, $e);
        }
        $row = is_array($rows) && isset($rows[0]['id']) ? $rows[0] : null;
        return $row ? (int)$row['id'] : 0;
    }
    public function actualizarArchivoPrincipal(int $id, ?string $path, ?string $nombre, ?string $tipo): bool
    {
        if ($id <= 0) {
            return false;
        }
        $sql = 'UPDATE ' . $this->getTableName() . ' SET archivo_path = :path, archivo_nombre = :nombre, archivo_tipo = :tipo, updated_at = NOW() WHERE id = :id';
        $params = [
            ':id' => [$id, \PDO::PARAM_INT],
            ':path' => [$path, $path === null ? \PDO::PARAM_NULL : \PDO::PARAM_STR],
            ':nombre' => [$nombre, $nombre === null ? \PDO::PARAM_NULL : \PDO::PARAM_STR],
            ':tipo' => [$tipo, $tipo === null ? \PDO::PARAM_NULL : \PDO::PARAM_STR],
        ];
        try {
            $this->db->execute($sql, $params);
        } catch (\Throwable $e) {
            throw new \RuntimeException('No se pudo actualizar el archivo principal.', 0, $e);
        }
        return true;
    }
    protected function mapRow(array $row): array
    {
        $base = parent::mapRow($row);
        $base['titulo'] = isset($row['titulo']) ? (string)$row['titulo'] : '';
        $base['estado_gestion'] = isset($row['estado_gestion']) ? (string)$row['estado_gestion'] : '';
        return $base;
    }
    protected function baseJoins(): string
    {
        return ' LEFT JOIN ' . $this->getCoopsTableName() . ' coop ON coop.id_cooperativa = seg.id_cooperativa'
            . ' LEFT JOIN ' . $this->getUsersTableName() . ' creador ON creador.id_usuario = seg.creado_por'
            . ' LEFT JOIN ' . $this->getUsersTableName() . ' resp ON resp.id_usuario = seg.responsable_id'
            . ' LEFT JOIN ' . $this->getContactsTableName() . ' contact ON contact.' . $this->getContactsPkColumn() . ' = seg.id_contacto'
            . ' LEFT JOIN ' . $this->getTicketsTableName() . ' tic ON tic.id = seg.ticket_id'
            . ' LEFT JOIN public.comercial_prospectos pro ON pro.id = tic.prospecto_id';
    }
    public function fechasConSeguimientos(array $filters = []): array
    {
        $fechaLimite = date('Y-m-d', strtotime('-2 years'));
        $params = [':fecha_limite' => [$fechaLimite, \PDO::PARAM_STR]];
        $conditions = ['seg.fecha_actividad >= :fecha_limite'];
        if (!empty($filters['tipo'])) {
            $conditions[] = 'seg.tipo = :tipo';
            $params[':tipo'] = [$filters['tipo'], \PDO::PARAM_STR];
        }
        if (!empty($filters['canal'])) {
            $conditions[] = 'seg.canal = :canal';
            $params[':canal'] = [$filters['canal'], \PDO::PARAM_STR];
        }
        if (!empty($filters['responsable'])) {
            $conditions[] = 'seg.responsable_id = :responsable';
            $params[':responsable'] = [(int)$filters['responsable'], \PDO::PARAM_INT];
        }
        $where = 'WHERE ' . implode(' AND ', $conditions);
        $sql = "SELECT DISTINCT seg.fecha_actividad::date AS fecha
                FROM {$this->getTableName()} seg
                {$where}
                ORDER BY fecha DESC";
        try {
            $rows = $this->db->fetchAll($sql, $params);
        } catch (\Throwable $e) {
            return [];
        }
        $fechas = [];
        foreach ($rows as $row) {
            if (isset($row['fecha'])) {
                $fechas[] = (string)$row['fecha'];
            }
        }
        return $fechas;
    }
    protected function selectClause(): string
    {
        $columns = [
            'seg.id',
            'seg.id_cooperativa',
            'COALESCE(coop.nombre, pro.nombre) AS cooperativa',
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
            'seg.titulo',
            'seg.estado_gestion',
        ];
        return implode(', ', $columns);
    }
}