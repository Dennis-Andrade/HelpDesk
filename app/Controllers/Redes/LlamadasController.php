<?php
declare(strict_types=1);

namespace App\Controllers\Redes;

use App\Repositories\Redes\LlamadasRepository;
use App\Repositories\Redes\EntidadesRepository;
use App\Services\Redes\CronogramaService;
use App\Services\Shared\Breadcrumbs;
use App\Services\Shared\Pagination;
use RuntimeException;
use function redirect;
use function view;

final class LlamadasController
{
    private const TIPOS_ENTIDAD = [
        'Cooperativa',
        'Mutualista',
        'Cajas de ahorros',
        'Casas de valores',
        'Sujetos no financieros',
    ];

    private LlamadasRepository $repo;
    private EntidadesRepository $entidadesRepo;
    private CronogramaService $cronograma;

    public function __construct(?LlamadasRepository $repo = null, ?EntidadesRepository $entidadesRepo = null, ?CronogramaService $cronograma = null)
    {
        $this->repo = $repo ?? new LlamadasRepository();
        $this->entidadesRepo = $entidadesRepo ?? new EntidadesRepository();
        $this->cronograma = $cronograma ?? new CronogramaService();
    }

    public function index(): void
    {
        $filters = is_array($_GET) ? $_GET : [];
        $pager = Pagination::fromRequest($filters, 1, 10, 0);
        $userId = $this->currentUserId();

        try {
            $result = $this->repo->paginate($filters, $pager->page, $pager->perPage, $userId);
        } catch (RuntimeException $e) {
            $result = ['items' => [], 'total' => 0, 'page' => $pager->page, 'perPage' => $pager->perPage];
            $this->setToast('error', $e->getMessage());
        }

        $tipos = $this->mergeTipos(self::TIPOS_ENTIDAD, $this->repo->listadoTipos());

        $entidades = $this->entidadesRepo->listadoActivas();
        $entidadNombres = [];
        foreach ($entidades as $entidad) {
            if (!is_array($entidad) || !isset($entidad['nombre'])) {
                continue;
            }
            $nombre = trim((string)$entidad['nombre']);
            if ($nombre !== '' && !in_array($nombre, $entidadNombres, true)) {
                $entidadNombres[] = $nombre;
            }
        }
        $entidadFiltro = isset($filters['entidad']) ? trim((string)$filters['entidad']) : '';
        if ($entidadFiltro !== '' && !in_array($entidadFiltro, $entidadNombres, true)) {
            $entidadNombres[] = $entidadFiltro;
        }

        view('redes/llamadas/index', [
            'layout' => 'layout_with_topbar',
            'title' => 'Redes Sociales · Registro de llamadas',
            'items' => $result['items'],
            'total' => $result['total'],
            'page' => $result['page'],
            'perPage' => $result['perPage'],
            'filters' => $filters,
            'entidades' => $entidadNombres,
            'tipos' => $tipos,
            'toast' => $this->consumeToast(),
            'extraStyles' => ['/css/redes_style/llamadas-style.css'],
            'extraScripts' => ['/js/redes-llamadas.js', '/js/redes-llamadas-notificaciones.js'],
        ]);
    }

    public function createForm(): void
    {
        $crumbs = Breadcrumbs::make([
            ['href' => '/redes', 'label' => 'Redes Sociales'],
            ['href' => '/redes/llamadas', 'label' => 'Registro de llamadas'],
            ['label' => 'Crear'],
        ]);

        $tipos = $this->mergeTipos(self::TIPOS_ENTIDAD, $this->repo->listadoTipos());

        view('redes/llamadas/create', [
            'layout' => 'layout_with_topbar',
            'title' => 'Registrar llamada',
            'crumbs' => $crumbs,
            'tipos' => $tipos,
            'action' => '/redes/llamadas',
            'extraStyles' => ['/css/redes_style/llamadas-style.css'],
            'extraScripts' => ['/js/redes-llamadas.js', '/js/redes-llamadas-notificaciones.js'],
            'toast' => $this->consumeToast(),
        ]);
    }

