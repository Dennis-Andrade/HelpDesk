<?php
declare(strict_types=1);

namespace App\Controllers\RRHH;

use App\Repositories\RRHH\HistorialPagosRepository;
use App\Repositories\RRHH\EmpleadoRepository;
use App\Services\Shared\Breadcrumbs;
use App\Services\Shared\Pagination;
use App\Support\FileStorageHelper;
use RuntimeException;
use function redirect;
use function view;

final class HistorialPagosController
{
    private HistorialPagosRepository $repo;
    private EmpleadoRepository $empleadoRepo;
    private FileStorageHelper $fileStorage;

    public function __construct(?HistorialPagosRepository $repo = null, ?EmpleadoRepository $empleadoRepo = null)
    {
        $this->repo = $repo ?? new HistorialPagosRepository();
        $this->empleadoRepo = $empleadoRepo ?? new EmpleadoRepository();
        $storagePath = dirname(__DIR__, 3) . '/storage';
        $this->fileStorage = new FileStorageHelper($storagePath);
    }

    public function index(): void
    {
        $filters = is_array($_GET) ? $_GET : [];
        $pager   = Pagination::fromRequest($filters, 1, 10, 0);
        $result  = $this->repo->paginate($filters, $pager->page, $pager->perPage);

        $crumbs = Breadcrumbs::make([
            ['href' => '/rrhh', 'label' => 'Recursos Humanos'],
            ['label' => 'Historial de Pagos'],
        ]);

        view('rrhh/pagos/index', [
            'layout'        => 'layout_with_topbar',
            'title'         => 'RRHH · Historial de Pagos',
            'crumbs'        => $crumbs,
            'items'         => $result['items'],
            'total'         => $result['total'],
            'page'          => $result['page'],
            'perPage'       => $result['perPage'],
            'filters'       => $filters,
            'empleados'     => $this->empleadoRepo->listadoActivos(),
            'toast'         => $this->consumeToast(),
            'extraStyles'   => ['/css/rrhh_style/empleados-style.css'],
            'extraScripts'  => ['/js/rrhh-pagos.js'],
        ]);
    }

    public function show(): void
    {
        $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

        if ($id <= 0) {
            $this->setToast('error', 'Pago no encontrado.');
            redirect('/rrhh/pagos');
            return;
        }

        try {
            $pago = $this->repo->find($id);
        } catch (RuntimeException $e) {
            $this->setToast('error', $e->getMessage());
            redirect('/rrhh/pagos');
            return;
        }

        if (!$pago) {
            $this->setToast('error', 'Pago no encontrado.');
            redirect('/rrhh/pagos');
            return;
        }

        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode(['pago' => $pago], JSON_UNESCAPED_UNICODE);
    }

    public function downloadComprobante(int $id): void
    {
        if ($id <= 0) {
            $this->setToast('error', 'Pago no encontrado.');
            redirect('/rrhh/pagos');
            return;
        }

        try {
            $pago = $this->repo->find($id);
        } catch (RuntimeException $e) {
            $this->setToast('error', $e->getMessage());
            redirect('/rrhh/pagos');
            return;
        }

        if (!$pago || empty($pago['comprobante_archivo'])) {
            $this->setToast('error', 'El pago no tiene comprobante adjunto.');
            redirect('/rrhh/pagos');
            return;
        }

        $relativePath = $pago['comprobante_archivo'];
        $fullPath = dirname(__DIR__, 3) . '/storage/' . $relativePath;

        if (!file_exists($fullPath)) {
            $this->setToast('error', 'El archivo del comprobante no existe.');
            redirect('/rrhh/pagos');
            return;
        }

        $filename = basename($fullPath);
        $empleadoNombre = str_replace(' ', '_', $pago['empleado_nombre'] ?? 'empleado');
        $periodo = str_replace(' ', '_', $pago['periodo'] ?? 'pago');
        $downloadName = 'comprobante_' . $empleadoNombre . '_' . $periodo . '_' . $filename;

        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="' . $downloadName . '"');
        header('Content-Length: ' . filesize($fullPath));
        header('Cache-Control: no-cache, must-revalidate');
        header('Pragma: public');

        readfile($fullPath);
        exit;
    }

    public function store(): void
    {
        $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;

        if ($id > 0) {
            $this->update($id);
            return;
        }

        $validated = $this->validatePayload($_POST);
        if (!$validated['ok']) {
            $this->renderWithError(implode(' ', $validated['errors']), $_POST);
            return;
        }

        $data = $validated['data'];
        $data['usuario_registro'] = $this->currentUserId();

        if (isset($_FILES['comprobante']) && $_FILES['comprobante']['error'] === UPLOAD_ERR_OK) {
            try {
                $empleadoId = (int)$data['empleado_id'];
                $relativePath = $this->fileStorage->store($_FILES['comprobante'], 'rrhh', 'pagos', $empleadoId);
                $data['comprobante_archivo'] = $relativePath;
            } catch (RuntimeException $e) {
                $this->renderWithError('Error al subir archivo: ' . $e->getMessage(), $_POST);
                return;
            }
        }

        try {
            $this->repo->create($data);
            $this->setToast('success', 'Transacción registrada correctamente.');
        } catch (RuntimeException $e) {
            $this->setToast('error', $e->getMessage());
        }

        redirect('/rrhh/pagos');
    }

