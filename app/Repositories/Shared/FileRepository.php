<?php
declare(strict_types=1);

namespace App\Repositories\Shared;

use App\Repositories\BaseRepository;
use App\Support\Db\DbAdapterInterface;

final class FileRepository extends BaseRepository
{
    public function __construct(?DbAdapterInterface $adapter = null)
    {
        parent::__construct($adapter);
    }

    public function guardar(array $data): int
    {
        $sql = "INSERT INTO archivos (
            modulo, submodulo, tipo_entidad, id_entidad,
            nombre_original, nombre_almacenado, ruta_relativa,
            extension, mime_type, tamano_bytes, hash_archivo,
            descripcion, usuario_id
        ) VALUES (
            :modulo, :submodulo, :tipo_entidad, :id_entidad,
            :nombre_original, :nombre_almacenado, :ruta_relativa,
            :extension, :mime_type, :tamano_bytes, :hash_archivo,
            :descripcion, :usuario_id
        ) RETURNING id_archivo";

        $params = [
            'modulo' => $data['modulo'],
            'submodulo' => $data['submodulo'],
            'tipo_entidad' => $data['tipo_entidad'],
            'id_entidad' => $data['id_entidad'],
            'nombre_original' => $data['nombre_original'],
            'nombre_almacenado' => $data['nombre_almacenado'],
            'ruta_relativa' => $data['ruta_relativa'],
            'extension' => $data['extension'],
            'mime_type' => $data['mime_type'],
            'tamano_bytes' => $data['tamano_bytes'],
            'hash_archivo' => $data['hash_archivo'] ?? null,
            'descripcion' => $data['descripcion'] ?? null,
            'usuario_id' => $data['usuario_id'] ?? null,
        ];

        $result = $this->db->fetch($sql, $params);
        return (int)($result['id_archivo'] ?? 0);
    }

    public function buscarPorId(int $idArchivo): ?array
    {
        $sql = "SELECT * FROM v_archivos_activos WHERE id_archivo = :id";
        $result = $this->db->fetch($sql, ['id' => $idArchivo]);
        return $result ?: null;
    }

    public function buscarPorEntidad(string $tipoEntidad, int $idEntidad): array
    {
        $sql = "SELECT * FROM v_archivos_activos
                WHERE tipo_entidad = :tipo AND id_entidad = :id
                ORDER BY created_at DESC";

        return $this->db->fetchAll($sql, [
            'tipo' => $tipoEntidad,
            'id' => $idEntidad
        ]);
    }

    public function buscarPorEntidades(string $tipoEntidad, array $ids): array
    {
        $ids = array_values(array_filter(array_map('intval', $ids), static function ($value) {
            return $value > 0;
        }));
        if (!$ids) {
            return [];
        }

        $placeholders = [];
        $params = [
            ':tipo' => $tipoEntidad,
        ];
        foreach ($ids as $index => $id) {
            $key = ':id' . $index;
            $placeholders[] = $key;
            $params[$key] = $id;
        }

        $sql = "SELECT * FROM v_archivos_activos
                WHERE tipo_entidad = :tipo AND id_entidad IN (" . implode(', ', $placeholders) . ")
                ORDER BY created_at DESC";

        return $this->db->fetchAll($sql, $params);
    }

    public function buscarPorModulo(string $modulo, ?string $submodulo = null): array
    {
        if ($submodulo !== null) {
            $sql = "SELECT * FROM v_archivos_activos
                    WHERE modulo = :modulo AND submodulo = :submodulo
                    ORDER BY created_at DESC";
            return $this->db->fetchAll($sql, [
                'modulo' => $modulo,
                'submodulo' => $submodulo
            ]);
        }

        $sql = "SELECT * FROM v_archivos_activos
                WHERE modulo = :modulo
                ORDER BY created_at DESC";
        return $this->db->fetchAll($sql, ['modulo' => $modulo]);
    }

    public function eliminarLogico(int $idArchivo): bool
    {
        $sql = "UPDATE archivos SET deleted_at = NOW() WHERE id_archivo = :id";
        $this->db->execute($sql, ['id' => $idArchivo]);
        return true;
    }

    public function eliminarFisico(int $idArchivo): bool
    {
        $sql = "DELETE FROM archivos WHERE id_archivo = :id";
        $this->db->execute($sql, ['id' => $idArchivo]);
        return true;
    }

    public function obtenerRutaPorId(int $idArchivo): ?string
    {
        $sql = "SELECT ruta_relativa FROM archivos WHERE id_archivo = :id AND deleted_at IS NULL";
        $result = $this->db->fetch($sql, ['id' => $idArchivo]);

        if (empty($result)) {
            return null;
        }

        return $result['ruta_relativa'];
    }

    public function verificarDuplicado(string $hash): ?array
    {
        $sql = "SELECT * FROM v_archivos_activos
                WHERE hash_archivo = :hash
                LIMIT 1";

        $result = $this->db->fetch($sql, ['hash' => $hash]);
        return $result ?: null;
    }

    public function obtenerEstadisticasPorModulo(): array
    {
        $sql = "SELECT * FROM v_archivos_estadisticas ORDER BY modulo, submodulo";
        return $this->db->fetchAll($sql, []);
    }

    public function listarArchivosAntiguos(int $diasAntiguedad): array
    {
        $sql = "SELECT id_archivo, modulo, submodulo, ruta_relativa, created_at
                FROM archivos
                WHERE deleted_at IS NULL
                AND created_at < NOW() - INTERVAL ':dias days'
                ORDER BY created_at ASC";

        return $this->db->fetchAll($sql, ['dias' => $diasAntiguedad]);
    }

    public function contarPorEntidad(string $tipoEntidad, int $idEntidad): int
    {
        $sql = "SELECT COUNT(*) as total FROM archivos
                WHERE tipo_entidad = :tipo AND id_entidad = :id AND deleted_at IS NULL";

        $result = $this->db->fetch($sql, [
            'tipo' => $tipoEntidad,
            'id' => $idEntidad
        ]);

        return (int)($result['total'] ?? 0);
    }

    public function obtenerTamanoTotalPorModulo(string $modulo): int
    {
        $sql = "SELECT COALESCE(SUM(tamano_bytes), 0) as total
                FROM archivos
                WHERE modulo = :modulo AND deleted_at IS NULL";

        $result = $this->db->fetch($sql, ['modulo' => $modulo]);
        return (int)($result['total'] ?? 0);
    }

    public function actualizar(int $idArchivo, array $data): bool
    {
        $campos = [];
        $params = ['id' => $idArchivo];

        if (isset($data['descripcion'])) {
            $campos[] = 'descripcion = :descripcion';
            $params['descripcion'] = $data['descripcion'];
        }

        if (isset($data['nombre_original'])) {
            $campos[] = 'nombre_original = :nombre_original';
            $params['nombre_original'] = $data['nombre_original'];
        }

        if (empty($campos)) {
            return false;
        }

        $sql = "UPDATE archivos SET " . implode(', ', $campos) . " WHERE id_archivo = :id";
        $this->db->execute($sql, $params);
        return true;
    }
}
