<?php
declare(strict_types=1);

namespace App\Repositories\RRHH;

use App\Repositories\Shared\BaseTicketRepository;
use PDO;
use RuntimeException;
use Throwable;

final class TicketRepository extends BaseTicketRepository
{
    private const ROLE_RRHH = 8;

    protected function getTableName(): string
    {
        return 'public.rrhh_tickets';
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
        return self::ROLE_RRHH;
    }

    protected function getCodPrefix(): string
    {
        return 'RRH';
    }

    protected function getCategorias(): array
    {
        return [
            'Permiso',
            'Vacaciones',
            'Memorandum',
            'Solicitud general',
            'Incapacidad',
            'Certificacion',
            'Otro',
        ];
    }

    protected function getPrioridades(): array
    {
        return ['Bajo', 'Medio', 'Alto', 'Critico'];
    }

    protected function getEstados(): array
    {
        return ['Abierto', 'En progreso', 'Cerrado', 'Rechazado'];
    }

    public function listadoUsuarios(): array
    {
        $sql = 'SELECT id_usuario AS id, nombre_completo AS nombre, email'
            . ' FROM ' . $this->getUsersTableName()
            . ' WHERE activo = true'
            . ' ORDER BY nombre_completo ASC';

        try {
            $rows = $this->db->fetchAll($sql);
        } catch (\Throwable $e) {
            return [];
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
                archivo_path,
                archivo_nombre,
                archivo_tipo,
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
                :archivo_path,
                :archivo_nombre,
                :archivo_tipo,
                :creado_por,
                NOW()
            ) RETURNING id';

        $params = $this->buildParams($data);
        $params[':codigo'] = [$this->generateCodigo(), PDO::PARAM_STR];
        $params[':archivo_path'] = [$data['archivo_path'] ?? null, $this->nullableStr($data['archivo_path'] ?? null)];
        $params[':archivo_nombre'] = [$data['archivo_nombre'] ?? null, $this->nullableStr($data['archivo_nombre'] ?? null)];
        $params[':archivo_tipo'] = [$data['archivo_tipo'] ?? null, $this->nullableStr($data['archivo_tipo'] ?? null)];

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
                archivo_path = :archivo_path,
                archivo_nombre = :archivo_nombre,
                archivo_tipo = :archivo_tipo,
                actualizado_por = :creado_por,
                updated_at = NOW()
            WHERE id = :id';

        $params = $this->buildParams($data);
        $params[':archivo_path'] = [$data['archivo_path'] ?? null, $this->nullableStr($data['archivo_path'] ?? null)];
        $params[':archivo_nombre'] = [$data['archivo_nombre'] ?? null, $this->nullableStr($data['archivo_nombre'] ?? null)];
        $params[':archivo_tipo'] = [$data['archivo_tipo'] ?? null, $this->nullableStr($data['archivo_tipo'] ?? null)];
        $params[':id'] = [$id, PDO::PARAM_INT];

        try {
            $this->db->execute($sql, $params);
        } catch (Throwable $e) {
            throw new RuntimeException('No se pudo actualizar el ticket.', 0, $e);
        }
    }

    protected function mapRow(array $row): array
    {
        $data = parent::mapRow($row);
        $data['archivo_path'] = isset($row['archivo_path']) ? (string)$row['archivo_path'] : '';
        $data['archivo_nombre'] = isset($row['archivo_nombre']) ? (string)$row['archivo_nombre'] : '';
        $data['archivo_tipo'] = isset($row['archivo_tipo']) ? (string)$row['archivo_tipo'] : '';
        return $data;
    }
}
