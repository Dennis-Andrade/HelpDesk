<?php
declare(strict_types=1);

namespace App\Support;

use RuntimeException;

final class FileStorageHelper
{
    private const ALLOWED_EXTENSIONS = [
        'pdf', 'doc', 'docx', 'xls', 'xlsx',
        'jpg', 'jpeg', 'png', 'gif',
        'txt', 'csv', 'zip', 'rar'
    ];

    private const MAX_FILE_SIZE = 20971520; 
    private string $baseStoragePath;

    public function __construct(string $baseStoragePath)
    {
        $this->baseStoragePath = rtrim($baseStoragePath, '/');
    }

    public function store(array $fileData, string $module, string $subdir, ?int $entityId = null): string
    {
        $this->validateFileData($fileData);
        $this->validateFileSize($fileData);
        $this->validateFileExtension($fileData);

        $targetDir = $this->buildTargetDirectory($module, $subdir, $entityId);
        $this->ensureDirectoryExists($targetDir);

        $safeName = $this->generateSafeFileName($fileData['name']);
        $targetPath = $targetDir . '/' . $safeName;

        if (!move_uploaded_file($fileData['tmp_name'], $targetPath)) {
            throw new RuntimeException('No se pudo guardar el archivo en el servidor.');
        }

        chmod($targetPath, 0644);

        return $this->getRelativePath($targetPath);
    }

    public function delete(string $relativePath): bool
    {
        if ($relativePath === '') {
            return false;
        }

        $fullPath = $this->baseStoragePath . '/' . ltrim($relativePath, '/');

        if (!is_file($fullPath)) {
            return false;
        }

        return unlink($fullPath);
    }

    public function exists(string $relativePath): bool
    {
        if ($relativePath === '') {
            return false;
        }

        $fullPath = $this->baseStoragePath . '/' . ltrim($relativePath, '/');
        return is_file($fullPath);
    }

    public function getFullPath(string $relativePath): string
    {
        return $this->baseStoragePath . '/' . ltrim($relativePath, '/');
    }

    private function validateFileData(array $fileData): void
    {
        if (!isset($fileData['error'], $fileData['tmp_name'], $fileData['name'], $fileData['size'])) {
            throw new RuntimeException('Datos de archivo inválidos.');
        }

        if ($fileData['error'] !== UPLOAD_ERR_OK) {
            throw new RuntimeException($this->getUploadErrorMessage($fileData['error']));
        }

        if (!is_uploaded_file($fileData['tmp_name'])) {
            throw new RuntimeException('El archivo no fue subido correctamente.');
        }
    }

    private function validateFileSize(array $fileData): void
    {
        $size = (int)$fileData['size'];

        if ($size <= 0) {
            throw new RuntimeException('El archivo está vacío.');
        }

        if ($size > self::MAX_FILE_SIZE) {
            $maxMB = self::MAX_FILE_SIZE / 1048576;
            throw new RuntimeException(sprintf('El archivo excede el tamaño máximo permitido de %.1f MB.', $maxMB));
        }
    }

    private function validateFileExtension(array $fileData): void
    {
        $fileName = (string)$fileData['name'];
        $extension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

        if (!in_array($extension, self::ALLOWED_EXTENSIONS, true)) {
            throw new RuntimeException(
                'Tipo de archivo no permitido. Extensiones válidas: ' . implode(', ', self::ALLOWED_EXTENSIONS)
            );
        }
    }

    private function buildTargetDirectory(string $module, string $subdir, ?int $entityId): string
    {
        $year = date('Y');
        $month = date('m');

        $path = $this->baseStoragePath . '/' . $module . '/' . $subdir . '/' . $year . '/' . $month;

        if ($entityId !== null && $entityId > 0) {
            $path .= '/' . $entityId;
        }

        return $path;
    }

    private function ensureDirectoryExists(string $directory): void
    {
        if (is_dir($directory)) {
            return;
        }

        if (!mkdir($directory, 0755, true) && !is_dir($directory)) {
            throw new RuntimeException('No se pudo crear el directorio de almacenamiento.');
        }
    }

    private function generateSafeFileName(string $originalName): string
    {
        $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        $baseName = pathinfo($originalName, PATHINFO_FILENAME);

        $baseName = preg_replace('/[^a-zA-Z0-9_-]/', '_', $baseName);
        $baseName = substr($baseName, 0, 50);

        $timestamp = date('YmdHis');
        $hash = substr(md5(uniqid((string)mt_rand(), true)), 0, 8);

        return $baseName . '_' . $timestamp . '_' . $hash . '.' . $extension;
    }

    private function getRelativePath(string $fullPath): string
    {
        return str_replace($this->baseStoragePath . '/', '', $fullPath);
    }

    private function getUploadErrorMessage(int $errorCode): string
    {
        switch ($errorCode) {
            case UPLOAD_ERR_INI_SIZE:
            case UPLOAD_ERR_FORM_SIZE:
                return 'El archivo excede el tamaño máximo permitido.';
            case UPLOAD_ERR_PARTIAL:
                return 'El archivo se subió parcialmente.';
            case UPLOAD_ERR_NO_FILE:
                return 'No se seleccionó ningún archivo.';
            case UPLOAD_ERR_NO_TMP_DIR:
                return 'Falta el directorio temporal.';
            case UPLOAD_ERR_CANT_WRITE:
                return 'Error al escribir el archivo en disco.';
            case UPLOAD_ERR_EXTENSION:
                return 'La subida fue detenida por una extensión de PHP.';
            default:
                return 'Error desconocido al subir el archivo.';
        }
    }

    public function cleanOldFiles(string $module, string $subdir, int $daysOld = 365): int
    {
        $targetDir = $this->baseStoragePath . '/' . $module . '/' . $subdir;

        if (!is_dir($targetDir)) {
            return 0;
        }

        $cutoffTime = time() - ($daysOld * 86400);
        $deletedCount = 0;

        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($targetDir, \RecursiveDirectoryIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST
        );

        foreach ($iterator as $file) {
            if (!$file->isFile()) {
                continue;
            }

            if ($file->getMTime() < $cutoffTime) {
                if (unlink($file->getPathname())) {
                    $deletedCount++;
                }
            }
        }

        return $deletedCount;
    }
}
