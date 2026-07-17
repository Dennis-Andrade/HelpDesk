<?php
declare(strict_types=1);
namespace App\Repositories\Comercial;
use App\Repositories\BaseRepository;
use PDO;
use RuntimeException;
final class AlertaComercialRepository extends BaseRepository
{
    private const TIPOS_CON_ALERTA = [
        'Seguimiento comercial',
        'Negociación',
        'Atención post-venta',
        'Renovación de contrato',
    ];
    public function getTiposConAlerta(): array
    {
        return self::TIPOS_CON_ALERTA;
    }
    public function requiereAlerta(string $tipoSolicitud): bool
    {
        return in_array($tipoSolicitud, self::TIPOS_CON_ALERTA, true);
    }
    public function crear(array $data): int
    {
        $sql = 'INSERT INTO public.alertas_comerciales
            (seguimiento_id, usuario_id, prospecto_id, fecha_alerta, titulo, mensaje, tipo_solicitud, created_at)
            VALUES (:seguimiento_id, :usuario_id, :prospecto_id, :fecha_alerta, :titulo, :mensaje, :tipo_solicitud, NOW())
            RETURNING id';
        $seguimientoId = isset($data['seguimiento_id']) && (int)$data['seguimiento_id'] > 0 ? (int)$data['seguimiento_id'] : null;
        $params = [
            ':seguimiento_id' => [$seguimientoId, $seguimientoId === null ? PDO::PARAM_NULL : PDO::PARAM_INT],
            ':usuario_id' => [(int)($data['usuario_id'] ?? 0), PDO::PARAM_INT],
            ':prospecto_id' => isset($data['prospecto_id']) && $data['prospecto_id'] > 0 ? [(int)$data['prospecto_id'], PDO::PARAM_INT] : [null, PDO::PARAM_NULL],
            ':fecha_alerta' => [(string)($data['fecha_alerta'] ?? ''), PDO::PARAM_STR],
            ':titulo' => [(string)($data['titulo'] ?? 'Alerta de seguimiento'), PDO::PARAM_STR],
            ':mensaje' => [(string)($data['mensaje'] ?? ''), PDO::PARAM_STR],
            ':tipo_solicitud' => [(string)($data['tipo_solicitud'] ?? ''), PDO::PARAM_STR],
        ];
        $row = $this->db->fetch($sql, $params);
        if (!$row || !isset($row['id'])) {
            throw new RuntimeException('No se pudo crear la alerta.');
        }
        return (int)$row['id'];
    }
    public function obtenerPendientes(): array
    {
        $sql = $this->detalleBaseQuery()
            . ' WHERE ac.notificada = FALSE AND ac.fecha_alerta <= NOW()'
            . ' ORDER BY ac.fecha_alerta ASC'
            . ' LIMIT 100';
        return $this->db->fetchAll($sql);
    }
    private function detalleBaseQuery(): string
    {
        return 'SELECT ac.id, ac.seguimiento_id, ac.usuario_id, ac.prospecto_id,
                ac.fecha_alerta, ac.titulo, ac.mensaje, ac.tipo_solicitud, ac.notificada, ac.created_at,
                COALESCE(tic.id, tprop.id) AS ticket_id,
                COALESCE(tic.prospecto_id, tprop.prospecto_id) AS ticket_prospecto_id,
                COALESCE(tic.codigo, tprop.codigo) AS ticket_codigo,
                COALESCE(tic.asunto, tprop.asunto) AS ticket_asunto,
                COALESCE(coop.nombre, pro.nombre) AS entidad_nombre
            FROM public.alertas_comerciales ac
            LEFT JOIN public.comercial_seguimientos seg ON seg.id = ac.seguimiento_id
            LEFT JOIN public.comercial_tickets tic ON tic.id = seg.ticket_id
            LEFT JOIN public.cooperativas coop ON coop.id_cooperativa = tic.id_cooperativa
            LEFT JOIN public.comercial_prospectos pro ON pro.id = ac.prospecto_id
            LEFT JOIN public.comercial_tickets tprop ON tprop.prospecto_id = ac.prospecto_id';
    }
    public function obtenerPendientesPorUsuario(int $usuarioId, int $limit = 50): array
    {
        if ($usuarioId < 1) {
            return [];
        }
        $sql = $this->detalleBaseQuery()
            . ' WHERE ac.usuario_id = :usuario_id AND ac.notificada = FALSE AND ac.fecha_alerta <= NOW()'
            . ' ORDER BY ac.fecha_alerta ASC'
            . ' LIMIT :limit';
        return $this->db->fetchAll($sql, [
            ':usuario_id' => [$usuarioId, PDO::PARAM_INT],
            ':limit' => [max(1, $limit), PDO::PARAM_INT],
        ]);
    }
    public function marcarNotificada(int $id): void
    {
        $sql = 'UPDATE public.alertas_comerciales SET notificada = TRUE, updated_at = NOW() WHERE id = :id';
        $this->db->execute($sql, [':id' => [$id, PDO::PARAM_INT]]);
    }
    public function listarPorUsuario(int $usuarioId, int $limit = 20, int $offset = 0): array
    {
        $sql = 'SELECT base.*,
                CASE
                    WHEN DATE(base.fecha_alerta) < CURRENT_DATE THEN \'vencida\'
                    WHEN DATE(base.fecha_alerta) = CURRENT_DATE THEN \'hoy\'
                    ELSE \'futura\'
                END AS urgencia
            FROM (' . $this->detalleBaseQuery() . ') base
            WHERE base.usuario_id = :usuario_id
            ORDER BY
                CASE
                    WHEN DATE(base.fecha_alerta) < CURRENT_DATE THEN 1
                    WHEN DATE(base.fecha_alerta) = CURRENT_DATE THEN 2
                    ELSE 3
                END ASC,
                base.fecha_alerta ASC
            LIMIT :limit OFFSET :offset';
        return $this->db->fetchAll($sql, [
            ':usuario_id' => [$usuarioId, PDO::PARAM_INT],
            ':limit' => [$limit, PDO::PARAM_INT],
            ':offset' => [$offset, PDO::PARAM_INT],
        ]);
    }
    public function contarPorUsuario(int $usuarioId): int
    {
        if ($usuarioId < 1) {
            return 0;
        }
        $sql = 'SELECT COUNT(*) AS total FROM public.alertas_comerciales WHERE usuario_id = :usuario_id';
        $row = $this->db->fetch($sql, [':usuario_id' => [$usuarioId, PDO::PARAM_INT]]);
        return $row ? (int)$row['total'] : 0;
    }
    public function eliminarPorProspecto(int $prospectoId, int $usuarioId): array
    {
        if ($prospectoId < 1 || $usuarioId < 1) {
            return [];
        }
        $rows = $this->db->fetchAll(
            'SELECT id FROM public.alertas_comerciales WHERE prospecto_id = :prospecto_id AND usuario_id = :usuario_id',
            [
                ':prospecto_id' => [$prospectoId, PDO::PARAM_INT],
                ':usuario_id' => [$usuarioId, PDO::PARAM_INT],
            ]
        );
        if (!$rows) {
            return [];
        }
        $this->db->execute(
            'DELETE FROM public.alertas_comerciales WHERE prospecto_id = :prospecto_id AND usuario_id = :usuario_id',
            [
                ':prospecto_id' => [$prospectoId, PDO::PARAM_INT],
                ':usuario_id' => [$usuarioId, PDO::PARAM_INT],
            ]
        );
        $ids = [];
        foreach ($rows as $row) {
            if (isset($row['id'])) {
                $ids[] = (int)$row['id'];
            }
        }
        return $ids;
    }
    public function eliminarPorTicket(int $ticketId, int $usuarioId): array
    {
        if ($ticketId < 1 || $usuarioId < 1) {
            return [];
        }
        $rows = $this->db->fetchAll(
            'SELECT ac.id FROM public.alertas_comerciales ac
            WHERE ac.usuario_id = :usuario_id
            AND ac.seguimiento_id IN (SELECT id FROM public.comercial_seguimientos WHERE ticket_id = :ticket_id)',
            [
                ':usuario_id' => [$usuarioId, PDO::PARAM_INT],
                ':ticket_id' => [$ticketId, PDO::PARAM_INT],
            ]
        );
        if (!$rows) {
            return [];
        }
        $this->db->execute(
            'DELETE FROM public.alertas_comerciales
            WHERE usuario_id = :usuario_id
            AND seguimiento_id IN (SELECT id FROM public.comercial_seguimientos WHERE ticket_id = :ticket_id)',
            [
                ':usuario_id' => [$usuarioId, PDO::PARAM_INT],
                ':ticket_id' => [$ticketId, PDO::PARAM_INT],
            ]
        );
        $ids = [];
        foreach ($rows as $row) {
            if (isset($row['id'])) {
                $ids[] = (int)$row['id'];
            }
        }
        return $ids;
    }
    public function eliminar(int $id, int $usuarioId): bool
    {
        $sql = 'DELETE FROM public.alertas_comerciales WHERE id = :id AND usuario_id = :usuario_id';
        $this->db->execute($sql, [
            ':id' => [$id, PDO::PARAM_INT],
            ':usuario_id' => [$usuarioId, PDO::PARAM_INT],
        ]);
        return true;
    }
}