<?php
declare(strict_types=1);

namespace App\Repositories\Contabilidad;

use App\Repositories\Shared\BaseTicketRepository;
use App\Services\Contabilidad\CronogramaService;

final class TicketRepository extends BaseTicketRepository
{
    private const ROLE_CONTABILIDAD = 3;

    protected function getTableName(): string
    {
        return 'public.contabilidad_tickets';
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
        return self::ROLE_CONTABILIDAD;
    }

    protected function getCodPrefix(): string
    {
        return 'CONT';
    }

    protected function getCategorias(): array
    {
        return [
            'Facturación',
            'Cobros',
            'Contratos',
            'Reportes financieros',
            'Conciliación bancaria',
            'Cuentas por cobrar',
            'Cuentas por pagar',
            'Consulta contable',
            'Auditoría',
            'Otro',
        ];
    }

    protected function getPrioridades(): array
    {
        return ['Bajo', 'Medio', 'Alto', 'Crítico'];
    }

    protected function getEstados(): array
    {
        return ['Abierto', 'En progreso', 'Cerrado', 'Rechazado'];
    }

    public function create(array $data): int
    {
        $id = parent::create($data);
        if ($id <= 0) {
            return $id;
        }

        $asunto = isset($data['asunto']) ? (string)$data['asunto'] : '';
        $categoria = isset($data['categoria']) ? (string)$data['categoria'] : '';
        $estado = isset($data['estado']) ? (string)$data['estado'] : '';
        $fecha = isset($data['fecha_apertura']) && $data['fecha_apertura'] !== '' ? (string)$data['fecha_apertura'] : date('Y-m-d');

        $partes = [];
        $partes[] = 'Solicitud registrada';
        if ($asunto !== '') {
            $partes[] = $asunto;
        }
        if ($categoria !== '') {
            $partes[] = 'Categoría ' . $categoria;
        }
        if ($estado !== '') {
            $partes[] = 'Estado ' . $estado;
        }
        $descripcion = implode(' · ', array_filter($partes));

        $cronograma = new CronogramaService();
        $cronograma->registrar([
            'id_cooperativa' => isset($data['id_cooperativa']) ? (int)$data['id_cooperativa'] : 0,
            'fecha' => $fecha,
            'tipo' => 'Solicitud',
            'canal' => 'Plataforma',
            'descripcion' => $descripcion,
            'ticket_id' => $id,
            'creado_por' => $data['creado_por'] ?? null,
            'responsable_id' => $data['responsable_id'] ?? null,
        ]);

        return $id;
    }

    public function actualizarEstado(int $id, string $estado, ?string $fechaCierre): void
    {
        $sql = 'UPDATE ' . $this->getTableName() . ' SET estado = :estado, fecha_cierre = :fecha_cierre, actualizado_en = NOW() WHERE id = :id';
        $params = [
            ':estado'      => [$estado, \PDO::PARAM_STR],
            ':fecha_cierre'=> [$fechaCierre, $this->nullableStr($fechaCierre)],
            ':id'          => [$id, \PDO::PARAM_INT],
        ];

        try {
            $this->db->execute($sql, $params);
        } catch (\Throwable $e) {
            throw new \RuntimeException('No se pudo actualizar el estado del ticket de contabilidad.', 0, $e);
        }
    }
}
