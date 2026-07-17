<?php
declare(strict_types=1);

namespace App\Repositories\Contabilidad;

use App\Repositories\Shared\BaseSeguimientoRepository;
use PDO;
use RuntimeException;
use Throwable;

final class SeguimientoRepository extends BaseSeguimientoRepository
{
    private const ROLE_CONTABILIDAD = 3;

    protected function getTableName(): string
    {
        return 'public.contabilidad_seguimientos';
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
        return 'public.contabilidad_tickets';
    }

    protected function getUsersTableName(): string
    {
        return 'public.usuarios';
    }

    protected function getRoleId(): int
    {
        return self::ROLE_CONTABILIDAD;
    }

    protected function getTipos(): array
    {
        return [
            'Seguimiento contractual',
            'Revisión financiera',
            'Auditoría',
            'Facturación',
            'Cobranza',
            'Pago',
            'Inventario',
            'Solicitud',
            'Conciliación',
            'Reporte',
            'Consulta',
            'Capacitación',
            'Otro',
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
            'Plataforma',
            'Otro',
        ];
    }

    public function getStoragePath(): string
    {
        return 'contabilidad/seguimientos';
    }

    public function create(array $data): int
    {
        $sql = 'INSERT INTO ' . $this->getTableName() . ' (
                id_cooperativa,
                id_contratacion,
                fecha_actividad,
                fecha_finalizacion,
                tipo,
                canal,
                descripcion,
                observaciones,
                responsable_id,
                ticket_id,
                datos_ticket,
                archivo_path,
                archivo_nombre,
                archivo_tipo,
                creado_por,
                created_at
            ) VALUES (
                :id_cooperativa,
                :id_contratacion,
                :fecha_actividad,
                :fecha_finalizacion,
                :tipo,
                :canal,
                :descripcion,
                :observaciones,
                :responsable_id,
                :ticket_id,
                :datos_ticket,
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
        $id_contratacion = isset($data['id_contratacion']) && $data['id_contratacion'] > 0 ? (int)$data['id_contratacion'] : null;
        $archivo_path = isset($data['archivo_path']) && $data['archivo_path'] !== '' ? $data['archivo_path'] : null;
        $archivo_nombre = isset($data['archivo_nombre']) && $data['archivo_nombre'] !== '' ? $data['archivo_nombre'] : null;
        $archivo_tipo = isset($data['archivo_tipo']) && $data['archivo_tipo'] !== '' ? $data['archivo_tipo'] : null;
        $creado_por = isset($data['creado_por']) && $data['creado_por'] > 0 ? (int)$data['creado_por'] : null;

        $params = [
            ':id_cooperativa'     => [$data['id_cooperativa'], PDO::PARAM_INT],
            ':fecha_actividad'    => [$data['fecha_inicio'], PDO::PARAM_STR],
            ':fecha_finalizacion' => [$fecha_finalizacion, $fecha_finalizacion === null ? PDO::PARAM_NULL : PDO::PARAM_STR],
            ':id_contratacion'    => [$id_contratacion, $id_contratacion === null ? PDO::PARAM_NULL : PDO::PARAM_INT],
            ':tipo'               => [$data['tipo'], PDO::PARAM_STR],
            ':canal'              => [$canal, $canal === null ? PDO::PARAM_NULL : PDO::PARAM_STR],
            ':descripcion'        => [$data['descripcion'], PDO::PARAM_STR],
            ':observaciones'      => [$observaciones, $observaciones === null ? PDO::PARAM_NULL : PDO::PARAM_STR],
            ':responsable_id'     => [$responsable_id, $responsable_id === null ? PDO::PARAM_NULL : PDO::PARAM_INT],
            ':ticket_id'          => [$ticket_id, $ticket_id === null ? PDO::PARAM_NULL : PDO::PARAM_INT],
            ':datos_ticket'       => [$data['datos_ticket'] ?? null, isset($data['datos_ticket']) ? PDO::PARAM_STR : PDO::PARAM_NULL],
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
                datos_ticket = :datos_ticket,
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
            ':datos_ticket'        => [$data['datos_ticket'] ?? null, isset($data['datos_ticket']) ? PDO::PARAM_STR : PDO::PARAM_NULL],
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

    public function buscarCooperativas(string $q): array
    {
        $q = trim($q);
        if ($q === '') {
            return [];
        }
        $sql = 'SELECT id_cooperativa, nombre FROM public.cooperativas WHERE nombre ILIKE :q ORDER BY nombre LIMIT 12';
        try {
            $rows = $this->db->fetchAll($sql, [':q' => ['%' . $q . '%', PDO::PARAM_STR]]);
        } catch (Throwable $e) {
            return [];
        }
        return is_array($rows) ? $rows : [];
    }

    public function reporteActividades(array $filters = []): array
    {
        $mes  = isset($filters['mes'])  && (int)$filters['mes']  > 0 ? (int)$filters['mes']  : (int)date('n');
        $anio = isset($filters['anio']) && (int)$filters['anio'] > 0 ? (int)$filters['anio'] : (int)date('Y');

        $seguimientos = [
            'contabilidad_seguimientos' => 'Contabilidad',
            'comercial_seguimientos'    => 'Comercial',
            'cumplimiento_seguimientos' => 'Cumplimiento',
            'providencias_seguimientos' => 'Providencias',
            'rrhh_seguimientos'         => 'RRHH',
            'redes_seguimientos'        => 'Redes',
            'sistemas_seguimientos'     => 'Sistemas',
        ];

        $tickets = [
            'contabilidad_tickets' => 'Contabilidad',
            'comercial_tickets'    => 'Comercial',
            'cumplimiento_tickets' => 'Cumplimiento',
            'providencias_tickets' => 'Providencias',
            'rrhh_tickets'         => 'RRHH',
            'redes_tickets'        => 'Redes',
            'sistemas_tickets'     => 'Sistemas',
        ];

        $parts = [];
        foreach ($seguimientos as $table => $label) {
            $parts[] = "SELECT seg.id_cooperativa,
                coop.nombre AS cooperativa,
                seg.fecha_actividad::date AS fecha,
                COALESCE(seg.tipo, 'Seguimiento') AS tipo,
                COALESCE(seg.descripcion, '') AS descripcion,
                COALESCE(seg.datos_ticket->>'codigo', '') AS referencia,
                '' AS estado,
                'Seguimiento' AS tipo_registro,
                '" . $label . "' AS modulo
            FROM public." . $table . " seg
            LEFT JOIN public.cooperativas coop ON coop.id_cooperativa = seg.id_cooperativa
            WHERE EXTRACT(MONTH FROM seg.fecha_actividad) = " . $mes . "
              AND EXTRACT(YEAR FROM seg.fecha_actividad) = " . $anio . "
              AND seg.id_cooperativa > 0";
        }

        foreach ($tickets as $table => $label) {
            $parts[] = "SELECT t.id_cooperativa,
                coop.nombre AS cooperativa,
                t.fecha_apertura::date AS fecha,
                COALESCE(t.categoria, 'Ticket') AS tipo,
                COALESCE(t.asunto, '') AS descripcion,
                COALESCE(t.codigo, '') AS referencia,
                COALESCE(t.estado, '') AS estado,
                'Ticket' AS tipo_registro,
                '" . $label . "' AS modulo
            FROM public." . $table . " t
            LEFT JOIN public.cooperativas coop ON coop.id_cooperativa = t.id_cooperativa
            WHERE EXTRACT(MONTH FROM t.fecha_apertura) = " . $mes . "
              AND EXTRACT(YEAR FROM t.fecha_apertura) = " . $anio . "
              AND t.id_cooperativa > 0";
        }

        $sql = implode(' UNION ALL ', $parts) . ' ORDER BY cooperativa ASC, fecha DESC';

        try {
            $rows = $this->db->fetchAll($sql, []);
        } catch (Throwable $e) {
            throw new RuntimeException('No se pudo obtener el reporte de actividades.', 0, $e);
        }

        return is_array($rows) ? $rows : [];
    }

    public function reporteEntidadHistorial(int $coopId): array
    {
        if ($coopId <= 0) {
            return [];
        }

        $seguimientos = [
            'contabilidad_seguimientos' => 'Contabilidad',
            'comercial_seguimientos'    => 'Comercial',
            'cumplimiento_seguimientos' => 'Cumplimiento',
            'providencias_seguimientos' => 'Providencias',
            'rrhh_seguimientos'         => 'RRHH',
            'redes_seguimientos'        => 'Redes',
            'sistemas_seguimientos'     => 'Sistemas',
        ];

        $tickets = [
            'contabilidad_tickets' => 'Contabilidad',
            'comercial_tickets'    => 'Comercial',
            'cumplimiento_tickets' => 'Cumplimiento',
            'providencias_tickets' => 'Providencias',
            'rrhh_tickets'         => 'RRHH',
            'redes_tickets'        => 'Redes',
            'sistemas_tickets'     => 'Sistemas',
        ];

        $parts = [];
        foreach ($seguimientos as $table => $label) {
            $parts[] = "SELECT seg.id_cooperativa,
                coop.nombre AS cooperativa,
                seg.fecha_actividad::date AS fecha,
                COALESCE(seg.tipo, 'Seguimiento') AS tipo,
                COALESCE(seg.descripcion, '') AS descripcion,
                COALESCE(seg.datos_ticket->>'codigo', '') AS referencia,
                '' AS estado,
                'Seguimiento' AS tipo_registro,
                '" . $label . "' AS modulo
            FROM public." . $table . " seg
            LEFT JOIN public.cooperativas coop ON coop.id_cooperativa = seg.id_cooperativa
            WHERE seg.id_cooperativa = " . $coopId;
        }

        foreach ($tickets as $table => $label) {
            $parts[] = "SELECT t.id_cooperativa,
                coop.nombre AS cooperativa,
                t.fecha_apertura::date AS fecha,
                COALESCE(t.categoria, 'Ticket') AS tipo,
                COALESCE(t.asunto, '') AS descripcion,
                COALESCE(t.codigo, '') AS referencia,
                COALESCE(t.estado, '') AS estado,
                'Ticket' AS tipo_registro,
                '" . $label . "' AS modulo
            FROM public." . $table . " t
            LEFT JOIN public.cooperativas coop ON coop.id_cooperativa = t.id_cooperativa
            WHERE t.id_cooperativa = " . $coopId;
        }

        $sql = implode(' UNION ALL ', $parts) . ' ORDER BY fecha DESC';

        try {
            $rows = $this->db->fetchAll($sql, []);
        } catch (Throwable $e) {
            throw new RuntimeException('No se pudo obtener el historial de la entidad.', 0, $e);
        }

        return is_array($rows) ? $rows : [];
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
            'seg.datos_ticket',
            'seg.archivo_path',
            'seg.archivo_nombre',
            'seg.archivo_tipo',
            'seg.creado_por',
            'seg.created_at',
            "COALESCE(creador.nombre_completo, creador.username, '') AS creador_nombre",
            "COALESCE(resp.nombre_completo, resp.username, '') AS responsable_nombre",
            'tic.codigo AS ticket_codigo',
            'tic.asunto AS ticket_titulo',
            'tic.prioridad AS ticket_prioridad',
            'tic.estado AS ticket_estado',
        ]);
    }
}
