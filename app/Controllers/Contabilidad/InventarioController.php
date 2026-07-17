<?php
declare(strict_types=1);

namespace App\Controllers\Contabilidad;

use App\Repositories\Contabilidad\InventarioRepository;
use App\Services\Contabilidad\CronogramaService;
use App\Services\Sistemas\InventarioTicketService;
use App\Services\Shared\Breadcrumbs;
use RuntimeException;
use function redirect;
use function view;

final class InventarioController
{
    private const ESTADOS = ['Nuevo', 'Reparado', 'Dañado', 'Baja'];

    private InventarioRepository $repo;
    private CronogramaService $cronograma;
    private InventarioTicketService $tickets;

    public function __construct(?InventarioRepository $repo = null, ?InventarioTicketService $tickets = null)
    {
        $this->repo = $repo ?? new InventarioRepository();
        $this->cronograma = new CronogramaService();
        $this->tickets = $tickets ?? new InventarioTicketService();
    }

    public function index(): void
    {
        $filters = is_array($_GET) ? $_GET : [];
        $items   = $this->repo->list($filters);
        $crumbs = Breadcrumbs::make([
            ['href' => '/contabilidad', 'label' => 'Contabilidad'],
            ['label' => 'Inventario'],
        ]);

        view('contabilidad/inventario/index', [
            'layout' => 'layout_with_topbar',
            'title'   => 'Inventario de equipos',
            'crumbs'  => $crumbs,
            'items'   => $items,
            'estados' => self::ESTADOS,
            'filters' => $filters,
                    'extraStyles'  => [],
            'extraScripts' => [],
        ]);
    }

    public function createForm(): void
    {
        $crumbs = Breadcrumbs::make([
            ['href' => '/contabilidad', 'label' => 'Contabilidad'],
            ['href' => '/contabilidad/inventario', 'label' => 'Inventario'],
            ['label' => 'Registrar equipo'],
        ]);

        view('contabilidad/inventario/create', [
            'layout' => 'layout_with_topbar',
            'title'  => 'Registrar equipo',
            'crumbs' => $crumbs,
            'estados'=> self::ESTADOS,
                    'extraStyles'  => [],
            'extraScripts' => [],
        ]);
    }

    public function store(): void
    {
        $parsed = $this->parseInput($_POST, $_FILES ?? []);
        if ($parsed['errors']) {
            redirect('/contabilidad/inventario/crear?error=validacion');
            return;
        }

        try {
            $id = $this->repo->create($parsed['data']);
            $equipo = $parsed['data'];
            $equipo['id'] = $id;
            $this->registrarCronogramaInventario($equipo, 'registro');
            if (strcasecmp((string)($equipo['estado'] ?? ''), 'Dañado') === 0 || strcasecmp((string)($equipo['estado'] ?? ''), 'Danado') === 0) {
                $this->tickets->crearPorDano($equipo, $this->currentUserId());
            }
        } catch (RuntimeException $e) {
            redirect('/contabilidad/inventario/crear?error=registro');
            return;
        }

        redirect('/contabilidad/inventario');
    }

    public function show(int $id): void
    {
        header('Content-Type: application/json; charset=UTF-8');
        try {
            $item = $this->repo->find($id);
        } catch (RuntimeException $e) {
            http_response_code(500);
            echo json_encode(['ok' => false, 'errors' => [$e->getMessage()]], JSON_UNESCAPED_UNICODE);
            return;
        }

        if ($item === null) {
            http_response_code(404);
            echo json_encode(['ok' => false, 'errors' => ['Equipo no encontrado']], JSON_UNESCAPED_UNICODE);
            return;
        }

        echo json_encode(['ok' => true, 'item' => $item], JSON_UNESCAPED_UNICODE);
    }

