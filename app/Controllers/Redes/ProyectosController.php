<?php
declare(strict_types=1);

namespace App\Controllers\Redes;

use App\Repositories\Redes\ProyectoRepository;
use App\Repositories\Comercial\EntidadRepository;
use App\Services\Shared\Breadcrumbs;
use App\Services\Shared\Pagination;
use RuntimeException;
use function view;
use function redirect;

final class ProyectosController
{
    private ProyectoRepository $repo;
    private EntidadRepository $entidadesRepo;

    public function __construct(
        ?ProyectoRepository $repo = null,
        ?EntidadRepository $entidadesRepo = null
    ) {
        $this->repo = $repo ?? new ProyectoRepository();
        $this->entidadesRepo = $entidadesRepo ?? new EntidadRepository();
    }

    public function index(): void
    {
        $filters = is_array($_GET) ? $_GET : [];
        $pager = Pagination::fromRequest($filters, 1, 15, 0);
        $result = $this->repo->paginate($filters, $pager->page, $pager->perPage);

        $crumbs = Breadcrumbs::make([
            ['href' => '/redes', 'label' => 'Redes Sociales'],
            ['label' => 'Proyectos de Contenido'],
        ]);

        view('redes/proyectos/index', [
            'layout' => 'layout_with_topbar',
            'title' => 'Redes · Proyectos de Contenido',
            'crumbs' => $crumbs,
            'items' => $result['items'],
            'total' => $result['total'],
            'page' => $result['page'],
            'perPage' => $result['perPage'],
            'filters' => $filters,
            'entidades' => $this->entidadesRepo->listadoLigero(),
            'toast' => $this->consumeToast(),
            'extraStyles' => [
                '/css/redes.css',
                '/css/redes_style/proyectos-style.css',
            ],
            'extraScripts' => ['/js/redes-proyectos.js'],
        ]);
    }

    public function createForm(): void
    {
        $crumbs = Breadcrumbs::make([
            ['href' => '/redes', 'label' => 'Redes Sociales'],
            ['href' => '/redes/proyectos', 'label' => 'Proyectos de Contenido'],
            ['label' => 'Crear Proyecto'],
        ]);

        view('redes/proyectos/form', [
            'layout' => 'layout_with_topbar',
            'title' => 'Redes · Crear Proyecto',
            'crumbs' => $crumbs,
            'action' => '/redes/proyectos',
            'method' => 'POST',
            'proyecto' => null,
            'entidades' => $this->entidadesRepo->listadoLigero(),
            'toast' => $this->consumeToast(),
            'extraStyles' => [
                '/css/redes.css',
                '/css/redes_style/proyectos-style.css',
            ],
            'extraScripts' => [],
        ]);
    }

    public function editForm(): void
    {
        $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
        if ($id < 1) {
            redirect('/redes/proyectos');
            return;
        }

        try {
            $proyecto = $this->repo->find($id);
        } catch (RuntimeException $e) {
            $this->setToast('error', $e->getMessage());
            redirect('/redes/proyectos');
            return;
        }

        if (!$proyecto) {
            $this->setToast('error', 'Proyecto no encontrado');
            redirect('/redes/proyectos');
            return;
        }

        $crumbs = Breadcrumbs::make([
            ['href' => '/redes', 'label' => 'Redes Sociales'],
            ['href' => '/redes/proyectos', 'label' => 'Proyectos de Contenido'],
            ['label' => 'Editar Proyecto'],
        ]);

        view('redes/proyectos/form', [
            'layout' => 'layout_with_topbar',
            'title' => 'Redes · Editar Proyecto',
            'crumbs' => $crumbs,
            'action' => '/redes/proyectos/' . $id,
            'method' => 'POST',
            'proyecto' => $proyecto,
            'entidades' => $this->entidadesRepo->listadoLigero(),
            'toast' => $this->consumeToast(),
            'extraStyles' => [
                '/css/redes.css',
                '/css/redes_style/proyectos-style.css',
            ],
            'extraScripts' => [],
        ]);
    }

