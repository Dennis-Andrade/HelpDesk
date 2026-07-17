<?php
declare(strict_types=1);

namespace App\Repositories\Sistemas;

use App\Repositories\BaseRepository;
use PDO;
use RuntimeException;
use Throwable;

final class DocumentacionRepository extends BaseRepository
{
    private const TABLE = 'public.sistemas_documentos';
    private const SERVICIOS_TABLE = 'public.servicios';

    public function list(array $filters = []): array
    {
        $conditions = [];
        $params = [];

        $modulo = isset($filters['modulo_origen']) ? trim((string)$filters['modulo_origen']) : '';
        if ($modulo !== '') {
            $conditions[] = 'doc.modulo_origen = :modulo';
            $params[':modulo'] = [$modulo, PDO::PARAM_STR];
        }

        $servicio = isset($filters['servicio']) ? (int)$filters['servicio'] : 0;
        if ($servicio > 0) {
            $conditions[] = 'doc.id_servicio = :servicio';
            $params[':servicio'] = [$servicio, PDO::PARAM_INT];
        }

        $categoria = isset($filters['categoria']) ? trim((string)$filters['categoria']) : '';
        if ($categoria !== '') {
            $conditions[] = 'doc.categoria = :categoria';
            $params[':categoria'] = [$categoria, PDO::PARAM_STR];
        }

        $search = isset($filters['q']) ? trim((string)$filters['q']) : '';
        if ($search !== '') {
            $conditions[] = '(doc.titulo ILIKE :q OR doc.descripcion ILIKE :q OR doc.etiquetas ILIKE :q)';
            $params[':q'] = ['%' . $search . '%', PDO::PARAM_STR];
        }

        $version = isset($filters['version']) ? trim((string)$filters['version']) : '';
        if ($version !== '') {
            $conditions[] = 'doc.version ILIKE :version';
            $params[':version'] = ['%' . $version . '%', PDO::PARAM_STR];
        }

        $fechaDesde = isset($filters['fecha_desde']) ? trim((string)$filters['fecha_desde']) : '';
        if ($fechaDesde !== '') {
            $conditions[] = 'doc.created_at::date >= :fecha_desde';
            $params[':fecha_desde'] = [$fechaDesde, PDO::PARAM_STR];
        }

        $fechaHasta = isset($filters['fecha_hasta']) ? trim((string)$filters['fecha_hasta']) : '';
        if ($fechaHasta !== '') {
            $conditions[] = 'doc.created_at::date <= :fecha_hasta';
            $params[':fecha_hasta'] = [$fechaHasta, PDO::PARAM_STR];
        }

        $where = $conditions ? ' WHERE ' . implode(' AND ', $conditions) : '';

        $sql = 'SELECT doc.id, doc.id_servicio, doc.modulo_origen, doc.categoria, doc.titulo, doc.descripcion, doc.archivo_path,'
            . ' doc.version, doc.etiquetas, doc.metadata, doc.creado_por, doc.created_at,'
            . ' doc.actualizado_por, doc.updated_at, srv.nombre_servicio'
            . ' FROM ' . self::TABLE . ' doc'
            . ' INNER JOIN ' . self::SERVICIOS_TABLE . ' srv ON srv.id_servicio = doc.id_servicio'
            . $where
            . ' ORDER BY doc.created_at DESC, doc.id DESC';

        try {
            return $this->db->fetchAll($sql, $params);
        } catch (Throwable $e) {
            throw new RuntimeException('No se pudo obtener la documentación registrada.', 0, $e);
        }
    }

    public function create(array $data): int
    {
        $sql = 'INSERT INTO ' . self::TABLE . ' (
                id_servicio,
                modulo_origen,
                categoria,
                titulo,
                descripcion,
                archivo_path,
                version,
                etiquetas,
                metadata,
                creado_por,
                created_at
            ) VALUES (
                :id_servicio,
                :modulo_origen,
                :categoria,
                :titulo,
                :descripcion,
                :archivo_path,
                :version,
                :etiquetas,
                :metadata,
                :creado_por,
                NOW()
            ) RETURNING id';