    public function store(): void
    {
        $parsed = $this->parseInput($_POST);
        if ($parsed['errors']) {
            $this->setToast('error', implode(' ', $parsed['errors']));
            redirect('/redes/llamadas/crear');
            return;
        }

        $data = $parsed['data'];
        $data['creado_por'] = $this->currentUserId();

        try {
            $id = $this->repo->create($data);
            $this->cronograma->llamadaCreada(
                $id,
                $data['entidad_nombre'] ?? '',
                $data['fecha_llamada'] ?? null,
                $this->currentUserId()
            );
        } catch (RuntimeException $e) {
            $this->setToast('error', $e->getMessage());
            redirect('/redes/llamadas/crear');
            return;
        }

        $this->setToast('success', 'Llamada registrada correctamente.');
        redirect('/redes/llamadas');
    }

    public function editForm(): void
    {
        $id = (int)($_GET['id'] ?? 0);
        if ($id < 1) {
            redirect('/redes/llamadas');
            return;
        }

        try {
            $item = $this->repo->find($id);
        } catch (RuntimeException $e) {
            $this->setToast('error', $e->getMessage());
            redirect('/redes/llamadas');
            return;
        }

        if ($item === null) {
            $this->setToast('error', 'Llamada no encontrada.');
            redirect('/redes/llamadas');
            return;
        }

        $crumbs = Breadcrumbs::make([
            ['href' => '/redes', 'label' => 'Redes Sociales'],
            ['href' => '/redes/llamadas', 'label' => 'Registro de llamadas'],
            ['label' => 'Editar'],
        ]);

        $tipos = $this->mergeTipos(self::TIPOS_ENTIDAD, $this->repo->listadoTipos());
        $tipoActual = isset($item['tipo_entidad']) ? (string)$item['tipo_entidad'] : '';
        if ($tipoActual !== '' && !in_array($tipoActual, $tipos, true)) {
            $tipos[] = $tipoActual;
        }

        view('redes/llamadas/edit', [
            'layout' => 'layout_with_topbar',
            'title' => 'Editar llamada',
            'crumbs' => $crumbs,
            'item' => $item,
            'tipos' => $tipos,
            'action' => '/redes/llamadas/' . $id,
            'extraStyles' => ['/css/redes_style/llamadas-style.css'],
            'extraScripts' => ['/js/redes-llamadas.js', '/js/redes-llamadas-notificaciones.js'],
            'toast' => $this->consumeToast(),
        ]);
    }

    public function update($id): void
    {
        $id = (int)$id;
        if ($id < 1) {
            redirect('/redes/llamadas');
            return;
        }

        $parsed = $this->parseInput($_POST);
        if ($parsed['errors']) {
            $this->setToast('error', implode(' ', $parsed['errors']));
            redirect('/redes/llamadas/editar?id=' . $id);
            return;
        }

        $data = $parsed['data'];
        $data['actualizado_por'] = $this->currentUserId();

        try {
            $this->repo->update($id, $data);
            $this->cronograma->llamadaActualizada(
                $id,
                $data['entidad_nombre'] ?? '',
                $data['fecha_llamada'] ?? null,
                $this->currentUserId()
            );
        } catch (RuntimeException $e) {
            $this->setToast('error', $e->getMessage());
            redirect('/redes/llamadas/editar?id=' . $id);
            return;
        }

        $this->setToast('success', 'Llamada actualizada correctamente.');
        redirect('/redes/llamadas');
    }

    public function delete(): void
    {
        $id = (int)($_POST['id'] ?? 0);
        if ($id < 1) {
            redirect('/redes/llamadas');
            return;
        }

        try {
            $existing = $this->repo->find($id);
            $this->repo->delete($id);
            $this->cronograma->llamadaEliminada(
                $id,
                (string)($existing['entidad_nombre'] ?? ''),
                (string)($existing['fecha_llamada'] ?? ''),
                $this->currentUserId()
            );
            $this->setToast('success', 'Llamada eliminada correctamente.');
        } catch (RuntimeException $e) {
            $this->setToast('error', $e->getMessage());
        }

        redirect('/redes/llamadas');
    }

