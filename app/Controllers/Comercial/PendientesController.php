<?php
declare(strict_types=1);
namespace App\Controllers\Comercial;
use App\Repositories\Comercial\PendientesRepository;
use App\Repositories\Comercial\TicketRepository;
use function redirect;
use function view;
final class PendientesController
{
    private PendientesRepository $pendientes;
    private TicketRepository $tickets;
    public function __construct(
        ?PendientesRepository $pendientes = null,
        ?TicketRepository $tickets = null
    ) {
        $this->pendientes = $pendientes ?? new PendientesRepository();
        $this->tickets = $tickets ?? new TicketRepository();
    }
    public function index(): void
    {
        $filters = is_array($_GET) ? $_GET : [];
        $mesSeleccionado = isset($filters['mes']) && $filters['mes'] !== ''
            ? trim((string)$filters['mes'])
            : date('Y-m');
        if (!preg_match('/^\d{4}-\d{2}$/', $mesSeleccionado)) {
            $mesSeleccionado = date('Y-m');
        }
        $fechaSeleccionada = isset($filters['fecha']) && $filters['fecha'] !== ''
            ? trim((string)$filters['fecha'])
            : null;
        if ($fechaSeleccionada !== null && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaSeleccionada)) {
            $fechaSeleccionada = null;
        }
        $fechasConPendientes = $this->pendientes->fechasConPendientes($mesSeleccionado, $filters);
        $pendientesDelDia = [];
        if ($fechaSeleccionada !== null) {
            $pendientesDelDia = $this->pendientes->findByDate($fechaSeleccionada, $filters);
        }
        $pendientesProximos = $this->pendientes->pendientesProximos(7);
        $conteoPorEstado = $this->pendientes->contarPorEstado();
        $mesAnterior = date('Y-m', strtotime($mesSeleccionado . '-01 -1 month'));
        $mesSiguiente = date('Y-m', strtotime($mesSeleccionado . '-01 +1 month'));
        view('comercial/pendientes/index', [
            'layout' => 'layout_with_topbar',
            'title' => 'Agenda de Pendientes',
            'mesSeleccionado' => $mesSeleccionado,
            'fechaSeleccionada' => $fechaSeleccionada,
            'mesAnterior' => $mesAnterior,
            'mesSiguiente' => $mesSiguiente,
            'fechasConPendientes' => $fechasConPendientes,
            'pendientesDelDia' => $pendientesDelDia,
            'pendientesProximos' => $pendientesProximos,
            'conteoPorEstado' => $conteoPorEstado,
            'filters' => $filters,
            'responsables' => $this->tickets->listadoUsuarios(),
            'tipos' => $this->pendientes->getTipos(),
            'estados' => $this->pendientes->getEstados(),
            'prioridades' => $this->pendientes->getPrioridades(),
            'recordatorios' => $this->pendientes->getRecordatorios(),
            'toast' => $this->consumeToast(),
            'extraStyles' => [],
            'extraScripts' => [],
        ]);
    }
    public function createForm(): void
    {
        $fechaDefault = isset($_GET['fecha']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['fecha'])
            ? (string)$_GET['fecha']
            : date('Y-m-d');
        view('comercial/pendientes/form', [
            'layout' => 'layout_with_topbar',
            'title' => 'Nuevo Pendiente',
            'item' => [
                'fecha_evento' => $fechaDefault,
                'estado' => 'pendiente',
                'prioridad' => 'normal',
            ],
            'isEdit' => false,
            'responsables' => $this->tickets->listadoUsuarios(),
            'tipos' => $this->pendientes->getTipos(),
            'estados' => $this->pendientes->getEstados(),
            'prioridades' => $this->pendientes->getPrioridades(),
            'recordatorios' => $this->pendientes->getRecordatorios(),
            'toast' => $this->consumeToast(),
            'extraStyles' => [],
            'extraScripts' => [],
        ]);
    }
    public function store(): void
    {
        $data = is_array($_POST) ? $_POST : [];
        $errors = $this->validate($data);
        if ($errors) {
            $this->setToast('error', implode(' ', $errors));
            redirect('/comercial/pendientes/crear?fecha=' . urlencode($data['fecha_evento'] ?? ''));
            return;
        }
        $data['creado_por'] = $_SESSION['auth']['id'] ?? null;
        $data['responsable_id'] = $_SESSION['auth']['id'] ?? null;
        $data['estado'] = 'pendiente';
        try {
            $id = $this->pendientes->create($data);
            if ($id > 0) {
                $this->setToast('success', 'Pendiente creado correctamente.');
                redirect('/comercial/pendientes?fecha=' . urlencode($data['fecha_evento']));
            } else {
                $this->setToast('error', 'No se pudo crear el pendiente.');
                redirect('/comercial/pendientes/crear');
            }
        } catch (\Throwable $e) {
            $this->setToast('error', 'Error al crear el pendiente.');
            redirect('/comercial/pendientes/crear');
        }
    }
    public function show(int $id): void
    {
        header('Content-Type: application/json; charset=UTF-8');
        $id = (int)$id;
        if ($id < 1) {
            http_response_code(400);
            echo json_encode(['ok' => false, 'errors' => ['ID inválido']], JSON_UNESCAPED_UNICODE);
            return;
        }
        $item = $this->pendientes->find($id);
        if ($item === null) {
            http_response_code(404);
            echo json_encode(['ok' => false, 'errors' => ['Pendiente no encontrado']], JSON_UNESCAPED_UNICODE);
            return;
        }
        echo json_encode(['ok' => true, 'item' => $item], JSON_UNESCAPED_UNICODE);
    }
    public function editForm(int $id): void
    {
        $item = $this->pendientes->find($id);
        if ($item === null) {
            $this->setToast('error', 'Pendiente no encontrado.');
            redirect('/comercial/pendientes');
            return;
        }
        view('comercial/pendientes/form', [
            'layout' => 'layout_with_topbar',
            'title' => 'Editar Pendiente',
            'item' => $item,
            'isEdit' => true,
            'responsables' => $this->tickets->listadoUsuarios(),
            'tipos' => $this->pendientes->getTipos(),
            'estados' => $this->pendientes->getEstados(),
            'prioridades' => $this->pendientes->getPrioridades(),
            'recordatorios' => $this->pendientes->getRecordatorios(),
            'toast' => $this->consumeToast(),
            'extraStyles' => [],
            'extraScripts' => [],
        ]);
    }
    public function update(int $id): void
    {
        $data = is_array($_POST) ? $_POST : [];
        $item = $this->pendientes->find($id);
        if ($item === null) {
            $this->setToast('error', 'Pendiente no encontrado.');
            redirect('/comercial/pendientes');
            return;
        }
        $errors = $this->validate($data);
        if ($errors) {
            $this->setToast('error', implode(' ', $errors));
            redirect('/comercial/pendientes/' . $id . '/editar');
            return;
        }
        $data['responsable_id'] = $item['responsable_id'];
        $data['estado'] = $item['estado'];
        try {
            $this->pendientes->update($id, $data);
            $this->setToast('success', 'Pendiente actualizado correctamente.');
            redirect('/comercial/pendientes?fecha=' . urlencode($data['fecha_evento']));
        } catch (\Throwable $e) {
            $this->setToast('error', 'Error al actualizar el pendiente.');
            redirect('/comercial/pendientes/' . $id . '/editar');
        }
    }
    public function updateEstado(int $id): void
    {
        header('Content-Type: application/json; charset=UTF-8');
        $data = is_array($_POST) ? $_POST : [];
        $estado = isset($data['estado']) ? trim((string)$data['estado']) : '';
        if ($estado === '' || !array_key_exists($estado, $this->pendientes->getEstados())) {
            http_response_code(400);
            echo json_encode(['ok' => false, 'errors' => ['Estado inválido']], JSON_UNESCAPED_UNICODE);
            return;
        }
        try {
            $this->pendientes->updateEstado($id, $estado);
            echo json_encode(['ok' => true, 'message' => 'Estado actualizado'], JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $e) {
            http_response_code(500);
            echo json_encode(['ok' => false, 'errors' => ['Error al actualizar el estado']], JSON_UNESCAPED_UNICODE);
        }
    }
    public function delete(int $id): void
    {
        $item = $this->pendientes->find($id);
        if ($item === null) {
            $this->setToast('error', 'Pendiente no encontrado.');
            redirect('/comercial/pendientes');
            return;
        }
        try {
            $this->pendientes->delete($id);
            $this->setToast('success', 'Pendiente eliminado correctamente.');
        } catch (\Throwable $e) {
            $this->setToast('error', 'Error al eliminar el pendiente.');
        }
        redirect('/comercial/pendientes');
    }
    private function validate(array $data): array
    {
        $errors = [];
        $titulo = isset($data['titulo']) ? trim((string)$data['titulo']) : '';
        if ($titulo === '') {
            $errors[] = 'El título es obligatorio.';
        }
        $fecha = isset($data['fecha_evento']) ? trim((string)$data['fecha_evento']) : '';
        if ($fecha === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha)) {
            $errors[] = 'La fecha del evento es obligatoria.';
        }
        return $errors;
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
    public function tiposIndex(): void
    {
        $tipos = $this->pendientes->getTipos();
        view('comercial/pendientes/tipos', [
            'layout' => 'layout_with_topbar',
            'title' => 'Tipos de Pendientes',
            'tipos' => $tipos,
            'iconos' => $this->pendientes->getIconosDisponibles(),
            'toast' => $this->consumeToast(),
            'extraStyles' => [],
            'extraScripts' => [],
        ]);
    }
    public function tipoStore(): void
    {
        header('Content-Type: application/json; charset=UTF-8');
        $data = is_array($_POST) ? $_POST : [];
        $nombre = isset($data['nombre']) ? trim((string)$data['nombre']) : '';
        if ($nombre === '') {
            http_response_code(400);
            echo json_encode(['ok' => false, 'errors' => ['El nombre es obligatorio']], JSON_UNESCAPED_UNICODE);
            return;
        }
        try {
            $id = $this->pendientes->createTipo([
                'nombre' => $nombre,
                'color' => $data['color'] ?? '#6b7280',
                'icono' => $data['icono'] ?? 'event',
            ]);
            if ($id > 0) {
                echo json_encode(['ok' => true, 'id' => $id, 'message' => 'Tipo creado correctamente'], JSON_UNESCAPED_UNICODE);
            } else {
                http_response_code(500);
                echo json_encode(['ok' => false, 'errors' => ['No se pudo crear el tipo']], JSON_UNESCAPED_UNICODE);
            }
        } catch (\Throwable $e) {
            http_response_code(500);
            echo json_encode(['ok' => false, 'errors' => ['Error al crear el tipo']], JSON_UNESCAPED_UNICODE);
        }
    }
    public function tipoUpdate(int $id): void
    {
        header('Content-Type: application/json; charset=UTF-8');
        $data = is_array($_POST) ? $_POST : [];
        $tipo = $this->pendientes->findTipo($id);
        if ($tipo === null) {
            http_response_code(404);
            echo json_encode(['ok' => false, 'errors' => ['Tipo no encontrado']], JSON_UNESCAPED_UNICODE);
            return;
        }
        $nombre = isset($data['nombre']) ? trim((string)$data['nombre']) : '';
        if ($nombre === '') {
            http_response_code(400);
            echo json_encode(['ok' => false, 'errors' => ['El nombre es obligatorio']], JSON_UNESCAPED_UNICODE);
            return;
        }
        try {
            $this->pendientes->updateTipo($id, [
                'nombre' => $nombre,
                'color' => $data['color'] ?? '#6b7280',
                'icono' => $data['icono'] ?? 'event',
            ]);
            echo json_encode(['ok' => true, 'message' => 'Tipo actualizado correctamente'], JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $e) {
            http_response_code(500);
            echo json_encode(['ok' => false, 'errors' => ['Error al actualizar el tipo']], JSON_UNESCAPED_UNICODE);
        }
    }
    public function tipoDelete(int $id): void
    {
        header('Content-Type: application/json; charset=UTF-8');
        $tipo = $this->pendientes->findTipo($id);
        if ($tipo === null) {
            http_response_code(404);
            echo json_encode(['ok' => false, 'errors' => ['Tipo no encontrado']], JSON_UNESCAPED_UNICODE);
            return;
        }
        try {
            $this->pendientes->deleteTipo($id);
            echo json_encode(['ok' => true, 'message' => 'Tipo eliminado correctamente'], JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $e) {
            http_response_code(500);
            echo json_encode(['ok' => false, 'errors' => ['Error al eliminar el tipo']], JSON_UNESCAPED_UNICODE);
        }
    }
    public function tiposListJson(): void
    {
        header('Content-Type: application/json; charset=UTF-8');
        $tipos = $this->pendientes->getTipos();
        echo json_encode(['ok' => true, 'tipos' => $tipos], JSON_UNESCAPED_UNICODE);
    }
}