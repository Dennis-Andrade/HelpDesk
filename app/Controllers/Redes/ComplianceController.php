<?php
declare(strict_types=1);

namespace App\Controllers\Redes;

use App\Repositories\Redes\ComplianceRepository;
use App\Services\Redes\CronogramaService;
use App\Services\Shared\Breadcrumbs;
use App\Services\Shared\Pagination;
use App\Support\FileStorageHelper;
use App\Support\Logger;
use function view;
use function redirect;

final class ComplianceController
{
    private ComplianceRepository $repo;
    private FileStorageHelper $storage;
    private CronogramaService $cronograma;

    public function __construct(
        ?ComplianceRepository $repo = null,
        ?CronogramaService $cronograma = null
    ) {
        $this->repo = $repo ?? new ComplianceRepository();
        $storagePath = dirname(__DIR__, 3) . '/storage';
        $this->storage = new FileStorageHelper($storagePath);
        $this->cronograma = $cronograma ?? new CronogramaService();
    }

    public function index(): void
    {
        $filters = is_array($_GET) ? $_GET : [];
        $pager = Pagination::fromRequest($filters, 1, 10, 0);
        $pager->perPage = 10;
        $result = $this->repo->paginate($filters, $pager->page, $pager->perPage);

        $crumbs = Breadcrumbs::make([
            ['href' => '/redes', 'label' => 'Redes Sociales'],
            ['label' => 'Monitoreo PEPs'],
        ]);

        view('redes/compliance/index', [
            'layout'       => 'layout_with_topbar',
            'title'        => 'Monitoreo PEPs',
            'crumbs'       => $crumbs,
            'items'        => $result['items'],
            'total'        => $result['total'],
            'page'         => $result['page'],
            'perPage'      => $result['perPage'],
            'filters'      => $filters,
            'tipos'        => $this->getTiposRegistro(),
            'toast'        => $this->consumeToast(),
            'extraStyles'  => ['/css/redes_style/compliance-style.css'],
            'extraScripts' => [],
        ]);
    }

    public function createForm(): void
    {
        $crumbs = Breadcrumbs::make([
            ['href' => '/redes', 'label' => 'Redes Sociales'],
            ['href' => '/redes/compliance', 'label' => 'Monitoreo PEPs'],
            ['label' => 'Registrar'],
        ]);

        view('redes/compliance/create', [
            'layout'       => 'layout_with_topbar',
            'title'        => 'Registrar monitoreo PEPs',
            'crumbs'       => $crumbs,
            'tipos'        => $this->getTiposRegistro(),
            'action'       => '/redes/compliance',
            'toast'        => $this->consumeToast(),
            'extraStyles'  => ['/css/redes_style/compliance-style.css'],
            'extraScripts' => [],
        ]);
    }

    public function store(): void
    {
        $data = $this->parseFormData($_POST);
        $errors = $this->validate($data);

        $archivePath = null;
        $archivoNombre = null;

        if ($this->hasUploadedFile($_FILES['archivo_excel'] ?? null)) {
            $uploadResult = $this->handleFileUpload($_FILES['archivo_excel']);
            if ($uploadResult['error'] !== null) {
                $errors['archivo'] = $uploadResult['error'];
            } else {
                $archivePath = $uploadResult['path'];
                $archivoNombre = $uploadResult['nombre'];
                $data['archivo_path'] = $archivePath;
                $data['archivo_nombre'] = $archivoNombre;
            }
        }

        if (!empty($errors)) {
            if ($archivePath !== null) {
                $this->deleteFile($archivePath);
            }

            $this->setToast('error', implode(' ', $errors));
            redirect('/redes/compliance/crear');
            return;
        }

        $data['id_usuario'] = $this->currentUserId();

        try {
            $id = $this->repo->create($data);
            $this->cronograma->monitoreoCreado(
                $id,
                $data['tipo_registro'] ?? '',
                $data['fecha_registro'] ?? null,
                $data['cantidad_peps'] ?? 0,
                $this->currentUserId()
            );
        } catch (\Throwable $e) {
            if ($archivePath !== null) {
                $this->deleteFile($archivePath);
            }
            Logger::error($e, 'ComplianceController::store');
            $this->setToast('error', 'No se pudo guardar el registro');
            redirect('/redes/compliance/crear');
            return;
        }

        $this->setToast('success', 'Registro creado correctamente');
        redirect('/redes/compliance');
    }

