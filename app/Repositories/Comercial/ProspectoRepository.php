<?php
declare(strict_types=1);
namespace App\Repositories\Comercial;
use App\Repositories\BaseRepository;
use PDO;
use RuntimeException;
final class ProspectoRepository extends BaseRepository
{
    private const TABLE = 'public.comercial_prospectos';
    private const PROV_TABLE = 'public.provincia';
    private const CANTON_TABLE = 'public.canton';
    public function search(string $q, int $page, int $perPage, array $filters = []): array
    {
        $page = max(1, $page);
        $perPage = max(1, min(60, $perPage));
        $offset = ($page - 1) * $perPage;
        $q = trim($q);
        $hasQ = $q !== '' ? 1 : 0;
        $qLike = '%' . $q . '%';
        $bindings = [
            ':has_q' => [$hasQ, PDO::PARAM_INT],
            ':q_like' => [$qLike, PDO::PARAM_STR],
        ];
        $conditions = [
            '('
            . ' :has_q = 0'
            . ' OR ('
            . '     unaccent(lower(p.nombre)) LIKE unaccent(lower(:q_like))'
            . '     OR p.ruc LIKE :q_like'
            . '     OR unaccent(lower(COALESCE(p.representante_legal_nombre, \'\'))) LIKE unaccent(lower(:q_like))'
            . '     OR unaccent(lower(COALESCE(p.oficial_cumplimiento_nombre, \'\'))) LIKE unaccent(lower(:q_like))'
            . '     OR COALESCE(p.correo_empresarial, \'\') ILIKE :q_like'
            . '     OR COALESCE(p.telefono_fijo, \'\') ILIKE :q_like'
            . '     OR COALESCE(p.telefono_movil, \'\') ILIKE :q_like'
            . '     OR COALESCE(p.representante_legal_celular, \'\') ILIKE :q_like'
            . ' )'
            . ')',
        ];
        if (!empty($filters['tipo_entidad'])) {
            $conditions[] = 'p.tipo_entidad = :tipo_entidad';
            $bindings[':tipo_entidad'] = [(string)$filters['tipo_entidad'], PDO::PARAM_STR];
        }
        if (!empty($filters['provincia_id'])) {
            $conditions[] = 'p.provincia_id = :provincia_id';
            $bindings[':provincia_id'] = [(int)$filters['provincia_id'], PDO::PARAM_INT];
        }
        if (!empty($filters['canton_id'])) {
            $conditions[] = 'p.canton_id = :canton_id';
            $bindings[':canton_id'] = [(int)$filters['canton_id'], PDO::PARAM_INT];
        }
        if (!empty($filters['segmento_id'])) {
            $conditions[] = 'p.segmento_id = :segmento_id';
            $bindings[':segmento_id'] = [(int)$filters['segmento_id'], PDO::PARAM_INT];
        }
        if (!empty($filters['grupo_entidad'])) {
            $conditions[] = 'p.grupo_entidad = :grupo_entidad';
            $bindings[':grupo_entidad'] = [(int)$filters['grupo_entidad'], PDO::PARAM_INT];
        }
        $whereSql = $conditions ? ' WHERE ' . implode(' AND ', $conditions) : '';
        $countSql = 'SELECT COUNT(*) AS total FROM ' . self::TABLE . ' p' . $whereSql;
        try {
            $countRow = $this->db->fetch($countSql, $bindings);
        } catch (\Throwable $e) {
            throw new RuntimeException('Error al contar prospectos.', 0, $e);
        }
        $total = $countRow ? (int)$countRow['total'] : 0;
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
                p.id,
                p.nombre,
                p.tipo_entidad,
                p.segmento_id,
                p.grupo_entidad,
                p.actividad_economica_id,
                p.productos_ofertados,
                p.ruc,
                p.representante_legal_nombre,
                p.representante_legal_cedula,
                p.representante_legal_correo,
                p.representante_legal_celular,
                p.oficial_cumplimiento_nombre,
                p.oficial_cumplimiento_cedula,
                p.oficial_cumplimiento_correo,
                p.oficial_cumplimiento_celular,
                p.telefono_fijo,
                p.telefono_movil,
                p.correo_empresarial,
                p.provincia_id,
                prov.nombre AS provincia_nombre,
                p.canton_id,
                can.nombre AS canton_nombre,
                p.direccion,
                p.core_financiero,
                p.red,
                p.observaciones_propuesta,
                p.precio_venta,
                p.sic_licencias_gratuitas,
                p.sic_licencias_pago,
                p.sic_licencias_pago_precio,
                p.created_at,
                p.estado_comercial,
                p.etapa_comercial,
                p.entidad_id,
                p.estado_actualizado_en,
                p.core_financiero_actual,
                p.propuesta_enviada,
                p.propuesta_fecha,
                p.propuesta_periodo
            FROM ' . self::TABLE . ' p
            LEFT JOIN ' . self::PROV_TABLE . ' prov ON prov.id = p.provincia_id
            LEFT JOIN ' . self::CANTON_TABLE . ' can ON can.id = p.canton_id'
            . $whereSql . '
            ORDER BY p.created_at DESC, p.id DESC
            LIMIT :limit OFFSET :offset';
        try {
            $rows = $this->db->fetchAll($sql, $bindings);
        } catch (\Throwable $e) {
            throw new RuntimeException('Error al buscar prospectos.', 0, $e);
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
                p.id,
                p.nombre,
                p.tipo_entidad,
                p.segmento_id,
                p.grupo_entidad,
                p.actividad_economica_id,
                p.productos_ofertados,
                p.ruc,
                p.representante_legal_nombre,
                p.representante_legal_cedula,
                p.representante_legal_correo,
                p.representante_legal_celular,
                p.oficial_cumplimiento_nombre,
                p.oficial_cumplimiento_cedula,
                p.oficial_cumplimiento_correo,
                p.oficial_cumplimiento_celular,
                p.telefono_fijo,
                p.telefono_movil,
                p.correo_empresarial,
                p.provincia_id,
                prov.nombre AS provincia_nombre,
                p.canton_id,
                can.nombre AS canton_nombre,
                p.direccion,
                p.core_financiero,
                p.red,
                p.observaciones_propuesta,
                p.descuento_porcentaje,
                p.matrix_precio,
                p.pj_precio,
                p.sic_licencias_gratuitas,
                p.sic_licencias_pago,
                p.sic_licencias_pago_precio,
                p.sic_licencias_core,
                p.sic_core_precio,
                p.sispla_listas_automaticas,
                p.sispla_precio,
                p.sispla_sa_precio,
                p.corefin_precio,
                p.riesgos_precio,
                p.protecdatos_precio,
                p.valor_propuesta,
                p.precio_venta,
                p.iva_porcentaje,
                p.iva_valor,
                p.total_propuesta,
                p.created_at,
                p.estado_comercial,
                p.etapa_comercial,
                p.entidad_id,
                p.estado_actualizado_en,
                p.core_financiero_actual,
                p.propuesta_enviada,
                p.propuesta_fecha,
                p.propuesta_periodo
            FROM ' . self::TABLE . ' p
            LEFT JOIN ' . self::PROV_TABLE . ' prov ON prov.id = p.provincia_id
            LEFT JOIN ' . self::CANTON_TABLE . ' can ON can.id = p.canton_id
            WHERE p.id = :id
            LIMIT 1';
        try {
            $row = $this->db->fetch($sql, [':id' => [$id, PDO::PARAM_INT]]);
        } catch (\Throwable $e) {
            throw new RuntimeException('No se pudo obtener el prospecto.', 0, $e);
        }
        return $row ? $this->mapRow($row) : null;
    }
    public function create(array $data): int
    {
        $sql = 'INSERT INTO ' . self::TABLE . ' (
                nombre,
                tipo_entidad,
                segmento_id,
                grupo_entidad,
                actividad_economica_id,
                productos_ofertados,
                ruc,
                representante_legal_nombre,
                representante_legal_cedula,
                representante_legal_correo,
                representante_legal_celular,
                oficial_cumplimiento_nombre,
                oficial_cumplimiento_cedula,
                oficial_cumplimiento_correo,
                oficial_cumplimiento_celular,
                telefono_fijo,
                telefono_movil,
                correo_empresarial,
                provincia_id,
                canton_id,
                direccion,
                core_financiero,
                red,
                observaciones_propuesta,
                descuento_porcentaje,
                matrix_precio,
                pj_precio,
                sic_licencias_gratuitas,
                sic_licencias_pago,
                sic_licencias_pago_precio,
                sic_licencias_core,
                sic_core_precio,
                sispla_listas_automaticas,
                sispla_precio,
                sispla_sa_precio,
                corefin_precio,
                riesgos_precio,
                protecdatos_precio,
                valor_propuesta,
                precio_venta,
                iva_porcentaje,
                iva_valor,
                total_propuesta,
                core_financiero_actual,
                propuesta_enviada,
                propuesta_fecha,
                propuesta_periodo,
                creado_por,
                created_at
            ) VALUES (
                :nombre,
                :tipo_entidad,
                :segmento_id,
                :grupo_entidad,
                :actividad_economica_id,
                :productos_ofertados,
                :ruc,
                :representante_legal_nombre,
                :representante_legal_cedula,
                :representante_legal_correo,
                :representante_legal_celular,
                :oficial_cumplimiento_nombre,
                :oficial_cumplimiento_cedula,
                :oficial_cumplimiento_correo,
                :oficial_cumplimiento_celular,
                :telefono_fijo,
                :telefono_movil,
                :correo_empresarial,
                :provincia_id,
                :canton_id,
                :direccion,
                :core_financiero,
                :red,
                :observaciones_propuesta,
                :descuento_porcentaje,
                :matrix_precio,
                :pj_precio,
                :sic_licencias_gratuitas,
                :sic_licencias_pago,
                :sic_licencias_pago_precio,
                :sic_licencias_core,
                :sic_core_precio,
                :sispla_listas_automaticas,
                :sispla_precio,
                :sispla_sa_precio,
                :corefin_precio,
                :riesgos_precio,
                :protecdatos_precio,
                :valor_propuesta,
                :precio_venta,
                :iva_porcentaje,
                :iva_valor,
                :total_propuesta,
                :core_financiero_actual,
                :propuesta_enviada,
                :propuesta_fecha,
                :propuesta_periodo,
                :creado_por,
                NOW()
            ) RETURNING id';
        $params = $this->buildParams($data);
        $params[':creado_por'] = [$data['creado_por'] ?? null, $this->nullableInt($data['creado_por'] ?? null)];
        try {
            $rows = $this->db->execute($sql, $params);
        } catch (\Throwable $e) {
            throw new RuntimeException('No se pudo registrar el prospecto.', 0, $e);
        }
        $row = is_array($rows) && isset($rows[0]['id']) ? $rows[0] : null;
        return $row ? (int)$row['id'] : 0;
    }
    public function update(int $id, array $data): bool
    {
        if ($id <= 0) {
            return false;
        }
        $sql = 'UPDATE ' . self::TABLE . ' SET
                nombre = :nombre,
                tipo_entidad = :tipo_entidad,
                segmento_id = :segmento_id,
                grupo_entidad = :grupo_entidad,
                actividad_economica_id = :actividad_economica_id,
                productos_ofertados = :productos_ofertados,
                ruc = :ruc,
                representante_legal_nombre = :representante_legal_nombre,
                representante_legal_cedula = :representante_legal_cedula,
                representante_legal_correo = :representante_legal_correo,
                representante_legal_celular = :representante_legal_celular,
                oficial_cumplimiento_nombre = :oficial_cumplimiento_nombre,
                oficial_cumplimiento_cedula = :oficial_cumplimiento_cedula,
                oficial_cumplimiento_correo = :oficial_cumplimiento_correo,
                oficial_cumplimiento_celular = :oficial_cumplimiento_celular,
                telefono_fijo = :telefono_fijo,
                telefono_movil = :telefono_movil,
                correo_empresarial = :correo_empresarial,
                provincia_id = :provincia_id,
                canton_id = :canton_id,
                direccion = :direccion,
                core_financiero = :core_financiero,
                red = :red,
                observaciones_propuesta = :observaciones_propuesta,
                descuento_porcentaje = :descuento_porcentaje,
                matrix_precio = :matrix_precio,
                pj_precio = :pj_precio,
                sic_licencias_gratuitas = :sic_licencias_gratuitas,
                sic_licencias_pago = :sic_licencias_pago,
                sic_licencias_pago_precio = :sic_licencias_pago_precio,
                sic_licencias_core = :sic_licencias_core,
                sic_core_precio = :sic_core_precio,
                sispla_listas_automaticas = :sispla_listas_automaticas,
                sispla_precio = :sispla_precio,
                sispla_sa_precio = :sispla_sa_precio,
                corefin_precio = :corefin_precio,
                riesgos_precio = :riesgos_precio,
                protecdatos_precio = :protecdatos_precio,
                valor_propuesta = :valor_propuesta,
                precio_venta = :precio_venta,
                iva_porcentaje = :iva_porcentaje,
                iva_valor = :iva_valor,
                total_propuesta = :total_propuesta,
                core_financiero_actual = :core_financiero_actual,
                propuesta_enviada = :propuesta_enviada,
                propuesta_fecha = :propuesta_fecha,
                propuesta_periodo = :propuesta_periodo,
                actualizado_por = :actualizado_por,
                updated_at = NOW()
            WHERE id = :id';
        $params = $this->buildParams($data);
        $params[':id'] = [$id, PDO::PARAM_INT];
        $params[':actualizado_por'] = [$data['actualizado_por'] ?? null, $this->nullableInt($data['actualizado_por'] ?? null)];
        try {
            $this->db->execute($sql, $params);
        } catch (\Throwable $e) {
            throw new RuntimeException('No se pudo actualizar el prospecto.', 0, $e);
        }
        return true;
    }
    public function delete(int $id): bool
    {
        if ($id <= 0) {
            return false;
        }
        try {
            $this->db->execute('DELETE FROM ' . self::TABLE . ' WHERE id = :id', [':id' => [$id, PDO::PARAM_INT]]);
        } catch (\Throwable $e) {
            throw new RuntimeException('No se pudo eliminar el prospecto.', 0, $e);
        }
        return true;
    }
    public function listado(): array
    {
        $sql = 'SELECT id, nombre FROM ' . self::TABLE . ' ORDER BY nombre ASC';
        try {
            $rows = $this->db->fetchAll($sql);
        } catch (\Throwable $e) {
            throw new RuntimeException('No se pudo obtener prospectos.', 0, $e);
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
    public function suggest(string $q, int $limit = 8): array
    {
        $q = trim($q);
        if ($q === '') {
            return [];
        }
        $limit = max(1, min(20, $limit));
        $like = '%' . $q . '%';
        $sql = 'SELECT id, nombre, ruc
            FROM ' . self::TABLE . '
            WHERE unaccent(lower(nombre)) LIKE unaccent(lower(:like))
               OR ruc LIKE :like
            ORDER BY nombre
            LIMIT :limit';
        $params = [
            ':like' => [$like, PDO::PARAM_STR],
            ':limit' => [$limit, PDO::PARAM_INT],
        ];
        try {
            $rows = $this->db->fetchAll($sql, $params);
        } catch (\Throwable $e) {
            throw new RuntimeException('Error al obtener sugerencias de prospectos.', 0, $e);
        }
        $suggestions = [];
        foreach ($rows as $row) {
            $suggestions[] = [
                'id' => isset($row['id']) ? (int)$row['id'] : null,
                'term' => (string)($row['nombre'] ?? ''),
                'label' => trim((string)($row['nombre'] ?? '') . (isset($row['ruc']) && $row['ruc'] !== '' ? ' · RUC ' . $row['ruc'] : '')),
            ];
        }
        return $suggestions;
    }
    private function mapRow(array $row): array
    {
        $productos = $this->decodeProductos($row['productos_ofertados'] ?? null);
        return [
            'id' => isset($row['id']) ? (int)$row['id'] : 0,
            'nombre' => isset($row['nombre']) ? (string)$row['nombre'] : '',
            'tipo_entidad' => isset($row['tipo_entidad']) ? (string)$row['tipo_entidad'] : '',
            'segmento_id' => isset($row['segmento_id']) ? (int)$row['segmento_id'] : null,
            'grupo_entidad' => isset($row['grupo_entidad']) ? (int)$row['grupo_entidad'] : null,
            'actividad_economica_id' => isset($row['actividad_economica_id']) ? (int)$row['actividad_economica_id'] : null,
            'productos_ofertados' => $productos,
            'ruc' => isset($row['ruc']) && $row['ruc'] !== '' ? (string)$row['ruc'] : null,
            'representante_legal_nombre' => isset($row['representante_legal_nombre']) ? (string)$row['representante_legal_nombre'] : '',
            'representante_legal_cedula' => isset($row['representante_legal_cedula']) ? (string)$row['representante_legal_cedula'] : '',
            'representante_legal_correo' => isset($row['representante_legal_correo']) ? (string)$row['representante_legal_correo'] : '',
            'representante_legal_celular' => isset($row['representante_legal_celular']) ? (string)$row['representante_legal_celular'] : '',
            'oficial_cumplimiento_nombre' => isset($row['oficial_cumplimiento_nombre']) ? (string)$row['oficial_cumplimiento_nombre'] : '',
            'oficial_cumplimiento_cedula' => isset($row['oficial_cumplimiento_cedula']) ? (string)$row['oficial_cumplimiento_cedula'] : '',
            'oficial_cumplimiento_correo' => isset($row['oficial_cumplimiento_correo']) ? (string)$row['oficial_cumplimiento_correo'] : '',
            'oficial_cumplimiento_celular' => isset($row['oficial_cumplimiento_celular']) ? (string)$row['oficial_cumplimiento_celular'] : '',
            'telefono_fijo' => isset($row['telefono_fijo']) ? (string)$row['telefono_fijo'] : '',
            'telefono_movil' => isset($row['telefono_movil']) ? (string)$row['telefono_movil'] : '',
            'correo_empresarial' => isset($row['correo_empresarial']) ? (string)$row['correo_empresarial'] : '',
            'provincia_id' => isset($row['provincia_id']) ? (int)$row['provincia_id'] : null,
            'provincia_nombre' => isset($row['provincia_nombre']) ? (string)$row['provincia_nombre'] : '',
            'canton_id' => isset($row['canton_id']) ? (int)$row['canton_id'] : null,
            'canton_nombre' => isset($row['canton_nombre']) ? (string)$row['canton_nombre'] : '',
            'direccion' => isset($row['direccion']) ? (string)$row['direccion'] : '',
            'core_financiero' => isset($row['core_financiero']) ? (string)$row['core_financiero'] : '',
            'red' => isset($row['red']) ? (string)$row['red'] : '',
            'observaciones_propuesta' => isset($row['observaciones_propuesta']) ? (string)$row['observaciones_propuesta'] : '',
            'descuento_porcentaje' => isset($row['descuento_porcentaje']) ? (float)$row['descuento_porcentaje'] : null,
            'matrix_precio' => isset($row['matrix_precio']) ? (float)$row['matrix_precio'] : null,
            'pj_precio' => isset($row['pj_precio']) ? (float)$row['pj_precio'] : null,
            'sic_licencias_gratuitas' => isset($row['sic_licencias_gratuitas']) ? (int)$row['sic_licencias_gratuitas'] : null,
            'sic_licencias_pago' => isset($row['sic_licencias_pago']) ? (int)$row['sic_licencias_pago'] : null,
            'sic_licencias_pago_precio' => isset($row['sic_licencias_pago_precio']) ? (float)$row['sic_licencias_pago_precio'] : null,
            'sic_licencias_core' => isset($row['sic_licencias_core']) ? (string)$row['sic_licencias_core'] : '',
            'sic_core_precio' => isset($row['sic_core_precio']) ? (float)$row['sic_core_precio'] : null,
            'sispla_listas_automaticas' => isset($row['sispla_listas_automaticas']) ? (string)$row['sispla_listas_automaticas'] : '',
            'sispla_precio' => isset($row['sispla_precio']) ? (float)$row['sispla_precio'] : null,
            'sispla_sa_precio' => isset($row['sispla_sa_precio']) ? (float)$row['sispla_sa_precio'] : null,
            'corefin_precio' => isset($row['corefin_precio']) ? (float)$row['corefin_precio'] : null,
            'riesgos_precio' => isset($row['riesgos_precio']) ? (float)$row['riesgos_precio'] : null,
            'protecdatos_precio' => isset($row['protecdatos_precio']) ? (float)$row['protecdatos_precio'] : null,
            'valor_propuesta' => isset($row['valor_propuesta']) ? (float)$row['valor_propuesta'] : null,
            'precio_venta' => isset($row['precio_venta']) ? (float)$row['precio_venta'] : null,
            'iva_porcentaje' => isset($row['iva_porcentaje']) ? (float)$row['iva_porcentaje'] : null,
            'iva_valor' => isset($row['iva_valor']) ? (float)$row['iva_valor'] : null,
            'total_propuesta' => isset($row['total_propuesta']) ? (float)$row['total_propuesta'] : null,
            'estado_comercial' => isset($row['estado_comercial']) ? (string)$row['estado_comercial'] : 'activo',
            'etapa_comercial' => isset($row['etapa_comercial']) ? (string)$row['etapa_comercial'] : 'propuesta',
            'entidad_id' => isset($row['entidad_id']) ? (int)$row['entidad_id'] : null,
            'estado_actualizado_en' => isset($row['estado_actualizado_en']) ? (string)$row['estado_actualizado_en'] : null,
            'created_at' => isset($row['created_at']) ? (string)$row['created_at'] : '',
            'core_financiero_actual' => isset($row['core_financiero_actual']) ? (string)$row['core_financiero_actual'] : '',
            'propuesta_enviada' => isset($row['propuesta_enviada']) ? (string)$row['propuesta_enviada'] : 'no_enviado',
            'propuesta_fecha' => isset($row['propuesta_fecha']) ? (string)$row['propuesta_fecha'] : '',
            'propuesta_periodo' => isset($row['propuesta_periodo']) ? (string)$row['propuesta_periodo'] : 'mensual',
        ];
    }
    public function actualizarEstadoComercial(int $id, string $estado, ?string $etapa = null, ?int $entidadId = null, ?string $fecha = null): bool
    {
        if ($id <= 0) {
            return false;
        }
        $campos = ['estado_comercial = :estado'];
        $params = [
            ':estado' => [$estado, PDO::PARAM_STR],
            ':id' => [$id, PDO::PARAM_INT],
        ];
        if ($etapa !== null) {
            $campos[] = 'etapa_comercial = :etapa';
            $params[':etapa'] = [$etapa, PDO::PARAM_STR];
        }
        if ($entidadId !== null) {
            $campos[] = 'entidad_id = :entidad';
            $params[':entidad'] = [$entidadId, PDO::PARAM_INT];
        }
        $campos[] = 'estado_actualizado_en = :fecha';
        $params[':fecha'] = [$fecha ?? date('Y-m-d H:i:s'), PDO::PARAM_STR];
        $sql = 'UPDATE ' . self::TABLE . ' SET ' . implode(', ', $campos) . ' WHERE id = :id';
        try {
            $this->db->execute($sql, $params);
        } catch (\Throwable $e) {
            throw new RuntimeException('No se pudo actualizar el estado del prospecto.', 0, $e);
        }
        return true;
    }
    public function actualizarEtapaComercial(int $id, string $etapa): bool
    {
        if ($id <= 0) {
            return false;
        }
        $sql = 'UPDATE ' . self::TABLE . ' SET etapa_comercial = :etapa, estado_actualizado_en = NOW() WHERE id = :id';
        try {
            $this->db->execute($sql, [
                ':etapa' => [$etapa, PDO::PARAM_STR],
                ':id' => [$id, PDO::PARAM_INT],
            ]);
        } catch (\Throwable $e) {
            throw new RuntimeException('No se pudo actualizar la etapa del prospecto.', 0, $e);
        }
        return true;
    }
    public function actualizarPropuesta(int $id, array $data, ?int $userId = null): bool
    {
        if ($id <= 0) {
            return false;
        }
        $productos = $this->encodeProductos($data['productos_ofertados'] ?? null);
        $sql = 'UPDATE ' . self::TABLE . ' SET
            productos_ofertados = :productos_ofertados,
            matrix_precio = :matrix_precio,
            pj_precio = :pj_precio,
            sic_licencias_gratuitas = :sic_licencias_gratuitas,
            sic_licencias_pago = :sic_licencias_pago,
            sic_licencias_pago_precio = :sic_licencias_pago_precio,
            sic_licencias_core = :sic_licencias_core,
            sic_core_precio = :sic_core_precio,
            sispla_listas_automaticas = :sispla_listas_automaticas,
            sispla_precio = :sispla_precio,
            sispla_sa_precio = :sispla_sa_precio,
            corefin_precio = :corefin_precio,
            riesgos_precio = :riesgos_precio,
            protecdatos_precio = :protecdatos_precio,
            valor_propuesta = :valor_propuesta,
            precio_venta = :precio_venta,
            descuento_porcentaje = :descuento_porcentaje,
            iva_porcentaje = :iva_porcentaje,
            iva_valor = :iva_valor,
            total_propuesta = :total_propuesta,
            observaciones_propuesta = :observaciones_propuesta,
            propuesta_periodo = :propuesta_periodo,
            actualizado_por = :actualizado_por,
            updated_at = NOW()
        WHERE id = :id';
        $params = [
            ':productos_ofertados' => [$productos, $productos === null ? PDO::PARAM_NULL : PDO::PARAM_STR],
            ':matrix_precio' => [$data['matrix_precio'] ?? null, $this->nullableDecimal($data['matrix_precio'] ?? null)],
            ':pj_precio' => [$data['pj_precio'] ?? null, $this->nullableDecimal($data['pj_precio'] ?? null)],
            ':sic_licencias_gratuitas' => [$data['sic_licencias_gratuitas'] ?? null, $this->nullableInt($data['sic_licencias_gratuitas'] ?? null)],
            ':sic_licencias_pago' => [$data['sic_licencias_pago'] ?? null, $this->nullableInt($data['sic_licencias_pago'] ?? null)],
            ':sic_licencias_pago_precio' => [$data['sic_licencias_pago_precio'] ?? null, $this->nullableDecimal($data['sic_licencias_pago_precio'] ?? null)],
            ':sic_licencias_core' => [$data['sic_licencias_core'] ?? null, $this->nullableStr($data['sic_licencias_core'] ?? null)],
            ':sic_core_precio' => [$data['sic_core_precio'] ?? null, $this->nullableDecimal($data['sic_core_precio'] ?? null)],
            ':sispla_listas_automaticas' => [$data['sispla_listas_automaticas'] ?? null, $this->nullableStr($data['sispla_listas_automaticas'] ?? null)],
            ':sispla_precio' => [$data['sispla_precio'] ?? null, $this->nullableDecimal($data['sispla_precio'] ?? null)],
            ':sispla_sa_precio' => [$data['sispla_sa_precio'] ?? null, $this->nullableDecimal($data['sispla_sa_precio'] ?? null)],
            ':corefin_precio' => [$data['corefin_precio'] ?? null, $this->nullableDecimal($data['corefin_precio'] ?? null)],
            ':riesgos_precio' => [$data['riesgos_precio'] ?? null, $this->nullableDecimal($data['riesgos_precio'] ?? null)],
            ':protecdatos_precio' => [$data['protecdatos_precio'] ?? null, $this->nullableDecimal($data['protecdatos_precio'] ?? null)],
            ':valor_propuesta' => [$data['valor_propuesta'] ?? null, $this->nullableDecimal($data['valor_propuesta'] ?? null)],
            ':precio_venta' => [$data['precio_venta'] ?? null, $this->nullableDecimal($data['precio_venta'] ?? null)],
            ':descuento_porcentaje' => [$data['descuento_porcentaje'] ?? null, $this->nullableDecimal($data['descuento_porcentaje'] ?? null)],
            ':iva_porcentaje' => [$data['iva_porcentaje'] ?? null, $this->nullableDecimal($data['iva_porcentaje'] ?? null)],
            ':iva_valor' => [$data['iva_valor'] ?? null, $this->nullableDecimal($data['iva_valor'] ?? null)],
            ':total_propuesta' => [$data['total_propuesta'] ?? null, $this->nullableDecimal($data['total_propuesta'] ?? null)],
            ':observaciones_propuesta' => [$data['observaciones_propuesta'] ?? null, $this->nullableStr($data['observaciones_propuesta'] ?? null)],
            ':propuesta_periodo' => [$data['propuesta_periodo'] ?? null, $this->nullableStr($data['propuesta_periodo'] ?? null)],
            ':actualizado_por' => [$userId ?? null, $this->nullableInt($userId ?? null)],
            ':id' => [$id, PDO::PARAM_INT],
        ];
        try {
            $this->db->execute($sql, $params);
        } catch (\Throwable $e) {
            throw new RuntimeException('No se pudo actualizar la propuesta.', 0, $e);
        }
        return true;
    }
    public function actualizarRepresentante(int $id, array $data, ?int $userId = null): bool
    {
        if ($id <= 0) {
            return false;
        }
        $sql = 'UPDATE ' . self::TABLE . ' SET
            representante_legal_nombre = :representante_legal_nombre,
            representante_legal_cedula = :representante_legal_cedula,
            representante_legal_correo = :representante_legal_correo,
            representante_legal_celular = :representante_legal_celular,
            actualizado_por = :actualizado_por,
            updated_at = NOW()
        WHERE id = :id';
        $params = [
            ':representante_legal_nombre' => [$data['representante_legal_nombre'] ?? null, $this->nullableStr($data['representante_legal_nombre'] ?? null)],
            ':representante_legal_cedula' => [$data['representante_legal_cedula'] ?? null, $this->nullableStr($data['representante_legal_cedula'] ?? null)],
            ':representante_legal_correo' => [$data['representante_legal_correo'] ?? null, $this->nullableStr($data['representante_legal_correo'] ?? null)],
            ':representante_legal_celular' => [$data['representante_legal_celular'] ?? null, $this->nullableStr($data['representante_legal_celular'] ?? null)],
            ':actualizado_por' => [$userId ?? null, $this->nullableInt($userId ?? null)],
            ':id' => [$id, \PDO::PARAM_INT],
        ];
        try {
            $this->db->execute($sql, $params);
        } catch (\Throwable $e) {
            throw new RuntimeException('No se pudo actualizar el representante legal.', 0, $e);
        }
        return true;
    }
    private function buildParams(array $data): array
    {
        $productos = $this->encodeProductos($data['productos_ofertados'] ?? null);
        return [
            ':nombre' => [$data['nombre'] ?? '', PDO::PARAM_STR],
            ':tipo_entidad' => [$data['tipo_entidad'] ?? 'cooperativa', PDO::PARAM_STR],
            ':segmento_id' => [$data['segmento_id'] ?? null, $this->nullableInt($data['segmento_id'] ?? null)],
            ':grupo_entidad' => [$data['grupo_entidad'] ?? null, $this->nullableInt($data['grupo_entidad'] ?? null)],
            ':actividad_economica_id' => [$data['actividad_economica_id'] ?? null, $this->nullableInt($data['actividad_economica_id'] ?? null)],
            ':productos_ofertados' => [$productos, $productos === null ? PDO::PARAM_NULL : PDO::PARAM_STR],
            ':ruc' => [$data['ruc'] ?? null, $this->nullableStr($data['ruc'] ?? null)],
            ':representante_legal_nombre' => [$data['representante_legal_nombre'] ?? null, $this->nullableStr($data['representante_legal_nombre'] ?? null)],
            ':representante_legal_cedula' => [$data['representante_legal_cedula'] ?? null, $this->nullableStr($data['representante_legal_cedula'] ?? null)],
            ':representante_legal_correo' => [$data['representante_legal_correo'] ?? null, $this->nullableStr($data['representante_legal_correo'] ?? null)],
            ':representante_legal_celular' => [$data['representante_legal_celular'] ?? null, $this->nullableStr($data['representante_legal_celular'] ?? null)],
            ':oficial_cumplimiento_nombre' => [$data['oficial_cumplimiento_nombre'] ?? null, $this->nullableStr($data['oficial_cumplimiento_nombre'] ?? null)],
            ':oficial_cumplimiento_cedula' => [$data['oficial_cumplimiento_cedula'] ?? null, $this->nullableStr($data['oficial_cumplimiento_cedula'] ?? null)],
            ':oficial_cumplimiento_correo' => [$data['oficial_cumplimiento_correo'] ?? null, $this->nullableStr($data['oficial_cumplimiento_correo'] ?? null)],
            ':oficial_cumplimiento_celular' => [$data['oficial_cumplimiento_celular'] ?? null, $this->nullableStr($data['oficial_cumplimiento_celular'] ?? null)],
            ':telefono_fijo' => [$data['telefono_fijo'] ?? null, $this->nullableStr($data['telefono_fijo'] ?? null)],
            ':telefono_movil' => [$data['telefono_movil'] ?? null, $this->nullableStr($data['telefono_movil'] ?? null)],
            ':correo_empresarial' => [$data['correo_empresarial'] ?? null, $this->nullableStr($data['correo_empresarial'] ?? null)],
            ':provincia_id' => [$data['provincia_id'] ?? null, $this->nullableInt($data['provincia_id'] ?? null)],
            ':canton_id' => [$data['canton_id'] ?? null, $this->nullableInt($data['canton_id'] ?? null)],
            ':direccion' => [$data['direccion'] ?? null, $this->nullableStr($data['direccion'] ?? null)],
            ':core_financiero' => [$data['core_financiero'] ?? null, $this->nullableStr($data['core_financiero'] ?? null)],
            ':red' => [$data['red'] ?? null, $this->nullableStr($data['red'] ?? null)],
            ':observaciones_propuesta' => [$data['observaciones_propuesta'] ?? null, $this->nullableStr($data['observaciones_propuesta'] ?? null)],
            ':descuento_porcentaje' => [$data['descuento_porcentaje'] ?? null, $this->nullableDecimal($data['descuento_porcentaje'] ?? null)],
            ':matrix_precio' => [$data['matrix_precio'] ?? null, $this->nullableDecimal($data['matrix_precio'] ?? null)],
            ':pj_precio' => [$data['pj_precio'] ?? null, $this->nullableDecimal($data['pj_precio'] ?? null)],
            ':sic_licencias_gratuitas' => [$data['sic_licencias_gratuitas'] ?? null, $this->nullableInt($data['sic_licencias_gratuitas'] ?? null)],
            ':sic_licencias_pago' => [$data['sic_licencias_pago'] ?? null, $this->nullableInt($data['sic_licencias_pago'] ?? null)],
            ':sic_licencias_pago_precio' => [$data['sic_licencias_pago_precio'] ?? null, $this->nullableDecimal($data['sic_licencias_pago_precio'] ?? null)],
            ':sic_licencias_core' => [$data['sic_licencias_core'] ?? null, $this->nullableStr($data['sic_licencias_core'] ?? null)],
            ':sic_core_precio' => [$data['sic_core_precio'] ?? null, $this->nullableDecimal($data['sic_core_precio'] ?? null)],
            ':sispla_listas_automaticas' => [$data['sispla_listas_automaticas'] ?? null, $this->nullableStr($data['sispla_listas_automaticas'] ?? null)],
            ':sispla_precio' => [$data['sispla_precio'] ?? null, $this->nullableDecimal($data['sispla_precio'] ?? null)],
            ':sispla_sa_precio' => [$data['sispla_sa_precio'] ?? null, $this->nullableDecimal($data['sispla_sa_precio'] ?? null)],
            ':corefin_precio' => [$data['corefin_precio'] ?? null, $this->nullableDecimal($data['corefin_precio'] ?? null)],
            ':riesgos_precio' => [$data['riesgos_precio'] ?? null, $this->nullableDecimal($data['riesgos_precio'] ?? null)],
            ':protecdatos_precio' => [$data['protecdatos_precio'] ?? null, $this->nullableDecimal($data['protecdatos_precio'] ?? null)],
            ':valor_propuesta' => [$data['valor_propuesta'] ?? null, $this->nullableDecimal($data['valor_propuesta'] ?? null)],
            ':precio_venta' => [$data['precio_venta'] ?? null, $this->nullableDecimal($data['precio_venta'] ?? null)],
            ':iva_porcentaje' => [$data['iva_porcentaje'] ?? null, $this->nullableDecimal($data['iva_porcentaje'] ?? null)],
            ':iva_valor' => [$data['iva_valor'] ?? null, $this->nullableDecimal($data['iva_valor'] ?? null)],
            ':total_propuesta' => [$data['total_propuesta'] ?? null, $this->nullableDecimal($data['total_propuesta'] ?? null)],
            ':core_financiero_actual' => [$data['core_financiero_actual'] ?? null, $this->nullableStr($data['core_financiero_actual'] ?? null)],
            ':propuesta_enviada' => [$data['propuesta_enviada'] ?? 'no_enviado', PDO::PARAM_STR],
            ':propuesta_fecha' => [$data['propuesta_fecha'] ?? null, $this->nullableStr($data['propuesta_fecha'] ?? null)],
            ':propuesta_periodo' => [$data['propuesta_periodo'] ?? null, $this->nullableStr($data['propuesta_periodo'] ?? null)],
        ];
    }
    private function nullableStr($value): int
    {
        return ($value === null || $value === '') ? PDO::PARAM_NULL : PDO::PARAM_STR;
    }
    private function nullableInt($value): int
    {
        return ($value === null || $value === '' || (int)$value <= 0) ? PDO::PARAM_NULL : PDO::PARAM_INT;
    }
    private function nullableDecimal($value): int
    {
        if ($value === null || $value === '') {
            return PDO::PARAM_NULL;
        }
        return PDO::PARAM_STR;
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
    private function encodeProductos($value): ?string
    {
        if (!is_array($value)) {
            return null;
        }
        $items = [];
        foreach ($value as $entry) {
            $id = (int)$entry;
            if ($id > 0 && !in_array($id, $items, true)) {
                $items[] = $id;
            }
        }
        if (!$items) {
            return null;
        }
        $json = json_encode(array_values($items));
        return $json !== false ? $json : null;
    }
}