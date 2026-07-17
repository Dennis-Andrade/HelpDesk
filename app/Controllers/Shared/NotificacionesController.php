<?php
declare(strict_types=1);

namespace App\Controllers\Shared;

use App\Repositories\Shared\NotificacionesRepository;
use App\Services\Comercial\AlertasComercialesService;
use function redirect;

final class NotificacionesController
{
    private const MODULES = [
        'comercial',
        'contabilidad',
        'sistemas',
        'cumplimiento',
        'providencias',
        'rrhh',
        'redes',
        'gerencia',
    ];

    private NotificacionesRepository $repo;

    public function __construct(?NotificacionesRepository $repo = null)
    {
        $this->repo = $repo ?? new NotificacionesRepository();
    }

    public function open(int $id): void
    {
        $userId = isset($_SESSION['auth']['id']) ? (int)$_SESSION['auth']['id'] : 0;
        if ($userId < 1 || $id < 1) {
            redirect('/');
            return;
        }

        $url = $this->repo->marcarLeida($id, $userId);
        if ($url === null || $url === '') {
            redirect('/');
            return;
        }

        redirect($url);
    }

    public function listar(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        $userId = isset($_SESSION['auth']['id']) ? (int)$_SESSION['auth']['id'] : 0;
        $module = $this->requestedModule();

        if ($userId < 1) {
            echo json_encode(['status' => 'error', 'data' => []]);
            return;
        }

        if ($module === 'comercial') {
            $alertasService = new AlertasComercialesService();
            $alertasService->procesarPendientes($userId);
        }

        $filtro = isset($_GET['filtro']) ? (string)$_GET['filtro'] : 'no_leidas';
        $limit = isset($_GET['limit']) ? max(1, (int)$_GET['limit']) : 15;
        $offset = isset($_GET['offset']) ? max(0, (int)$_GET['offset']) : 0;

        $notifications = $this->repo->listarTodas($userId, $limit, $offset, $filtro, $module);
        $count = $this->repo->contarNoLeidas($userId, $module);
        $alertasCount = $this->repo->contarAlertas($userId, $module);
        $alertasUrgentesCount = $this->repo->contarAlertasUrgentes($userId, $module);

        echo json_encode([
            'status' => 'ok',
            'data' => $notifications,
            'meta' => [
                'total_no_leidas' => $count,
                'total_alertas' => $alertasCount,
                'total_alertas_urgentes' => $alertasUrgentesCount,
                'filtro' => $filtro,
                'modulo' => $module,
            ],
        ]);
    }

    public function limpiar(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        $userId = isset($_SESSION['auth']['id']) ? (int)$_SESSION['auth']['id'] : 0;
        $module = $this->requestedModule();

        if ($userId < 1) {
            echo json_encode(['status' => 'error', 'message' => 'No autorizado']);
            return;
        }

        $this->repo->limpiarTodas($userId, $module);

        echo json_encode(['status' => 'ok', 'message' => 'Notificaciones limpiadas']);
    }

    public function eliminar(int $id): void
    {
        header('Content-Type: application/json; charset=utf-8');
        $userId = isset($_SESSION['auth']['id']) ? (int)$_SESSION['auth']['id'] : 0;

        if ($userId < 1 || $id < 1) {
            echo json_encode(['status' => 'error', 'message' => 'No autorizado']);
            return;
        }

        $result = $this->repo->limpiarAlerta($id, $userId);

        echo json_encode([
            'status' => $result ? 'ok' : 'error',
            'message' => $result ? 'Alerta eliminada' : 'No se pudo eliminar',
        ]);
    }

    public function marcarTodasLeidas(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        $userId = isset($_SESSION['auth']['id']) ? (int)$_SESSION['auth']['id'] : 0;
        $module = $this->requestedModule();

        if ($userId < 1) {
            echo json_encode(['status' => 'error', 'message' => 'No autorizado']);
            return;
        }

        $this->repo->marcarTodasLeidas($userId, $module);

        echo json_encode(['status' => 'ok', 'message' => 'Todas marcadas como leidas']);
    }

    private function requestedModule(): ?string
    {
        $module = isset($_GET['modulo']) ? strtolower(trim((string)$_GET['modulo'])) : '';
        if ($module === '' || !in_array($module, self::MODULES, true)) {
            return null;
        }

        return $module;
    }
}