        $params = [
            ':id_servicio'  => [$data['id_servicio'], PDO::PARAM_INT],
            ':modulo_origen'=> [$data['modulo_origen'] ?? 'sistemas', PDO::PARAM_STR],
            ':categoria'    => [$data['categoria'], PDO::PARAM_STR],
            ':titulo'       => [$data['titulo'], PDO::PARAM_STR],
            ':descripcion'  => [$data['descripcion'] ?? null, $this->nullableStr($data['descripcion'] ?? null)],
            ':archivo_path' => [$data['archivo_path'], PDO::PARAM_STR],
            ':version'      => [$data['version'] ?? null, $this->nullableStr($data['version'] ?? null)],
            ':etiquetas'    => [$data['etiquetas'] ?? null, $this->nullableStr($data['etiquetas'] ?? null)],
            ':metadata'     => [$data['metadata'] ?? null, $data['metadata'] === null ? PDO::PARAM_NULL : PDO::PARAM_STR],
            ':creado_por'   => [$data['creado_por'], PDO::PARAM_INT],
        ];

        try {
            $rows = $this->db->execute($sql, $params);
        } catch (Throwable $e) {
            throw new RuntimeException('No se pudo guardar la documentación.', 0, $e);
        }

        $row = is_array($rows) && isset($rows[0]['id']) ? $rows[0] : null;
        return $row ? (int)$row['id'] : 0;
    }

    public function delete(int $id): void
    {
        try {
            $this->db->execute('DELETE FROM ' . self::TABLE . ' WHERE id = :id', [':id' => [$id, PDO::PARAM_INT]]);
        } catch (Throwable $e) {
            throw new RuntimeException('No se pudo eliminar el documento.', 0, $e);
        }
    }

    public function find(int $id): ?array
    {
        $sql = 'SELECT doc.*, srv.nombre_servicio'
            . ' FROM ' . self::TABLE . ' doc'
            . ' INNER JOIN ' . self::SERVICIOS_TABLE . ' srv ON srv.id_servicio = doc.id_servicio'
            . ' WHERE doc.id = :id';

        try {
            $row = $this->db->fetch($sql, [':id' => [$id, PDO::PARAM_INT]]);
        } catch (Throwable $e) {
            throw new RuntimeException('No se pudo obtener el documento solicitado.', 0, $e);
        }

        return $row ?: null;
    }

    public function servicios(): array
    {
        $sql = 'SELECT id_servicio AS id, nombre_servicio AS nombre'
            . ' FROM ' . self::SERVICIOS_TABLE
            . ' WHERE activo = true AND nombre_servicio <> :omit'
            . ' ORDER BY CASE nombre_servicio'
            . "   WHEN 'SIC' THEN 1"
            . "   WHEN 'SISPLA' THEN 2"
            . "   WHEN 'PJ' THEN 3"
            . "   WHEN 'CORE FINANCIERO' THEN 4"
            . "   WHEN 'Riesgos' THEN 5"
            . '   ELSE 99 END, nombre_servicio ASC';

        try {
            $rows = $this->db->fetchAll($sql, [':omit' => ['Matrix', PDO::PARAM_STR]]);
        } catch (Throwable $e) {
            throw new RuntimeException('No se pudieron obtener los servicios.', 0, $e);
        }

        $items = [];
        foreach ($rows as $row) {
            if (!isset($row['id'], $row['nombre'])) {
                continue;
            }
            $items[] = [
                'id'     => (int)$row['id'],
                'nombre' => (string)$row['nombre'],
            ];
        }
        return $items;
    }

    public function categorias(): array
    {
        return [
            ['valor' => 'manual_usuario',         'label' => 'Manual de usuario'],
            ['valor' => 'manual_instalacion',     'label' => 'Manual de instalación'],
            ['valor' => 'informe_tecnico',        'label' => 'Informe técnico'],
            ['valor' => 'requerimientos_tecnicos','label' => 'Requerimientos técnicos'],
            ['valor' => 'documentacion_sustento', 'label' => 'Documentación de sustento'],
            ['valor' => 'informacion_actualizacion', 'label' => 'Información de actualización'],
            ['valor' => 'proyectos_futuros',      'label' => 'Proyectos futuros'],
        ];
    }

    private function nullableStr($value): int
    {
        return ($value === null || $value === '') ? PDO::PARAM_NULL : PDO::PARAM_STR;
    }
}
