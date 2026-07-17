<?php
declare(strict_types=1);

namespace App\Controllers\Cumplimiento;

use App\Repositories\Cumplimiento\ContactoRepository;
use App\Repositories\Cumplimiento\SeguimientoRepository;
use App\Repositories\Cumplimiento\TicketRepository;
use App\Services\Shared\Breadcrumbs;
use App\Services\Shared\Pagination;
use App\Services\Cumplimiento\CronogramaService;
use RuntimeException;
use function redirect;
use function view;

final class SeguimientoController
{
    private SeguimientoRepository $repo;
    private TicketRepository $tickets;
    private ContactoRepository $contactos;
    private CronogramaService $cronograma;

    public function __construct(
        ?SeguimientoRepository $repo = null,
        ?TicketRepository $tickets = null,
        ?ContactoRepository $contactos = null,
        ?CronogramaService $cronograma = null
    ) {
        $this->repo = $repo ?? new SeguimientoRepository();
        $this->tickets = $tickets ?? new TicketRepository();
        $this->contactos = $contactos ?? new ContactoRepository();
        $this->cronograma = $cronograma ?? new CronogramaService();
    }

    public function index(): void
    {
        $filters = is_array($_GET) ? $_GET : [];
        $pager   = Pagination::fromRequest($filters, 1, 6, 0);
        $result  = $this->repo->paginate($filters, $pager->page, $pager->perPage);

        $crumbs = Breadcrumbs::make([
            ['href' => '/cumplimiento', 'label' => 'Cumplimiento'],
            ['label' => 'Seguimiento'],
        ]);

        view('cumplimiento/seguimiento/index', [
            'layout'       => 'layout_with_topbar',
            'title'        => 'Seguimiento de Cumplimiento',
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
            'extraStyles'  => ['/css/comercial_style/seguimiento-style.css'],
            'extraScripts' => [
                '/js/cumplimiento-seguimiento.js',
                '/js/seguimiento-crud.js'
            ],
        ]);
    }

    public function createForm(): void
    {
        $crumbs = Breadcrumbs::make([
            ['href' => '/cumplimiento', 'label' => 'Cumplimiento'],
            ['href' => '/cumplimiento/seguimiento', 'label' => 'Seguimiento'],
            ['label' => 'Registrar gestión'],
        ]);

        view('cumplimiento/seguimiento/form', [
            'layout'       => 'layout_with_topbar',
            'title'        => 'Registrar gestión',
            'crumbs'       => $crumbs,
            'cooperativas' => $this->repo->listadoCooperativas(),
            'tipos'        => $this->repo->catalogoTipos(),
            'canales'      => $this->repo->catalogoCanales(),
            'responsables' => $this->repo->listadoResponsables(),
            'contactos'    => $this->contactos->todos(),
            'action'       => '/cumplimiento/seguimiento',
            'toast'        => $this->consumeToast(),
            'extraStyles'  => ['/css/comercial_style/seguimiento-style.css'],
            'extraScripts' => [
                '/js/cumplimiento-seguimiento.js',
                '/js/seguimiento-crud.js'
            ],
        ]);
    }

    public function store(): void
    {
        $redirectTarget = isset($_POST['redirect_to']) ? trim((string)$_POST['redirect_to']) : '';
        $successRedirect = $redirectTarget !== '' ? $redirectTarget : '/cumplimiento/seguimiento';
        $errorRedirect   = $redirectTarget !== '' ? $redirectTarget : '/cumplimiento/seguimiento/crear';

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

        try {
            $this->repo->create($data);
            $this->setToast('success', 'Gestión registrada correctamente.');
        } catch (RuntimeException $e) {
            $this->setToast('error', $e->getMessage());
            redirect($errorRedirect);
            return;
        }

        if (!empty($data['ticket_id'])) {
            $this->actualizarEstadoTicketPorGestion(
                (int)$data['ticket_id'],
                (string)($data['estado_gestion'] ?? ''),
                (string)($data['fecha_fin'] ?? ''),
                $seguimientosPrevios
            );
        }

        if (!empty($data['ticket_id'])) {
            $entidadNombre = $ticket['cooperativa'] ?? '';
            $this->cronograma->seguimientoCreado(
                (int)$data['ticket_id'],
                (string)($data['tipo'] ?? ''),
                (string)($data['estado_gestion'] ?? ''),
                $entidadNombre !== '' ? (string)$entidadNombre : null,
                $this->currentUserId()
            );
        }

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
        $successRedirect = $redirectTarget !== '' ? $redirectTarget : '/cumplimiento/seguimiento';
        $errorRedirect = '/cumplimiento/seguimiento';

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
            $this->setToast('error', $e->getMessage());
            redirect($errorRedirect);
            return;
        }

