<?php
declare(strict_types=1);

namespace App\Support;

use RuntimeException;

final class ContratoStorage
{
    private string $storagePath;
    private const MAX_FILE_SIZE = 20971520;     private const ALLOWED_TYPES = ['application/pdf', 'image/jpeg', 'image/png', 'image/jpg'];
    private const ALLOWED_EXTENSIONS = ['pdf', 'jpg', 'jpeg', 'png'];

    public function __construct(?string $storagePath = null)
    {
        $this->storagePath = $storagePath ?? dirname(__DIR__, 2) . '/storage/contratos';

        if (!is_dir($this->storagePath)) {
            if (!mkdir($this->storagePath, 0755, true)) {
                throw new RuntimeException('No se pudo crear el directorio de contratos.');
            }
        }
    }

    public function store(array $file): string
    {
        if (!isset($file['error']) || $file['error'] !== UPLOAD_ERR_OK) {
            throw new RuntimeException('Error al subir el archivo del contrato.');
        }

        if (!isset($file['size']) || $file['size'] > self::MAX_FILE_SIZE) {
            throw new RuntimeException('El archivo del contrato excede el tamaño máximo permitido (10MB).');
        }

        if (!isset($file['type']) || !in_array($file['type'], self::ALLOWED_TYPES, true)) {
            throw new RuntimeException('Tipo de archivo no permitido. Solo se permiten PDF, JPG y PNG.');
        }

        $extension = $this->getExtension($file['name'] ?? '');
        if (!in_array(strtolower($extension), self::ALLOWED_EXTENSIONS, true)) {
            throw new RuntimeException('Extensión de archivo no permitida.');
        }

        $filename = $this->generateFilename($extension);
        $destination = $this->storagePath . '/' . $filename;

        if (!move_uploaded_file($file['tmp_name'], $destination)) {
            throw new RuntimeException('No se pudo guardar el archivo del contrato.');
        }

        chmod($destination, 0644);

        return 'contratos/' . $filename;
    }

    public function delete(string $relativePath): bool
    {
        if ($relativePath === '') {
            return false;
        }

        $fullPath = dirname(__DIR__, 2) . '/storage/' . $relativePath;

        if (!file_exists($fullPath)) {
            return false;
        }

        return unlink($fullPath);
    }

    public function exists(string $relativePath): bool
    {
        if ($relativePath === '') {
            return false;
        }

        $fullPath = dirname(__DIR__, 2) . '/storage/' . $relativePath;
        return file_exists($fullPath);
    }

    private function generateFilename(string $extension): string
    {
        $timestamp = time();
        $random = bin2hex(random_bytes(8));
        return sprintf('contrato_%d_%s.%s', $timestamp, $random, $extension);
    }

    private function getExtension(string $filename): string
    {
        $parts = explode('.', $filename);
        return count($parts) > 1 ? end($parts) : '';
    }
}
