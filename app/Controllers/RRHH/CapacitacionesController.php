<?php
declare(strict_types=1);

namespace App\Controllers\RRHH;

use App\Repositories\RRHH\CapacitacionRepository;
use App\Repositories\RRHH\EmpleadoRepository;
use App\Services\Shared\Breadcrumbs;
use App\Services\Shared\Pagination;
use App\Support\FileStorageHelper;
use RuntimeException;
use function redirect;
use function view;

final class CapacitacionesController
{
    private CapacitacionRepository $repo;
    private EmpleadoRepository $empleadoRepo;
    private FileStorageHelper $fileStorage;

    public function __construct(?CapacitacionRepository $repo = null, ?EmpleadoRepository $empleadoRepo = null)
    {
        $this->repo = $repo ?? new CapacitacionRepository();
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
            ['label' => 'Capacitaciones'],
        ]);

        view('rrhh/capacitaciones/index', [
            'layout'        => 'layout_with_topbar',
            'title'         => 'RRHH · Capacitaciones',
            'crumbs'        => $crumbs,
            'items'         => $result['items'],
            'total'         => $result['total'],
            'page'          => $result['page'],
            'perPage'       => $result['perPage'],
            'filters'       => $filters,
            'empleados'     => $this->empleadoRepo->listadoActivos(),
            'toast'         => $this->consumeToast(),
            'extraStyles'   => ['/css/rrhh_style/empleados-style.css'],
            'extraScripts'  => ['/js/rrhh-capacitaciones.js'],
        ]);
    }

    public function show(): void
    {
        $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

        if ($id <= 0) {
            $this->setToast('error', 'Capacitación no encontrada.');
            redirect('/rrhh/capacitaciones');
            return;
        }

        try {
            $capacitacion = $this->repo->find($id);
        } catch (RuntimeException $e) {
            $this->setToast('error', $e->getMessage());
            redirect('/rrhh/capacitaciones');
            return;
        }

        if (!$capacitacion) {
            $this->setToast('error', 'Capacitación no encontrada.');
            redirect('/rrhh/capacitaciones');
            return;
        }

        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode(['capacitacion' => $capacitacion], JSON_UNESCAPED_UNICODE);
    }

    public function downloadCertificado(int $id): void
    {
        if ($id <= 0) {
            $this->setToast('error', 'Capacitación no encontrada.');
            redirect('/rrhh/capacitaciones');
            return;
        }

        try {
            $capacitacion = $this->repo->find($id);
        } catch (RuntimeException $e) {
            $this->setToast('error', $e->getMessage());
            redirect('/rrhh/capacitaciones');
            return;
        }

        if (!$capacitacion || empty($capacitacion['documento_archivo'])) {
            $this->setToast('error', 'La capacitación no tiene certificado adjunto.');
            redirect('/rrhh/capacitaciones');
            return;
        }

        $relativePath = $capacitacion['documento_archivo'];
        $fullPath = dirname(__DIR__, 3) . '/storage/' . $relativePath;

        if (!file_exists($fullPath)) {
            $this->setToast('error', 'El archivo del certificado no existe.');
            redirect('/rrhh/capacitaciones');
            return;
        }

        $filename = basename($fullPath);
        $empleadoNombre = str_replace(' ', '_', $capacitacion['empleado_nombre'] ?? 'empleado');
        $asunto = str_replace(' ', '_', substr($capacitacion['asunto'] ?? 'certificado', 0, 30));
        $downloadName = 'certificado_' . $empleadoNombre . '_' . $asunto . '_' . $filename;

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

        if (isset($_FILES['documento']) && $_FILES['documento']['error'] === UPLOAD_ERR_OK) {
            try {
                $empleadoId = (int)$data['empleado_id'];
                $relativePath = $this->fileStorage->store($_FILES['documento'], 'rrhh', 'capacitaciones', $empleadoId);
                $data['documento_archivo'] = $relativePath;
            } catch (RuntimeException $e) {
                $this->renderWithError('Error al subir archivo: ' . $e->getMessage(), $_POST);
                return;
            }
        }

        try {
            $this->repo->create($data);
            $this->setToast('success', 'Capacitación registrada correctamente.');
        } catch (RuntimeException $e) {
            $this->setToast('error', $e->getMessage());
        }

        redirect('/rrhh/capacitaciones');
    }

    public function update(int $id): void
    {
        if ($id < 1) {
            redirect('/rrhh/capacitaciones');
            return;
        }

        $validated = $this->validatePayload($_POST);
        if (!$validated['ok']) {
            $this->setToast('error', implode(' ', $validated['errors']));
            redirect('/rrhh/capacitaciones');
            return;
        }

        $data = $validated['data'];

        if (isset($_FILES['documento']) && $_FILES['documento']['error'] === UPLOAD_ERR_OK) {
            try {
                $capacitacion = $this->repo->find($id);
                if ($capacitacion && !empty($capacitacion['documento_archivo'])) {
                    $this->fileStorage->delete($capacitacion['documento_archivo']);
                }

                $empleadoId = (int)$data['empleado_id'];
                $relativePath = $this->fileStorage->store($_FILES['documento'], 'rrhh', 'capacitaciones', $empleadoId);
                $data['documento_archivo'] = $relativePath;
            } catch (RuntimeException $e) {
                $this->setToast('error', 'Error al subir archivo: ' . $e->getMessage());
                redirect('/rrhh/capacitaciones');
                return;
            }
        }

        try {
            $this->repo->update($id, $data);
            $this->setToast('success', 'Capacitación actualizada correctamente.');
        } catch (RuntimeException $e) {
            $this->setToast('error', $e->getMessage());
        }

        redirect('/rrhh/capacitaciones');
    }

    public function delete(): void
    {
        $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
        if ($id < 1) {
            redirect('/rrhh/capacitaciones');
            return;
        }

        try {
            $capacitacion = $this->repo->find($id);
            if ($capacitacion && !empty($capacitacion['documento_archivo'])) {
                $this->fileStorage->delete($capacitacion['documento_archivo']);
            }

            $this->repo->delete($id);
            $this->setToast('success', 'Capacitación eliminada.');
        } catch (RuntimeException $e) {
            $this->setToast('error', $e->getMessage());
        }

        redirect('/rrhh/capacitaciones');
    }

    private function validatePayload(array $source): array
    {
        $data = [
            'empleado_id'          => isset($source['empleado_id']) ? (int)$source['empleado_id'] : 0,
            'fecha_registro'       => trim((string)($source['fecha_registro'] ?? '')),
            'asunto'               => trim((string)($source['asunto'] ?? '')),
            'descripcion'          => trim((string)($source['descripcion'] ?? '')),
            'duracion_horas'       => isset($source['duracion_horas']) && $source['duracion_horas'] !== '' ? (int)$source['duracion_horas'] : null,
            'institucion'          => trim((string)($source['institucion'] ?? '')),
            'certificado_obtenido' => isset($source['certificado_obtenido']) && $source['certificado_obtenido'] === '1',
        ];

        $errors = [];
        if ($data['empleado_id'] <= 0) {
            $errors[] = 'Selecciona el empleado.';
        }
        if ($data['fecha_registro'] === '') {
            $errors[] = 'Ingresa la fecha de la capacitación.';
        }
        if ($data['asunto'] === '') {
            $errors[] = 'Ingresa el asunto de la capacitación.';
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
            ['label' => 'Capacitaciones'],
        ]);

        view('rrhh/capacitaciones/index', [
            'layout'        => 'layout_with_topbar',
            'title'         => 'RRHH · Capacitaciones',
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
            'extraScripts'  => ['/js/rrhh-capacitaciones.js'],
        ]);
    }
}
