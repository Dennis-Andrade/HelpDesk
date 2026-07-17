<?php
declare(strict_types=1);

namespace App\Support\Storage;

use RuntimeException;

final class LocalCompressedStorage implements StorageInterface
{
    private string $basePath;
    private int $compressionLevel;
    private array $compressibleMimes;

    public function __construct(
        string $basePath,
        int $compressionLevel = 6,
        array $compressibleMimes = []
    ) {
        $this->basePath = rtrim($basePath, '/');
        $this->compressionLevel = max(1, min(9, $compressionLevel));
        $this->compressibleMimes = $compressibleMimes ?: [
            'application/pdf',
            'text/plain',
            'text/csv',
            'application/json',
            'application/xml',
        ];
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

        $mime = $this->detectMime($sourcePath);
        $shouldCompress = in_array($mime, $this->compressibleMimes, true);
        $finalFilename = $shouldCompress ? $filename . '.gz' : $filename;
        $targetPath = $targetDir . '/' . $finalFilename;

        if ($shouldCompress) {
            $this->compressFile($sourcePath, $targetPath);
        } else {
            if (!copy($sourcePath, $targetPath)) {
                throw new RuntimeException('No se pudo copiar el archivo');
            }
        }

        chmod($targetPath, 0664);

        return trim($directory, '/') . '/' . $finalFilename;
    }

    public function retrieve(string $path): ?string
    {
        $fullPath = $this->basePath . '/' . ltrim($path, '/');

        if (!file_exists($fullPath)) {
            return null;
        }

        if (substr($fullPath, -3) === '.gz') {
            return $this->decompressFile($fullPath);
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

    private function compressFile(string $source, string $target): void
    {
        $sourceHandle = fopen($source, 'rb');
        if ($sourceHandle === false) {
            throw new RuntimeException('No se pudo abrir el archivo origen para comprimir');
        }

        $targetHandle = gzopen($target, 'wb' . $this->compressionLevel);
        if ($targetHandle === false) {
            fclose($sourceHandle);
            throw new RuntimeException('No se pudo crear el archivo comprimido');
        }

        while (!feof($sourceHandle)) {
            $chunk = fread($sourceHandle, 8192);
            if ($chunk === false) {
                break;
            }
            gzwrite($targetHandle, $chunk);
        }

        fclose($sourceHandle);
        gzclose($targetHandle);
    }

    private function decompressFile(string $path): ?string
    {
        $handle = gzopen($path, 'rb');
        if ($handle === false) {
            return null;
        }

        $content = '';
        while (!gzeof($handle)) {
            $chunk = gzread($handle, 8192);
            if ($chunk === false) {
                break;
            }
            $content .= $chunk;
        }

        gzclose($handle);
        return $content;
    }

    private function detectMime(string $path): string
    {
        if (!function_exists('finfo_open')) {
            return 'application/octet-stream';
        }

        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        if ($finfo === false) {
            return 'application/octet-stream';
        }

        $mime = finfo_file($finfo, $path);
        finfo_close($finfo);

        return $mime !== false ? $mime : 'application/octet-stream';
    }
}
