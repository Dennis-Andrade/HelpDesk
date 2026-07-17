<?php
declare(strict_types=1);

namespace App\Services\Shared;

use App\Repositories\Sistemas\DocumentacionRepository;
use App\Support\FileStorageHelper;
use RuntimeException;

final class DocumentacionService
{
    private DocumentacionRepository $repo;
    private string $modulo;
    private FileStorageHelper $storage;

    private const MODULOS_CONFIG = [
        'sistemas' => [
            'crear' => true,
            'editar' => true,
            'eliminar' => true,
            'titulo' => 'Biblioteca Digital - Sistemas',
            'base_route' => '/sistemas/documentacion',
            'storage_path' => 'sistemas/documentacion',
        ],
        'cumplimiento' => [
            'crear' => true,
            'editar' => true,
            'eliminar' => true,
            'titulo' => 'Biblioteca Digital - Cumplimiento',
            'base_route' => '/cumplimiento/documentacion',
            'storage_path' => 'cumplimiento/documentacion',
        ],
        'rrhh' => [
            'crear' => true,
            'editar' => true,
            'eliminar' => true,
            'titulo' => 'Biblioteca Digital - RRHH',
            'base_route' => '/rrhh/documentacion',
            'storage_path' => 'rrhh/documentacion',
        ],
        'comercial' => [
            'crear' => true,
            'editar' => true,
            'eliminar' => true,
            'titulo' => 'Biblioteca Digital - Comercial',
            'base_route' => '/comercial/documentacion',
            'storage_path' => 'comercial/documentacion',
        ],
        'contabilidad' => [
            'crear' => true,
            'editar' => true,
            'eliminar' => true,
            'titulo' => 'Biblioteca Digital - Contabilidad',
            'base_route' => '/contabilidad/documentacion',
            'storage_path' => 'contabilidad/documentacion',
        ],
        'redes' => [
            'crear' => true,
            'editar' => true,
            'eliminar' => true,
            'titulo' => 'Biblioteca Digital - Redes Sociales',
            'base_route' => '/redes/documentacion',
            'storage_path' => 'redes/documentacion',
        ],
    ];

    public function __construct(string $modulo, ?DocumentacionRepository $repo = null, ?FileStorageHelper $storage = null)
    {
        $this->modulo = $modulo;
        $this->repo = $repo ?? new DocumentacionRepository();

        $storagePath = dirname(__DIR__, 3) . '/storage';
        $this->storage = $storage ?? new FileStorageHelper($storagePath);

        if (!$this->isModuloValido($modulo)) {
            throw new RuntimeException("Módulo '{$modulo}' no configurado para biblioteca digital.");
        }
    }

    public function listar(array $filters = []): array
    {
        return $this->repo->list($filters);
    }

    public function agruparPorServicio(array $items, array $servicios): array
    {
        $groups = [];
        foreach ($servicios as $servicio) {
            $id = isset($servicio['id']) ? (int)$servicio['id'] : 0;
            if ($id <= 0) {
                continue;
            }
            $nombre = isset($servicio['nombre']) ? (string)$servicio['nombre'] : ('Servicio #' . $id);
            $groups[$id] = [
                'id'    => $id,
                'nombre'=> $nombre,
                'slug'  => $this->slugifyServicio($nombre),
                'items' => [],
            ];
        }

        foreach ($items as $doc) {
            $sid = isset($doc['id_servicio']) ? (int)$doc['id_servicio'] : 0;
            if ($sid <= 0) {
                continue;
            }
            if (!isset($groups[$sid])) {
                $nombreServicio = isset($doc['nombre_servicio']) ? (string)$doc['nombre_servicio'] : ('Servicio #' . $sid);
                $groups[$sid] = [
                    'id'    => $sid,
                    'nombre'=> $nombreServicio,
                    'slug'  => $this->slugifyServicio($nombreServicio),
                    'items' => [],
                ];
            }
            $groups[$sid]['items'][] = $doc;
        }

        return array_values($groups);
    }

    public function agruparPorServicioYModulo(array $items, array $servicios): array
    {
        $groupsByModule = [
            'sistemas' => [],
            'cumplimiento' => [],
            'contabilidad' => [],
            'redes' => [],
        ];

        foreach ($items as $doc) {
            $modulo = isset($doc['modulo_origen']) ? (string)$doc['modulo_origen'] : 'sistemas';
            $sid = isset($doc['id_servicio']) ? (int)$doc['id_servicio'] : 0;

            if ($sid <= 0 || !isset($groupsByModule[$modulo])) {
                continue;
            }

            if (!isset($groupsByModule[$modulo][$sid])) {
                $nombreServicio = isset($doc['nombre_servicio']) ? (string)$doc['nombre_servicio'] : ('Servicio #' . $sid);
                $groupsByModule[$modulo][$sid] = [
                    'id' => $sid,
                    'nombre' => $nombreServicio,
                    'slug' => $this->slugifyServicio($nombreServicio),
                    'items' => [],
                ];
            }

            $groupsByModule[$modulo][$sid]['items'][] = $doc;
        }

        foreach ($groupsByModule as $modulo => &$groups) {
            $groupsByModule[$modulo] = array_values($groups);
        }

        return $groupsByModule;
    }

