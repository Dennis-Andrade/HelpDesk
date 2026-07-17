<?php
declare(strict_types=1);

namespace App\Controllers\Superusuario;

use App\Services\Shared\Breadcrumbs;
use App\Services\Superusuario\UsuarioService;

use function \csrf_token;
use function \view;

final class DashboardController
{
    private UsuarioService $usuarios;

    public function __construct(?UsuarioService $usuarios = null)
    {
        $this->usuarios = $usuarios ?? new UsuarioService();
    }

    public function index(): void
    {
        $crumbs = Breadcrumbs::make([
            ['href' => '/administrador', 'label' => 'Administración'],
            ['label' => 'Superusuario'],
        ]);

        view('superusuario/dashboard/index', [
            'title'     => 'Superusuario · Usuarios',
            'crumbs'    => $crumbs,
            'roles'     => $this->usuarios->roles(),
            'csrfToken' => csrf_token(),
            'layout'    => 'layout',
            'styles'    => ['/css/superusuario.css'],
            'scripts'   => ['/js/superusuario.js'],
        ]);
    }
}
