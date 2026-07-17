<?php
declare(strict_types=1);

namespace App\Repositories\Redes;

use App\Repositories\Shared\BaseTicketRepository;

final class TicketRepository extends BaseTicketRepository
{
    private const ROLE_REDES = 9;

    protected function getTableName(): string
    {
        return 'public.redes_tickets';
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
        return self::ROLE_REDES;
    }

    protected function getCodPrefix(): string
    {
        return 'RED';
    }

    protected function getCategorias(): array
    {
        return [
            'Diseño grafico',
            'Publicaciones',
            'Cobertura de eventos',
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

    public function total(): int
    {
        $sql = 'SELECT COUNT(*) AS total FROM ' . $this->getTableName();
        try {
            $row = $this->db->fetch($sql);
        } catch (\Throwable $e) {
            return 0;
        }
        return $row ? (int)$row['total'] : 0;
    }
}