    public function update(int $id): void
    {
        if ($id < 1) {
            redirect('/rrhh/pagos');
            return;
        }

        $validated = $this->validatePayload($_POST);
        if (!$validated['ok']) {
            $this->setToast('error', implode(' ', $validated['errors']));
            redirect('/rrhh/pagos');
            return;
        }

        $data = $validated['data'];

        if (isset($_FILES['comprobante']) && $_FILES['comprobante']['error'] === UPLOAD_ERR_OK) {
            try {
                $pago = $this->repo->find($id);
                if ($pago && !empty($pago['comprobante_archivo'])) {
                    $this->fileStorage->delete($pago['comprobante_archivo']);
                }

                $empleadoId = (int)$data['empleado_id'];
                $relativePath = $this->fileStorage->store($_FILES['comprobante'], 'rrhh', 'pagos', $empleadoId);
                $data['comprobante_archivo'] = $relativePath;
            } catch (RuntimeException $e) {
                $this->setToast('error', 'Error al subir archivo: ' . $e->getMessage());
                redirect('/rrhh/pagos');
                return;
            }
        }

        try {
            $this->repo->update($id, $data);
            $this->setToast('success', 'Transacción actualizada correctamente.');
        } catch (RuntimeException $e) {
            $this->setToast('error', $e->getMessage());
        }

        redirect('/rrhh/pagos');
    }

    public function delete(): void
    {
        $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
        if ($id < 1) {
            redirect('/rrhh/pagos');
            return;
        }

        try {
            $pago = $this->repo->find($id);
            if ($pago && !empty($pago['comprobante_archivo'])) {
                $this->fileStorage->delete($pago['comprobante_archivo']);
            }

            $this->repo->delete($id);
            $this->setToast('success', 'Registro eliminado.');
        } catch (RuntimeException $e) {
            $this->setToast('error', $e->getMessage());
        }

        redirect('/rrhh/pagos');
    }

    private function validatePayload(array $source): array
    {
        $data = [
            'empleado_id'       => isset($source['empleado_id']) ? (int)$source['empleado_id'] : 0,
            'tipo_transaccion'  => trim((string)($source['tipo_transaccion'] ?? '')),
            'monto'             => trim((string)($source['monto'] ?? '')),
            'periodo'           => trim((string)($source['periodo'] ?? '')),
            'fecha_transaccion' => trim((string)($source['fecha_transaccion'] ?? '')),
            'metodo_pago'       => trim((string)($source['metodo_pago'] ?? '')),
            'descripcion'       => trim((string)($source['descripcion'] ?? '')),
        ];

        $errors = [];
        if ($data['empleado_id'] <= 0) {
            $errors[] = 'Selecciona el empleado.';
        }
        if ($data['tipo_transaccion'] === '') {
            $errors[] = 'Selecciona el tipo de transacción.';
        }
        if ($data['monto'] === '' || (float)$data['monto'] <= 0) {
            $errors[] = 'Ingresa el monto de la transacción.';
        }
        if ($data['periodo'] === '') {
            $errors[] = 'Ingresa el período (ej: Enero 2025).';
        }
        if ($data['fecha_transaccion'] === '') {
            $errors[] = 'Ingresa la fecha de la transacción.';
        }

        return [
            'ok'     => empty($errors),
            'data'   => $data,
            'errors' => $errors,
        ];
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

    private function renderWithError(string $errorMessage, array $formData): void
    {
        $crumbs = Breadcrumbs::make([
            ['href' => '/rrhh', 'label' => 'Recursos Humanos'],
            ['label' => 'Historial de Pagos'],
        ]);

        view('rrhh/pagos/index', [
            'layout'        => 'layout_with_topbar',
            'title'         => 'RRHH · Historial de Pagos',
            'crumbs'        => $crumbs,
            'items'         => [],
            'total'         => 0,
            'page'          => 1,
            'perPage'       => 10,
            'filters'       => [],
            'empleados'     => $this->empleadoRepo->listadoActivos(),
            'toast'         => ['variant' => 'error', 'message' => $errorMessage],
            'formData'      => $formData,
            'extraStyles'   => ['/css/rrhh_style/empleados-style.css'],
            'extraScripts'  => ['/js/rrhh-pagos.js'],
        ]);
    }
}