    public function uploadExcel(): void
    {
        if (!$this->hasUploadedFile($_FILES['archivo_excel'] ?? null)) {
            $this->setToast('error', 'No se recibió ningún archivo');
            redirect('/redes/compliance');
            return;
        }

        $file = $_FILES['archivo_excel'];
        $uploadResult = $this->handleFileUpload($file);
        if ($uploadResult['error'] !== null) {
            $this->setToast('error', $uploadResult['error']);
            redirect('/redes/compliance');
            return;
        }

        try {
            $registro = [
                'fecha_registro' => date('Y-m-d'),
                'tipo_registro' => 'Carga semanal',
                'cantidad_peps' => 0,
                'cantidad_empresas_fantasma' => 0,
                'cantidad_homonimos' => 0,
                'observaciones' => 'Carga masiva desde Excel',
                'archivo_path' => $uploadResult['path'],
                'archivo_nombre' => $uploadResult['nombre'],
                'id_usuario' => $this->currentUserId(),
            ];

            $id = $this->repo->create($registro);
            $this->cronograma->monitoreoCreado(
                $id,
                $registro['tipo_registro'],
                $registro['fecha_registro'],
                $registro['cantidad_peps'],
                $this->currentUserId()
            );
            $this->setToast('success', 'Archivo Excel cargado correctamente');
        } catch (\Throwable $e) {
            $this->deleteFile($uploadResult['path']);
            Logger::error($e, 'ComplianceController::uploadExcel');
            $this->setToast('error', 'Error al procesar el archivo Excel');
        }

        redirect('/redes/compliance');
    }

    public function estadisticas(): void
    {
        $desde = isset($_GET['desde']) ? trim((string)$_GET['desde']) : date('Y-m-01');
        $hasta = isset($_GET['hasta']) ? trim((string)$_GET['hasta']) : date('Y-m-d');

        try {
            $stats = $this->repo->estadisticasPorPeriodo($desde, $hasta);
            $statsSemanal = $this->repo->estadisticasSemanales($desde, $hasta);
        } catch (\Throwable $e) {
            Logger::error($e, 'ComplianceController::estadisticas');
            $stats = [];
            $statsSemanal = [];
        }

        $crumbs = Breadcrumbs::make([
            ['href' => '/redes', 'label' => 'Redes Sociales'],
            ['href' => '/redes/compliance', 'label' => 'Monitoreo PEPs'],
            ['label' => 'Estadísticas'],
        ]);

        view('redes/compliance/estadisticas', [
            'layout'       => 'layout_with_topbar',
            'title'        => 'Estadísticas de Monitoreo PEPs',
            'crumbs'       => $crumbs,
            'stats'        => $stats,
            'statsSemanal' => $statsSemanal,
            'desde'        => $desde,
            'hasta'        => $hasta,
            'toast'        => $this->consumeToast(),
            'extraStyles'  => ['/css/redes_style/compliance-style.css'],
            'extraScripts' => [],
        ]);
    }

    public function exportar(): void
    {
        $filters = is_array($_GET) ? $_GET : [];

        try {
            $data = $this->repo->exportar($filters);
        } catch (\Throwable $e) {
            Logger::error($e, 'ComplianceController::exportar');
            $this->setToast('error', 'Error al exportar datos');
            redirect('/redes/compliance');
            return;
        }

        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="compliance_export_' . date('Y-m-d') . '.csv"');
        echo "\xEF\xBB\xBF";

        $out = fopen('php://output', 'w');
        if ($out === false) {
            return;
        }

        fputcsv($out, ['ID', 'Fecha', 'Tipo', 'PEPs', 'Empresas fantasma', 'Homónimos', 'Observaciones', 'Archivo']);

        foreach ($data as $row) {
            fputcsv($out, [
                $row['id'] ?? '',
                $row['fecha'] ?? '',
                $row['tipo'] ?? '',
                $row['cantidad_peps'] ?? '',
                $row['cantidad_empresas_fantasma'] ?? '',
                $row['cantidad_homonimos'] ?? '',
                $row['observaciones'] ?? '',
                $row['archivo'] ?? '',
            ]);
        }

        fclose($out);
        exit;
    }

