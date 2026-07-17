<?php
declare(strict_types=1);

namespace App\Controllers\Shared;

use App\Repositories\Shared\BaseSeguimientoRepository;
use App\Repositories\Shared\BaseTicketRepository;
use App\Repositories\Shared\NotificacionesRepository;
use App\Services\Shared\Breadcrumbs;
use App\Services\Shared\Pagination;
use App\Services\Shared\TicketForwarder;
use RuntimeException;
use function redirect;
use function view;

abstract class BaseTicketController
{
    protected BaseTicketRepository $repo;
    protected $seguimientos;
    protected $exporter;

    abstract protected function getModuleName(): string;
    abstract protected function getModuleRoute(): string;
    abstract protected function getViewPath(): string;
    abstract protected function getTitleSingular(): string;
    abstract protected function getTitlePlural(): string;
    abstract protected function getDepartamentoId(): int;

    public function index(): void
    {
        $filters = is_array($_GET) ? $_GET : [];
        $this->applyUserScope($filters);
        $pager   = Pagination::fromRequest($filters, 1, 6, 0);
        $result  = $this->repo->paginate($filters, $pager->page, $pager->perPage);

        view($this->getViewPath() . '/index', [
            'layout'            => 'layout_with_topbar',
            'title'             => $this->getTitlePlural(),
            'items'             => $result['items'],
            'total'             => $result['total'],
            'page'              => $result['page'],
            'perPage'           => $result['perPage'],
            'filters'           => $filters,
            'categorias'        => $this->repo->catalogoCategorias(),
            'cooperativas'      => $this->repo->listadoCooperativas(),
            'responsables'      => $this->repo->listadoUsuarios(),
            'reportantes'       => $this->repo->listadoUsuarios(),
            'prioridades'       => $this->repo->catalogoPrioridades(),
            'estados'           => $this->repo->catalogoEstados(),
            'departamentos'     => $this->repo->listadoDepartamentos(),
            'tiposDepartamento' => $this->repo->tiposPorDepartamento(),
            'departamentoId'    => $this->getDepartamentoId(),
            'toast'             => $this->consumeToast(),
            'extraStyles'       => [],
            'extraScripts'      => [],
        ]);
    }

    public function show(): void
    {
        $id = (int)($_GET['id'] ?? 0);
        if ($id < 1) {
            redirect($this->getModuleRoute() . '/tickets');
            return;
        }

        $ticket = $this->repo->find($id);
        if ($ticket === null) {
            $this->setToast('error', 'Ticket no encontrado.');
            redirect($this->getModuleRoute() . '/tickets');
            return;
        }
        if (!$this->canAccessTicket($ticket)) {
            $this->setToast('error', 'Acceso denegado.');
            redirect($this->getModuleRoute() . '/tickets');
            return;
        }

        $crumbs = Breadcrumbs::make([
            ['href' => $this->getModuleRoute(), 'label' => $this->getModuleName()],
            ['href' => $this->getModuleRoute() . '/tickets', 'label' => $this->getTitlePlural()],
            ['label' => 'Detalle'],
        ]);

        try {
            $historial = $this->seguimientos !== null ? $this->seguimientos->listadoPorTicket($id) : [];
        } catch (RuntimeException $e) {
            $historial = [];
            $this->setToast('error', 'No se pudo cargar el historial del ticket.');
        }

        view($this->getViewPath() . '/show', [
            'layout'           => 'layout_with_topbar',
            'title'            => 'Seguimiento del ticket',
            'crumbs'           => $crumbs,
            'ticket'           => $ticket,
            'historial'        => $historial,
            'responsables'     => $this->repo->listadoUsuarios(),
            'seguimientoTipos' => $this->seguimientos !== null ? $this->seguimientos->catalogoTipos() : [],
            'redirectTo'       => $this->getModuleRoute() . '/tickets/ver?id=' . $id,
            'basePath'         => $this->getModuleRoute() . '/tickets',
            'toast'            => $this->consumeToast(),
            'currentUserId'    => $this->currentUserId(),
            'departamentoId'   => $this->getDepartamentoId(),
            'departamentos'    => $this->repo->listadoDepartamentos(),
            'extraStyles'      => [],
            'extraScripts'     => [],
        ]);
    }

