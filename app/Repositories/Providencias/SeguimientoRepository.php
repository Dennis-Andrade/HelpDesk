<?php
declare(strict_types=1);

namespace App\Repositories\Providencias;

use App\Repositories\Shared\BaseSeguimientoRepository;

final class SeguimientoRepository extends BaseSeguimientoRepository
{
    private const ROLE_PROVIDENCIAS = 6;

    protected function getTableName(): string
    {
        return 'public.providencias_seguimientos';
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
        return 'public.providencias_tickets';
    }

    protected function getUsersTableName(): string
    {
        return 'public.usuarios';
    }

    protected function getRoleId(): int
    {
        return self::ROLE_PROVIDENCIAS;
    }

    protected function getTipos(): array
    {
        return array(
            'General',
            'Seguimiento de archivo',
            'Revisión',
            'Actualización',
            'Consulta',
            'Corrección',
            'Otro',
        );
    }

    protected function getCanales(): array
    {
        return array(
            'Correo',
            'Llamada',
            'Sistema',
            'Presencial',
            'Virtual',
            'Otro',
        );
    }

    public function getStoragePath(): string
    {
        return 'providencias/seguimientos';
    }
}
