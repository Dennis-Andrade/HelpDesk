<?php
declare(strict_types=1);

namespace App\Services\Shared;

use App\Repositories\Shared\FileRepository;
use RuntimeException;

final class FileService
{
    private const ALLOWED_EXTENSIONS = [
        'pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx',
        'jpg', 'jpeg', 'png', 'gif', 'webp', 'svg',
        'txt', 'csv', 'xml', 'json',
        'zip', 'rar', '7z',
        'mp4', 'avi', 'mov',
        'mp3', 'wav'
    ];

    private const MAX_FILE_SIZE = 20971520;

    private FileRepository $repository;
    private string $baseStoragePath;

    public function __construct(?FileRepository $repository = null)
    {
        $this->repository = $repository ?? new FileRepository();
        $this->baseStoragePath = rtrim(dirname(__DIR__, 3) . '/storage', '/');
    }

    public function guardar(
        array $fileData,
        string $modulo,
        string $submodulo,
        string $tipoEntidad,
        int $idEntidad,
        ?int $usuarioId = null,
        ?string $descripcion = null
    ): array {
        $this->validarArchivo($fileData);

        $hash = $this->calcularHash($fileData['tmp_name']);

        $duplicado = $this->repository->verificarDuplicado($hash);
        if ($duplicado !== null) {
            $rutaRelativa = isset($duplicado['ruta_relativa']) ? (string)$duplicado['ruta_relativa'] : '';
            $nombreAlmacenado = isset($duplicado['nombre_almacenado']) ? (string)$duplicado['nombre_almacenado'] : '';
            $dupModulo = isset($duplicado['modulo']) ? (string)$duplicado['modulo'] : '';
            $dupSubmodulo = isset($duplicado['submodulo']) ? (string)$duplicado['submodulo'] : '';
            $fullPath = $rutaRelativa !== '' ? $this->baseStoragePath . '/' . ltrim($rutaRelativa, '/') : '';
            $puedeReusar = $rutaRelativa !== ''
                && $nombreAlmacenado !== ''
                && $dupModulo === $modulo
                && $dupSubmodulo === $submodulo
                && is_file($fullPath);
            if ($puedeReusar) {
                $extension = isset($duplicado['extension']) && $duplicado['extension'] !== ''
                    ? (string)$duplicado['extension']
                    : strtolower(pathinfo($fileData['name'], PATHINFO_EXTENSION));
                $mime = isset($duplicado['mime_type']) && $duplicado['mime_type'] !== ''
                    ? (string)$duplicado['mime_type']
                    : ($fileData['type'] ?? 'application/octet-stream');
                $tamano = isset($duplicado['tamano_bytes']) && (int)$duplicado['tamano_bytes'] > 0
                    ? (int)$duplicado['tamano_bytes']
                    : (int)$fileData['size'];
                $idArchivo = $this->repository->guardar([
                    'modulo' => $modulo,
                    'submodulo' => $submodulo,
                    'tipo_entidad' => $tipoEntidad,
                    'id_entidad' => $idEntidad,
                    'nombre_original' => $fileData['name'],
                    'nombre_almacenado' => $nombreAlmacenado,
                    'ruta_relativa' => $rutaRelativa,
                    'extension' => $extension,
                    'mime_type' => $mime,
                    'tamano_bytes' => $tamano,
                    'hash_archivo' => $hash,
                    'descripcion' => $descripcion,
                    'usuario_id' => $usuarioId
                ]);
                return [
                    'success' => true,
                    'id_archivo' => $idArchivo,
                    'ruta_relativa' => $rutaRelativa,
                    'duplicado' => true,
                    'mensaje' => 'Archivo duplicado detectado. Se registró para la entidad solicitada.'
                ];
            }
        }

        $targetDir = $this->construirDirectorio($modulo, $submodulo, $idEntidad);
        $this->asegurarDirectorio($targetDir);

        $nombreAlmacenado = $this->generarNombreSeguro($fileData['name']);
        $targetPath = $targetDir . '/' . $nombreAlmacenado;

        if (!move_uploaded_file($fileData['tmp_name'], $targetPath)) {
            throw new RuntimeException('No se pudo guardar el archivo en el servidor.');
        }

        @chmod($targetPath, 0644);

        $rutaRelativa = $this->obtenerRutaRelativa($targetPath);
        $extension = strtolower(pathinfo($fileData['name'], PATHINFO_EXTENSION));

        $idArchivo = $this->repository->guardar([
            'modulo' => $modulo,
            'submodulo' => $submodulo,
            'tipo_entidad' => $tipoEntidad,
            'id_entidad' => $idEntidad,
            'nombre_original' => $fileData['name'],
            'nombre_almacenado' => $nombreAlmacenado,
            'ruta_relativa' => $rutaRelativa,
            'extension' => $extension,
            'mime_type' => $fileData['type'] ?? 'application/octet-stream',
            'tamano_bytes' => (int)$fileData['size'],
            'hash_archivo' => $hash,
            'descripcion' => $descripcion,
            'usuario_id' => $usuarioId
        ]);

        return [
            'success' => true,
            'id_archivo' => $idArchivo,
            'ruta_relativa' => $rutaRelativa,
            'duplicado' => false,
            'mensaje' => 'Archivo guardado exitosamente.'
        ];
    }

