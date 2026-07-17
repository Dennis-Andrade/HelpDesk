<?php
declare(strict_types=1);

namespace App\Controllers\RRHH;

use App\Controllers\Shared\BaseTicketController;
use App\Repositories\RRHH\TicketRepository;
use App\Repositories\RRHH\SeguimientoRepository;
use App\Services\RRHH\TicketExportService;
use RuntimeException;
use function redirect;

final class TicketsController extends BaseTicketController
{
    private const DEPARTAMENTO_ID = 0;

    public function __construct(
        ?TicketRepository $repo = null,
        ?TicketExportService $exporter = null,
        ?SeguimientoRepository $seguimientos = null
    ) {
        $this->repo = $repo ?? new TicketRepository();
        $this->exporter = $exporter ?? new TicketExportService($this->repo);
        $this->seguimientos = $seguimientos ?? new SeguimientoRepository();
    }

    protected function getModuleName(): string
    {
        return 'RRHH';
    }

    protected function getModuleRoute(): string
    {
        return '/rrhh';
    }

    protected function getViewPath(): string
    {
        return 'rrhh/tickets';
    }

    protected function getTitleSingular(): string
    {
        return 'Solicitud RRHH';
    }

    protected function getTitlePlural(): string
    {
        return 'Solicitudes RRHH';
    }

    protected function getDepartamentoId(): int
    {
        return self::DEPARTAMENTO_ID;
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

        $attachment = $this->handleAttachment($_FILES['adjunto'] ?? null);
        if ($attachment['error'] !== null) {
            $this->setToast('error', $attachment['error']);
            redirect($this->getModuleRoute() . '/tickets/crear');
            return;
        }

        $data['archivo_path'] = $attachment['path'];
        $data['archivo_nombre'] = $attachment['nombre'];
        $data['archivo_tipo'] = $attachment['tipo'];

        $destinoDepto = isset($data['destino_departamento_id']) ? (int)$data['destino_departamento_id'] : 0;
        $shouldForward = $destinoDepto > 0 && $destinoDepto !== $this->getDepartamentoId();
        $toastVariant = 'success';
        $toastMessage = 'Ticket registrado correctamente.';

        try {
            $this->repo->create($data);
        } catch (RuntimeException $e) {
            $this->setToast('error', $e->getMessage());
            redirect($this->getModuleRoute() . '/tickets/crear');
            return;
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

        $attachment = $this->handleAttachment($_FILES['adjunto'] ?? null);
        if ($attachment['error'] !== null) {
            $this->setToast('error', $attachment['error']);
            redirect($this->getModuleRoute() . '/tickets/editar?id=' . $id);
            return;
        }

        if ($attachment['path'] !== null) {
            $data['archivo_path'] = $attachment['path'];
            $data['archivo_nombre'] = $attachment['nombre'];
            $data['archivo_tipo'] = $attachment['tipo'];
        } else {
            $data['archivo_path'] = $registroActual['archivo_path'] ?? null;
            $data['archivo_nombre'] = $registroActual['archivo_nombre'] ?? null;
            $data['archivo_tipo'] = $registroActual['archivo_tipo'] ?? null;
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
            return ['path' => null, 'nombre' => null, 'tipo' => null, 'error' => 'Archivo invalido.'];
        }

        $size = isset($file['size']) ? (int)$file['size'] : 0;
        if ($size > 8 * 1024 * 1024) {
            return ['path' => null, 'nombre' => null, 'tipo' => null, 'error' => 'El adjunto supera el limite de 8 MB.'];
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

        $targetDir = $this->ticketStorageDir();
        if (!is_dir($targetDir) && !mkdir($targetDir, 0775, true) && !is_dir($targetDir)) {
            return ['path' => null, 'nombre' => null, 'tipo' => null, 'error' => 'No se pudo preparar la carpeta para adjuntos.'];
        }

        $extension = strtolower((string)pathinfo($file['name'] ?? '', PATHINFO_EXTENSION));
        try {
            $randomSuffix = bin2hex(random_bytes(4));
        } catch (\Exception $e) {
            $randomSuffix = substr(str_shuffle('abcdef0123456789'), 0, 8);
        }
        $basename = 'rrhh_' . date('YmdHis') . '_' . $randomSuffix;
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

    protected function ticketStorageDir(): string
    {
        $root = realpath(__DIR__ . '/../../../storage') ?: (__DIR__ . '/../../../storage');
        $normalized = rtrim(str_replace('\\', '/', $root), '/');
        $year = date('Y');
        $month = date('m');
        return $normalized . '/rrhh/tickets/' . $year . '/' . $month;
    }

    protected function relativeStoragePath(string $absolutePath): string
    {
        $storageRoot = realpath(__DIR__ . '/../../../storage') ?: (__DIR__ . '/../../../storage');
        $normalizedRoot = rtrim(str_replace('\\', '/', $storageRoot), '/');
        $fullPath = str_replace('\\', '/', realpath($absolutePath) ?: $absolutePath);
        if (strpos($fullPath, $normalizedRoot) === 0) {
            return ltrim(substr($fullPath, strlen($normalizedRoot)), '/');
        }

        return 'rrhh/tickets/' . basename($absolutePath);
    }
}