    public function editForm(): void
    {
        $id = (int)($_GET['id'] ?? 0);
        if ($id < 1) {
            redirect('/contabilidad/inventario');
            return;
        }

        try {
            $item = $this->repo->find($id);
        } catch (RuntimeException $e) {
            redirect('/contabilidad/inventario');
            return;
        }

        if ($item === null) {
            redirect('/contabilidad/inventario');
            return;
        }

        $crumbs = Breadcrumbs::make([
            ['href' => '/contabilidad', 'label' => 'Contabilidad'],
            ['href' => '/contabilidad/inventario', 'label' => 'Inventario'],
            ['label' => 'Editar equipo'],
        ]);

        view('contabilidad/inventario/edit', [
            'layout' => 'layout_with_topbar',
            'title'  => 'Editar equipo',
            'crumbs' => $crumbs,
            'item'   => $item,
            'estados'=> self::ESTADOS,
            'extraStyles'  => [],
            'extraScripts' => [],
        ]);
    }

    public function update(int $id): void
    {
        if ($id < 1) {
            redirect('/contabilidad/inventario');
            return;
        }

        try {
            $current = $this->repo->find($id);
        } catch (RuntimeException $e) {
            redirect('/contabilidad/inventario');
            return;
        }

        if ($current === null) {
            redirect('/contabilidad/inventario');
            return;
        }

        $parsed = $this->parseInput($_POST, $_FILES ?? []);
        if ($parsed['errors']) {
            redirect('/contabilidad/inventario/editar?id=' . $id . '&error=validacion');
            return;
        }

        $data = $parsed['data'];
        if ($data['documento_path'] === null) {
            $data['documento_path'] = $current['documento_path'] ?? null;
        }

        try {
            $this->repo->update($id, $data);
            $equipo = $data;
            $equipo['id'] = $id;
            $this->registrarCronogramaInventario($equipo, 'actualizacion');
            $estadoPrevio = (string)($current['estado'] ?? '');
            $estadoNuevo = (string)($data['estado'] ?? '');
            if ((strcasecmp($estadoPrevio, 'Dañado') !== 0 && strcasecmp($estadoPrevio, 'Danado') !== 0)
                && (strcasecmp($estadoNuevo, 'Dañado') === 0 || strcasecmp($estadoNuevo, 'Danado') === 0)
            ) {
                $this->tickets->crearPorDano($equipo, $this->currentUserId());
            }
        } catch (RuntimeException $e) {
            redirect('/contabilidad/inventario/editar?id=' . $id . '&error=registro');
            return;
        }

        redirect('/contabilidad/inventario');
    }

    public function delete(): void
    {
        $id = (int)($_POST['id'] ?? 0);
        if ($id < 1) {
            redirect('/contabilidad/inventario');
            return;
        }

        try {
            $current = $this->repo->find($id);
        } catch (RuntimeException $e) {
            redirect('/contabilidad/inventario');
            return;
        }

        if ($current === null) {
            redirect('/contabilidad/inventario');
            return;
        }

        try {
            $this->repo->delete($id);
            $this->registrarCronogramaInventario($current, 'eliminacion');
        } catch (RuntimeException $e) {
            redirect('/contabilidad/inventario?error=eliminar');
            return;
        }

        redirect('/contabilidad/inventario');
    }