    public function show(): void
    {
        $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

        if ($id <= 0) {
            header('Content-Type: application/json; charset=UTF-8');
            http_response_code(400);
            echo json_encode(['error' => 'Proyecto no encontrado'], JSON_UNESCAPED_UNICODE);
            return;
        }

        try {
            $proyecto = $this->repo->find($id);
        } catch (RuntimeException $e) {
            header('Content-Type: application/json; charset=UTF-8');
            http_response_code(500);
            echo json_encode(['error' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
            return;
        }

        if (!$proyecto) {
            header('Content-Type: application/json; charset=UTF-8');
            http_response_code(404);
            echo json_encode(['error' => 'Proyecto no encontrado'], JSON_UNESCAPED_UNICODE);
            return;
        }

        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode(['status' => 'ok', 'data' => $proyecto], JSON_UNESCAPED_UNICODE);
    }

    public function suggest(): void
    {
        header('Content-Type: application/json; charset=UTF-8');
        $term = isset($_GET['q']) ? trim((string)$_GET['q']) : '';
        if (mb_strlen($term) < 2) {
            echo json_encode(['items' => []], JSON_UNESCAPED_UNICODE);
            return;
        }

        try {
            $result = $this->repo->paginate(['q' => $term], 1, 7);
        } catch (RuntimeException $e) {
            http_response_code(500);
            echo json_encode(['items' => [], 'error' => 'No se pudo obtener sugerencias'], JSON_UNESCAPED_UNICODE);
            return;
        }

        $items = [];
        foreach ($result['items'] as $row) {
            $id = isset($row['id']) ? (int)$row['id'] : 0;
            $nombre = isset($row['nombre']) ? trim((string)$row['nombre']) : '';
            if ($id < 1 || $nombre === '') {
                continue;
            }

            $items[] = [
                'value' => $id,
                'label' => $nombre,
            ];
        }

        echo json_encode(['items' => $items], JSON_UNESCAPED_UNICODE);
    }

    public function export(): void
    {
        $filters = is_array($_GET) ? $_GET : [];
        $format = isset($filters['format']) ? (string)$filters['format'] : 'xlsx';

        $filtersClean = $filters;
        unset($filtersClean['format'], $filtersClean['page'], $filtersClean['perPage']);

        try {
            $result = $this->repo->paginate($filtersClean, 1, 10000);
        } catch (RuntimeException $e) {
            $this->setToast('error', $e->getMessage());
            redirect('/redes/proyectos');
            return;
        }

        $items = $result['items'];
        $headers = ['ID', 'Entidad', 'Nombre', 'Tipo', 'Plataforma', 'Prioridad', 'Estado', 'Fecha Apertura', 'Fecha Cierre', 'Fecha Publicación'];
        $rows = [];
        foreach ($items as $item) {
            $rows[] = [
                $item['id'] ?? '',
                $item['entidad_nombre'] ?? '',
                $item['nombre'] ?? '',
                $item['tipo_proyecto'] ?? '',
                $item['plataforma'] ?? '',
                $item['prioridad'] ?? '',
                $item['estado'] ?? '',
                $item['fecha_inicio'] ?? '',
                $item['fecha_fin'] ?? '',
                $item['fecha_publicacion'] ?? '',
            ];
        }

        if ($format === 'xlsx') {
            $body = \App\Support\Export\SimpleTableXlsxBuilder::build($headers, $rows, 'Proyectos', 'Generado');
            $filename = 'proyectos_redes_' . date('Ymd_His') . '.xlsx';
            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        } else {
            $this->setToast('error', 'Formato de exportación no válido.');
            redirect('/redes/proyectos');
            return;
        }

        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . strlen($body));
        header('Cache-Control: no-store, no-cache, must-revalidate');
        echo $body;
        exit;
    }

    public function store(): void
    {
        $validated = $this->validatePayload($_POST);
        if (!$validated['ok']) {
            $this->setToast('error', implode(' ', $validated['errors']));
            redirect('/redes/proyectos');
            return;
        }

        $data = $validated['data'];
        $userId = $this->currentUserId();
        if ($userId <= 0) {
            $this->setToast('error', 'Usuario no válido.');
            redirect('/redes/proyectos');
            return;
        }
        $data['id_usuario_solicita'] = $userId;
        $data['creado_por'] = $userId;

        try {
            $this->repo->create($data);
            $this->setToast('success', 'Proyecto registrado correctamente.');
        } catch (RuntimeException $e) {
            $this->setToast('error', $e->getMessage());
        }

        redirect('/redes/proyectos');
    }

    public function update(): void
    {
        $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
        if ($id < 1) {
            redirect('/redes/proyectos');
            return;
        }

        $validated = $this->validatePayload($_POST);
        if (!$validated['ok']) {
            $this->setToast('error', implode(' ', $validated['errors']));
            redirect('/redes/proyectos');
            return;
        }

        $data = $validated['data'];
        $userId = $this->currentUserId();
        if ($userId <= 0) {
            $this->setToast('error', 'Usuario no válido.');
            redirect('/redes/proyectos');
            return;
        }
        $data['actualizado_por'] = $userId;

        try {
            $this->repo->update($id, $data);
            $this->setToast('success', 'Proyecto actualizado correctamente.');
        } catch (RuntimeException $e) {
            $this->setToast('error', $e->getMessage());
        }

        redirect('/redes/proyectos');
    }

    public function updateStatus(): void
    {
        $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
        $estado = isset($_POST['estado']) ? trim((string)$_POST['estado']) : '';

        if ($id < 1 || $estado === '') {
            redirect('/redes/proyectos');
            return;
        }

        try {
            $this->repo->actualizarEstado($id, $estado);
            $this->setToast('success', 'Estado actualizado.');
        } catch (RuntimeException $e) {
            $this->setToast('error', $e->getMessage());
        }

        redirect('/redes/proyectos');
    }

    public function delete(): void
    {
        $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
        if ($id < 1) {
            redirect('/redes/proyectos');
            return;
        }

        try {
            $this->repo->delete($id);
            $this->setToast('success', 'Proyecto eliminado.');
        } catch (RuntimeException $e) {
            $this->setToast('error', $e->getMessage());
        }

        redirect('/redes/proyectos');
    }

    private function validatePayload(array $source): array
    {
        $data = [
            'entidad_id' => isset($source['entidad_id']) && $source['entidad_id'] !== '' ? (int)$source['entidad_id'] : 0,
            'nombre' => trim((string)($source['nombre'] ?? '')),
            'descripcion' => trim((string)($source['descripcion'] ?? '')),
            'tipo_proyecto' => trim((string)($source['tipo_proyecto'] ?? 'Campaña')),
            'plataforma' => trim((string)($source['plataforma'] ?? 'Otro')),
            'prioridad' => trim((string)($source['prioridad'] ?? 'Media')),
            'estado' => trim((string)($source['estado'] ?? 'Planificación')),
            'fecha_inicio' => trim((string)($source['fecha_inicio'] ?? '')),
            'fecha_fin' => trim((string)($source['fecha_fin'] ?? '')),
            'fecha_publicacion' => trim((string)($source['fecha_publicacion'] ?? '')),
            'observaciones' => trim((string)($source['observaciones'] ?? '')),
        ];

        $errors = [];

        if ($data['entidad_id'] <= 0) {
            $errors[] = 'Selecciona la entidad.';
        }
        if ($data['nombre'] === '') {
            $errors[] = 'Ingresa el nombre del proyecto.';
        }
        if ($data['descripcion'] === '') {
            $errors[] = 'Ingresa la descripción del proyecto.';
        }
        if ($data['plataforma'] === '') {
            $errors[] = 'Selecciona la plataforma.';
        }
        if ($data['prioridad'] === '') {
            $errors[] = 'Selecciona la prioridad.';
        }
        if ($data['fecha_inicio'] === '') {
            $errors[] = 'Ingresa la fecha de apertura.';
        }

        return [
            'ok' => empty($errors),
            'data' => $data,
            'errors' => $errors,
        ];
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
