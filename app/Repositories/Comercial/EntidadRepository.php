<?php
declare(strict_types=1);
namespace App\Repositories\Comercial;
use App\Repositories\BaseRepository;
use PDO;
use RuntimeException;
final class EntidadRepository extends BaseRepository
{
    private const T_COOP            = 'public.cooperativas';
    private const COL_ID            = 'id_cooperativa';
    private const COL_NOMBRE        = 'nombre';
    private const COL_RUC           = 'ruc';
    private const COL_TELF          = 'telefono';
    private const COL_TFIJ          = 'telefono_fijo_1';
    private const COL_TMOV          = 'telefono_movil';
    private const COL_MAIL          = 'email';
    private const COL_ACTV          = 'activa';
    private const COL_PROV          = 'provincia_id';
    private const COL_CANTON        = 'canton_id';
    private const COL_TIPO          = 'tipo_entidad';
    private const COL_SEGMENTO      = 'id_segmento';
    private const COL_GRUPO         = 'grupo_entidad';
    private const COL_NOTAS         = 'notas';
    private const COL_LOGO          = 'logo_path';
    private const COL_CALLE         = 'direccion_calle';
    private const COL_INTERSECCION  = 'direccion_interseccion';
    private const COL_CORE_FIN_ACTUAL = 'core_financiero_actual';
    private const COL_ENTORNO       = 'entorno_instalacion';
    private const COL_RED           = 'red';
    private const COL_CREATED       = 'fecha_registro';
    private const T_SERV            = 'public.servicios';
    private const COL_ID_SERV       = 'id_servicio';
    private const COL_NOM_SERV      = 'nombre_servicio';
    private const COL_SERV_ACTIVO   = 'activo';
    private const T_SEG             = 'public.segmentos';
    private const COL_ID_SEG        = 'id_segmento';
    private const COL_NOM_SEG       = 'nombre_segmento';
    private const T_PIVOT           = 'public.cooperativa_servicio';
    private const PIV_COOP          = 'id_cooperativa';
    private const PIV_SERV          = 'id_servicio';
    private const PIV_ACTIVO        = 'activo';
    private const T_CONTRATOS       = 'public.contrataciones_servicios';
    private const COL_CONTRATO_TOTAL = 'valor_total';
    private const COL_CONTRATO_BASE  = 'valor_contratado';
    private const COL_CONTRATO_LIC   = 'numero_licencias';
    private const COL_CONTRATO_ACTIVO = 'activo';
    private const SERVICE_MATRIX    = 1;
    private const SERVICE_CORE      = 8;
    private const SERVICE_RIESGOS   = 9;

    public function estadisticas(string $q, array $normalizedFilters): array
    {
        $hasQ  = $q !== '' ? 1 : 0;
        $qLike = '%' . $q . '%';

        $bindings = array(
            ':has_q'  => array($hasQ, PDO::PARAM_INT),
            ':q_like' => array($qLike, PDO::PARAM_STR),
        );
        $conditions = array(
            '(:has_q = 0 OR (unaccent(lower(c.' . self::COL_NOMBRE . ')) LIKE unaccent(lower(:q_like)) OR c.' . self::COL_RUC . ' LIKE :q_like))',
        );

        if (!empty($normalizedFilters['provincia_id'])) {
            $conditions[] = 'COALESCE(c.' . self::COL_PROV . ', df.provincia_id) = :provincia_id';
            $bindings[':provincia_id'] = array((int)$normalizedFilters['provincia_id'], PDO::PARAM_INT);
        }
        if (!empty($normalizedFilters['canton_id'])) {
            $conditions[] = 'COALESCE(c.' . self::COL_CANTON . ', df.canton_id) = :canton_id';
            $bindings[':canton_id'] = array((int)$normalizedFilters['canton_id'], PDO::PARAM_INT);
        }
        if (!empty($normalizedFilters['tipo_entidad'])) {
            $tipoAlt = $normalizedFilters['tipo_entidad_alt'] ?? null;
            $conditions[] = '(c.' . self::COL_TIPO . ' = :tipo_entidad' . ($tipoAlt !== null ? ' OR c.' . self::COL_TIPO . ' = :tipo_entidad_alt' : '') . ')';
            $bindings[':tipo_entidad'] = array((string)$normalizedFilters['tipo_entidad'], PDO::PARAM_STR);
            if ($tipoAlt !== null) {
                $bindings[':tipo_entidad_alt'] = array((string)$tipoAlt, PDO::PARAM_STR);
            }
        }
        if (!empty($normalizedFilters['segmento_id'])) {
            $conditions[] = 'c.' . self::COL_SEGMENTO . ' = :segmento_id';
            $bindings[':segmento_id'] = array((int)$normalizedFilters['segmento_id'], PDO::PARAM_INT);
        }
        if (!empty($normalizedFilters['servicios'])) {
            $svcParams = array();
            foreach ($normalizedFilters['servicios'] as $idx => $svcId) {
                $param = ':svc' . $idx;
                $svcParams[] = $param;
                $bindings[$param] = array((int)$svcId, PDO::PARAM_INT);
            }
            $conditions[] = 'EXISTS (SELECT 1 FROM ' . self::T_PIVOT . ' cs WHERE cs.' . self::PIV_COOP . ' = c.' . self::COL_ID . ' AND cs.' . self::PIV_ACTIVO . ' = true AND cs.' . self::PIV_SERV . ' IN (' . implode(',', $svcParams) . '))';
        }
        $conditions[] = 'COALESCE(c.' . self::COL_ACTV . ', true) = true';

        $baseJoins = 'FROM ' . self::T_COOP . ' c'
            . ' LEFT JOIN public.datos_facturacion df ON df.id_cooperativa = c.' . self::COL_ID
            . ' LEFT JOIN public.provincia prov ON prov.id = COALESCE(c.' . self::COL_PROV . ', df.provincia_id)'
            . ' LEFT JOIN public.canton can ON can.id = COALESCE(c.' . self::COL_CANTON . ', df.canton_id)';

        $where = 'WHERE ' . implode(' AND ', $conditions);

        $result = array('por_segmento' => array(), 'por_tipo' => array(), 'por_servicio' => array());

        try {
            $rows = $this->db->fetchAll(
                'SELECT COALESCE(seg.' . self::COL_NOM_SEG . ', \'Sin segmento\') AS label, COUNT(c.' . self::COL_ID . ') AS total'
                . ' ' . $baseJoins
                . ' LEFT JOIN ' . self::T_SEG . ' seg ON seg.' . self::COL_ID_SEG . ' = c.' . self::COL_SEGMENTO
                . ' ' . $where
                . ' GROUP BY seg.' . self::COL_NOM_SEG . ' ORDER BY total DESC',
                $bindings
            );
            $result['por_segmento'] = is_array($rows) ? $rows : array();
        } catch (\Throwable $e) {
            $result['por_segmento'] = array();
        }

        try {
            $rows = $this->db->fetchAll(
                'SELECT COALESCE(c.' . self::COL_TIPO . ', \'Sin tipo\') AS label, COUNT(c.' . self::COL_ID . ') AS total'
                . ' ' . $baseJoins
                . ' ' . $where
                . ' GROUP BY c.' . self::COL_TIPO . ' ORDER BY total DESC',
                $bindings
            );
            $result['por_tipo'] = is_array($rows) ? $rows : array();
        } catch (\Throwable $e) {
            $result['por_tipo'] = array();
        }

        try {
            $rows = $this->db->fetchAll(
                'SELECT s.' . self::COL_NOM_SERV . ' AS label, COUNT(DISTINCT c.' . self::COL_ID . ') AS total'
                . ' ' . $baseJoins
                . ' LEFT JOIN ' . self::T_PIVOT . ' cs ON cs.' . self::PIV_COOP . ' = c.' . self::COL_ID . ' AND cs.' . self::PIV_ACTIVO . ' = true'
                . ' LEFT JOIN ' . self::T_SERV . ' s ON s.' . self::COL_ID_SERV . ' = cs.' . self::PIV_SERV
                . ' ' . $where
                . ' AND s.' . self::COL_NOM_SERV . ' IS NOT NULL'
                . ' GROUP BY s.' . self::COL_NOM_SERV . ' ORDER BY total DESC',
                $bindings
            );
            $result['por_servicio'] = is_array($rows) ? $rows : array();
        } catch (\Throwable $e) {
            $result['por_servicio'] = array();
        }

        return $result;
    }