    private function parseInput(array $post, array $files): array
    {
        $data = [
            'nombre'               => trim((string)($post['nombre'] ?? '')),
            'descripcion'          => trim((string)($post['descripcion'] ?? '')),
            'codigo'               => trim((string)($post['codigo'] ?? '')),
            'estado'               => trim((string)($post['estado'] ?? '')),
            'responsable'          => trim((string)($post['responsable'] ?? '')),
            'responsable_contacto' => trim((string)($post['responsable_contacto'] ?? '')),
            'fecha_entrega'        => trim((string)($post['fecha_entrega'] ?? '')),
            'comentarios'          => trim((string)($post['comentarios'] ?? '')),
            'serie'                => trim((string)($post['serie'] ?? '')),
            'marca'                => trim((string)($post['marca'] ?? '')),
            'modelo'               => trim((string)($post['modelo'] ?? '')),
        ];

        $errors = [];
        if ($data['nombre'] === '') {
            $errors[] = 'Ingresa el nombre del equipo.';
        }
        if ($data['codigo'] === '') {
            $errors[] = 'Ingresa el código del equipo.';
        }
        if ($data['responsable'] === '') {
            $errors[] = 'Define el responsable que recibe el equipo.';
        }
        if ($data['fecha_entrega'] === '') {
            $errors[] = 'Ingresa la fecha de entrega.';
        }
        if (!in_array($data['estado'], self::ESTADOS, true)) {
            $errors[] = 'El estado seleccionado no es válido.';
        }

        if (isset($files['documento']) && is_array($files['documento']) && ($files['documento']['error'] ?? \UPLOAD_ERR_NO_FILE) !== \UPLOAD_ERR_NO_FILE) {
            $upload = $this->handleUpload($files['documento']);
            if ($upload['error'] !== null) {
                $errors[] = $upload['error'];
            } else {
                $data['documento_path'] = $upload['path'];
            }
        } else {
            $data['documento_path'] = null;
        }

        return [
            'data'   => $data,
            'errors' => $errors,
        ];
    }

    private function handleUpload(array $file): array
    {
        if (($file['error'] ?? \UPLOAD_ERR_NO_FILE) !== \UPLOAD_ERR_OK) {
            return ['path' => null, 'error' => 'No se pudo cargar el archivo adjunto.'];
        }

        $tmp = $file['tmp_name'] ?? null;
        if ($tmp === null || !is_uploaded_file($tmp)) {
            return ['path' => null, 'error' => 'El archivo adjunto es inválido.'];
        }

        $extension = pathinfo($file['name'] ?? 'documento', PATHINFO_EXTENSION);
        $safeExt   = $extension !== '' ? '.' . strtolower($extension) : '';
        $targetDir = $this->storagePath();
        if (!is_dir($targetDir) && !mkdir($targetDir, 0775, true) && !is_dir($targetDir)) {
            return ['path' => null, 'error' => 'No se pudo preparar el directorio de almacenamiento.'];
        }

        $filename = 'equipo_' . time() . '_' . bin2hex(random_bytes(5)) . $safeExt;
        $destination = $targetDir . '/' . $filename;

        if (!move_uploaded_file($tmp, $destination)) {
            return ['path' => null, 'error' => 'No se pudo guardar el archivo.'];
        }

        return ['path' => 'inventario/compartido/' . $filename, 'error' => null];
    }

    private function storagePath(): string
    {
        return rtrim(__DIR__ . '/../../../storage/inventario/compartido', '/');
    }

    private function registrarCronogramaInventario(array $data, string $accion): void
    {
        $nombre = (string)($data['nombre'] ?? '');
        $codigo = (string)($data['codigo'] ?? '');
        $estado = (string)($data['estado'] ?? '');
        $responsable = (string)($data['responsable'] ?? '');
        $fecha = (string)($data['fecha_entrega'] ?? date('Y-m-d'));

        $partes = [];
        if ($accion === 'actualizacion') {
            $partes[] = 'Inventario actualizado';
        } elseif ($accion === 'eliminacion') {
            $partes[] = 'Inventario eliminado';
        } else {
            $partes[] = 'Inventario registrado';
        }
        if ($nombre !== '') {
            $partes[] = $nombre;
        }
        if ($codigo !== '') {
            $partes[] = 'Código ' . $codigo;
        }
        if ($estado !== '') {
            $partes[] = 'Estado ' . $estado;
        }
        if ($responsable !== '') {
            $partes[] = 'Responsable ' . $responsable;
        }
        $descripcion = implode(' · ', array_filter($partes));

        $this->cronograma->registrar([
            'fecha' => $fecha,
            'tipo' => 'Inventario',
            'canal' => 'Plataforma',
            'descripcion' => $descripcion,
            'responsable_id' => $this->currentUserId(),
            'creado_por' => $this->currentUserId(),
        ]);
    }

    private function currentUserId(): int
    {
        return isset($_SESSION['auth']['id']) ? (int)$_SESSION['auth']['id'] : 0;
    }
}
