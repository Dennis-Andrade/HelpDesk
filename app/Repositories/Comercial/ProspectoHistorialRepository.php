<?php
declare(strict_types=1);
namespace App\Repositories\Comercial;
use App\Repositories\BaseRepository;
use PDO;
use RuntimeException;
final class ProspectoHistorialRepository extends BaseRepository
{
    private const TABLE = 'public.comercial_prospectos_historial';
    public function crear(array $data): int
    {
        $sql = 'INSERT INTO ' . self::TABLE . ' (
            prospecto_id,
            ticket_id,
            seguimiento_id,
            tipo_registro,
            estado_prospecto,
            categoria,
            estado_gestion,
            valor_propuesta,
            precio_venta,
            total_propuesta,
            observaciones,
            archivo_path,
            archivo_nombre,
            fecha_registro,
            creado_por,
            created_at
        ) VALUES (
            :prospecto_id,
            :ticket_id,
            :seguimiento_id,
            :tipo_registro,
            :estado_prospecto,
            :categoria,
            :estado_gestion,
            :valor_propuesta,
            :precio_venta,
            :total_propuesta,
            :observaciones,
            :archivo_path,
            :archivo_nombre,
            :fecha_registro,
            :creado_por,
            NOW()
        ) RETURNING id';
        $params = [
            ':prospecto_id' => [$data['prospecto_id'], PDO::PARAM_INT],
            ':ticket_id' => [$data['ticket_id'] ?? null, $this->nullableInt($data['ticket_id'] ?? null)],
            ':seguimiento_id' => [$data['seguimiento_id'] ?? null, $this->nullableInt($data['seguimiento_id'] ?? null)],
            ':tipo_registro' => [$data['tipo_registro'] ?? 'seguimiento', PDO::PARAM_STR],
            ':estado_prospecto' => [$data['estado_prospecto'] ?? null, $this->nullableStr($data['estado_prospecto'] ?? null)],
            ':categoria' => [$data['categoria'] ?? null, $this->nullableStr($data['categoria'] ?? null)],
            ':estado_gestion' => [$data['estado_gestion'] ?? null, $this->nullableStr($data['estado_gestion'] ?? null)],
            ':valor_propuesta' => [$data['valor_propuesta'] ?? null, $this->nullableDecimal($data['valor_propuesta'] ?? null)],
            ':precio_venta' => [$data['precio_venta'] ?? null, $this->nullableDecimal($data['precio_venta'] ?? null)],
            ':total_propuesta' => [$data['total_propuesta'] ?? null, $this->nullableDecimal($data['total_propuesta'] ?? null)],
            ':observaciones' => [$data['observaciones'] ?? null, $this->nullableStr($data['observaciones'] ?? null)],
            ':archivo_path' => [$data['archivo_path'] ?? null, $this->nullableStr($data['archivo_path'] ?? null)],
            ':archivo_nombre' => [$data['archivo_nombre'] ?? null, $this->nullableStr($data['archivo_nombre'] ?? null)],
            ':fecha_registro' => [$data['fecha_registro'] ?? date('Y-m-d H:i:s'), PDO::PARAM_STR],
            ':creado_por' => [$data['creado_por'] ?? null, $this->nullableInt($data['creado_por'] ?? null)],
        ];
        try {
            $rows = $this->db->execute($sql, $params);
        } catch (\Throwable $e) {
            throw new RuntimeException('No se pudo crear el registro de historial.', 0, $e);
        }
        $row = is_array($rows) && isset($rows[0]['id']) ? $rows[0] : null;
        return $row ? (int)$row['id'] : 0;
    }
    public function actualizarArchivo(int $id, string $archivoPath, string $archivoNombre): bool
    {
        if ($id <= 0) {
            return false;
        }
        $sql = 'UPDATE ' . self::TABLE . ' SET archivo_path = :archivo_path, archivo_nombre = :archivo_nombre WHERE id = :id';
        try {
            $this->db->execute($sql, [
                ':archivo_path' => [$archivoPath, PDO::PARAM_STR],
                ':archivo_nombre' => [$archivoNombre, PDO::PARAM_STR],
                ':id' => [$id, PDO::PARAM_INT],
            ]);
        } catch (\Throwable $e) {
            throw new RuntimeException('No se pudo actualizar el archivo del historial.', 0, $e);
        }
        return true;
    }
    public function listarPorProspecto(int $prospectoId): array
    {
        $sql = 'SELECT
            h.*,
            u.nombre_completo AS creador_nombre
        FROM ' . self::TABLE . ' h
        LEFT JOIN public.usuarios u ON u.id_usuario = h.creado_por
        WHERE h.prospecto_id = :prospecto_id
        ORDER BY h.fecha_registro DESC';
        try {
            $rows = $this->db->fetchAll($sql, [':prospecto_id' => [$prospectoId, PDO::PARAM_INT]]);
        } catch (\Throwable $e) {
            throw new RuntimeException('No se pudo obtener el historial del prospecto.', 0, $e);
        }
        return array_map([$this, 'mapRow'], $rows);
    }
    public function listarPorTicket(int $ticketId): array
    {
        $sql = 'SELECT
            h.*,
            u.nombre_completo AS creador_nombre
        FROM ' . self::TABLE . ' h
        LEFT JOIN public.usuarios u ON u.id_usuario = h.creado_por
        WHERE h.ticket_id = :ticket_id
        ORDER BY h.fecha_registro DESC';
        try {
            $rows = $this->db->fetchAll($sql, [':ticket_id' => [$ticketId, PDO::PARAM_INT]]);
        } catch (\Throwable $e) {
            throw new RuntimeException('No se pudo obtener el historial del ticket.', 0, $e);
        }
        return array_map([$this, 'mapRow'], $rows);
    }
    public function find(int $id): ?array
    {
        $sql = 'SELECT h.*, u.nombre_completo AS creador_nombre
        FROM ' . self::TABLE . ' h
        LEFT JOIN public.usuarios u ON u.id_usuario = h.creado_por
        WHERE h.id = :id';
        try {
            $row = $this->db->fetch($sql, [':id' => [$id, PDO::PARAM_INT]]);
        } catch (\Throwable $e) {
            throw new RuntimeException('No se pudo obtener el registro de historial.', 0, $e);
        }
        return $row ? $this->mapRow($row) : null;
    }
    public function buscarUltimoDocumentoContrato(int $prospectoId, int $ticketId): ?array
    {
        $sql = 'SELECT h.*
        FROM ' . self::TABLE . ' h
        WHERE (h.prospecto_id = :prospecto_id OR h.ticket_id = :ticket_id)
          AND h.archivo_path IS NOT NULL
          AND h.archivo_path <> \'\'
          AND lower(h.categoria) = \'contrato\'
        ORDER BY h.fecha_registro DESC, h.id DESC
        LIMIT 1';
        try {
            $row = $this->db->fetch($sql, [
                ':prospecto_id' => [$prospectoId, PDO::PARAM_INT],
                ':ticket_id' => [$ticketId > 0 ? $ticketId : null, $ticketId > 0 ? PDO::PARAM_INT : PDO::PARAM_NULL],
            ]);
        } catch (\Throwable $e) {
            throw new RuntimeException('No se pudo obtener el documento del historial.', 0, $e);
        }
        return $row ? $this->mapRow($row) : null;
    }
    private function mapRow(array $row): array
    {
        return [
            'id' => isset($row['id']) ? (int)$row['id'] : 0,
            'prospecto_id' => isset($row['prospecto_id']) ? (int)$row['prospecto_id'] : 0,
            'ticket_id' => isset($row['ticket_id']) ? (int)$row['ticket_id'] : null,
            'seguimiento_id' => isset($row['seguimiento_id']) ? (int)$row['seguimiento_id'] : null,
            'tipo_registro' => isset($row['tipo_registro']) ? (string)$row['tipo_registro'] : '',
            'estado_prospecto' => isset($row['estado_prospecto']) ? (string)$row['estado_prospecto'] : '',
            'categoria' => isset($row['categoria']) ? (string)$row['categoria'] : '',
            'estado_gestion' => isset($row['estado_gestion']) ? (string)$row['estado_gestion'] : '',
            'valor_propuesta' => isset($row['valor_propuesta']) ? (string)$row['valor_propuesta'] : '',
            'precio_venta' => isset($row['precio_venta']) ? (string)$row['precio_venta'] : '',
            'total_propuesta' => isset($row['total_propuesta']) ? (string)$row['total_propuesta'] : '',
            'observaciones' => isset($row['observaciones']) ? (string)$row['observaciones'] : '',
            'archivo_path' => isset($row['archivo_path']) ? (string)$row['archivo_path'] : '',
            'archivo_nombre' => isset($row['archivo_nombre']) ? (string)$row['archivo_nombre'] : '',
            'fecha_registro' => isset($row['fecha_registro']) ? (string)$row['fecha_registro'] : '',
            'creado_por' => isset($row['creado_por']) ? (int)$row['creado_por'] : null,
            'creador_nombre' => isset($row['creador_nombre']) ? (string)$row['creador_nombre'] : '',
            'created_at' => isset($row['created_at']) ? (string)$row['created_at'] : '',
        ];
    }
    private function nullableInt($value): int
    {
        return $value === null || $value === '' ? PDO::PARAM_NULL : PDO::PARAM_INT;
    }
    private function nullableStr($value): int
    {
        return $value === null || $value === '' ? PDO::PARAM_NULL : PDO::PARAM_STR;
    }
    private function nullableDecimal($value): int
    {
        if ($value === null || $value === '') {
            return PDO::PARAM_NULL;
        }
        return PDO::PARAM_STR;
    }
}