        redirect($successRedirect);
    }

    public function delete(int $id): void
    {
        $redirectTarget = isset($_POST['redirect_to']) ? trim((string)$_POST['redirect_to']) : '';
        $successRedirect = $redirectTarget !== '' ? $redirectTarget : '/cumplimiento/seguimiento';
        $errorRedirect = '/cumplimiento/seguimiento';

        try {
            $this->repo->delete($id);
            $this->setToast('success', 'Gestión eliminada correctamente.');
        } catch (RuntimeException $e) {
            $this->setToast('error', $e->getMessage());
            redirect($errorRedirect);
            return;
        }

        redirect($successRedirect);
    }

    private function parseInput(array $source): array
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

        $estadoGestion = isset($source['estado_gestion']) ? trim((string)$source['estado_gestion']) : '';
        $validos = ['En proceso', 'Cerrado', 'Cancelado'];
        if (!in_array($estadoGestion, $validos, true)) {
            $estadoGestion = 'En proceso';
        }
        $data['estado_gestion'] = $estadoGestion;

        if ($estadoGestion === 'En proceso') {
            $data['fecha_fin'] = '';
        } else {
            if ($data['fecha_fin'] === '') {
                $data['fecha_fin'] = date('Y-m-d');
            }
        }

        $data['contacto_manual'] = null;

        return [
            'data'   => $data,
            'errors' => $errors,
        ];
    }

    private function handleAttachment($file): array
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
        $basename = 'cump_' . date('YmdHis') . '_' . $randomSuffix;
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

    private function seguimientoStorageDir(): string
    {
        $root = realpath(__DIR__ . '/../../../storage') ?: (__DIR__ . '/../../../storage');
        $normalized = rtrim(str_replace('\\', '/', $root), '/');
        $year = date('Y');
        $month = date('m');
        return $normalized . '/cumplimiento/seguimientos/' . $year . '/' . $month;
    }

    private function relativeStoragePath(string $absolutePath): string
    {
        $storageRoot = realpath(__DIR__ . '/../../../storage') ?: (__DIR__ . '/../../../storage');
        $normalizedRoot = rtrim(str_replace('\\', '/', $storageRoot), '/');
        $fullPath = str_replace('\\', '/', realpath($absolutePath) ?: $absolutePath);
        if (strpos($fullPath, $normalizedRoot) === 0) {
            return ltrim(substr($fullPath, strlen($normalizedRoot)), '/');
        }

        return 'cumplimiento/seguimientos/' . basename($absolutePath);
    }

    private function actualizarEstadoTicketPorGestion(int $ticketId, string $estadoGestion, string $fechaFin, int $seguimientosPrevios): void
    {
        if ($ticketId <= 0) {
            return;
        }

        $estadoGestion = trim($estadoGestion);
        $estadoTicket = '';
        $fechaCierre = null;

        if ($estadoGestion === 'Cerrado') {
            $estadoTicket = 'Cerrado';
            $fechaCierre = $this->normalizarFechaHora($fechaFin);
        } elseif ($estadoGestion === 'Cancelado') {
            $estadoTicket = 'Rechazado';
            $fechaCierre = $this->normalizarFechaHora($fechaFin);
        } else {
            $estadoTicket = 'En progreso';
        }

        if ($estadoTicket === '' && $seguimientosPrevios === 0) {
            $estadoTicket = 'En progreso';
        }

        if ($estadoTicket === '') {
            return;
        }

        try {
            $this->tickets->actualizarEstado($ticketId, $estadoTicket, $fechaCierre);
            if ($estadoTicket === 'Cerrado' || $estadoTicket === 'Rechazado') {
                $this->cronograma->ticketCerrado($ticketId, $estadoTicket, $this->currentUserId());
            } else {
                $this->cronograma->ticketActualizado($ticketId, $estadoTicket, $this->currentUserId());
            }
        } catch (RuntimeException $e) {
            $this->setToast('warning', 'No se pudo actualizar el estado del ticket automáticamente.');
        }
    }

    private function normalizarFechaHora(string $fecha): string
    {
        $timestamp = strtotime($fecha);
        if ($timestamp === false) {
            return date('Y-m-d H:i:s');
        }

        return date('Y-m-d H:i:s', $timestamp);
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
            $filename = 'seguimiento_cumplimiento_' . date('Ymd_His') . '.xlsx';
            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        } elseif ($format === 'pdf') {
            $meta = [];
            foreach (['desde' => 'Desde', 'hasta' => 'Hasta', 'coop' => 'Entidad', 'tipo' => 'Tipo', 'canal' => 'Canal', 'responsable' => 'Responsable'] as $k => $label) {
                if (!empty($filtersClean[$k])) {
                    $meta[$label] = (string)$filtersClean[$k];
                }
            }
            $body = \App\Support\Export\SimpleSeguimientoPdfBuilder::build($items, $meta);
            $filename = 'seguimiento_cumplimiento_' . date('Ymd_His') . '.pdf';
            header('Content-Type: application/pdf');
        } else {
            $this->setToast('error', 'Formato de exportación no válido.');
            redirect('/cumplimiento/seguimiento');
            return;
        }

        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . strlen($body));
        header('Cache-Control: no-store, no-cache, must-revalidate');
        echo $body;
        exit;
    }

    private function currentUserId(): ?int
    {
        if (!empty($_SESSION['auth']['id'])) {
            return (int)$_SESSION['auth']['id'];
        }
        return null;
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
