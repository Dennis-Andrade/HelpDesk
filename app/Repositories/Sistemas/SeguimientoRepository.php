<?php
declare(strict_types=1);

namespace App\Repositories\Sistemas;

use App\Repositories\Shared\BaseSeguimientoRepository;
use PDO;
use RuntimeException;
use Throwable;

final class SeguimientoRepository extends BaseSeguimientoRepository
{
    private const ROLE_SISTEMAS = 4;

    protected function getTableName(): string
    {
        return 'public.sistemas_seguimientos';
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
        return 'public.sistemas_tickets';
    }

    protected function getUsersTableName(): string
    {
        return 'public.usuarios';
    }

    protected function getRoleId(): int
    {
        return self::ROLE_SISTEMAS;
    }

    protected function getTipos(): array
    {
        return [
            'Soporte técnico',
            'Mantenimiento preventivo',
            'Mantenimiento correctivo',
            'Instalación',
            'Configuración',
            'Actualización',
            'Capacitación',
            'Revisión de equipos',
            'Backup',
            'Consultoría',
            'Otro',
        ];
    }

    protected function getCanales(): array
    {
        return [
            'Correo',
            'Llamada',
            'Remoto',
            'Presencial',
            'WhatsApp',
            'TeamViewer',
            'AnyDesk',
            'Ticket',
            'Otro',
        ];
    }

    public function getStoragePath(): string
    {
        return 'sistemas/seguimientos';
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
                :fecha_actividad,
                :fecha_finalizacion,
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
        $estado_gestion = isset($data['estado_gestion']) && $data['estado_gestion'] !== '' ? $data['estado_gestion'] : 'En proceso';

        $params = [
            ':id_cooperativa'     => [$data['id_cooperativa'], PDO::PARAM_INT],
            ':fecha_actividad'    => [$data['fecha_inicio'], PDO::PARAM_STR],
            ':fecha_finalizacion' => [$fecha_finalizacion, $fecha_finalizacion === null ? PDO::PARAM_NULL : PDO::PARAM_STR],
            ':tipo'               => [$data['tipo'], PDO::PARAM_STR],
            ':canal'              => [$canal, $canal === null ? PDO::PARAM_NULL : PDO::PARAM_STR],
            ':descripcion'        => [$data['descripcion'], PDO::PARAM_STR],
            ':observaciones'      => [$observaciones, $observaciones === null ? PDO::PARAM_NULL : PDO::PARAM_STR],
            ':estado_gestion'     => [$estado_gestion, PDO::PARAM_STR],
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
                estado_gestion = :estado_gestion,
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
        $estado_gestion = isset($data['estado_gestion']) && $data['estado_gestion'] !== '' ? $data['estado_gestion'] : 'En proceso';

        $params = [
            ':id'                  => [$id, PDO::PARAM_INT],
            ':id_cooperativa'      => [$data['id_cooperativa'], PDO::PARAM_INT],
            ':fecha_actividad'     => [$data['fecha_inicio'], PDO::PARAM_STR],
            ':fecha_finalizacion'  => [$fecha_finalizacion, $fecha_finalizacion === null ? PDO::PARAM_NULL : PDO::PARAM_STR],
            ':tipo'                => [$data['tipo'], PDO::PARAM_STR],
            ':canal'               => [$canal, $canal === null ? PDO::PARAM_NULL : PDO::PARAM_STR],
            ':descripcion'         => [$data['descripcion'], PDO::PARAM_STR],
            ':observaciones'       => [$observaciones, $observaciones === null ? PDO::PARAM_NULL : PDO::PARAM_STR],
            ':estado_gestion'      => [$estado_gestion, PDO::PARAM_STR],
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

    protected function selectClause(): string
    {
        return parent::selectClause() . ', seg.estado_gestion';
    }

    protected function mapRow(array $row): array
    {
        $base = parent::mapRow($row);
        $base['estado_gestion'] = isset($row['estado_gestion']) ? (string)$row['estado_gestion'] : '';
        return $base;
    }
}