    private function parseInput(array $input): array
    {
        $data = [
            'tipo_entidad' => trim((string)($input['tipo_entidad'] ?? '')),
            'entidad_nombre' => trim((string)($input['entidad_nombre'] ?? '')),
            'contacto_nombre' => trim((string)($input['contacto_nombre'] ?? '')),
            'contacto_celular' => trim((string)($input['contacto_celular'] ?? '')),
            'contacto_fijo' => trim((string)($input['contacto_fijo'] ?? '')),
            'observaciones' => trim((string)($input['observaciones'] ?? '')),
            'fecha_llamada' => trim((string)($input['fecha_llamada'] ?? '')),
            'fecha_reprogramacion' => trim((string)($input['fecha_reprogramacion'] ?? '')),
        ];

        if ($data['fecha_llamada'] === '') {
            $data['fecha_llamada'] = date('Y-m-d');
        } else {
            $timestamp = strtotime($data['fecha_llamada']);
            if ($timestamp !== false) {
                $data['fecha_llamada'] = date('Y-m-d', $timestamp);
            }
        }

        if ($data['fecha_reprogramacion'] !== '') {
            $timestamp = strtotime($data['fecha_reprogramacion']);
            if ($timestamp !== false) {
                $data['fecha_reprogramacion'] = date('Y-m-d H:i:s', $timestamp);
            }
        } else {
            $data['fecha_reprogramacion'] = null;
        }

        $errors = [];
        if ($data['tipo_entidad'] === '') {
            $errors[] = 'Selecciona el tipo de entidad.';
        }
        if ($data['entidad_nombre'] === '') {
            $errors[] = 'Ingresa el nombre de la empresa.';
        }
        if ($data['contacto_nombre'] === '') {
            $errors[] = 'Ingresa el nombre del contacto.';
        }
        if ($data['contacto_celular'] === '') {
            $errors[] = 'Ingresa el celular del contacto.';
        } elseif (!preg_match('/^\d{10}$/', $data['contacto_celular'])) {
            $errors[] = 'El celular debe tener 10 digitos.';
        }
        if ($data['contacto_fijo'] === '') {
            $errors[] = 'Ingresa el numero fijo del contacto.';
        } elseif (!preg_match('/^\d{7}$/', $data['contacto_fijo'])) {
            $errors[] = 'El numero fijo debe tener 7 digitos.';
        }
        if ($data['observaciones'] === '') {
            $errors[] = 'Ingresa las observaciones de la llamada.';
        }

        if ($data['fecha_reprogramacion'] !== null) {
            $fechaLlamadaTime = strtotime($data['fecha_llamada']);
            $fechaReprogramacionTime = strtotime($data['fecha_reprogramacion']);
            if ($fechaReprogramacionTime !== false && $fechaLlamadaTime !== false) {
                if ($fechaReprogramacionTime <= $fechaLlamadaTime) {
                    $errors[] = 'La fecha de reprogramacion debe ser posterior a la fecha de llamada.';
                }
            }
        }

        return [
            'data' => $data,
            'errors' => $errors,
        ];
    }

    private function mergeTipos(array $base, array $extras): array
    {
        $map = [];
        foreach ($base as $item) {
            $key = mb_strtolower(trim((string)$item));
            if ($key === '') {
                continue;
            }
            $map[$key] = (string)$item;
        }
        foreach ($extras as $item) {
            $key = mb_strtolower(trim((string)$item));
            if ($key === '' || isset($map[$key])) {
                continue;
            }
            $map[$key] = (string)$item;
        }
        return array_values($map);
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

    public function notificaciones(): void
    {
        header('Content-Type: application/json');

        $userId = $this->currentUserId();
        if ($userId < 1) {
            echo json_encode(['ok' => false, 'errors' => ['No autenticado']]);
            return;
        }

        try {
            $notificaciones = $this->repo->obtenerNotificacionesPendientes($userId);
        } catch (RuntimeException $e) {
            echo json_encode(['ok' => false, 'errors' => [$e->getMessage()]]);
            return;
        }

        echo json_encode([
            'ok' => true,
            'notificaciones' => $notificaciones,
            'total' => count($notificaciones),
        ]);
    }
}
