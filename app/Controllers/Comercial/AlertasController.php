<?php
declare(strict_types=1);
namespace App\Controllers\Comercial;
use App\Repositories\Comercial\AlertaComercialRepository;
use App\Repositories\Shared\NotificacionesRepository;
use App\Services\Shared\Pagination;
use RuntimeException;
use function redirect;
use function view;
final class AlertasController
{
    private AlertaComercialRepository $alertas;
    private NotificacionesRepository $notificaciones;
    public function __construct(
        ?AlertaComercialRepository $alertas = null,
        ?NotificacionesRepository $notificaciones = null
    ) {
        $this->alertas = $alertas ?? new AlertaComercialRepository();
        $this->notificaciones = $notificaciones ?? new NotificacionesRepository();
    }
    public function index(): void
    {
        $userId = $this->currentUserId();
        if ($userId < 1) {
            redirect('/');
            return;
        }
        $filters = is_array($_GET) ? $_GET : [];
        $pager = Pagination::fromRequest($filters, 1, 12, 0);
        $total = $this->alertas->contarPorUsuario($userId);
        $offset = ($pager->page - 1) * $pager->perPage;
        $items = $this->alertas->listarPorUsuario($userId, $pager->perPage, $offset);
        view('comercial/alertas/index', [
            'layout' => 'layout_with_topbar',
            'title' => 'Notificaciones Comerciales',
            'items' => $items,
            'total' => $total,
            'page' => $pager->page,
            'perPage' => $pager->perPage,
            'toast' => $this->consumeToast(),
            'extraStyles' => [
                '/css/comercial_style/comercial-entidades.css',
                '/css/comercial_style/alertas.css',
            ],
            'extraScripts' => [],
        ]);
    }
    public function delete($id): void
    {
        $alertaId = (int)$id;
        $userId = $this->currentUserId();
        if ($alertaId < 1 || $userId < 1) {
            redirect('/comercial/alertas');
            return;
        }
        try {
            $this->alertas->eliminar($alertaId, $userId);
            $this->notificaciones->eliminarPorAlertas($userId, [$alertaId]);
            $this->setToast('success', 'Notificación eliminada.');
        } catch (RuntimeException $e) {
            $this->setToast('error', 'No se pudo eliminar la notificación.');
        }
        $redirectTo = isset($_POST['redirect_to']) ? trim((string)$_POST['redirect_to']) : '';
        redirect($redirectTo !== '' ? $redirectTo : '/comercial/alertas');
    }
    private function currentUserId(): int
    {
        return isset($_SESSION['auth']['id']) ? (int)$_SESSION['auth']['id'] : 0;
    }
    private function setToast(string $variant, string $message): void
    {
        $_SESSION['flash_toast'] = [
            'variant' => $variant,
            'message' => $message,
        ];
    }
    private function consumeToast(): ?array
    {
        if (!isset($_SESSION['flash_toast']) || !is_array($_SESSION['flash_toast'])) {
            return null;
        }
        $toast = $_SESSION['flash_toast'];
        unset($_SESSION['flash_toast']);
        return $toast;
    }
}