    public function obtenerPorId(int $idArchivo): ?array
    {
        return $this->repository->buscarPorId($idArchivo);
    }

    public function obtenerPorEntidad(string $tipoEntidad, int $idEntidad): array
    {
        return $this->repository->buscarPorEntidad($tipoEntidad, $idEntidad);
    }

    public function eliminar(int $idArchivo, bool $fisico = false): bool
    {
        if ($fisico) {
            $ruta = $this->repository->obtenerRutaPorId($idArchivo);
            if ($ruta !== null) {
                $fullPath = $this->baseStoragePath . '/' . ltrim($ruta, '/');
                if (is_file($fullPath)) {
                    @unlink($fullPath);
                }
            }
            return $this->repository->eliminarFisico($idArchivo);
        }

        return $this->repository->eliminarLogico($idArchivo);
    }

    public function descargar(int $idArchivo): array
    {
        $archivo = $this->repository->buscarPorId($idArchivo);

        if ($archivo === null) {
            throw new RuntimeException('Archivo no encontrado.');
        }

        $fullPath = $this->baseStoragePath . '/' . ltrim($archivo['ruta_relativa'], '/');

        if (!is_file($fullPath)) {
            throw new RuntimeException('El archivo físico no existe en el servidor.');
        }

        return [
            'path' => $fullPath,
            'nombre' => $archivo['nombre_original'],
            'mime_type' => $archivo['mime_type'],
            'tamano' => (int)$archivo['tamano_bytes']
        ];
    }

    public function limpiarArchivosHuerfanos(string $modulo, string $submodulo): array
    {
        $archivosDb = $this->repository->buscarPorModulo($modulo, $submodulo);
        $rutasDb = array_column($archivosDb, 'ruta_relativa');

        $directorioFisico = $this->baseStoragePath . '/' . $modulo . '/' . $submodulo;

        if (!is_dir($directorioFisico)) {
            return ['eliminados' => 0, 'errores' => 0];
        }

        $eliminados = 0;
        $errores = 0;

        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($directorioFisico, \RecursiveDirectoryIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST
        );

        foreach ($iterator as $file) {
            if (!$file->isFile()) {
                continue;
            }

            $rutaRelativa = $this->obtenerRutaRelativa($file->getPathname());

            if (!in_array($rutaRelativa, $rutasDb, true)) {
                if (@unlink($file->getPathname())) {
                    $eliminados++;
                } else {
                    $errores++;
                }
            }
        }

        return ['eliminados' => $eliminados, 'errores' => $errores];
    }

    public function obtenerEstadisticas(): array
    {
        return $this->repository->obtenerEstadisticasPorModulo();
    }

    private function validarArchivo(array $fileData): void
    {
        if (!isset($fileData['error'], $fileData['tmp_name'], $fileData['name'], $fileData['size'])) {
            throw new RuntimeException('Datos de archivo inválidos.');
        }

        if ($fileData['error'] !== UPLOAD_ERR_OK) {
            throw new RuntimeException($this->obtenerMensajeError($fileData['error']));
        }

        if (!is_uploaded_file($fileData['tmp_name'])) {
            throw new RuntimeException('El archivo no fue subido correctamente.');
        }

        $size = (int)$fileData['size'];
        if ($size <= 0) {
            throw new RuntimeException('El archivo está vacío.');
        }

        if ($size > self::MAX_FILE_SIZE) {
            $maxMB = self::MAX_FILE_SIZE / 1048576;
            throw new RuntimeException(sprintf('El archivo excede el tamaño máximo de %.1f MB.', $maxMB));
        }

        $extension = strtolower(pathinfo($fileData['name'], PATHINFO_EXTENSION));
        if (!in_array($extension, self::ALLOWED_EXTENSIONS, true)) {
            throw new RuntimeException(
                'Tipo de archivo no permitido. Extensiones válidas: ' . implode(', ', self::ALLOWED_EXTENSIONS)
            );
        }
    }

    private function construirDirectorio(string $modulo, string $submodulo, int $idEntidad): string
    {
        $year = date('Y');
        $month = date('m');

        return $this->baseStoragePath . '/' . $modulo . '/' . $submodulo . '/' . $year . '/' . $month . '/' . $idEntidad;
    }

    private function asegurarDirectorio(string $directory): void
    {
        if (is_dir($directory)) {
            return;
        }

        if (!mkdir($directory, 0755, true) && !is_dir($directory)) {
            throw new RuntimeException('No se pudo crear el directorio de almacenamiento.');
        }
    }

    private function generarNombreSeguro(string $originalName): string
    {
        $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        $baseName = pathinfo($originalName, PATHINFO_FILENAME);

        $baseName = preg_replace('/[^a-zA-Z0-9_-]/', '_', $baseName);
        $baseName = substr($baseName, 0, 50);

        $timestamp = date('YmdHis');
        $hash = substr(md5(uniqid((string)mt_rand(), true)), 0, 8);

        return $baseName . '_' . $timestamp . '_' . $hash . '.' . $extension;
    }

    private function obtenerRutaRelativa(string $fullPath): string
    {
        return str_replace($this->baseStoragePath . '/', '', $fullPath);
    }

    private function calcularHash(string $filePath): string
    {
        return hash_file('sha256', $filePath);
    }

    private function obtenerMensajeError(int $errorCode): string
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
}
