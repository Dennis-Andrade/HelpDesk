<?php
declare(strict_types=1);

namespace App\Controllers\Shared;

use App\Repositories\Shared\BaseSeguimientoRepository;
use App\Repositories\Shared\NotificacionesRepository;
use App\Services\Shared\Breadcrumbs;
use App\Services\Shared\Pagination;
use RuntimeException;
use function redirect;
use function view;

abstract class BaseSeguimientoController
{
    protected BaseSeguimientoRepository $repo;
    protected $tickets;
    protected $contactos;

    abstract protected function getModuleName(): string;
    abstract protected function getModuleRoute(): string;
    abstract protected function getViewPath(): string;
    abstract protected function getExtraStyles(): array;
    abstract protected function getExtraScripts(): array;

    public function index(): void
    {
        $filters = is_array($_GET) ? $_GET : [];
        $pager   = Pagination::fromRequest($filters, 1, 6, 0);
        $result  = $this->repo->paginate($filters, $pager->page, $pager->perPage);

        $crumbs = Breadcrumbs::make([
            ['href' => $this->getModuleRoute(), 'label' => $this->getModuleName()],
            ['label' => 'Seguimiento'],
        ]);

        view($this->getViewPath() . '/index', [
            'layout'       => 'layout_with_topbar',
            'title'        => 'Seguimiento de ' . $this->getModuleName(),
            'crumbs'       => $crumbs,
            'items'        => $result['items'],
            'total'        => $result['total'],
            'page'         => $result['page'],
            'perPage'      => $result['perPage'],
            'filters'      => $filters,
            'cooperativas' => $this->repo->listadoCooperativas(),
            'tipos'        => $this->repo->catalogoTipos(),
            'canales'      => $this->repo->catalogoCanales(),
            'responsables' => $this->repo->listadoResponsables(),
            'toast'        => $this->consumeToast(),
            'extraStyles'  => $this->getExtraStyles(),
            'extraScripts' => $this->getExtraScripts(),
        ]);
    }

    public function createForm(): void
    {
        $crumbs = Breadcrumbs::make([
            ['href' => $this->getModuleRoute(), 'label' => $this->getModuleName()],
            ['href' => $this->getModuleRoute() . '/seguimiento', 'label' => 'Seguimiento'],
            ['label' => 'Registrar gestión'],
        ]);

        view($this->getViewPath() . '/form', [
            'layout'       => 'layout_with_topbar',
            'title'        => 'Registrar gestión',
            'crumbs'       => $crumbs,
            'cooperativas' => $this->repo->listadoCooperativas(),
            'tipos'        => $this->repo->catalogoTipos(),
            'canales'      => $this->repo->catalogoCanales(),
            'responsables' => $this->repo->listadoResponsables(),
            'contactos'    => $this->contactos->todos(),
            'action'       => $this->getModuleRoute() . '/seguimiento',
            'toast'        => $this->consumeToast(),
            'extraStyles'  => $this->getExtraStyles(),
            'extraScripts' => $this->getExtraScripts(),
        ]);
    }

