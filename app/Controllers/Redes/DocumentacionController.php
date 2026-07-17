<?php
declare(strict_types=1);

namespace App\Controllers\Redes;

use App\Services\Shared\Breadcrumbs;
use App\Services\Shared\DocumentacionService;
use App\Services\Redes\CronogramaService;
use function redirect;
use function view;

final class DocumentacionController
{
    private DocumentacionService $service;
    private CronogramaService $cronograma;

    public function __construct(?DocumentacionService $service = null, ?CronogramaService $cronograma = null)
    {
        $this->service = $service ?? new DocumentacionService('redes');
        $this->cronograma = $cronograma ?? new CronogramaService();
    }

    public function index(): void
    {
        $filters   = is_array($_GET) ? $_GET : [];
        $pestanaActiva = isset($_GET['pestana']) ? trim((string)$_GET['pestana']) : 'redes';
        $modulosValidos = ['sistemas', 'cumplimiento', 'contabilidad', 'redes'];

        if (!in_array($pestanaActiva, $modulosValidos, true)) {
            $pestanaActiva = 'redes';
        }

        $todosItems = $this->service->listar($filters);
        $servicios = $this->service->servicios();
        $groupsByModule = $this->service->agruparPorServicioYModulo($todosItems, $servicios);

        $rolUsuario = isset($_SESSION['auth']['role']) ? (string)$_SESSION['auth']['role'] : '';
        $permisosPorModulo = [
            'sistemas' => $this->service->evaluarPermisos($rolUsuario, 'sistemas'),
            'cumplimiento' => $this->service->evaluarPermisos($rolUsuario, 'cumplimiento'),
            'contabilidad' => $this->service->evaluarPermisos($rolUsuario, 'contabilidad'),
            'redes' => $this->service->evaluarPermisos($rolUsuario, 'redes'),
        ];

        view('sistemas/documentacion/index', [
            'layout' => 'layout_with_topbar',
            'title'      => $this->service->getTitulo(),
            'modulo'     => 'redes',
            'pestanaActiva' => $pestanaActiva,
            'groupsByModule' => $groupsByModule,
            'filters'    => $filters,
            'servicios'  => $servicios,
            'categorias' => $this->service->categorias(),
            'permisosPorModulo' => $permisosPorModulo,
            'baseRoute'  => $this->service->getBaseRoute(),
            'toast'      => $this->consumeToast(),
            'extraStyles'  => ['/css/sistemas_style/documentacion-style.css'],
            'extraScripts' => ['/js/documentacion-pestanas.js'],
        ]);
    }

    public function createForm(): void
    {
        $crumbs = Breadcrumbs::make([
            ['href' => '/redes', 'label' => 'Redes Sociales'],
            ['href' => '/redes/documentacion', 'label' => 'Biblioteca Digital'],
            ['label' => 'Agregar documento'],
        ]);

        view('sistemas/documentacion/create', [
            'layout' => 'layout_with_topbar',
            'title'      => 'Agregar documento',
            'modulo'     => 'redes',
            'crumbs'     => $crumbs,
            'servicios'  => $this->service->servicios(),
            'categorias' => $this->service->categorias(),
            'baseRoute'  => $this->service->getBaseRoute(),
            'toast'      => $this->consumeToast(),
            'extraStyles'  => [],
            'extraScripts' => [],
        ]);
    }

    public function store(): void
    {
        $userId = $this->currentUserId();
        $result = $this->service->crear($_POST, $_FILES ?? [], $userId, 'redes');

        if (!$result['success']) {
            $errors = isset($result['errors']) && is_array($result['errors']) ? $result['errors'] : ['Error desconocido'];
            $this->setToast('error', implode(' ', $errors));
            redirect($this->service->getBaseRoute() . '/crear');
            return;
        }

        $titulo = isset($_POST['titulo']) ? trim((string)$_POST['titulo']) : '';
        if (!empty($result['id'])) {
            $this->cronograma->documentoSubido((int)$result['id'], $titulo, $userId);
        }

        $message = isset($result['message']) ? (string)$result['message'] : 'Documento registrado correctamente.';
        $this->setToast('success', $message);
        redirect($this->service->getBaseRoute());
    }

    public function delete(): void
    {
        $id = (int)($_POST['id'] ?? 0);
        if ($id < 1) {
            redirect($this->service->getBaseRoute());
            return;
        }

        $item = $this->service->obtener($id);
        $titulo = isset($item['titulo']) ? (string)$item['titulo'] : '';
        $result = $this->service->eliminar($id);

        if (!$result['success']) {
            $error = isset($result['error']) ? (string)$result['error'] : 'Error al eliminar el documento.';
            $this->setToast('error', $error);
        } else {
            $message = isset($result['message']) ? (string)$result['message'] : 'Documento eliminado.';
            $this->setToast('success', $message);
            $this->cronograma->documentoEliminado($id, $titulo, $this->currentUserId());
        }

        redirect($this->service->getBaseRoute());
    }

    public function descargar($id): void
    {
        $id = (int)$id;
        if ($id < 1) {
            $this->renderNotFound();
            return;
        }

        $item = $this->service->obtener($id);
        if ($item === null) {
            $this->renderNotFound();
            return;
        }

        $relative = isset($item['archivo_path']) ? (string)$item['archivo_path'] : '';
        $fullPath = $this->service->resolveFilePath($relative);
        if ($fullPath === null) {
            $this->renderNotFound();
            return;
        }

        $mime = mime_content_type($fullPath);
        if ($mime === false || $mime === '') {
            $mime = 'application/octet-stream';
        }

        header('Content-Type: ' . $mime);
        header('Content-Length: ' . (string)filesize($fullPath));
        header('Content-Disposition: inline; filename="' . basename($fullPath) . '"');
        header('Cache-Control: private, max-age=86400');
        readfile($fullPath);
        exit;
    }

    private function renderNotFound(): void
    {
        http_response_code(404);
        echo 'Archivo no encontrado';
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