    public function createForm(): void
    {
        $crumbs = Breadcrumbs::make([
            ['href' => $this->getModuleRoute(), 'label' => $this->getModuleName()],
            ['href' => $this->getModuleRoute() . '/tickets', 'label' => $this->getTitlePlural()],
            ['label' => 'Nuevo ticket'],
        ]);

        view($this->getViewPath() . '/create', [
            'layout'            => 'layout_with_topbar',
            'title'             => 'Nueva ' . $this->getTitleSingular(),
            'crumbs'            => $crumbs,
            'categorias'        => $this->repo->catalogoCategorias(),
            'cooperativas'      => $this->repo->listadoCooperativas(),
            'responsables'      => $this->repo->listadoUsuarios(),
            'reportantes'       => $this->repo->listadoUsuarios(),
            'prioridades'       => $this->repo->catalogoPrioridades(),
            'estados'           => $this->repo->catalogoEstados(),
            'departamentos'     => $this->repo->listadoDepartamentos(),
            'tiposDepartamento' => $this->repo->tiposPorDepartamento(),
            'toast'             => $this->consumeToast(),
            'action'            => $this->getModuleRoute() . '/tickets',
            'extraStyles'       => [],
            'extraScripts'      => [],
        ]);
    }

    public function store(): void
    {
        $parsed = $this->parseInput($_POST);
        if ($parsed['errors']) {
            $this->setToast('error', implode(' ', $parsed['errors']));
            redirect($this->getModuleRoute() . '/tickets/crear');
            return;
        }

        $data = $parsed['data'];
        $data['id_usuario_reporta'] = $data['id_usuario_reporta'] ?: $this->currentUserId();
        $data['creado_por'] = $this->currentUserId();
        $destinoDepto = isset($data['destino_departamento_id']) ? (int)$data['destino_departamento_id'] : 0;
        $shouldForward = $destinoDepto > 0 && $destinoDepto !== $this->getDepartamentoId();
        $toastVariant = 'success';
        $toastMessage = 'Ticket registrado correctamente.';

        try {
            $ticketId = $this->repo->create($data);
        } catch (RuntimeException $e) {
            $this->setToast('error', $e->getMessage());
            redirect($this->getModuleRoute() . '/tickets/crear');
            return;
        }

        if (isset($ticketId) && $ticketId > 0) {
            $ticket = $this->repo->find($ticketId);
            if ($ticket !== null && isset($ticket['responsable_id']) && (int)$ticket['responsable_id'] > 0) {
                $codigo = isset($ticket['codigo']) ? (string)$ticket['codigo'] : 'Ticket';
                $asunto = isset($ticket['asunto']) ? (string)$ticket['asunto'] : '';
                $mensaje = trim($codigo . ' · ' . $asunto);
                $url = '/tickets/ver?modulo=' . $this->moduleKeyFromRoute() . '&id=' . $ticketId;
                try {
                    $notificaciones = new NotificacionesRepository();
                    $notificaciones->crear((int)$ticket['responsable_id'], 'asignado', 'Ticket asignado', $mensaje, $url);
                } catch (RuntimeException $e) {
                }
            }
        }

        if ($shouldForward) {
            try {
                $this->forwardTicket($data, $destinoDepto);
                $toastMessage = 'Ticket registrado y derivado correctamente.';
            } catch (RuntimeException $e) {
                $toastVariant = 'warning';
                $toastMessage = 'Ticket creado, pero no se pudo derivar al módulo destino: ' . $e->getMessage();
            }
        }

        $this->setToast($toastVariant, $toastMessage);

        redirect($this->getModuleRoute() . '/tickets');
    }