    public function store(): void
    {
        $redirectTarget = isset($_POST['redirect_to']) ? trim((string)$_POST['redirect_to']) : '';
        $successRedirect = $redirectTarget !== '' ? $redirectTarget : $this->getModuleRoute() . '/seguimiento';
        $errorRedirect   = $redirectTarget !== '' ? $redirectTarget : $this->getModuleRoute() . '/seguimiento/crear';

        $parsed = $this->parseInput($_POST);
        if ($parsed['errors']) {
            $this->setToast('error', implode(' ', $parsed['errors']));
            redirect($errorRedirect);
            return;
        }

        $data = $parsed['data'];
        $data['creado_por'] = $this->currentUserId();
        if (empty($data['responsable_id'])) {
            $data['responsable_id'] = $this->currentUserId();
        }

        $seguimientosPrevios = 0;
        if (!empty($data['ticket_id'])) {
            try {
                $seguimientosPrevios = $this->repo->totalPorTicket((int)$data['ticket_id']);
            } catch (RuntimeException $e) {
                $seguimientosPrevios = 0;
            }
        }

        $attachment = $this->handleAttachment($_FILES['adjunto'] ?? null);
        if ($attachment['error'] !== null) {
            $this->setToast('error', $attachment['error']);
            redirect($errorRedirect);
            return;
        }
        $data['archivo_path'] = $attachment['path'];
        $data['archivo_nombre'] = $attachment['nombre'];
        $data['archivo_tipo'] = $attachment['tipo'];

        if ($data['ticket_id']) {
            $ticket = null;
            try {
                $ticket = $this->repo->ticketPorId((int)$data['ticket_id']);
            } catch (RuntimeException $e) {
                $ticket = null;
            }
            if ($ticket !== null) {
                $data['datos_ticket'] = json_encode($ticket, JSON_UNESCAPED_UNICODE);
                if ($data['id_cooperativa'] <= 0 && isset($ticket['id_cooperativa'])) {
                    $data['id_cooperativa'] = (int)$ticket['id_cooperativa'];
                }
            }
        }

        if ($data['id_contacto']) {
            try {
                $contact = $this->repo->contactoPorId((int)$data['id_contacto']);
            } catch (RuntimeException $e) {
                $contact = null;
            }
            if ($contact !== null) {
                $data['datos_contacto'] = json_encode([
                    'nombre'   => $contact['nombre'] ?? '',
                    'telefono' => $contact['telefono'] ?? '',
                    'email'    => $contact['email'] ?? '',
                ], JSON_UNESCAPED_UNICODE);
            }
        } elseif (!empty($data['contacto_manual'])) {
            $data['datos_contacto'] = json_encode($data['contacto_manual'], JSON_UNESCAPED_UNICODE);
        }
        unset($data['contacto_manual']);

        if ($data['id_cooperativa'] <= 0) {
            $this->setToast('error', 'Selecciona la entidad relacionada.');
            redirect($errorRedirect);
            return;
        }

        $seguimientoId = 0;
        try {
            $seguimientoId = $this->repo->create($data);
            $this->setToast('success', 'Gestión registrada correctamente.');
        } catch (RuntimeException $e) {
            $previous = $e->getPrevious();
            $errorMsg = $e->getMessage();
            if ($previous !== null) {
                $errorMsg .= ' - Detalle: ' . $previous->getMessage();
            }
            $this->setToast('error', $errorMsg);
            redirect($errorRedirect);
            return;
        }

        if (!empty($data['ticket_id'])) {
            $this->actualizarEstadoTicketAutomatico(
                (int)$data['ticket_id'],
                (string)$data['fecha_fin'],
                $seguimientosPrevios
            );
        }

        $ticketEstado = isset($_POST['ticket_estado']) ? trim((string)$_POST['ticket_estado']) : '';
        if ($data['ticket_id'] && $ticketEstado !== '') {
            $this->actualizarEstadoTicket((int)$data['ticket_id'], $ticketEstado);
        }

        $this->procesarAlertaComercial($seguimientoId, $data, $_POST);

        redirect($successRedirect);
    }

    public function ticketSearch(): void
    {
        header('Content-Type: application/json; charset=UTF-8');
        $term = isset($_GET['q']) ? trim((string)$_GET['q']) : '';
        if ($term === '') {
            echo json_encode(['ok' => true, 'items' => []], JSON_UNESCAPED_UNICODE);
            return;
        }

        try {
            $items = $this->repo->buscarTickets($term);
        } catch (RuntimeException $e) {
            http_response_code(500);
            echo json_encode(['ok' => false, 'errors' => [$e->getMessage()]], JSON_UNESCAPED_UNICODE);
            return;
        }

        echo json_encode(['ok' => true, 'items' => $items], JSON_UNESCAPED_UNICODE);
    }

    public function ticketInfo(int $id): void
    {
        header('Content-Type: application/json; charset=UTF-8');
        try {
            $ticket = $this->repo->ticketPorId($id);
        } catch (RuntimeException $e) {
            http_response_code(500);
            echo json_encode(['ok' => false, 'errors' => [$e->getMessage()]], JSON_UNESCAPED_UNICODE);
            return;
        }

        if ($ticket === null) {
            http_response_code(404);
            echo json_encode(['ok' => false, 'errors' => ['Ticket no encontrado']], JSON_UNESCAPED_UNICODE);
            return;
        }

        echo json_encode(['ok' => true, 'item' => $ticket], JSON_UNESCAPED_UNICODE);
    }