    public function editForm(): void
    {
        $id = (int)($_GET['id'] ?? 0);
        if ($id < 1) {
            redirect('/redes/compliance');
            return;
        }

        try {
            $item = $this->repo->find($id);
        } catch (\Throwable $e) {
            $this->setToast('error', 'No se pudo cargar el registro.');
            redirect('/redes/compliance');
            return;
        }

        if ($item === null) {
            $this->setToast('error', 'Registro no encontrado.');
            redirect('/redes/compliance');
            return;
        }

        $crumbs = Breadcrumbs::make([
            ['href' => '/redes', 'label' => 'Redes Sociales'],
            ['href' => '/redes/compliance', 'label' => 'Monitoreo PEPs'],
            ['label' => 'Editar'],
        ]);

        view('redes/compliance/edit', [
            'layout'       => 'layout_with_topbar',
            'title'        => 'Editar monitoreo PEPs',
            'crumbs'       => $crumbs,
            'item'         => $item,
            'tipos'        => $this->getTiposRegistro(),
            'action'       => '/redes/compliance/' . $id,
            'toast'        => $this->consumeToast(),
            'extraStyles'  => ['/css/redes_style/compliance-style.css'],
            'extraScripts' => [],
        ]);
    }

    public function update(int $id): void
    {
        if ($id < 1) {
            redirect('/redes/compliance');
            return;
        }

        $existing = $this->repo->find($id);
        if ($existing === null) {
            $this->setToast('error', 'Registro no encontrado.');
            redirect('/redes/compliance');
            return;
        }

        $data = $this->parseFormData($_POST);
        $errors = $this->validate($data);

        $archivePath = $existing['archivo_path'] ?? null;
        $archivoNombre = $existing['archivo_nombre'] ?? null;
        $newArchivePath = null;

        if ($this->hasUploadedFile($_FILES['archivo_excel'] ?? null)) {
            $uploadResult = $this->handleFileUpload($_FILES['archivo_excel']);
            if ($uploadResult['error'] !== null) {
                $errors['archivo'] = $uploadResult['error'];
            } else {
                $archivePath = $uploadResult['path'];
                $archivoNombre = $uploadResult['nombre'];
                $newArchivePath = $archivePath;
                $data['archivo_path'] = $archivePath;
                $data['archivo_nombre'] = $archivoNombre;
            }
        } else {
            $data['archivo_path'] = $archivePath;
            $data['archivo_nombre'] = $archivoNombre;
        }

        if (!empty($errors)) {
            if ($newArchivePath !== null) {
                $this->deleteFile($newArchivePath);
            }
            $this->setToast('error', implode(' ', $errors));
            redirect('/redes/compliance/editar?id=' . $id);
            return;
        }

        try {
            $this->repo->update($id, $data);
            if (!empty($existing['archivo_path']) && $existing['archivo_path'] !== $archivePath) {
                $this->deleteFile((string)$existing['archivo_path']);
            }
            $this->cronograma->monitoreoActualizado(
                $id,
                $data['tipo_registro'] ?? '',
                $data['fecha_registro'] ?? null,
                $data['cantidad_peps'] ?? 0,
                $this->currentUserId()
            );
        } catch (\Throwable $e) {
            if ($archivePath !== null && $archivePath !== ($existing['archivo_path'] ?? null)) {
                $this->deleteFile((string)$archivePath);
            }
            Logger::error($e, 'ComplianceController::update');
            $this->setToast('error', 'No se pudo actualizar el registro');
            redirect('/redes/compliance/editar?id=' . $id);
            return;
        }

        $this->setToast('success', 'Registro actualizado correctamente');
        redirect('/redes/compliance');
    }

    public function delete(): void
    {
        $id = (int)($_POST['id'] ?? 0);
        if ($id < 1) {
            redirect('/redes/compliance');
            return;
        }

        $existing = $this->repo->find($id);
        if ($existing === null) {
            $this->setToast('error', 'Registro no encontrado.');
            redirect('/redes/compliance');
            return;
        }

        try {
            $this->repo->delete($id);
            if (!empty($existing['archivo_path'])) {
                $this->deleteFile((string)$existing['archivo_path']);
            }
            $this->cronograma->monitoreoEliminado(
                $id,
                (string)($existing['tipo_registro'] ?? ''),
                (string)($existing['fecha_registro'] ?? ''),
                (int)($existing['cantidad_peps'] ?? 0),
                $this->currentUserId()
            );
        } catch (\Throwable $e) {
            Logger::error($e, 'ComplianceController::delete');
            $this->setToast('error', 'No se pudo eliminar el registro');
            redirect('/redes/compliance');
            return;
        }

        $this->setToast('success', 'Registro eliminado correctamente');
        redirect('/redes/compliance');
    }