    public function editForm(): void
    {
        $id = (int)($_GET['id'] ?? 0);
        if ($id < 1) {
            redirect($this->getModuleRoute() . '/tickets');
            return;
        }

        $ticket = $this->repo->find($id);
        if ($ticket === null) {
            $this->setToast('error', 'Ticket no encontrado.');
            redirect($this->getModuleRoute() . '/tickets');
            return;
        }

        $crumbs = Breadcrumbs::make([
            ['href' => $this->getModuleRoute(), 'label' => $this->getModuleName()],
            ['href' => $this->getModuleRoute() . '/tickets', 'label' => $this->getTitlePlural()],
            ['label' => 'Editar ticket'],
        ]);

        view($this->getViewPath() . '/edit', [
            'layout'            => 'layout_with_topbar',
            'title'             => 'Editar ' . $this->getTitleSingular(),
            'crumbs'            => $crumbs,
            'item'              => $ticket,
            'categorias'        => $this->repo->catalogoCategorias(),
            'cooperativas'      => $this->repo->listadoCooperativas(),
            'responsables'      => $this->repo->listadoUsuarios(),
            'reportantes'       => $this->repo->listadoUsuarios(),
            'prioridades'       => $this->repo->catalogoPrioridades(),
            'estados'           => $this->repo->catalogoEstados(),
            'departamentos'     => $this->repo->listadoDepartamentos(),
            'tiposDepartamento' => $this->repo->tiposPorDepartamento(),
            'toast'             => $this->consumeToast(),
            'action'            => $this->getModuleRoute() . '/tickets/' . $id,
            'extraStyles'       => [],
            'extraScripts'      => [],
        ]);
    }

    public function update($id): void
    {
        $id = (int)$id;
        if ($id < 1) {
            redirect($this->getModuleRoute() . '/tickets');
            return;
        }

        $registroActual = $this->repo->find($id);
        if ($registroActual === null) {
            $this->setToast('error', 'Ticket no encontrado.');
            redirect($this->getModuleRoute() . '/tickets');
            return;
        }
        if (!$this->canAccessTicket($registroActual)) {
            $this->setToast('error', 'Acceso denegado.');
            redirect($this->getModuleRoute() . '/tickets');
            return;
        }

        $parsed = $this->parseInput($_POST);
        if ($parsed['errors']) {
            $this->setToast('error', implode(' ', $parsed['errors']));
            redirect($this->getModuleRoute() . '/tickets/editar?id=' . $id);
            return;
        }

        $data = $parsed['data'];
        $data['id_usuario_reporta'] = $data['id_usuario_reporta'] ?: $this->currentUserId();
        $data['creado_por'] = $this->currentUserId();

        if (!empty($registroActual['fecha_apertura'])) {
            $data['fecha_apertura'] = (string)$registroActual['fecha_apertura'];
        }

        try {
            $this->repo->update($id, $data);
            $this->setToast('success', 'Ticket actualizado correctamente.');
        } catch (RuntimeException $e) {
            $this->setToast('error', $e->getMessage());
            redirect($this->getModuleRoute() . '/tickets/editar?id=' . $id);
            return;
        }

        redirect($this->getModuleRoute() . '/tickets');
    }

    public function delete(): void
    {
        $id = (int)($_POST['id'] ?? 0);
        if ($id < 1) {
            redirect($this->getModuleRoute() . '/tickets');
            return;
        }

        $ticket = $this->repo->find($id);
        if ($ticket === null) {
            $this->setToast('error', 'Ticket no encontrado.');
            redirect($this->getModuleRoute() . '/tickets');
            return;
        }
        if (!$this->canAccessTicket($ticket)) {
            $this->setToast('error', 'Acceso denegado.');
            redirect($this->getModuleRoute() . '/tickets');
            return;
        }

        try {
            $this->repo->delete($id);
            $this->setToast('success', 'Ticket eliminado.');
        } catch (RuntimeException $e) {
            $this->setToast('error', $e->getMessage());
        }

        redirect($this->getModuleRoute() . '/tickets');
    }

    public function suggest(): void
    {
        header('Content-Type: application/json; charset=UTF-8');
        $term = isset($_GET['q']) ? trim((string)$_GET['q']) : '';

        if ($term === '' || mb_strlen($term) < 2) {
            echo json_encode(['items' => []], JSON_UNESCAPED_UNICODE);
            return;
        }

        try {
            $items = $this->repo->sugerenciasBusqueda($term, 12, $this->isPrivilegedRole() ? null : $this->currentUserId());
        } catch (RuntimeException $e) {
            $items = [];
        }

        echo json_encode(['items' => $items], JSON_UNESCAPED_UNICODE);
    }

