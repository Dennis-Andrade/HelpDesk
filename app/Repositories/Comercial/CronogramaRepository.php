<?php
declare(strict_types=1);
namespace App\Repositories\Comercial;
use App\Repositories\BaseRepository;
use PDO;
use RuntimeException;
final class CronogramaRepository extends BaseRepository
{
    private const TICKETS = 'public.comercial_tickets';
    private const COOPS = 'public.cooperativas';
    private const PROSPECTOS = 'public.comercial_prospectos';
    private const USERS = 'public.usuarios';
    private const SERVICIOS = 'public.servicios';
    private const COOP_SERVICIOS = 'public.cooperativa_servicio';
    public function paginate(array $filters, int $page, int $perPage): array
    {
        $page = max(1, $page);
        $perPage = max(5, min(60, $perPage));
        $offset = ($page - 1) * $perPage;
        $bindings = [];
        $where = $this->buildFilters($filters, $bindings);
        $countSql = 'SELECT COUNT(*) AS total FROM ' . self::TICKETS . ' t
            LEFT JOIN ' . self::COOPS . ' coop ON coop.id_cooperativa = t.id_cooperativa
            LEFT JOIN ' . self::PROSPECTOS . ' pro ON pro.id = t.prospecto_id
            LEFT JOIN ' . self::USERS . ' resp ON resp.id_usuario = t.responsable_id'
            . ($where !== '' ? ' ' . $where : '');
        try {
            $row = $this->db->fetch($countSql, $bindings);
        } catch (\Throwable $e) {
            throw new RuntimeException('No se pudo contar el cronograma.', 0, $e);
        }
        $total = $row ? (int)$row['total'] : 0;
        if ($total === 0) {
            return [
                'items' => [],
                'total' => 0,
                'page' => $page,
                'perPage' => $perPage,
            ];
        }
        $bindings[':limit'] = [$perPage, PDO::PARAM_INT];
        $bindings[':offset'] = [$offset, PDO::PARAM_INT];
        $sql = 'SELECT
                t.id,
                t.codigo,
                t.id_cooperativa,
                t.prospecto_id,
                COALESCE(coop.nombre, pro.nombre) AS entidad_nombre,
                t.asunto,
                t.descripcion,
                t.observaciones,
                t.categoria,
                t.prioridad,
                t.estado,
                t.responsable_id,
                resp.nombre_completo AS responsable_nombre,
                t.fecha_apertura,
                t.created_at,
                CASE WHEN t.prospecto_id IS NOT NULL THEN true ELSE false END AS es_prospecto
            FROM ' . self::TICKETS . ' t
            LEFT JOIN ' . self::COOPS . ' coop ON coop.id_cooperativa = t.id_cooperativa
            LEFT JOIN ' . self::PROSPECTOS . ' pro ON pro.id = t.prospecto_id
            LEFT JOIN ' . self::USERS . ' resp ON resp.id_usuario = t.responsable_id'
            . ($where !== '' ? ' ' . $where : '') . '
            ORDER BY t.fecha_apertura DESC, t.id DESC
            LIMIT :limit OFFSET :offset';
        try {
            $rows = $this->db->fetchAll($sql, $bindings);
        } catch (\Throwable $e) {
            throw new RuntimeException('No se pudo obtener el cronograma.', 0, $e);
        }
        return [
            'items' => array_map([$this, 'mapRow'], $rows),
            'total' => $total,
            'page' => $page,
            'perPage' => $perPage,
        ];
    }
    public function find(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }
        $sql = 'SELECT
                t.id,
                t.codigo,
                t.id_cooperativa,
                t.prospecto_id,
                COALESCE(coop.nombre, pro.nombre) AS entidad_nombre,
                t.asunto,
                t.descripcion,
                t.observaciones,
                t.categoria,
                t.prioridad,
                t.estado,
                t.responsable_id,
                resp.nombre_completo AS responsable_nombre,
                t.fecha_apertura,
                t.created_at,
                CASE WHEN t.prospecto_id IS NOT NULL THEN true ELSE false END AS es_prospecto
            FROM ' . self::TICKETS . ' t
            LEFT JOIN ' . self::COOPS . ' coop ON coop.id_cooperativa = t.id_cooperativa
            LEFT JOIN ' . self::PROSPECTOS . ' pro ON pro.id = t.prospecto_id
            LEFT JOIN ' . self::USERS . ' resp ON resp.id_usuario = t.responsable_id
            WHERE t.id = :id
            LIMIT 1';
        try {
            $row = $this->db->fetch($sql, [':id' => [$id, PDO::PARAM_INT]]);
        } catch (\Throwable $e) {
            throw new RuntimeException('No se pudo obtener el cronograma.', 0, $e);
        }
        if (!$row) {
            return null;
        }
        $item = $this->mapRow($row);
        $prospectoId = (int)($item['prospecto_id'] ?? 0);
        if ($prospectoId > 0) {
            $item['servicios'] = $this->serviciosDeProspecto($prospectoId);
        } else {
            $item['servicios'] = $this->serviciosDeCooperativa((int)($item['id_cooperativa'] ?? 0));
        }
        return $item;
    }
    public function update(int $id, array $data): bool
    {
        if ($id <= 0) {
            return false;
        }
        $sql = 'UPDATE ' . self::TICKETS . ' SET
                asunto = :asunto,
                descripcion = :descripcion,
                observaciones = :observaciones,
                categoria = :categoria,
                prioridad = :prioridad,
                estado = :estado,
                responsable_id = :responsable_id,
                updated_at = NOW()
            WHERE id = :id';
        $params = [
            ':id' => [$id, PDO::PARAM_INT],
            ':asunto' => [$data['asunto'] ?? '', PDO::PARAM_STR],
            ':descripcion' => [$data['descripcion'] ?? '', PDO::PARAM_STR],
            ':observaciones' => [$data['observaciones'] ?? null, $this->nullableStr($data['observaciones'] ?? null)],
            ':categoria' => [$data['categoria'] ?? '', PDO::PARAM_STR],
            ':prioridad' => [$data['prioridad'] ?? '', PDO::PARAM_STR],
            ':estado' => [$data['estado'] ?? '', PDO::PARAM_STR],
            ':responsable_id' => [$data['responsable_id'] ?? null, $this->nullableInt($data['responsable_id'] ?? null)],
        ];
        try {
            $this->db->execute($sql, $params);
        } catch (\Throwable $e) {
            throw new RuntimeException('No se pudo actualizar el cronograma.', 0, $e);
        }
        return true;
    }
    public function delete(int $id): bool
    {
        if ($id <= 0) {
            return false;
        }
        try {
            $this->db->execute('DELETE FROM ' . self::TICKETS . ' WHERE id = :id', [':id' => [$id, PDO::PARAM_INT]]);
        } catch (\Throwable $e) {
            throw new RuntimeException('No se pudo eliminar el cronograma.', 0, $e);
        }
        return true;
    }
    private function buildFilters(array $filters, array &$bindings): string
    {
        $conditions = [];
        if (!empty($filters['q'])) {
            $conditions[] = '(t.codigo ILIKE :q OR t.asunto ILIKE :q OR t.descripcion ILIKE :q OR COALESCE(coop.nombre, pro.nombre) ILIKE :q OR COALESCE(resp.nombre_completo, \'\') ILIKE :q)';
            $bindings[':q'] = ['%' . $filters['q'] . '%', PDO::PARAM_STR];
        }
        if (!empty($filters['desde'])) {
            $conditions[] = 't.fecha_apertura >= :desde';
            $bindings[':desde'] = [$filters['desde'], PDO::PARAM_STR];
        }
        if (!empty($filters['hasta'])) {
            $conditions[] = 't.fecha_apertura <= :hasta';
            $bindings[':hasta'] = [$filters['hasta'], PDO::PARAM_STR];
        }
        if (!empty($filters['responsable'])) {
            $conditions[] = 't.responsable_id = :responsable';
            $bindings[':responsable'] = [(int)$filters['responsable'], PDO::PARAM_INT];
        }
        if (!empty($filters['entidad'])) {
            $raw = trim((string)$filters['entidad']);
            if (strpos($raw, 'prospecto:') === 0) {
                $pid = (int)substr($raw, 10);
                $conditions[] = 't.prospecto_id = :prospecto_id';
                $bindings[':prospecto_id'] = [$pid, PDO::PARAM_INT];
            } elseif (strpos($raw, 'coop:') === 0) {
                $cid = (int)substr($raw, 5);
                $conditions[] = 't.id_cooperativa = :coop';
                $bindings[':coop'] = [$cid, PDO::PARAM_INT];
            } elseif (is_numeric($raw)) {
                $conditions[] = 't.id_cooperativa = :coop';
                $bindings[':coop'] = [(int)$raw, PDO::PARAM_INT];
            }
        }
        return $conditions ? ' WHERE ' . implode(' AND ', $conditions) : '';
    }
    private function mapRow(array $row): array
    {
        return [
            'id' => isset($row['id']) ? (int)$row['id'] : 0,
            'codigo' => isset($row['codigo']) ? (string)$row['codigo'] : '',
            'id_cooperativa' => isset($row['id_cooperativa']) ? (int)$row['id_cooperativa'] : null,
            'prospecto_id' => isset($row['prospecto_id']) ? (int)$row['prospecto_id'] : null,
            'entidad_nombre' => isset($row['entidad_nombre']) ? (string)$row['entidad_nombre'] : '',
            'asunto' => isset($row['asunto']) ? (string)$row['asunto'] : '',
            'descripcion' => isset($row['descripcion']) ? (string)$row['descripcion'] : '',
            'observaciones' => isset($row['observaciones']) ? (string)$row['observaciones'] : '',
            'categoria' => isset($row['categoria']) ? (string)$row['categoria'] : '',
            'prioridad' => isset($row['prioridad']) ? (string)$row['prioridad'] : '',
            'estado' => isset($row['estado']) ? (string)$row['estado'] : '',
            'responsable_id' => isset($row['responsable_id']) ? (int)$row['responsable_id'] : null,
            'responsable_nombre' => isset($row['responsable_nombre']) ? (string)$row['responsable_nombre'] : '',
            'fecha_apertura' => isset($row['fecha_apertura']) ? (string)$row['fecha_apertura'] : '',
            'created_at' => isset($row['created_at']) ? (string)$row['created_at'] : '',
            'es_prospecto' => !empty($row['es_prospecto']),
        ];
    }
    private function serviciosDeProspecto(int $prospectoId): array
    {
        if ($prospectoId <= 0) {
            return [];
        }
        $sql = 'SELECT
                productos_ofertados,
                matrix_precio,
                pj_precio,
                corefin_precio,
                riesgos_precio,
                protecdatos_precio,
                sic_licencias_gratuitas,
                sic_licencias_pago,
                sic_licencias_pago_precio,
                sic_core_precio,
                sispla_precio
            FROM ' . self::PROSPECTOS . '
            WHERE id = :id
            LIMIT 1';
        try {
            $row = $this->db->fetch($sql, [':id' => [$prospectoId, PDO::PARAM_INT]]);
        } catch (\Throwable $e) {
            throw new RuntimeException('No se pudo obtener los servicios del prospecto.', 0, $e);
        }
        if (!$row) {
            return [];
        }
        $productos = $this->decodeProductos($row['productos_ofertados'] ?? null);
        if (!$productos) {
            return [];
        }
        $catalogo = $this->serviciosCatalogo($productos);
        $servicios = [];
        foreach ($productos as $sid) {
            $nombre = isset($catalogo[$sid]) ? $catalogo[$sid] : 'Servicio ' . $sid;
            $precio = $this->precioServicio($nombre, $row);
            $servicios[] = [
                'id' => $sid,
                'nombre' => $nombre,
                'precio' => $precio,
            ];
        }
        return $servicios;
    }
    private function serviciosDeCooperativa(int $cooperativaId): array
    {
        if ($cooperativaId <= 0) {
            return [];
        }
        $sql = 'SELECT id_servicio FROM ' . self::COOP_SERVICIOS . '
            WHERE id_cooperativa = :id AND activo = true';
        try {
            $rows = $this->db->fetchAll($sql, [':id' => [$cooperativaId, PDO::PARAM_INT]]);
        } catch (\Throwable $e) {
            throw new RuntimeException('No se pudo obtener los servicios de la entidad.', 0, $e);
        }
        $ids = [];
        foreach ($rows as $row) {
            $id = isset($row['id_servicio']) ? (int)$row['id_servicio'] : 0;
            if ($id > 0 && !in_array($id, $ids, true)) {
                $ids[] = $id;
            }
        }
        if (!$ids) {
            return [];
        }
        $catalogo = $this->serviciosCatalogo($ids);
        $servicios = [];
        foreach ($ids as $id) {
            $nombre = isset($catalogo[$id]) ? $catalogo[$id] : 'Servicio ' . $id;
            $servicios[] = [
                'id' => $id,
                'nombre' => $nombre,
                'precio' => null,
            ];
        }
        return $servicios;
    }
    private function serviciosCatalogo(array $ids): array
    {
        if (!$ids) {
            return [];
        }
        $placeholders = [];
        $params = [];
        foreach ($ids as $index => $id) {
            $key = ':id' . $index;
            $placeholders[] = $key;
            $params[$key] = [$id, PDO::PARAM_INT];
        }
        $sql = 'SELECT id_servicio, nombre_servicio FROM ' . self::SERVICIOS
            . ' WHERE id_servicio IN (' . implode(', ', $placeholders) . ')';
        try {
            $rows = $this->db->fetchAll($sql, $params);
        } catch (\Throwable $e) {
            throw new RuntimeException('No se pudo obtener el catálogo de servicios.', 0, $e);
        }
        $map = [];
        foreach ($rows as $row) {
            $id = isset($row['id_servicio']) ? (int)$row['id_servicio'] : 0;
            $nombre = isset($row['nombre_servicio']) ? (string)$row['nombre_servicio'] : '';
            if ($id > 0 && $nombre !== '') {
                $map[$id] = $nombre;
            }
        }
        return $map;
    }
    private function precioServicio(string $nombre, array $row): ?float
    {
        $norm = strtolower(trim($nombre));
        if ($norm === '') {
            return null;
        }
        $valor = null;
        if ($norm === 'matrix' || strpos($norm, 'matrix') !== false) {
            $valor = $row['matrix_precio'] ?? null;
        } elseif ($norm === 'pj' || strpos($norm, 'providencias') !== false) {
            $valor = $row['pj_precio'] ?? null;
        } elseif ($norm === 'sic' || strpos($norm, 'sistema de información') !== false) {
            $licPago = isset($row['sic_licencias_pago']) ? (int)$row['sic_licencias_pago'] : 0;
            $precioLic = isset($row['sic_licencias_pago_precio']) ? (float)$row['sic_licencias_pago_precio'] : 0.0;
            $core = isset($row['sic_core_precio']) ? (float)$row['sic_core_precio'] : 0.0;
            $calc = ($licPago * $precioLic) + $core;
            $valor = $calc > 0 ? $calc : null;
        } elseif ($norm === 'sispla' || strpos($norm, 'sispla') !== false) {
            $valor = $row['sispla_precio'] ?? null;
        } elseif ($norm === 'core fin.' || strpos($norm, 'core') !== false) {
            $valor = $row['corefin_precio'] ?? null;
        } elseif ($norm === 'riesgos' || strpos($norm, 'riesgo') !== false) {
            $valor = $row['riesgos_precio'] ?? null;
        } elseif (strpos($norm, 'protec') !== false) {
            $valor = $row['protecdatos_precio'] ?? null;
        }
        if ($valor === null || $valor === '') {
            return null;
        }
        $num = (float)$valor;
        return $num > 0 ? $num : null;
    }
    private function decodeProductos($value): array
    {
        if ($value === null || $value === '') {
            return [];
        }
        $decoded = json_decode((string)$value, true);
        if (!is_array($decoded)) {
            return [];
        }
        $items = [];
        foreach ($decoded as $entry) {
            $id = (int)$entry;
            if ($id > 0 && !in_array($id, $items, true)) {
                $items[] = $id;
            }
        }
        return $items;
    }
    private function nullableStr($value): int
    {
        return ($value === null || $value === '') ? PDO::PARAM_NULL : PDO::PARAM_STR;
    }
    private function nullableInt($value): int
    {
        return ($value === null || $value === '' || (int)$value <= 0) ? PDO::PARAM_NULL : PDO::PARAM_INT;
    }
}