<?php
namespace App\Services\Auth;

final class RoleRedirector
{
    private $map = [
        'administrador' => '/administrador',
        'superusuario'  => '/superusuario',
        'gerencia'      => '/gerencia',
        'comercial'     => '/comercial',
        'redes'         => '/redes',
        'contabilidad'  => '/contabilidad',
        'sistemas'      => '/sistemas',
        'cumplimiento'  => '/cumplimiento',
        'providencias'  => '/providencias',
        'rrhh'          => '/rrhh',
    ];

    public function pathFor(?string $role): string
    {
        return $this->map[$role ?? ''] ?? '/comercial';
    }
}