    public function export(): void
    {
        $filters = is_array($_GET) ? $_GET : [];
        $this->applyUserScope($filters);
        $format = isset($filters['formato']) ? (string)$filters['formato'] : 'xlsx';

        try {
            $result = $this->exporter !== null ? $this->exporter->export($filters, $format) : null;
        } catch (RuntimeException $e) {
            $this->setToast('error', $e->getMessage());
            redirect($this->getModuleRoute() . '/tickets');
            return;
        }

        if ($result === null) {
            $this->setToast('error', 'No se pudo generar la exportación.');
            redirect($this->getModuleRoute() . '/tickets');
            return;
        }

        header('Content-Type: ' . $result['contentType']);
        header('Content-Disposition: attachment; filename="' . $result['filename'] . '"');
        header('Content-Length: ' . strlen($result['body']));
        header('Cache-Control: no-store, no-cache, must-revalidate');
        echo $result['body'];
        exit;
    }

    public function updateStatus(): void
    {
        $id = (int)($_POST['id'] ?? 0);
        $estado = isset($_POST['estado']) ? trim((string)$_POST['estado']) : '';

        if ($id < 1 || $estado === '') {
            $this->setToast('error', 'Datos inválidos para actualizar el estado.');
            redirect($this->getModuleRoute() . '/tickets');
            return;
        }

        $ticket = $this->repo->find($id);
        if ($ticket === null) {
            $this->setToast('error', 'Ticket no encontrado.');
            redirect($this->getModuleRoute() . '/tickets');
            return;
        }
        if (!$this->canAccessTicket($ticket)) {
            $this->setToast('error', 'Acceso denegado.');
            redirect($this->getModuleRoute() . '/tickets');
            return;
        }

        $fechaCierre = null;
        if ($estado === 'Cerrado') {
            $fechaCierre = date('Y-m-d H:i:s');
        }

        try {
            $this->repo->actualizarEstado($id, $estado, $fechaCierre);
            $this->notificarCambioEstado($ticket, $estado);
            $this->setToast('success', 'Estado actualizado correctamente.');
        } catch (RuntimeException $e) {
            $this->setToast('error', $e->getMessage());
        }

        if (isset($_POST['redirect_to']) && $_POST['redirect_to'] !== '') {
            redirect((string)$_POST['redirect_to']);
        } else {
            redirect($this->getModuleRoute() . '/tickets');
        }
    }

    protected function parseInput(array $input): array
    {
        $contexto = 'interno';
        $isExternal = false;

        $data = [
            'asunto'                  => trim((string)($input['asunto'] ?? '')),
            'descripcion'             => trim((string)($input['descripcion'] ?? '')),
            'categoria'               => $isExternal ? '' : trim((string)($input['categoria'] ?? '')),
            'prioridad'               => trim((string)($input['prioridad'] ?? '')),
            'estado'                  => trim((string)($input['estado'] ?? '')),
            'observaciones'           => trim((string)($input['observaciones'] ?? '')),
            'id_cooperativa'          => isset($input['id_cooperativa']) && $input['id_cooperativa'] !== ''
                ? (int)$input['id_cooperativa']
                : 0,
            'id_usuario_reporta'      => isset($input['id_usuario_reporta']) && $input['id_usuario_reporta'] !== ''
                ? (int)$input['id_usuario_reporta']
                : 0,
            'responsable_id'          => null,
            'fecha_apertura'          => trim((string)($input['fecha_apertura'] ?? '')),
            'fecha_cierre'            => trim((string)($input['fecha_cierre'] ?? '')),
            'destino_departamento_id' => null,
            'destino_tipo_id'         => null,
        ];

        if ($data['fecha_apertura'] === '') {
            $data['fecha_apertura'] = date('Y-m-d H:i:s');
        } else {
            $timestamp = strtotime($data['fecha_apertura']);
            if ($timestamp !== false) {
                $data['fecha_apertura'] = date('Y-m-d H:i:s', $timestamp);
            }
        }

        if ($data['fecha_cierre'] === '') {
            $data['fecha_cierre'] = null;
        } else {
            $timestamp = strtotime($data['fecha_cierre']);
            if ($timestamp !== false) {
                $data['fecha_cierre'] = date('Y-m-d H:i:s', $timestamp);
            }
        }

        $errors = [];
        if ($data['id_cooperativa'] === 0) {
            $errors[] = 'Selecciona la entidad asociada al ticket.';
        }
        if ($data['asunto'] === '') {
            $errors[] = 'Ingresa el asunto del ticket.';
        }
        if ($data['descripcion'] === '') {
            $data['descripcion'] = 'Sin descripción';
        }
        if (!$isExternal && $data['categoria'] === '') {
            $errors[] = 'Selecciona el tipo de solicitud.';
        }
        if ($data['prioridad'] === '') {
            $errors[] = 'Selecciona la prioridad.';
        }
        if ($data['estado'] === '') {
            $errors[] = 'Selecciona el estado.';
        }

        if ($data['fecha_cierre'] !== null && strtotime($data['fecha_apertura']) !== false && strtotime($data['fecha_cierre']) !== false) {
            if (strtotime($data['fecha_cierre']) < strtotime($data['fecha_apertura'])) {
                $errors[] = 'La fecha de cierre debe ser posterior a la fecha de apertura.';
            }
        }

        return [
            'data'   => $data,
            'errors' => $errors,
        ];
    }

