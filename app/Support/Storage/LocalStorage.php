<?php
declare(strict_types=1);

namespace App\Support\Storage;

use RuntimeException;

final class LocalStorage implements StorageInterface
{
    private string $basePath;

    public function __construct(string $basePath)
    {
        $this->basePath = rtrim($basePath, '/');
    }

    public function store(string $sourcePath, string $directory, string $filename): string
    {
        if (!file_exists($sourcePath)) {
            throw new RuntimeException('Archivo origen no existe');
        }

        $targetDir = $this->basePath . '/' . trim($directory, '/');
        if (!is_dir($targetDir) && !mkdir($targetDir, 0775, true) && !is_dir($targetDir)) {
            throw new RuntimeException('No se pudo crear el directorio de almacenamiento');
        }

        $targetPath = $targetDir . '/' . $filename;

        if (!copy($sourcePath, $targetPath)) {
            throw new RuntimeException('No se pudo copiar el archivo');
        }

        chmod($targetPath, 0664);

        return trim($directory, '/') . '/' . $filename;
    }

    public function retrieve(string $path): ?string
    {
        $fullPath = $this->basePath . '/' . ltrim($path, '/');

        if (!file_exists($fullPath)) {
            return null;
        }

        $content = file_get_contents($fullPath);
        return $content !== false ? $content : null;
    }

    public function delete(string $path): bool
    {
        $fullPath = $this->basePath . '/' . ltrim($path, '/');

        if (!file_exists($fullPath)) {
            return false;
        }

        return unlink($fullPath);
    }

    public function exists(string $path): bool
    {
        $fullPath = $this->basePath . '/' . ltrim($path, '/');
        return file_exists($fullPath);
    }

    public function url(string $path): string
    {
        return '/storage/' . ltrim($path, '/');
    }

    public function size(string $path): int
    {
        $fullPath = $this->basePath . '/' . ltrim($path, '/');

        if (!file_exists($fullPath)) {
            return 0;
        }

        $size = filesize($fullPath);
        return $size !== false ? $size : 0;
    }
}
