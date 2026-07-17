<?php
namespace App\Middleware;

use function \redirect;

final class AuthMiddleware implements Middleware
{
    public function handle(callable $next)
    {
        if (empty($_SESSION['auth'])) {
            redirect('/login');
            return null;
        }
        return $next();
    }
}
