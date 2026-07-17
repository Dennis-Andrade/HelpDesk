<?php
declare(strict_types=1);
namespace App\Repositories\Comercial;
use App\Repositories\BaseRepository;
use PDO;
use RuntimeException;
final class ActividadEconomicaRepository extends BaseRepository
{
    private const TABLE = 'public.comercial_actividades_economicas';
    public function listado(): array
    {
        $sql = 'SELECT id, nombre FROM ' . self::TABLE . ' ORDER BY nombre ASC';
        try {
            $rows = $this->db->fetchAll($sql);
        } catch (\Throwable $e) {
            throw new RuntimeException('No se pudieron obtener las actividades económicas.', 0, $e);
        }
        $items = [];
        foreach ($rows as $row) {
            if (!isset($row['id'], $row['nombre'])) {
                continue;
            }
            $items[] = [
                'id' => (int)$row['id'],
                'nombre' => (string)$row['nombre'],
            ];
        }
        return $items;
    }
    public function findByNombre(string $nombre): ?int
    {
        $nombre = trim($nombre);
        if ($nombre === '') {
            return null;
        }
        $sql = 'SELECT id FROM ' . self::TABLE . ' WHERE lower(nombre) = lower(:nombre) LIMIT 1';
        try {
            $row = $this->db->fetch($sql, [':nombre' => [$nombre, PDO::PARAM_STR]]);
        } catch (\Throwable $e) {
            throw new RuntimeException('No se pudo validar la actividad económica.', 0, $e);
        }
        return $row && isset($row['id']) ? (int)$row['id'] : null;
    }
    public function create(string $nombre): int
    {
        $nombre = trim($nombre);
        if ($nombre === '') {
            return 0;
        }
        $sql = 'INSERT INTO ' . self::TABLE . ' (nombre, created_at) VALUES (:nombre, NOW()) RETURNING id';
        try {
            $rows = $this->db->execute($sql, [':nombre' => [$nombre, PDO::PARAM_STR]]);
        } catch (\Throwable $e) {
            throw new RuntimeException('No se pudo registrar la actividad económica.', 0, $e);
        }
        $row = is_array($rows) && isset($rows[0]['id']) ? $rows[0] : null;
        return $row ? (int)$row['id'] : 0;
    }
    public function createIfNotExists(string $nombre): int
    {
        $existing = $this->findByNombre($nombre);
        if ($existing !== null) {
            return $existing;
        }
        return $this->create($nombre);
    }
    public function delete(int $id): void
    {
        if ($id <= 0) {
            throw new RuntimeException('Actividad inválida.');
        }
        $sqlCheck = 'SELECT COUNT(*) AS total FROM public.comercial_prospectos WHERE actividad_economica_id = :id';
        try {
            $row = $this->db->fetch($sqlCheck, [':id' => [$id, PDO::PARAM_INT]]);
        } catch (\Throwable $e) {
            throw new RuntimeException('No se pudo validar la actividad económica.', 0, $e);
        }
        $total = $row && isset($row['total']) ? (int)$row['total'] : 0;
        if ($total > 0) {
            throw new RuntimeException('No se puede eliminar: la actividad está en uso.');
        }
        $sql = 'DELETE FROM ' . self::TABLE . ' WHERE id = :id';
        try {
            $this->db->execute($sql, [':id' => [$id, PDO::PARAM_INT]]);
        } catch (\Throwable $e) {
            throw new RuntimeException('No se pudo eliminar la actividad económica.', 0, $e);
        }
    }
}