    public function search(string $q, int $page, int $perPage, array $filters = array()): array
    {
        $filters = $this->normalizeSearchFilters($filters, $q);
        $page    = max(1, $page);
        $perPage = max(1, min(60, $perPage));
        $offset  = ($page - 1) * $perPage;
        $q     = $filters['q'];
        $hasQ  = $q !== '' ? 1 : 0;
        $qLike = '%' . $q . '%';
        $bindings = array(
            ':has_q'  => array($hasQ, PDO::PARAM_INT),
            ':q_like' => array($qLike, PDO::PARAM_STR),
        );
        $conditions = array(
            '('
            . ' :has_q = 0'
            . ' OR ('
            . '     unaccent(lower(c.' . self::COL_NOMBRE . ')) LIKE unaccent(lower(:q_like))'
            . '     OR c.' . self::COL_RUC . ' LIKE :q_like'
            . ' )'
            . ')',
        );
        if ($filters['provincia_id'] !== null) {
            $conditions[] = 'COALESCE(c.' . self::COL_PROV . ', df.provincia_id) = :provincia_id';
            $bindings[':provincia_id'] = array((int)$filters['provincia_id'], PDO::PARAM_INT);
        }
        if ($filters['canton_id'] !== null) {
            $conditions[] = 'COALESCE(c.' . self::COL_CANTON . ', df.canton_id) = :canton_id';
            $bindings[':canton_id'] = array((int)$filters['canton_id'], PDO::PARAM_INT);
        }
        if ($filters['tipo_entidad'] !== null) {
            $conditions[] = '('
                . 'c.' . self::COL_TIPO . ' = :tipo_entidad'
                . ($filters['tipo_entidad_alt'] !== null ? ' OR c.' . self::COL_TIPO . ' = :tipo_entidad_alt' : '')
                . ')';
            $bindings[':tipo_entidad'] = array((string)$filters['tipo_entidad'], PDO::PARAM_STR);
            if ($filters['tipo_entidad_alt'] !== null) {
                $bindings[':tipo_entidad_alt'] = array((string)$filters['tipo_entidad_alt'], PDO::PARAM_STR);
            }
        }
        if ($filters['segmento_id'] !== null) {
            $conditions[] = 'c.' . self::COL_SEGMENTO . ' = :segmento_id';
            $bindings[':segmento_id'] = array((int)$filters['segmento_id'], PDO::PARAM_INT);
        }
        if (!empty($filters['servicios'])) {
            $svcParams = array();
            foreach ($filters['servicios'] as $idx => $svcId) {
                $param = ':svc' . $idx;
                $svcParams[] = $param;
                $bindings[$param] = array((int)$svcId, PDO::PARAM_INT);
            }
            $conditions[] = 'EXISTS ('
                . 'SELECT 1 FROM ' . self::T_PIVOT . ' cs'
                . ' WHERE cs.' . self::PIV_COOP . ' = c.' . self::COL_ID
                . '   AND cs.' . self::PIV_ACTIVO . ' = true'
                . '   AND cs.' . self::PIV_SERV . ' IN (' . implode(',', $svcParams) . ')'
                . ')';
        }
        if (array_key_exists('activa', $filters) && $filters['activa'] !== null) {
            $conditions[] = 'COALESCE(c.' . self::COL_ACTV . ', true) = :activa';
            $bindings[':activa'] = array((bool)$filters['activa'], PDO::PARAM_BOOL);
        }
        $whereSql = implode("\n  AND ", $conditions);
        $countSql = implode("\n", array(
            'SELECT COUNT(*) AS total',
            'FROM ' . self::T_COOP . ' c',
            'LEFT JOIN public.datos_facturacion df ON df.id_cooperativa = c.' . self::COL_ID,
            'LEFT JOIN public.provincia prov ON prov.id = COALESCE(c.' . self::COL_PROV . ', df.provincia_id)',
            'LEFT JOIN public.canton can ON can.id = COALESCE(c.' . self::COL_CANTON . ', df.canton_id)',
            'WHERE ' . $whereSql,
        ));
        try {
            $countRow = $this->db->fetch($countSql, $bindings);
        } catch (\Throwable $e) {
            throw new RuntimeException('Error al contar entidades.', 0, $e);
        }
        $total = $countRow ? (int)$countRow['total'] : 0;
        if ($total === 0) {
            return array(
                'items'   => array(),
                'total'   => 0,
                'page'    => $page,
                'perPage' => $perPage,
            );
        }
        $sqlLines = array(
            'SELECT',
            '    c.' . self::COL_ID . ' AS id,',
            '    c.' . self::COL_ID . ' AS id_cooperativa,',
            '    c.' . self::COL_ID . ' AS id_entidad,',
            '    c.' . self::COL_NOMBRE . ' AS nombre,',
            '    c.' . self::COL_RUC . ' AS ruc,',
            '    c.' . self::COL_TIPO . ' AS tipo_entidad,',
            '    c.' . self::COL_SEGMENTO . ' AS id_segmento,',
            '    seg.' . self::COL_NOM_SEG . ' AS segmento_nombre,',
            '    c.' . self::COL_GRUPO . ' AS grupo_entidad,',
            '    COALESCE(svc.servicios_text, ' . "''" . ') AS servicios_text,',
            '    NULLIF(TRIM(c.' . self::COL_LOGO . '), ' . "''" . ') AS logo_path,',
            '    COALESCE(c.' . self::COL_PROV . ', df.provincia_id) AS provincia_id,',
            '    prov.nombre AS provincia_nombre,',
            '    COALESCE(c.' . self::COL_CANTON . ', df.canton_id) AS canton_id,',
            '    can.nombre AS canton_nombre,',
            '    phone_data.telefonos_json,',
            '    NULLIF(TRIM(c.' . self::COL_MAIL . '), ' . "''" . ') AS email_principal,',
            '    svc.servicios_json,',
            '    COALESCE(svc.servicios_count, 0) AS servicios_count,',
            '    c.' . self::COL_CALLE . ' AS direccion_calle,',
            '    c.' . self::COL_INTERSECCION . ' AS direccion_interseccion,',
            '    df.direccion AS direccion_facturacion,',
            '    c.' . self::COL_CREATED . ' AS fecha_registro,',
            '    fact.total_facturacion,',
            '    fact.sic_licencias',
            'FROM ' . self::T_COOP . ' c',
            'LEFT JOIN ' . self::T_SEG . ' seg',
            '  ON seg.' . self::COL_ID_SEG . ' = c.' . self::COL_SEGMENTO,
            'LEFT JOIN public.datos_facturacion df',
            '  ON df.id_cooperativa = c.' . self::COL_ID,
            'LEFT JOIN public.provincia prov',
            '  ON prov.id = COALESCE(c.' . self::COL_PROV . ', df.provincia_id)',
            'LEFT JOIN public.canton can',
            '  ON can.id = COALESCE(c.' . self::COL_CANTON . ', df.canton_id)',
            'LEFT JOIN LATERAL (',
            '    SELECT json_agg(phone ORDER BY phone) AS telefonos_json',
            '    FROM (',
            '        SELECT DISTINCT phone',
            '        FROM (',
            "            SELECT NULLIF(TRIM(c." . self::COL_TELF . "), '') AS phone",
            "            UNION ALL",
            "            SELECT NULLIF(TRIM(c." . self::COL_TFIJ . "), '')",
            "            UNION ALL",
            "            SELECT NULLIF(TRIM(c." . self::COL_TMOV . "), '')",
            '        ) AS raw',
            '        WHERE phone IS NOT NULL',
            '    ) AS phones',
            ') AS phone_data ON TRUE',
            'LEFT JOIN LATERAL (',
            '    SELECT',
            '        json_agg(nombre_servicio ORDER BY nombre_servicio) AS servicios_json,',
            '        COUNT(*) AS servicios_count,',
            '        string_agg(nombre_servicio, \', \' ORDER BY nombre_servicio) AS servicios_text',
            '    FROM (',
            '        SELECT DISTINCT s.' . self::COL_NOM_SERV . ' AS nombre_servicio',
            '        FROM ' . self::T_PIVOT . ' cs',
            '        JOIN ' . self::T_SERV . ' s ON s.' . self::COL_ID_SERV . ' = cs.' . self::PIV_SERV,
            '        WHERE cs.' . self::PIV_COOP . ' = c.' . self::COL_ID,
            '          AND cs.' . self::PIV_ACTIVO . ' = true',
            '        ORDER BY s.' . self::COL_NOM_SERV,
            '    ) AS svc_names',
            ') AS svc ON TRUE',
            'LEFT JOIN LATERAL (',
            '    SELECT',
            '        COALESCE(SUM(CASE WHEN cs.' . self::COL_CONTRATO_ACTIVO . ' = true THEN COALESCE(cs.' . self::COL_CONTRATO_TOTAL . ', cs.' . self::COL_CONTRATO_BASE . ', 0) ELSE 0 END), 0) AS total_facturacion,',
            '        COALESCE(SUM(CASE WHEN cs.' . self::COL_CONTRATO_ACTIVO . ' = true AND (',
            '            cs.' . self::PIV_SERV . ' = 3',
            '            OR COALESCE(cs.' . self::COL_CONTRATO_LIC . ', 0) > 0',
            '            OR COALESCE(cs.licencias_sic_matrix, 0) > 0',
            '            OR COALESCE(cs.licencias_sic_gratis, 0) > 0',
            '        ) THEN',
            '            CASE',
            '                WHEN COALESCE(cs.' . self::COL_CONTRATO_LIC . ', 0) > 0 THEN COALESCE(cs.' . self::COL_CONTRATO_LIC . ', 0)',
            '                ELSE COALESCE(cs.licencias_sic_matrix, 0) + COALESCE(cs.licencias_sic_gratis, 0)',
            '            END',
            '        ELSE 0 END), 0) AS sic_licencias',
            '    FROM ' . self::T_CONTRATOS . ' cs',
            '    WHERE cs.' . self::PIV_COOP . ' = c.' . self::COL_ID,
            ') AS fact ON TRUE',
            'WHERE ' . $whereSql,
            'ORDER BY COALESCE(c.' . self::COL_CREATED . ', CURRENT_DATE) DESC, c.' . self::COL_ID . ' DESC',
            'LIMIT :limit OFFSET :offset',
        );
        $sql = implode("\n", $sqlLines);
        $queryParams = $bindings;
        $queryParams[':limit']  = array($perPage, PDO::PARAM_INT);
        $queryParams[':offset'] = array($offset, PDO::PARAM_INT);
        try {
            $items = $this->db->fetchAll($sql, $queryParams);
        } catch (\Throwable $e) {
            throw new RuntimeException('Error al buscar entidades.', 0, $e);
        }
        $items = $this->hydrateListado($items);
        return array(
            'items'   => $items,
            'total'   => $total,
            'page'    => $page,
            'perPage' => $perPage,
        );
    }
    private function normalizeSearchFilters(array $filters, ?string $q = null): array
    {
        $term = trim((string)($q ?? $filters['q'] ?? ''));
        $serviciosInput = $filters['servicios'] ?? $filters['servicio'] ?? array();
        if (!is_array($serviciosInput)) {
            $serviciosInput = array($serviciosInput);
        }
        $servicios = array();
        foreach ($serviciosInput as $value) {
            if (!is_numeric($value)) {
                continue;
            }
            $id = (int)$value;
            if ($id > 0 && !in_array($id, $servicios, true)) {
                $servicios[] = $id;
            }
        }
        $provinciaId = isset($filters['provincia']) ? (int)$filters['provincia'] : (int)($filters['provincia_id'] ?? 0);
        $provinciaId = $provinciaId > 0 ? $provinciaId : null;
        $cantonId = isset($filters['canton']) ? (int)$filters['canton'] : (int)($filters['canton_id'] ?? 0);
        $cantonId = $cantonId > 0 ? $cantonId : null;
        $segmento = $filters['segmento'] ?? $filters['id_segmento'] ?? null;
        $segmentoId = is_numeric($segmento) ? (int)$segmento : null;
        if ($segmentoId !== null && $segmentoId <= 0) {
            $segmentoId = null;
        }
        $tipoEntidad = trim((string)($filters['tipo'] ?? $filters['tipo_entidad'] ?? ''));
        $tipoEntidad = $tipoEntidad !== '' ? str_replace(' ', '_', strtolower($tipoEntidad)) : null;
        $tipoEntidadAlt = $tipoEntidad !== null ? str_replace('_', ' ', $tipoEntidad) : null;
        $activa = null;
        if (array_key_exists('activa', $filters)) {
            $activa = (bool)$filters['activa'];
        } elseif (isset($filters['estado'])) {
            $estado = strtolower(trim((string)$filters['estado']));
            if ($estado === 'inactivo') {
                $activa = false;
            } elseif ($estado === 'activo') {
                $activa = true;
            }
        }
        if ($activa === null) {
            $activa = true;
        }
        return array(
            'q'                => $term,
            'servicios'        => $servicios,
            'provincia_id'     => $provinciaId,
            'canton_id'        => $cantonId,
            'segmento_id'      => $segmentoId,
            'tipo_entidad'     => $tipoEntidad,
            'tipo_entidad_alt' => $tipoEntidadAlt,
            'activa'           => $activa,
        );
    }
    public function findById(int $id): ?array
    {
        $sql = '
            SELECT
                ' . self::COL_ID . '    AS id_cooperativa,
                ' . self::COL_ID . '    AS id,
                ' . self::COL_ID . '    AS id_entidad,
                ' . self::COL_NOMBRE . '     AS nombre,
                ' . self::COL_RUC . '        AS nit,
                NULLIF(TRIM(' . self::COL_TFIJ . '), ' . "''" . ')      AS telefono_fijo,
                NULLIF(TRIM(' . self::COL_TFIJ . '), ' . "''" . ')      AS telefono_fijo_1,
                NULLIF(TRIM(' . self::COL_TMOV . '), ' . "''" . ')      AS telefono_movil,
                NULLIF(TRIM(' . self::COL_MAIL . '), ' . "''" . ')      AS email,
                ' . self::COL_PROV . '       AS provincia_id,
                ' . self::COL_CANTON . '     AS canton_id,
                ' . self::COL_TIPO . '       AS tipo_entidad,
                ' . self::COL_SEGMENTO . '   AS id_segmento,
                ' . self::COL_GRUPO . '      AS grupo_entidad,
                ' . self::COL_NOTAS . '      AS notas,
                ' . self::COL_LOGO . '       AS logo_path,
                ' . self::COL_CALLE . '      AS direccion_calle,
                ' . self::COL_INTERSECCION . ' AS direccion_interseccion,
                ' . self::COL_CORE_FIN_ACTUAL . ' AS core_financiero_actual,
                ' . self::COL_ENTORNO . '    AS entorno_instalacion,
                ' . self::COL_RED . '        AS red,
                ' . self::COL_CREATED . '     AS fecha_registro,
                ' . self::COL_ACTV . '     AS activa,
                CASE WHEN ' . self::COL_ACTV . ' THEN \'activo\' ELSE \'inactivo\' END AS estado
            FROM ' . self::T_COOP . '
            WHERE ' . self::COL_ID . ' = :id
            LIMIT 1
        ';
        try {
            $row = $this->db->fetch($sql, array(':id' => array($id, PDO::PARAM_INT)));
        } catch (\Throwable $e) {
            throw new RuntimeException('Error al obtener la entidad.', 0, $e);
        }
        return $row ?: null;
    }
    public function findDetalles(int $id): ?array
    {
        $sql = '
        SELECT
            c.id_cooperativa                                        AS id_entidad,
            c.nombre,
            NULLIF(c.ruc, ' . "''" . ')                             AS ruc,
            NULLIF(c.' . self::COL_TFIJ . ', ' . "''" . ')           AS telefono_fijo_1,
            NULLIF(c.' . self::COL_TMOV . ', ' . "''" . ')           AS telefono_movil,
            NULLIF(TRIM(c.' . self::COL_MAIL . '), ' . "''" . ')       AS email,
            COALESCE(c.' . self::COL_PROV . ', df.provincia_id)      AS provincia_id,
            COALESCE(c.' . self::COL_CANTON . ', df.canton_id)       AS canton_id,
            prov.nombre                                             AS provincia,
            can.nombre                                              AS canton,
            c.' . self::COL_TIPO . '                                AS tipo_entidad,
            c.' . self::COL_SEGMENTO . '                            AS id_segmento,
            seg.' . self::COL_NOM_SEG . '                           AS segmento_nombre,
            c.' . self::COL_NOTAS . '                               AS notas,
            NULLIF(TRIM(c.' . self::COL_LOGO . '), ' . "''" . ')    AS logo_path,
            c.' . self::COL_CALLE . '                               AS direccion_calle,
            c.' . self::COL_INTERSECCION . '                        AS direccion_interseccion,
            df.direccion                                            AS direccion_facturacion,
            c.' . self::COL_CREATED . '                             AS fecha_registro,
            fact.total_facturacion,
            fact.sic_licencias
        FROM public.cooperativas c
        LEFT JOIN public.datos_facturacion df ON df.id_cooperativa = c.id_cooperativa
        LEFT JOIN public.provincia prov ON prov.id = COALESCE(c.' . self::COL_PROV . ', df.provincia_id)
        LEFT JOIN public.canton    can  ON can.id = COALESCE(c.' . self::COL_CANTON . ', df.canton_id)
        LEFT JOIN public.segmentos seg ON seg.' . self::COL_ID_SEG . ' = c.' . self::COL_SEGMENTO . '
        LEFT JOIN LATERAL (
            SELECT
                COALESCE(SUM(CASE WHEN cs.' . self::COL_CONTRATO_ACTIVO . ' = true THEN COALESCE(cs.' . self::COL_CONTRATO_TOTAL . ', cs.' . self::COL_CONTRATO_BASE . ', 0) ELSE 0 END), 0) AS total_facturacion,
                COALESCE(SUM(CASE WHEN cs.' . self::COL_CONTRATO_ACTIVO . ' = true AND (
                    cs.' . self::PIV_SERV . ' = 3
                    OR COALESCE(cs.' . self::COL_CONTRATO_LIC . ', 0) > 0
                    OR COALESCE(cs.licencias_sic_matrix, 0) > 0
                    OR COALESCE(cs.licencias_sic_gratis, 0) > 0
                ) THEN
                    CASE
                        WHEN COALESCE(cs.' . self::COL_CONTRATO_LIC . ', 0) > 0 THEN COALESCE(cs.' . self::COL_CONTRATO_LIC . ', 0)
                        ELSE COALESCE(cs.licencias_sic_matrix, 0) + COALESCE(cs.licencias_sic_gratis, 0)
                    END
                ELSE 0 END), 0) AS sic_licencias
            FROM ' . self::T_CONTRATOS . ' cs
            WHERE cs.' . self::PIV_COOP . ' = c.' . self::COL_ID . '
        ) fact ON TRUE
        WHERE c.' . self::COL_ID . ' = :id
        LIMIT 1
        ';
        try {
            $row = $this->db->fetch($sql, array(':id' => array($id, PDO::PARAM_INT)));
        } catch (\Throwable $e) {
            throw new RuntimeException('Error al obtener el detalle de la entidad.', 0, $e);
        }
        return $row ?: null;
    }
    public function serviciosActivos(int $id): array
    {
        $sql = '
        SELECT s.id_servicio, s.nombre_servicio
        FROM public.cooperativa_servicio cs
        JOIN public.servicios s ON s.id_servicio = cs.id_servicio
        WHERE cs.id_cooperativa = :id AND cs.activo = true
        ORDER BY s.nombre_servicio
        ';
        try {
            return $this->db->fetchAll($sql, array(':id' => array($id, PDO::PARAM_INT)));
        } catch (\Throwable $e) {
            throw new RuntimeException('Error al obtener los servicios activos.', 0, $e);
        }
    }
    public function create(array $d): int
    {
        $sql = '
            INSERT INTO ' . self::T_COOP . '
                (
                    ' . self::COL_NOMBRE . ',
                    ' . self::COL_RUC . ',
                    ' . self::COL_TFIJ . ',
                    ' . self::COL_TMOV . ',
                    ' . self::COL_MAIL . ',
                    ' . self::COL_PROV . ',
                    ' . self::COL_CANTON . ',
                    ' . self::COL_TIPO . ',
                    ' . self::COL_SEGMENTO . ',
                    ' . self::COL_GRUPO . ',
                    ' . self::COL_NOTAS . ',
                    ' . self::COL_LOGO . ',
                    ' . self::COL_CALLE . ',
                    ' . self::COL_INTERSECCION . ',
                    ' . self::COL_CORE_FIN_ACTUAL . ',
                    ' . self::COL_ENTORNO . ',
                    ' . self::COL_RED . ',
                    ' . self::COL_ACTV . '
                )
            VALUES
                (
                    :nombre,
                    :ruc,
                    :tfijo,
                    :tmov,
                    :email,
                    :prov,
                    :canton,
                    :tipo,
                    :segmento,
                    :grupo,
                    :notas,
                    :logo,
                    :calle,
                    :interseccion,
                    :core_financiero_actual,
                    :entorno,
                    :red,
                    :activa
                )
            RETURNING ' . self::COL_ID . ' AS id
        ';
        $params = $this->buildEntidadParams($d);
        try {
            $rows = $this->db->execute($sql, $params);
        } catch (\Throwable $e) {
            throw new RuntimeException('Error al crear la entidad: ' . $e->getMessage(), 0, $e);
        }
        $row = is_array($rows) && isset($rows[0]) ? $rows[0] : null;
        if (!$row || !isset($row['id'])) {
            throw new RuntimeException('INSERT cooperativas no devolvió id');
        }
        return (int)$row['id'];
    }
    public function update(int $id, array $d): void
    {
        $sql = '
            UPDATE ' . self::T_COOP . ' SET
                ' . self::COL_NOMBRE . '   = :nombre,
                ' . self::COL_RUC . '      = :ruc,
                ' . self::COL_TFIJ . '    = :tfijo,
                ' . self::COL_TMOV . '     = :tmov,
                ' . self::COL_MAIL . '    = :email,
                ' . self::COL_PROV . '     = :prov,
                ' . self::COL_CANTON . '   = :canton,
                ' . self::COL_TIPO . '     = :tipo,
                ' . self::COL_SEGMENTO . ' = :segmento,
                ' . self::COL_GRUPO . '    = :grupo,
                ' . self::COL_NOTAS . '    = :notas,
                ' . self::COL_LOGO . '     = :logo,
                ' . self::COL_CALLE . '    = :calle,
                ' . self::COL_INTERSECCION . ' = :interseccion,
                ' . self::COL_CORE_FIN_ACTUAL . ' = :core_financiero_actual,
                ' . self::COL_ENTORNO . '  = :entorno,
                ' . self::COL_RED . '      = :red,
                ' . self::COL_ACTV . '   = :activa
            WHERE ' . self::COL_ID . ' = :id
        ';
        $params = $this->buildEntidadParams($d);
        $params[':id'] = array($id, PDO::PARAM_INT);
        try {
            $this->db->execute($sql, $params);
        } catch (\Throwable $e) {
            throw new RuntimeException('Error al actualizar la entidad.', 0, $e);
        }
    }
    public function updateRuc(int $id, ?string $ruc): void
    {
        $sql = '
            UPDATE ' . self::T_COOP . ' SET
                ' . self::COL_RUC . ' = :ruc
            WHERE ' . self::COL_ID . ' = :id
        ';

        try {
            $this->db->execute($sql, [
                ':ruc' => [$ruc, $ruc === null ? PDO::PARAM_NULL : PDO::PARAM_STR],
                ':id' => [$id, PDO::PARAM_INT],
            ]);
        } catch (\Throwable $e) {
            throw new RuntimeException('Error al actualizar el RUC de la entidad.', 0, $e);
        }
    }
    public function delete(int $id): void
    {
        try {
            $this->db->execute(
                'DELETE FROM ' . self::T_COOP . ' WHERE ' . self::COL_ID . ' = :id',
                array(':id' => array($id, PDO::PARAM_INT))
            );
            return;
        } catch (\Throwable $e) {
            try {
                $this->db->execute(
                    'UPDATE ' . self::T_COOP . ' SET ' . self::COL_ACTV . ' = false WHERE ' . self::COL_ID . ' = :id',
                    array(':id' => array($id, PDO::PARAM_INT))
                );
            } catch (\Throwable $inner) {
                throw new RuntimeException('Error al eliminar la entidad.', 0, $inner);
            }
        }
    }
    public function findByNombre(string $nombre): ?array
    {
        $nombre = trim($nombre);
        if ($nombre === '') {
            return null;
        }
        $sql = '
            SELECT ' . self::COL_ID . ' AS id, ' . self::COL_NOMBRE . ' AS nombre
            FROM ' . self::T_COOP . '
            WHERE unaccent(lower(' . self::COL_NOMBRE . ')) = unaccent(lower(:nombre))
            ORDER BY ' . self::COL_ID . ' ASC
            LIMIT 1
        ';
        try {
            $row = $this->db->fetch($sql, array(':nombre' => array($nombre, PDO::PARAM_STR)));
        } catch (\Throwable $e) {
            throw new RuntimeException('Error al buscar la entidad por nombre.', 0, $e);
        }
        if (!$row) {
            return null;
        }
        return array(
            'id'     => isset($row['id']) ? (int)$row['id'] : 0,
            'nombre' => isset($row['nombre']) ? (string)$row['nombre'] : '',
        );
    }
    public function servicios(): array
    {
        $sql = 'SELECT ' . self::COL_ID_SERV . ' AS id_servicio, ' . self::COL_NOM_SERV . ' AS nombre_servicio'
                . ' FROM ' . self::T_SERV
                . ' WHERE ' . self::COL_SERV_ACTIVO . ' = true'
                . ' ORDER BY ' . self::COL_ID_SERV;
        try {
            return $this->db->fetchAll($sql);
        } catch (\Throwable $e) {
            throw new RuntimeException('Error al obtener los servicios.', 0, $e);
        }
    }
    public function segmentos(): array
    {
        $sql = 'SELECT ' . self::COL_ID_SEG . ' AS id_segmento, ' . self::COL_NOM_SEG . ' AS nombre_segmento'
                . ' FROM ' . self::T_SEG
                . ' ORDER BY ' . self::COL_ID_SEG;
        try {
            return $this->db->fetchAll($sql);
        } catch (\Throwable $e) {
            throw new RuntimeException('Error al obtener los segmentos.', 0, $e);
        }
    }
    public function serviciosDeEntidad(int $id): array
    {
        $sql = 'SELECT ' . self::PIV_SERV . ' AS id_servicio FROM ' . self::T_PIVOT . ' WHERE ' . self::PIV_COOP . ' = :id';
        try {
            $rows = $this->db->fetchAll($sql, array(':id' => array($id, PDO::PARAM_INT)));
        } catch (\Throwable $e) {
            throw new RuntimeException('Error al obtener los servicios de la entidad.', 0, $e);
        }
        $ids = array();
        foreach ($rows as $row) {
            if (isset($row['id_servicio'])) {
                $ids[] = (int)$row['id_servicio'];
            }
        }
        return $ids;
    }
    public function replaceServicios(int $id, array $ids): void
    {
        $ids = array_values(array_unique(array_map('intval', $ids)));
        if (in_array(self::SERVICE_MATRIX, $ids, true)) {
            $filtered = array();
            foreach ($ids as $sid) {
                if ($sid === self::SERVICE_MATRIX
                    || $sid === self::SERVICE_CORE
                    || $sid === self::SERVICE_RIESGOS
                ) {
                    $filtered[] = $sid;
                }
            }
            $ids = array_values(array_unique($filtered));
        }
        $this->db->begin();
        try {
            $this->db->execute('DELETE FROM ' . self::T_PIVOT . ' WHERE ' . self::PIV_COOP . ' = :id', array(
                ':id' => array($id, PDO::PARAM_INT),
            ));
            if (!empty($ids)) {
                $sql = '
                    INSERT INTO ' . self::T_PIVOT . ' (' . self::PIV_COOP . ', ' . self::PIV_SERV . ', ' . self::PIV_ACTIVO . ')
                    VALUES (:c, :s, true)
                ';
                foreach ($ids as $sid) {
                    $this->db->execute($sql, array(
                        ':c' => array($id, PDO::PARAM_INT),
                        ':s' => array($sid, PDO::PARAM_INT),
                    ));
                }
            }
            $this->db->commit();
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw new RuntimeException('Error al actualizar los servicios de la entidad.', 0, $e);
        }
    }
    private function hydrateListado(array $rows): array
    {
        $hydrated = array();
        foreach ($rows as $row) {
            $id = isset($row['id']) ? (int)$row['id'] : 0;
            $telefonos = $this->decodeJsonList($row['telefonos_json'] ?? null);
            $emails    = array();
            if (isset($row['emails_json'])) {
                $emails = $this->decodeJsonList($row['emails_json']);
            }
            if ((empty($emails) || !is_array($emails)) && isset($row['email_principal'])) {
                $emailPrincipal = trim((string)$row['email_principal']);
                if ($emailPrincipal !== '') {
                    $emails = array($emailPrincipal);
                }
            }
            $servicios = $this->decodeJsonList($row['servicios_json'] ?? null);
            $hydrated[] = array(
                'id'               => $id,
                'id_cooperativa'   => $id,
                'id_entidad'       => $id,
                'nombre'           => isset($row['nombre']) ? (string)$row['nombre'] : '',
                'ruc'              => isset($row['ruc']) ? (string)$row['ruc'] : null,
                'segmento_nombre'  => isset($row['segmento_nombre']) ? (string)$row['segmento_nombre'] : null,
                'provincia_nombre' => isset($row['provincia_nombre']) ? (string)$row['provincia_nombre'] : null,
                'canton_nombre'    => isset($row['canton_nombre']) ? (string)$row['canton_nombre'] : null,
                'telefonos'        => $telefonos,
                'telefono'         => isset($telefonos[0]) ? $telefonos[0] : null,
                'emails'           => $emails,
                'email'            => isset($emails[0]) ? $emails[0] : null,
                'servicios'        => $servicios,
                'servicios_count'  => isset($row['servicios_count']) ? (int)$row['servicios_count'] : 0,
                'servicios_text'   => isset($row['servicios_text']) ? (string)$row['servicios_text'] : null,
                'tipo_entidad'     => isset($row['tipo_entidad']) ? (string)$row['tipo_entidad'] : null,
                'id_segmento'      => isset($row['id_segmento']) ? (int)$row['id_segmento'] : null,
                'grupo_entidad'    => isset($row['grupo_entidad']) ? trim((string)$row['grupo_entidad']) : null,
                'provincia_id'     => isset($row['provincia_id']) && $row['provincia_id'] !== null ? (int)$row['provincia_id'] : null,
                'canton_id'        => isset($row['canton_id']) && $row['canton_id'] !== null ? (int)$row['canton_id'] : null,
                'logo_path'        => isset($row['logo_path']) && trim((string)$row['logo_path']) !== '' ? trim((string)$row['logo_path']) : null,
                'direccion_calle'  => isset($row['direccion_calle']) ? $this->trimOrNull($row['direccion_calle']) : null,
                'direccion_interseccion' => isset($row['direccion_interseccion']) ? $this->trimOrNull($row['direccion_interseccion']) : null,
                'direccion_facturacion' => isset($row['direccion_facturacion']) ? $this->trimOrNull($row['direccion_facturacion']) : null,
                'fecha_registro'   => isset($row['fecha_registro']) ? (string)$row['fecha_registro'] : null,
                'facturacion_total'=> isset($row['total_facturacion']) ? (float)$row['total_facturacion'] : 0.0,
                'sic_licencias'    => isset($row['sic_licencias']) ? (int)$row['sic_licencias'] : 0,
            );
        }
        return $hydrated;
    }
    public function listadoLigero(): array
    {
        $sql = 'SELECT ' . self::COL_ID . ' AS id, ' . self::COL_NOMBRE . ' AS nombre FROM ' . self::T_COOP
            . ' WHERE COALESCE(' . self::COL_ACTV . ', true) = true'
            . ' ORDER BY ' . self::COL_NOMBRE . ' ASC';
        try {
            $rows = $this->db->fetchAll($sql);
        } catch (\Throwable $e) {
            throw new RuntimeException('No se pudo obtener el listado de entidades.', 0, $e);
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
    private function decodeJsonList($json): array
    {
        if ($json === null || $json === '') {
            return array();
        }
        if (is_array($json)) {
            $list = $json;
        } else {
            $decoded = json_decode((string)$json, true);
            $list    = is_array($decoded) ? $decoded : array();
        }
        $clean = array();
        foreach ($list as $value) {
            if (!is_scalar($value)) {
                continue;
            }
            $trimmed = trim((string)$value);
            if ($trimmed === '') {
                continue;
            }
            if (!in_array($trimmed, $clean, true)) {
                $clean[] = $trimmed;
            }
        }
        return $clean;
    }
    private function trimOrNull($value): ?string
    {
        if (!is_scalar($value)) {
            return null;
        }
        $trimmed = trim((string)$value);
        return $trimmed === '' ? null : $trimmed;
    }
    private function buildEntidadParams(array $d): array
    {
        $params = array(
            ':nombre'  => array($d['nombre'], PDO::PARAM_STR),
            ':ruc'     => $this->nullableStringParam($d['nit'] ?? ''),
            ':tfijo'   => $this->nullableStringParam($d['telefono_fijo'] ?? ''),
            ':tmov'    => $this->nullableStringParam($d['telefono_movil'] ?? ''),
            ':email'   => $this->nullableStringParam($d['email'] ?? ''),
            ':prov'    => $this->nullableIntParam($d['provincia_id'] ?? null),
            ':canton'  => $this->nullableIntParam($d['canton_id'] ?? null),
            ':tipo'    => array($d['tipo_entidad'], PDO::PARAM_STR),
            ':segmento'=> $this->nullableIntParam($d['id_segmento'] ?? null),
            ':grupo'   => $this->nullableIntParam($d['grupo_entidad'] ?? null),
            ':notas'   => $this->nullableStringParam($d['notas'] ?? ''),
            ':logo'    => $this->nullableStringParam($d['logo_path'] ?? null),
            ':calle'   => $this->nullableStringParam($d['direccion_calle'] ?? $d['calle_principal'] ?? ''),
            ':interseccion' => $this->nullableStringParam($d['direccion_interseccion'] ?? $d['interseccion'] ?? ''),
            ':core_financiero_actual' => $this->nullableStringParam($d['core_financiero_actual'] ?? null),
            ':entorno' => $this->nullableStringParam($d['entorno_instalacion'] ?? null),
            ':red'     => $this->nullableStringParam($d['red'] ?? null),
            ':activa'  => array($this->resolveActiva($d), PDO::PARAM_BOOL),
        );
        return $params;
    }
    private function resolveActiva(array $d): bool
    {
        if (array_key_exists('activa', $d)) {
            return (bool)$d['activa'];
        }
        $estado = isset($d['estado']) ? (string)$d['estado'] : 'activo';
        return $estado === 'activo';
    }
    private function nullableStringParam($value): array
    {
        if ($value === null) {
            return array(null, PDO::PARAM_NULL);
        }
        $value = (string)$value;
        if ($value === '') {
            return array(null, PDO::PARAM_NULL);
        }
        return array($value, PDO::PARAM_STR);
    }
    private function nullableIntParam($value): array
    {
        if ($value === null || $value === '') {
            return array(null, PDO::PARAM_NULL);
        }
        return array((int)$value, PDO::PARAM_INT);
    }
}
