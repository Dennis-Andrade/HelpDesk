<?php
declare(strict_types=1);
namespace App\Services\Comercial;
use App\Support\FileStorageHelper;
use RuntimeException;
final class ProspectoArchivoService
{
    private FileStorageHelper $storage;
    public function __construct(?FileStorageHelper $storage = null)
    {
        $storagePath = realpath(__DIR__ . '/../../../storage') ?: (__DIR__ . '/../../../storage');
        $this->storage = $storage ?? new FileStorageHelper($storagePath);
    }
    public function guardar($file): array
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
        $mime = null;
        if (function_exists('finfo_open')) {
            $finfo = finfo_open(\FILEINFO_MIME_TYPE);
            if ($finfo !== false) {
                $mime = finfo_file($finfo, $tmp) ?: null;
                finfo_close($finfo);
            }
        }
        try {
            $relative = $this->storage->store($file, 'comercial', 'prospectos', null);
        } catch (RuntimeException $e) {
            return ['path' => null, 'nombre' => null, 'tipo' => null, 'error' => $e->getMessage()];
        }
        return [
            'path' => $relative,
            'nombre' => isset($file['name']) ? (string)$file['name'] : basename($relative),
            'tipo' => $mime,
            'error' => null,
        ];
    }
    public function hayArchivo($file): bool
    {
        return is_array($file) && ($file['error'] ?? \UPLOAD_ERR_NO_FILE) !== \UPLOAD_ERR_NO_FILE;
    }
}