    protected function forwardTicket(array $data, int $destinoDepartamentoId): void
    {
        $forwarder = new TicketForwarder($this->repo);
        $forwarder->forward($data, $destinoDepartamentoId, $this->getModuleName());
    }

    protected function currentUserId(): int
    {
        return isset($_SESSION['auth']['id'])
            ? (int)$_SESSION['auth']['id']
            : 0;
    }

    protected function setToast(string $variant, string $message): void
    {
        $_SESSION['flash_toast'] = [
            'variant' => $variant,
            'message' => $message,
        ];
    }

    protected function consumeToast(): ?array
    {
        if (!isset($_SESSION['flash_toast']) || !is_array($_SESSION['flash_toast'])) {
            return null;
        }
        $toast = $_SESSION['flash_toast'];
        unset($_SESSION['flash_toast']);
        return $toast;
    }

    protected function applyUserScope(array &$filters): void
    {
        if ($this->isPrivilegedRole()) {
            return;
        }
        $filters['scope_user'] = $this->currentUserId();
    }

    protected function canAccessTicket(array $ticket): bool
    {
        if ($this->isPrivilegedRole()) {
            return true;
        }
        $responsableId = isset($ticket['responsable_id']) ? (int)$ticket['responsable_id'] : 0;
        $reportaId = isset($ticket['id_usuario_reporta']) ? (int)$ticket['id_usuario_reporta'] : 0;
        $current = $this->currentUserId();
        return ($responsableId > 0 && $responsableId === $current) || ($reportaId > 0 && $reportaId === $current);
    }

    private function isPrivilegedRole(): bool
    {
        $role = strtolower((string)($_SESSION['auth']['role'] ?? ''));
        if (in_array($role, ['administrador', 'superusuario', 'gerencia'], true)) {
            return true;
        }
        return $role === $this->moduleKeyFromRoute();
    }

    private function notificarCambioEstado(array $ticket, string $estado): void
    {
        $reportaId = isset($ticket['id_usuario_reporta']) ? (int)$ticket['id_usuario_reporta'] : 0;
        if ($reportaId < 1) {
            return;
        }
        $codigo = isset($ticket['codigo']) ? (string)$ticket['codigo'] : 'Ticket';
        $asunto = isset($ticket['asunto']) ? (string)$ticket['asunto'] : '';
        $mensaje = trim($codigo . ' · ' . $asunto . ' · Estado: ' . $estado);
        $url = '/tickets/ver?modulo=' . $this->moduleKeyFromRoute() . '&id=' . (int)($ticket['id'] ?? 0);
        try {
            $repo = new NotificacionesRepository();
            $repo->crear($reportaId, 'estado', 'Estado actualizado', $mensaje, $url);
        } catch (RuntimeException $e) {
        }
    }

    protected function moduleKeyFromRoute(): string
    {
        $route = $this->getModuleRoute();
        $map = [
            '/comercial' => 'comercial',
            '/contabilidad' => 'contabilidad',
            '/sistemas' => 'sistemas',
            '/cumplimiento' => 'cumplimiento',
            '/providencias' => 'providencias',
            '/rrhh' => 'rrhh',
            '/redes' => 'redes',
        ];
        return $map[$route] ?? 'comercial';
    }
}