    public function crear(array $data, array $files, int $userId, string $moduloOrigen): array
    {
        $parsed = $this->parseInput($data, $files);
        if ($parsed['errors']) {
            return [
                'success' => false,
                'errors' => $parsed['errors'],
            ];
        }

        $documentData = $parsed['data'];
        $documentData['creado_por'] = $userId;
        $documentData['modulo_origen'] = $moduloOrigen;

        try {
            $id = $this->repo->create($documentData);
            return [
                'success' => true,
                'id' => $id,
                'message' => 'Documento registrado correctamente.',
            ];
        } catch (RuntimeException $e) {
            return [
                'success' => false,
                'errors' => [$e->getMessage()],
            ];
        }
    }

    public function eliminar(int $id): array
    {
        if (!$this->puedeEliminar()) {
            return [
                'success' => false,
                'error' => 'No tienes permisos para eliminar documentos en este módulo.',
            ];
        }

        try {
            $item = $this->repo->find($id);
        } catch (RuntimeException $e) {
            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }

        if ($item === null) {
            return [
                'success' => false,
                'error' => 'Documento no encontrado.',
            ];
        }

        $filePath = isset($item['archivo_path']) ? (string)$item['archivo_path'] : '';

        try {
            $this->repo->delete($id);
            if ($filePath !== '') {
                $this->deleteFile($filePath);
            }
            return [
                'success' => true,
                'message' => 'Documento eliminado correctamente.',
            ];
        } catch (RuntimeException $e) {
            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    public function obtener(int $id): ?array
    {
        try {
            return $this->repo->find($id);
        } catch (RuntimeException $e) {
            return null;
        }
    }

    public function servicios(): array
    {
        return $this->repo->servicios();
    }

    public function categorias(): array
    {
        return $this->repo->categorias();
    }

    public function getConfig(): array
    {
        return self::MODULOS_CONFIG[$this->modulo] ?? [];
    }

    public function puedeCrear(): bool
    {
        $config = $this->getConfig();
        return isset($config['crear']) && $config['crear'] === true;
    }

    public function puedeEditar(): bool
    {
        $config = $this->getConfig();
        return isset($config['editar']) && $config['editar'] === true;
    }

    public function puedeEliminar(): bool
    {
        $config = $this->getConfig();
        return isset($config['eliminar']) && $config['eliminar'] === true;
    }

    public function evaluarPermisos(string $rolUsuario, string $moduloPestana): array
    {
        $rolesAdmin = ['administrador', 'superusuario'];

        if (in_array($rolUsuario, $rolesAdmin, true)) {
            return [
                'ver' => true,
                'descargar' => true,
                'crear' => true,
                'editar' => true,
                'eliminar' => true,
            ];
        }

        $esModuloPropio = ($rolUsuario === $moduloPestana);

        return [
            'ver' => true,
            'descargar' => true,
            'crear' => $esModuloPropio,
            'editar' => $esModuloPropio,
            'eliminar' => $esModuloPropio,
        ];
    }

    public function getTitulo(): string
    {
        $config = $this->getConfig();
        return $config['titulo'] ?? 'Biblioteca Digital';
    }

    public function getBaseRoute(): string
    {
        $config = $this->getConfig();
        return $config['base_route'] ?? '/documentacion';
    }

    public function getStoragePath(): string
    {
        $config = $this->getConfig();
        return $config['storage_path'] ?? 'documentacion';
    }

    public function resolveFilePath(string $relative): ?string
    {
        $relative = trim($relative);
        $storageRoot = realpath(__DIR__ . '/../../../storage');
        if ($storageRoot === false) {
            return null;
        }

        if ($relative !== '' && strpos($relative, $storageRoot) === 0 && is_file($relative)) {
            return $relative;
        }

        if ($relative !== '') {
            $directPath = $storageRoot . '/' . ltrim($relative, '/');
            if (is_file($directPath)) {
                $real = realpath($directPath);
                if ($real !== false && strpos($real, $storageRoot) === 0) {
                    return $real;
                }
            }
        }

        $candidates = $this->buildStorageCandidates($relative);
        foreach ($candidates as $candidate) {
            $fullPath = $this->joinStoragePath($storageRoot, $candidate);
            if ($fullPath === null || !is_file($fullPath)) {
                continue;
            }
            $real = realpath($fullPath);
            if ($real !== false && strpos($real, $storageRoot) === 0) {
                return $real;
            }
            if (strpos($fullPath, $storageRoot) === 0) {
                return $fullPath;
            }
        }

        return null;
    }

    private function parseInput(array $post, array $files): array
    {
        $data = [
            'id_servicio' => isset($post['id_servicio']) ? (int)$post['id_servicio'] : 0,
            'categoria'   => trim((string)($post['categoria'] ?? '')),
            'titulo'      => trim((string)($post['titulo'] ?? '')),
            'descripcion' => trim((string)($post['descripcion'] ?? '')),
            'version'     => trim((string)($post['version'] ?? '')),
            'etiquetas'   => trim((string)($post['etiquetas'] ?? '')),
            'metadata'    => null,
        ];

        $errors = [];
        if ($data['id_servicio'] <= 0) {
            $errors[] = 'Selecciona el servicio al que pertenece el documento.';
        }
        if ($data['categoria'] === '') {
            $errors[] = 'Selecciona la categoría del documento.';
        }
        if ($data['titulo'] === '') {
            $errors[] = 'Ingresa un título descriptivo.';
        }

        $upload = $this->handleUpload($files['archivo'] ?? null);
        if ($upload['error'] !== null) {
            $errors[] = $upload['error'];
        } else {
            $data['archivo_path'] = $upload['path'];
        }

        if (!empty($data['etiquetas'])) {
            $data['metadata'] = json_encode(['tags' => array_map('trim', explode(',', $data['etiquetas']))]);
        }

        return [
            'data'   => $data,
            'errors' => $errors,
        ];
    }

    private function handleUpload(?array $file): array
    {
        if ($file === null || ($file['error'] ?? \UPLOAD_ERR_NO_FILE) !== \UPLOAD_ERR_OK) {
            return ['path' => null, 'error' => 'Adjunta el archivo del documento.'];
        }

        try {
            $relativePath = $this->storage->store($file, $this->modulo, 'documentacion', null);
            return ['path' => $relativePath, 'error' => null];
        } catch (RuntimeException $e) {
            return ['path' => null, 'error' => $e->getMessage()];
        }
    }

    private function getFullStoragePath(): string
    {
        return rtrim(__DIR__ . '/../../../storage/' . $this->getStoragePath(), '/');
    }

    private function deleteFile(string $relativePath): void
    {
        if ($relativePath === '') {
            return;
        }
        $this->storage->delete($relativePath);
    }

    private function buildStorageCandidates(string $relative): array
    {
        $candidates = [];
        if ($relative !== '') {
            $candidates[] = ltrim($relative, '/');
            $trimmed = preg_replace('#^storage/#', '', $relative);
            if (is_string($trimmed)) {
                $candidates[] = ltrim($trimmed, '/');
            }
        }

        $basename = basename($relative);
        if ($basename !== '') {
            $candidates[] = $this->getStoragePath() . '/' . $basename;
            $candidates[] = 'documentacion/' . $basename;
            $candidates[] = 'sistemas/documentacion/' . $basename;
        }

        return array_values(array_unique(array_filter($candidates)));
    }

    private function joinStoragePath(string $root, string $relative): ?string
    {
        $clean = str_replace(['\\', '/'], DIRECTORY_SEPARATOR, $relative);
        $clean = preg_replace('#' . preg_quote(DIRECTORY_SEPARATOR, '#') . '{2,}#', DIRECTORY_SEPARATOR, $clean);
        if ($clean === null) {
            return null;
        }

        return rtrim($root, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . ltrim($clean, DIRECTORY_SEPARATOR);
    }

    private function slugifyServicio(string $nombre): string
    {
        $normalized = mb_strtolower(trim($nombre));
        $normalized = str_replace(['á','é','í','ó','ú','ñ'], ['a','e','i','o','u','n'], $normalized);
        $normalized = preg_replace('/[^a-z0-9]+/u', '-', (string)$normalized);
        $normalized = trim((string)$normalized, '-');
        return $normalized !== '' ? $normalized : 'servicio';
    }

    private function isModuloValido(string $modulo): bool
    {
        return isset(self::MODULOS_CONFIG[$modulo]);
    }

    public static function getModulosDisponibles(): array
    {
        return array_keys(self::MODULOS_CONFIG);
    }
}