    public function download(int $id): void
    {
        if ($id < 1) {
            redirect('/redes/compliance');
            return;
        }

        $item = $this->repo->find($id);
        if ($item === null || empty($item['archivo_path'])) {
            $this->setToast('error', 'Archivo no disponible.');
            redirect('/redes/compliance');
            return;
        }

        $relativePath = (string)$item['archivo_path'];
        if (!$this->storage->exists($relativePath)) {
            $this->setToast('error', 'Archivo no encontrado.');
            redirect('/redes/compliance');
            return;
        }

        $fullPath = $this->storage->getFullPath($relativePath);
        $fileName = !empty($item['archivo_nombre']) ? (string)$item['archivo_nombre'] : basename($fullPath);
        $mime = function_exists('mime_content_type') ? mime_content_type($fullPath) : null;
        $mime = $mime !== false && $mime !== null ? $mime : 'application/octet-stream';

        header('Content-Type: ' . $mime);
        header('Content-Disposition: attachment; filename="' . $fileName . '"');
        header('Content-Length: ' . filesize($fullPath));
        readfile($fullPath);
        exit;
    }

    private function parseFormData(array $post): array
    {
        return [
            'fecha_registro' => isset($post['fecha_registro']) ? trim((string)$post['fecha_registro']) : date('Y-m-d'),
            'tipo_registro' => isset($post['tipo_registro']) ? trim((string)$post['tipo_registro']) : '',
            'cantidad_peps' => isset($post['cantidad_peps']) ? (int)$post['cantidad_peps'] : 0,
            'cantidad_empresas_fantasma' => isset($post['cantidad_empresas_fantasma']) ? (int)$post['cantidad_empresas_fantasma'] : 0,
            'cantidad_homonimos' => isset($post['cantidad_homonimos']) ? (int)$post['cantidad_homonimos'] : 0,
            'observaciones' => isset($post['observaciones']) ? trim((string)$post['observaciones']) : '',
        ];
    }

    private function validate(array $data): array
    {
        $errors = [];

        if ($data['tipo_registro'] === '') {
            $errors['tipo_registro'] = 'El tipo de registro es obligatorio';
        }

        if ($data['cantidad_peps'] < 0 || $data['cantidad_empresas_fantasma'] < 0 || $data['cantidad_homonimos'] < 0) {
            $errors['cantidad'] = 'Las cantidades no pueden ser negativas';
        }

        return $errors;
    }

    private function hasUploadedFile(?array $file): bool
    {
        if ($file === null) {
            return false;
        }
        $error = isset($file['error']) ? (int)$file['error'] : UPLOAD_ERR_NO_FILE;
        return $error !== UPLOAD_ERR_NO_FILE;
    }

    private function handleFileUpload(array $file): array
    {
        $error = isset($file['error']) ? (int)$file['error'] : UPLOAD_ERR_NO_FILE;
        if ($error !== UPLOAD_ERR_OK) {
            return ['path' => null, 'nombre' => null, 'error' => 'Error al subir el archivo'];
        }

        $size = isset($file['size']) ? (int)$file['size'] : 0;
        if ($size > 52428800) {
            return ['path' => null, 'nombre' => null, 'error' => 'El archivo supera el maximo permitido de 50 MB'];
        }

        $tmpPath = $file['tmp_name'] ?? '';
        $originalName = $file['name'] ?? '';
        if ($tmpPath === '' || $originalName === '') {
            return ['path' => null, 'nombre' => null, 'error' => 'Archivo inválido'];
        }
        $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        if (!in_array($ext, ['xlsx', 'xls'], true)) {
            return ['path' => null, 'nombre' => null, 'error' => 'Solo se permiten archivos Excel (.xlsx, .xls)'];
        }
        try {
            $relativePath = $this->storage->store($file, 'redes', 'compliance', null);
        } catch (\Throwable $e) {
            return ['path' => null, 'nombre' => null, 'error' => 'No se pudo guardar el archivo'];
        }

        return ['path' => $relativePath, 'nombre' => $originalName, 'error' => null];
    }

    private function deleteFile(string $relativePath): void
    {
        $this->storage->delete($relativePath);
    }

    private function getTiposRegistro(): array
    {
        return [
            'Carga semanal',
            'Registro diario',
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
