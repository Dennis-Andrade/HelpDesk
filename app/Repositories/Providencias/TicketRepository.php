<?php
declare(strict_types=1);

namespace App\Repositories\Providencias;

use App\Repositories\Shared\BaseTicketRepository;

final class TicketRepository extends BaseTicketRepository
{
    private const ROLE_PROVIDENCIAS = 6;

    protected function getTableName(): string
    {
        return 'public.providencias_tickets';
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
        return self::ROLE_PROVIDENCIAS;
    }

    protected function getCodPrefix(): string
    {
        return 'PROV';
    }

    protected function getCategorias(): array
    {
        return array(
            'Carga de archivos universales',
            'Auditoría de información',
            'Envío de archivos personalizados',
            'Carga de observados SEPS',
            'Listas de control',
            'Capacitaciones',
            'Seguimiento providencias',
            'Consulta SEPS',
            'Otro',
        );
    }

    protected function getPrioridades(): array
    {
        return array('Bajo', 'Medio', 'Alto', 'Crítico');
    }

    protected function getEstados(): array
    {
        return array('Nuevo', 'Abierto', 'En progreso', 'Pendiente', 'Cerrado', 'Rechazado');
    }
}