    public function export(): void
    {
        $filters = is_array($_GET) ? $_GET : [];
        $format = isset($filters['format']) ? (string)$filters['format'] : 'xlsx';

        $filtersClean = $filters;
        unset($filtersClean['format'], $filtersClean['page'], $filtersClean['perPage']);

        $pager = Pagination::fromRequest($filters, 1, 10000, 0);
        $result = $this->repo->paginate($filtersClean, 1, 10000);
        $items = $result['items'];

        $headers = ['ID', 'Fecha', 'Entidad', 'Tipo', 'Canal', 'Responsable', 'Descripción', 'Observaciones'];
        $rows = [];
        foreach ($items as $item) {
            $rows[] = [
                $item['id'] ?? '',
                $item['fecha_actividad'] ?? '',
                $item['cooperativa'] ?? '',
                $item['tipo'] ?? '',
                $item['canal'] ?? '',
                $item['responsable'] ?? '',
                $item['descripcion'] ?? '',
                $item['observaciones'] ?? '',
            ];
        }

        if ($format === 'xlsx') {
            $body = \App\Support\Export\SimpleTableXlsxBuilder::build($headers, $rows, 'Seguimiento', 'Generado');
            $filename = 'seguimiento_' . strtolower($this->getModuleName()) . '_' . date('Ymd_His') . '.xlsx';
            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        } elseif ($format === 'pdf') {
            $meta = [];
            foreach (['desde' => 'Desde', 'hasta' => 'Hasta', 'coop' => 'Entidad', 'tipo' => 'Tipo', 'canal' => 'Canal', 'responsable' => 'Responsable'] as $k => $label) {
                if (!empty($filtersClean[$k])) {
                    $meta[$label] = (string)$filtersClean[$k];
                }
            }
            $body = \App\Support\Export\SimpleSeguimientoPdfBuilder::build($items, $meta);
            $filename = 'seguimiento_' . strtolower($this->getModuleName()) . '_' . date('Ymd_His') . '.pdf';
            header('Content-Type: application/pdf');
        } else {
            $this->setToast('error', 'Formato de exportación no válido.');
            redirect($this->getModuleRoute() . '/seguimiento');
            return;
        }

        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . strlen($body));
        header('Cache-Control: no-store, no-cache, must-revalidate');
        echo $body;
        exit;
    }

    protected function parseInput(array $source): array
    {
        $data = [
            'id_cooperativa' => isset($source['id_cooperativa']) && $source['id_cooperativa'] !== ''
                ? (int)$source['id_cooperativa']
                : 0,
            'fecha_inicio'   => trim((string)($source['fecha_inicio'] ?? '')),
            'fecha_fin'      => trim((string)($source['fecha_fin'] ?? '')),
            'tipo'           => trim((string)($source['tipo'] ?? '')),
            'canal'          => trim((string)($source['canal'] ?? '')),
            'descripcion'    => trim((string)($source['descripcion'] ?? '')),
            'ticket_id'      => isset($source['ticket_id']) && $source['ticket_id'] !== ''
                ? (int)$source['ticket_id']
                : null,
            'responsable_id' => isset($source['responsable_id']) && $source['responsable_id'] !== ''
                ? (int)$source['responsable_id']
                : null,
            'id_contacto'    => isset($source['id_contacto']) && $source['id_contacto'] !== ''
                ? (int)$source['id_contacto']
                : null,
            'observaciones'  => trim((string)($source['observaciones'] ?? '')),
            'contacto_manual'=> [
                'nombre'   => trim((string)($source['contacto_nombre'] ?? '')),
                'telefono' => trim((string)($source['contacto_telefono'] ?? '')),
                'email'    => trim((string)($source['contacto_email'] ?? '')),
            ],
            'datos_ticket'   => null,
            'datos_contacto' => null,
        ];

        $errors = [];
        if ($data['id_cooperativa'] <= 0) {
            $errors[] = 'Selecciona la entidad relacionada.';
        }
        if ($data['fecha_inicio'] === '') {
            $data['fecha_inicio'] = date('Y-m-d');
        }
        if ($data['tipo'] === '') {
            $errors[] = 'Selecciona el tipo de gestión.';
        }
        if ($data['descripcion'] === '') {
            $data['descripcion'] = 'Sin detalle registrado.';
        }
        if ($data['descripcion'] !== '' && mb_strlen($data['descripcion'], 'UTF-8') > 500) {
            $errors[] = 'La descripción no debe superar 500 caracteres.';
        }

        if ($data['fecha_inicio'] !== '' && $data['fecha_fin'] !== '') {
            $ini = strtotime($data['fecha_inicio']);
            $fin = strtotime($data['fecha_fin']);
            if ($ini !== false && $fin !== false && $fin < $ini) {
                $errors[] = 'La fecha de cierre no puede ser anterior al inicio.';
            }
        }

        if ($data['responsable_id'] === null || $data['responsable_id'] <= 0) {
            $data['responsable_id'] = $this->currentUserId();
        }
        if ($data['responsable_id'] === null || $data['responsable_id'] <= 0) {
            $errors[] = 'Selecciona el usuario actual como responsable.';
        }

        $data['contacto_manual'] = null;

        return [
            'data'   => $data,
            'errors' => $errors,
        ];
    }

    protected function handleAttachment($file): array
    {
        if (!is_array($file) || ($file['error'] ?? \UPLOAD_ERR_NO_FILE) === \UPLOAD_ERR_NO_FILE) {
            return ['path' => null, 'nombre' => null, 'tipo' => null, 'error' => null];
        }

        if (($file['error'] ?? \UPLOAD_ERR_NO_FILE) !== \UPLOAD_ERR_OK) {
            return ['path' => null, 'nombre' => null, 'tipo' => null, 'error' => 'No se pudo adjuntar el archivo.'];
        }

        $tmp = $file['tmp_name'] ?? null;
        if ($tmp === null || !is_uploaded_file($tmp)) {
            return ['path' => null, 'nombre' => null, 'tipo' => null, 'error' => 'Archivo inválido.'];
        }

        $size = isset($file['size']) ? (int)$file['size'] : 0;
        if ($size > 8 * 1024 * 1024) {
            return ['path' => null, 'nombre' => null, 'tipo' => null, 'error' => 'El adjunto supera el límite de 8 MB.'];
        }

        $allowed = [
            'application/pdf',
            'application/msword',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'application/vnd.ms-excel',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'text/csv',
            'image/jpeg',
            'image/png',
        ];

        $mime = null;
        if (function_exists('finfo_open')) {
            $finfo = finfo_open(\FILEINFO_MIME_TYPE);
            if ($finfo !== false) {
                $mime = finfo_file($finfo, $tmp) ?: null;
                finfo_close($finfo);
            }
        }

        if ($mime !== null && !in_array($mime, $allowed, true)) {
            return ['path' => null, 'nombre' => null, 'tipo' => null, 'error' => 'Formato de adjunto no permitido.'];
        }

        $targetDir = $this->seguimientoStorageDir();
        if (!is_dir($targetDir) && !mkdir($targetDir, 0775, true) && !is_dir($targetDir)) {
            return ['path' => null, 'nombre' => null, 'tipo' => null, 'error' => 'No se pudo preparar la carpeta para adjuntos.'];
        }

        $extension = strtolower((string)pathinfo($file['name'] ?? '', PATHINFO_EXTENSION));
        try {
            $randomSuffix = bin2hex(random_bytes(4));
        } catch (\Exception $e) {
            $randomSuffix = substr(str_shuffle('abcdef0123456789'), 0, 8);
        }
        $basename = strtolower($this->getModuleName()) . '_' . date('YmdHis') . '_' . $randomSuffix;
        $fileName = $extension !== '' ? $basename . '.' . $extension : $basename;
        $destination = $targetDir . '/' . $fileName;

        if (!move_uploaded_file($tmp, $destination)) {
            return ['path' => null, 'nombre' => null, 'tipo' => null, 'error' => 'No se pudo guardar el adjunto.'];
        }

        return [
            'path'   => $this->relativeStoragePath($destination),
            'nombre' => isset($file['name']) ? (string)$file['name'] : $fileName,
            'tipo'   => $mime,
            'error'  => null,
        ];
    }

    protected function seguimientoStorageDir(): string
    {
        $root = realpath(__DIR__ . '/../../../storage') ?: (__DIR__ . '/../../../storage');
        $normalized = rtrim(str_replace('\\', '/', $root), '/');
        $year = date('Y');
        $month = date('m');
        return $normalized . '/' . $this->repo->getStoragePath() . '/' . $year . '/' . $month;
    }

    protected function relativeStoragePath(string $absolutePath): string
    {
        $storageRoot = realpath(__DIR__ . '/../../../storage') ?: (__DIR__ . '/../../../storage');
        $normalizedRoot = rtrim(str_replace('\\', '/', $storageRoot), '/');
        $fullPath = str_replace('\\', '/', realpath($absolutePath) ?: $absolutePath);
        if (strpos($fullPath, $normalizedRoot) === 0) {
            return ltrim(substr($fullPath, strlen($normalizedRoot)), '/');
        }

        return $this->repo->getStoragePath() . '/' . basename($absolutePath);
    }

    protected function actualizarEstadoTicket(int $ticketId, string $estadoFormulario): void
    {
        $estadoNormalizado = $estadoFormulario === 'cerrado' ? 'Cerrado' : 'En progreso';
        $fechaCierre = $estadoNormalizado === 'Cerrado' ? date('Y-m-d H:i:s') : null;
        try {
            $this->tickets->actualizarEstado($ticketId, $estadoNormalizado, $fechaCierre);
            $this->notificarCambioEstado($ticketId, $estadoNormalizado);
        } catch (RuntimeException $e) {
            $this->setToast('warning', 'No se pudo actualizar el estado del ticket.');
        }
    }

    protected function actualizarEstadoTicketAutomatico(int $ticketId, string $fechaFin, int $seguimientosPrevios): void
    {
        if ($ticketId <= 0) {
            return;
        }

        $tieneFechaFin = $fechaFin !== '' && strtotime($fechaFin) !== false;
        $nuevoEstado = null;
        $fechaCierre = null;

        if ($tieneFechaFin) {
            $nuevoEstado = 'Cerrado';
            $fechaCierre = $this->normalizarFechaHora($fechaFin);
        } else {
            try {
                $ticket = $this->tickets->find($ticketId);
                if ($ticket !== null && isset($ticket['estado'])) {
                    $estadoActual = trim((string)$ticket['estado']);
                    if (strcasecmp($estadoActual, 'Abierto') === 0 || strcasecmp($estadoActual, 'Nuevo') === 0) {
                        $nuevoEstado = 'En progreso';
                    }
                }
            } catch (RuntimeException $e) {
                if ($seguimientosPrevios === 0) {
                    $nuevoEstado = 'En progreso';
                }
            } catch (\Throwable $e) {
                if ($seguimientosPrevios === 0) {
                    $nuevoEstado = 'En progreso';
                }
            }
        }

        if ($nuevoEstado === null) {
            return;
        }

        try {
            $this->tickets->actualizarEstado($ticketId, $nuevoEstado, $fechaCierre);
            $this->notificarCambioEstado($ticketId, $nuevoEstado);
        } catch (RuntimeException $e) {
            $this->setToast('warning', 'No se pudo actualizar el estado del ticket automáticamente: ' . $e->getMessage());
        } catch (\Throwable $e) {
            $this->setToast('warning', 'Error inesperado al actualizar el estado del ticket: ' . $e->getMessage());
        }
    }

    protected function normalizarFechaHora(string $fecha): string
    {
        $timestamp = strtotime($fecha);
        if ($timestamp === false) {
            return date('Y-m-d H:i:s');
        }

        return date('Y-m-d H:i:s', $timestamp);
    }

    protected function currentUserId(): ?int
    {
        if (!empty($_SESSION['auth']['id'])) {
            return (int)$_SESSION['auth']['id'];
        }
        return null;
    }

    protected function notificarCambioEstado(int $ticketId, string $estado): void
    {
        if ($ticketId < 1) {
            return;
        }
        try {
            $ticket = $this->tickets->find($ticketId);
        } catch (RuntimeException $e) {
            return;
        }
        if ($ticket === null) {
            return;
        }
        $reportaId = isset($ticket['id_usuario_reporta']) ? (int)$ticket['id_usuario_reporta'] : 0;
        if ($reportaId < 1) {
            return;
        }
        $codigo = isset($ticket['codigo']) ? (string)$ticket['codigo'] : 'Ticket';
        $asunto = isset($ticket['asunto']) ? (string)$ticket['asunto'] : '';
        $mensaje = trim($codigo . ' · ' . $asunto . ' · Estado: ' . $estado);
        $url = '/tickets/ver?modulo=' . $this->moduleKeyFromRoute() . '&id=' . $ticketId;
        try {
            $repo = new NotificacionesRepository();
            $repo->crear($reportaId, 'estado', 'Estado actualizado', $mensaje, $url);
        } catch (RuntimeException $e) {
        }
    }

    private function moduleKeyFromRoute(): string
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

    public function show(int $id): void
    {
        ini_set('display_errors', '0');

        if (ob_get_level()) {
            ob_clean();
        }

        header('Content-Type: application/json; charset=UTF-8');

        try {
            $item = $this->repo->findById($id);
        } catch (RuntimeException $e) {
            http_response_code(500);
            echo json_encode(['ok' => false, 'errors' => [$e->getMessage()]], JSON_UNESCAPED_UNICODE);
            return;
        } catch (Throwable $e) {
            http_response_code(500);
            echo json_encode(['ok' => false, 'errors' => ['Error inesperado: ' . $e->getMessage()]], JSON_UNESCAPED_UNICODE);
            return;
        }

        if ($item === null) {
            http_response_code(404);
            echo json_encode(['ok' => false, 'errors' => ['Gestión no encontrada']], JSON_UNESCAPED_UNICODE);
            return;
        }

        echo json_encode(['ok' => true, 'item' => $item], JSON_UNESCAPED_UNICODE);
    }

    public function update(int $id): void
    {
        $redirectTarget = isset($_POST['redirect_to']) ? trim((string)$_POST['redirect_to']) : '';
        $successRedirect = $redirectTarget !== '' ? $redirectTarget : $this->getModuleRoute() . '/seguimiento';
        $errorRedirect   = $redirectTarget !== '' ? $redirectTarget : $this->getModuleRoute() . '/seguimiento';

        try {
            $current = $this->repo->findById($id);
        } catch (RuntimeException $e) {
            $this->setToast('error', 'No se pudo obtener la gestión.');
            redirect($errorRedirect);
            return;
        }

        if ($current === null) {
            $this->setToast('error', 'La gestión no existe.');
            redirect($errorRedirect);
            return;
        }

        $parsed = $this->parseInput($_POST);
        if ($parsed['errors']) {
            $this->setToast('error', implode(' ', $parsed['errors']));
            redirect($errorRedirect);
            return;
        }

        $data = $parsed['data'];

        $attachment = $this->handleAttachment($_FILES['adjunto'] ?? null);
        if ($attachment['error'] !== null) {
            $this->setToast('error', $attachment['error']);
            redirect($errorRedirect);
            return;
        }

        if ($attachment['path'] !== null) {
            $data['archivo_path'] = $attachment['path'];
            $data['archivo_nombre'] = $attachment['nombre'];
            $data['archivo_tipo'] = $attachment['tipo'];
        } else {
            $data['archivo_path'] = $current['archivo_path'] ?? null;
            $data['archivo_nombre'] = $current['archivo_nombre'] ?? null;
            $data['archivo_tipo'] = $current['archivo_tipo'] ?? null;
        }

        if ($data['ticket_id']) {
            $ticket = null;
            try {
                $ticket = $this->repo->ticketPorId((int)$data['ticket_id']);
            } catch (RuntimeException $e) {
                $ticket = null;
            }
            if ($ticket !== null) {
                $data['datos_ticket'] = json_encode($ticket, JSON_UNESCAPED_UNICODE);
                if ($data['id_cooperativa'] <= 0 && isset($ticket['id_cooperativa'])) {
                    $data['id_cooperativa'] = (int)$ticket['id_cooperativa'];
                }
            }
        } else {
            $data['datos_ticket'] = null;
        }

        if ($data['id_contacto']) {
            try {
                $contact = $this->repo->contactoPorId((int)$data['id_contacto']);
            } catch (RuntimeException $e) {
                $contact = null;
            }
            if ($contact !== null) {
                $data['datos_contacto'] = json_encode([
                    'nombre'   => $contact['nombre'] ?? '',
                    'telefono' => $contact['telefono'] ?? '',
                    'email'    => $contact['email'] ?? '',
                ], JSON_UNESCAPED_UNICODE);
            }
        } else {
            $data['datos_contacto'] = null;
        }

        if ($data['id_cooperativa'] <= 0) {
            $this->setToast('error', 'Selecciona la entidad relacionada.');
            redirect($errorRedirect);
            return;
        }

        try {
            $this->repo->update($id, $data);
            $this->setToast('success', 'Gestión actualizada correctamente.');
        } catch (RuntimeException $e) {
            $previous = $e->getPrevious();
            $errorMsg = $e->getMessage();
            if ($previous !== null) {
                $errorMsg .= ' - Detalle: ' . $previous->getMessage();
            }
            $this->setToast('error', $errorMsg);
            redirect($errorRedirect);
            return;
        }

        redirect($successRedirect);
    }

    public function delete(int $id): void
    {
        $redirectTarget = isset($_POST['redirect_to']) ? trim((string)$_POST['redirect_to']) : '';
        $successRedirect = $redirectTarget !== '' ? $redirectTarget : $this->getModuleRoute() . '/seguimiento';

        try {
            $item = $this->repo->findById($id);
        } catch (RuntimeException $e) {
            $this->setToast('error', 'No se pudo obtener la gestión.');
            redirect($successRedirect);
            return;
        }

        if ($item === null) {
            $this->setToast('error', 'La gestión no existe.');
            redirect($successRedirect);
            return;
        }

        try {
            $this->repo->delete($id);
            $this->setToast('success', 'Gestión eliminada correctamente.');
        } catch (RuntimeException $e) {
            $this->setToast('error', 'No se pudo eliminar la gestión: ' . $e->getMessage());
            redirect($successRedirect);
            return;
        }

        redirect($successRedirect);
    }

    protected function procesarAlertaComercial(int $seguimientoId, array $data, array $post): void
    {
        if ($this->getModuleName() !== 'Comercial') {
            return;
        }

        $alertaFecha = isset($post['alerta_fecha']) ? trim((string)$post['alerta_fecha']) : '';
        $alertaHora = isset($post['alerta_hora']) ? trim((string)$post['alerta_hora']) : '09:00';
        $alertaMensaje = isset($post['alerta_mensaje']) ? trim((string)$post['alerta_mensaje']) : '';

        if ($alertaFecha === '' || $seguimientoId < 1) {
            return;
        }

        $tiposConAlerta = [
            'Seguimiento comercial',
            'Negociación',
            'Atención post-venta',
            'Cotización',
            'Renovación de contrato',
        ];

        $tipo = isset($data['tipo']) ? (string)$data['tipo'] : '';
        if (!in_array($tipo, $tiposConAlerta, true)) {
            return;
        }

        $fechaAlerta = $alertaFecha . ' ' . ($alertaHora !== '' ? $alertaHora : '09:00') . ':00';

        try {
            $alertaRepo = new \App\Repositories\Comercial\AlertaComercialRepository();

            $cooperativaNombre = '';
            if (!empty($data['id_cooperativa'])) {
                $coop = $this->repo->cooperativaPorId((int)$data['id_cooperativa']);
                $cooperativaNombre = $coop !== null ? (string)($coop['nombre'] ?? '') : '';
            }

            $titulo = 'Alerta: ' . $tipo;
            if ($cooperativaNombre !== '') {
                $titulo .= ' - ' . $cooperativaNombre;
            }

            $mensaje = $alertaMensaje !== '' ? $alertaMensaje : 'Recordatorio de seguimiento comercial';

            $alertaId = $alertaRepo->crear([
                'seguimiento_id' => $seguimientoId,
                'usuario_id' => $this->currentUserId(),
                'prospecto_id' => null,
                'fecha_alerta' => $fechaAlerta,
                'titulo' => $titulo,
                'mensaje' => $mensaje,
                'tipo_solicitud' => $tipo,
            ]);

        } catch (\Throwable $e) {
        }
    }
}
