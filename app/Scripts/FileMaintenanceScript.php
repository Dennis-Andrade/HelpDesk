<?php
declare(strict_types=1);

namespace App\Scripts;

use App\Support\FileStorageHelper;
use PDO;
use RuntimeException;

final class FileMaintenanceScript
{
    private PDO $db;
    private FileStorageHelper $storage;
    private string $storagePath;

    public function __construct(PDO $db, string $storagePath)
    {
        $this->db = $db;
        $this->storagePath = rtrim($storagePath, '/');
        $this->storage = new FileStorageHelper($this->storagePath);
    }

    public function reportarUsoAlmacenamiento(): array
    {
        $report = [];

        $modules = ['sistemas', 'cumplimiento', 'comercial', 'contabilidad', 'rrhh', 'providencias'];

        foreach ($modules as $module) {
            $modulePath = $this->storagePath . '/' . $module;

            if (!is_dir($modulePath)) {
                $report[$module] = [
                    'size_bytes' => 0,
                    'size_mb' => 0,
                    'file_count' => 0,
                ];
                continue;
            }

            $totalSize = 0;
            $fileCount = 0;

            $iterator = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($modulePath, \RecursiveDirectoryIterator::SKIP_DOTS)
            );

            foreach ($iterator as $file) {
                if ($file->isFile()) {
                    $totalSize += $file->getSize();
                    $fileCount++;
                }
            }

            $report[$module] = [
                'size_bytes' => $totalSize,
                'size_mb' => round($totalSize / 1048576, 2),
                'file_count' => $fileCount,
            ];
        }

        return $report;
    }

    public function detectarArchivosHuerfanos(string $module, string $subdir): array
    {
        $huerfanos = [];
        $targetDir = $this->storagePath . '/' . $module . '/' . $subdir;

        if (!is_dir($targetDir)) {
            return $huerfanos;
        }

        $filesInSystem = [];
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($targetDir, \RecursiveDirectoryIterator::SKIP_DOTS)
        );

        foreach ($iterator as $file) {
            if ($file->isFile()) {
                $relativePath = str_replace($this->storagePath . '/', '', $file->getPathname());
                $filesInSystem[] = $relativePath;
            }
        }

        $filesInDb = $this->getRegisteredFiles($module, $subdir);

        $huerfanos = array_diff($filesInSystem, $filesInDb);

        return array_values($huerfanos);
    }

    public function limpiarArchivosAntiguos(int $daysOld = 365, bool $dryRun = true): array
    {
        $cutoffTime = time() - ($daysOld * 86400);
        $archivosEliminados = [];
        $totalSize = 0;

        $modules = ['sistemas', 'cumplimiento', 'comercial', 'contabilidad', 'rrhh', 'providencias'];

        foreach ($modules as $module) {
            $modulePath = $this->storagePath . '/' . $module;

            if (!is_dir($modulePath)) {
                continue;
            }

            $iterator = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($modulePath, \RecursiveDirectoryIterator::SKIP_DOTS),
                \RecursiveIteratorIterator::CHILD_FIRST
            );

            foreach ($iterator as $file) {
                if (!$file->isFile()) {
                    continue;
                }

                if ($file->getMTime() < $cutoffTime) {
                    $relativePath = str_replace($this->storagePath . '/', '', $file->getPathname());

                    if (!$this->isFileInDatabase($relativePath)) {
                        $size = $file->getSize();

                        if (!$dryRun) {
                            if (unlink($file->getPathname())) {
                                $archivosEliminados[] = $relativePath;
                                $totalSize += $size;
                            }
                        } else {
                            $archivosEliminados[] = $relativePath;
                            $totalSize += $size;
                        }
                    }
                }
            }
        }

        return [
            'archivos_eliminados' => count($archivosEliminados),
            'espacio_liberado_mb' => round($totalSize / 1048576, 2),
            'dry_run' => $dryRun,
            'archivos' => $archivosEliminados,
        ];
    }

    public function generarEstadisticas(): array
    {
        $stats = [
            'fecha_reporte' => date('Y-m-d H:i:s'),
            'uso_por_modulo' => $this->reportarUsoAlmacenamiento(),
            'total_archivos' => 0,
            'total_size_mb' => 0,
        ];

        foreach ($stats['uso_por_modulo'] as $data) {
            $stats['total_archivos'] += $data['file_count'];
            $stats['total_size_mb'] += $data['size_mb'];
        }

        $stats['total_size_mb'] = round($stats['total_size_mb'], 2);

        return $stats;
    }

    private function getRegisteredFiles(string $module, string $subdir): array
    {
        $files = [];

        if ($subdir === 'documentacion') {
            $sql = 'SELECT archivo_path FROM public.sistemas_documentos WHERE archivo_path IS NOT NULL';
            $stmt = $this->db->query($sql);
            if ($stmt !== false) {
                while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                    if (isset($row['archivo_path']) && $row['archivo_path'] !== null) {
                        $files[] = (string)$row['archivo_path'];
                    }
                }
            }
        }

        if ($subdir === 'contratos') {
            $sql = 'SELECT archivo_contrato FROM public.contabilidad_contratos WHERE archivo_contrato IS NOT NULL';
            $stmt = $this->db->query($sql);
            if ($stmt !== false) {
                while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                    if (isset($row['archivo_contrato']) && $row['archivo_contrato'] !== null) {
                        $files[] = (string)$row['archivo_contrato'];
                    }
                }
            }
        }

        if ($subdir === 'entidades/logos') {
            $sql = 'SELECT logo_path FROM public.entidades WHERE logo_path IS NOT NULL';
            $stmt = $this->db->query($sql);
            if ($stmt !== false) {
                while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                    if (isset($row['logo_path']) && $row['logo_path'] !== null) {
                        $files[] = (string)$row['logo_path'];
                    }
                }
            }
        }

        return $files;
    }

    private function isFileInDatabase(string $relativePath): bool
    {
        $sql = 'SELECT COUNT(*) FROM public.sistemas_documentos WHERE archivo_path = :path';
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':path' => $relativePath]);
        if ((int)$stmt->fetchColumn() > 0) {
            return true;
        }

        $sql = 'SELECT COUNT(*) FROM public.contabilidad_contratos WHERE archivo_contrato = :path';
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':path' => $relativePath]);
        if ((int)$stmt->fetchColumn() > 0) {
            return true;
        }

        $sql = 'SELECT COUNT(*) FROM public.entidades WHERE logo_path = :path';
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':path' => $relativePath]);
        if ((int)$stmt->fetchColumn() > 0) {
            return true;
        }

        return false;
    }

    public function limpiarDirectoriosVacios(): int
    {
        $count = 0;
        $modules = ['sistemas', 'cumplimiento', 'comercial', 'contabilidad', 'rrhh', 'providencias'];

        foreach ($modules as $module) {
            $modulePath = $this->storagePath . '/' . $module;

            if (!is_dir($modulePath)) {
                continue;
            }

            $count += $this->removeEmptyDirectories($modulePath);
        }

        return $count;
    }

    private function removeEmptyDirectories(string $path): int
    {
        $count = 0;

        if (!is_dir($path)) {
            return 0;
        }

        $items = scandir($path);
        if ($items === false) {
            return 0;
        }

        foreach ($items as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }

            $fullPath = $path . '/' . $item;

            if (is_dir($fullPath)) {
                $count += $this->removeEmptyDirectories($fullPath);

                $contents = scandir($fullPath);
                if ($contents !== false && count($contents) === 2) { // Solo . y ..
                    if (rmdir($fullPath)) {
                        $count++;
                    }
                }
            }
        }

        return $count;
    }
}
