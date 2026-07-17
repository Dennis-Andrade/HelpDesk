<?php
declare(strict_types=1);

namespace App\Repositories\Contabilidad;

use App\Repositories\BaseRepository;
use PDO;
use RuntimeException;

final class FacturacionRepository extends BaseRepository
{
    private const TABLE = 'public.datos_facturacion';
    private const COOP_TABLE = 'public.cooperativas';
    private const PROV_TABLE = 'public.provincia';
    private const CANTON_TABLE = 'public.canton';
    private const SERV_TABLE = 'public.servicios';
    private const COOP_SERV_TABLE = 'public.cooperativa_servicio';
    private const CONTRATOS_TABLE = 'public.contrataciones_servicios';

    public function paginate(array $filters, int $page, int $perPage): array
    {
        $page = max(1, $page);
        $perPage = max(5, min(50, $perPage));
        $offset = ($page - 1) * $perPage;

        $params = [];
        $where = $this->buildFilters($filters, $params);
        $joins = $this->buildJoins();

        $countSql = 'SELECT COUNT(*) AS total FROM ' . self::COOP_TABLE . ' coop' . $joins . $where;

        try {
            $row = $this->db->fetch($countSql, $params);
        } catch (\Throwable $e) {
            throw new RuntimeException('Error al contar datos de facturación.', 0, $e);
        }

        $total = $row ? (int)$row['total'] : 0;
        if ($total === 0) {
            return [
                'items'   => [],
                'total'   => 0,
                'page'    => $page,
                'perPage' => $perPage,
            ];
        }

        $params[':limit'] = [$perPage, PDO::PARAM_INT];
        $params[':offset'] = [$offset, PDO::PARAM_INT];

        $servTable = self::SERV_TABLE;
        $coopServTable = self::COOP_SERV_TABLE;
        $contratosTable = self::CONTRATOS_TABLE;

        $sql = 'SELECT df.id_facturacion AS id,
                       coop.id_cooperativa,
                       coop.nombre AS cooperativa,
                       coop.ruc AS ruc,
                       COALESCE(df.direccion, NULLIF(TRIM(concat_ws(\' \', coop.direccion_calle, coop.direccion_interseccion)), \'\')) AS direccion,
                       df.direccion AS direccion_facturacion,
                       coop.direccion_calle,
                       coop.direccion_interseccion,
                       COALESCE(df.provincia_id, coop.provincia_id) AS provincia_id,
                       COALESCE(df.canton_id, coop.canton_id) AS canton_id,
                       COALESCE(NULLIF(df.provincia, \'\'), prov.nombre) AS provincia,
                       COALESCE(NULLIF(df.canton, \'\'), cant.nombre) AS canton,
                       prov.nombre AS provincia_nombre,
                       cant.nombre AS canton_nombre,
                       df.email1,
                       df.email2,
                       df.email3,
                       df.email4,
                       df.email5,
                       df.tel_fijo1,
                       df.tel_fijo2,
                       df.tel_fijo3,
                       df.tel_cel1,
                       df.tel_cel2,
                       df.tel_cel3,
                       df.contabilidad_nombre,
                       df.contabilidad_telefono,
                       df.fecha_registro,
                       coop.email AS entidad_email,
                       coop.telefono AS entidad_telefono,
                       coop.telefono_fijo_1 AS entidad_telefono_fijo,
                       coop.telefono_movil AS entidad_telefono_movil,
                       svc.servicios_text,
                       svc.servicios_json,
                       fact.total_facturacion
                  FROM ' . self::COOP_TABLE . ' coop' . $joins . '
             LEFT JOIN LATERAL (
                 SELECT
                     json_agg(s.nombre_servicio ORDER BY s.nombre_servicio) AS servicios_json,
                     string_agg(s.nombre_servicio, \', \' ORDER BY s.nombre_servicio) AS servicios_text
                 FROM ' . $coopServTable . ' cs
                 JOIN ' . $servTable . ' s ON s.id_servicio = cs.id_servicio
                 WHERE cs.id_cooperativa = coop.id_cooperativa
                   AND cs.activo = true
             ) AS svc ON TRUE
             LEFT JOIN LATERAL (
                 SELECT
                     COALESCE(SUM(CASE WHEN cs.activo = true THEN COALESCE(cs.valor_total, cs.valor_contratado, 0) ELSE 0 END), 0) AS total_facturacion
                 FROM ' . $contratosTable . ' cs
                 WHERE cs.id_cooperativa = coop.id_cooperativa
             ) AS fact ON TRUE' . $where . '
             ORDER BY coop.nombre ASC
             LIMIT :limit OFFSET :offset';

        try {
            $rows = $this->db->fetchAll($sql, $params);
        } catch (\Throwable $e) {
            throw new RuntimeException('Error al obtener datos de facturación.', 0, $e);
        }

        $items = [];
        foreach ($rows as $row) {
            $items[] = $this->mapRegistro($row);
        }

        return [
            'items'   => $items,
            'total'   => $total,
            'page'    => $page,
            'perPage' => $perPage,
        ];
    }

    public function find(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }

        $sql = 'SELECT df.*, coop.nombre AS cooperativa, coop.ruc AS ruc FROM ' . self::TABLE . ' df
                LEFT JOIN ' . self::COOP_TABLE . ' coop ON coop.id_cooperativa = df.id_cooperativa
                WHERE df.id_facturacion = :id LIMIT 1';

        try {
            $row = $this->db->fetch($sql, [':id' => [$id, PDO::PARAM_INT]]);
        } catch (\Throwable $e) {
            throw new RuntimeException('Error al obtener el registro de facturación.', 0, $e);
        }

        return $row ? $this->mapRegistro($row) : null;
    }

    public function findByCooperativa(int $cooperativaId): ?array
    {
        $sql = 'SELECT df.*, coop.nombre AS cooperativa, coop.ruc AS ruc FROM ' . self::TABLE . ' df
                LEFT JOIN ' . self::COOP_TABLE . ' coop ON coop.id_cooperativa = df.id_cooperativa
                WHERE df.id_cooperativa = :id LIMIT 1';

        try {
            $row = $this->db->fetch($sql, [':id' => [$cooperativaId, PDO::PARAM_INT]]);
        } catch (\Throwable $e) {
            throw new RuntimeException('Error al consultar los datos de facturación.', 0, $e);
        }

        return $row ? $this->mapRegistro($row) : null;
    }

    public function sugerenciasBusqueda(string $term, int $limit = 8): array
    {
        $term = trim($term);
        if ($term === '') {
            return [];
        }

        $limit = max(1, min(30, $limit));
        $like = '%' . $term . '%';

        $sql = sprintf(
            <<<'SQL'
SELECT
    coop.nombre AS cooperativa,
    coop.ruc AS ruc,
    df.direccion,
    df.contabilidad_nombre,
    COALESCE(df.email1, df.email2, df.email3, df.email4, df.email5) AS email
FROM %s df
LEFT JOIN %s coop ON coop.id_cooperativa = df.id_cooperativa
WHERE (
    unaccent(lower(coop.nombre)) LIKE unaccent(lower(:like))
    OR unaccent(lower(COALESCE(df.direccion, ''))) LIKE unaccent(lower(:like))
    OR unaccent(lower(COALESCE(df.contabilidad_nombre, ''))) LIKE unaccent(lower(:like))
    OR coop.ruc LIKE :like
)
ORDER BY coop.nombre ASC
LIMIT :limit
SQL,
            self::TABLE,
            self::COOP_TABLE
        );

        $params = [
            ':like'  => [$like, PDO::PARAM_STR],
            ':limit' => [$limit, PDO::PARAM_INT],
        ];

        try {
            $rows = $this->db->fetchAll($sql, $params);
        } catch (\Throwable $e) {
            throw new RuntimeException('No se pudieron obtener sugerencias de facturación.', 0, $e);
        }

        $items = [];
        foreach ($rows as $row) {
            $entidad = isset($row['cooperativa']) ? (string)$row['cooperativa'] : '';
            if ($entidad === '') {
                continue;
            }
            $contacto = isset($row['contabilidad_nombre']) ? (string)$row['contabilidad_nombre'] : '';
            $direccion = isset($row['direccion']) ? (string)$row['direccion'] : '';
            $email = isset($row['email']) ? (string)$row['email'] : '';
            $ruc = isset($row['ruc']) ? trim((string)$row['ruc']) : '';

            $labelParts = array_filter([$entidad, $ruc !== '' ? 'RUC ' . $ruc : '', $contacto, $email !== '' ? $email : $direccion], static function ($value) {
                return is_string($value) && $value !== '';
            });

            $items[] = [
                'term'  => $entidad,
                'label' => $labelParts ? implode(' · ', $labelParts) : $entidad,
            ];
        }

        return $items;
    }

    public function save(int $cooperativaId, array $data): int
    {
        $existing = $this->findByCooperativa($cooperativaId);

        $canonical = $this->canonicalEmail($data);

        if ($existing === null) {
            $sql = 'INSERT INTO ' . self::TABLE . ' (
                        id_cooperativa,
                        direccion,
                        provincia,
                        canton,
                        provincia_id,
                        canton_id,
                        email1,
                        email2,
                        email3,
                        email4,
                        email5,
                        tel_fijo1,
                        tel_fijo2,
                        tel_fijo3,
                        tel_cel1,
                        tel_cel2,
                        tel_cel3,
                        contabilidad_nombre,
                        contabilidad_telefono,
                        representante_legal_nombre,
                        representante_legal_email,
                        representante_legal_telefono,
                        fecha_registro,
                        email_canonical
                    ) VALUES (
                        :cooperativa,
                        :direccion,
                        :provincia,
                        :canton,
                        :provincia_id,
                        :canton_id,
                        :email1,
                        :email2,
                        :email3,
                        :email4,
                        :email5,
                        :tel_fijo1,
                        :tel_fijo2,
                        :tel_fijo3,
                        :tel_cel1,
                        :tel_cel2,
                        :tel_cel3,
                        :contabilidad_nombre,
                        :contabilidad_telefono,
                        :rep_legal_nombre,
                        :rep_legal_email,
                        :rep_legal_telefono,
                        NOW(),
                        :email_canonical
                    ) RETURNING id_facturacion';

            $params = $this->buildParams($cooperativaId, $data, $canonical);

            try {
                $rows = $this->db->execute($sql, $params);
            } catch (\Throwable $e) {
                throw new RuntimeException('No se pudo registrar la información de facturación.', 0, $e);
            }

            $row = is_array($rows) && isset($rows[0]['id_facturacion']) ? $rows[0] : null;
            return $row ? (int)$row['id_facturacion'] : 0;
        }

        $sql = 'UPDATE ' . self::TABLE . ' SET
                    direccion = :direccion,
                    provincia = :provincia,
                    canton = :canton,
                    provincia_id = :provincia_id,
                    canton_id = :canton_id,
                    email1 = :email1,
                    email2 = :email2,
                    email3 = :email3,
                    email4 = :email4,
                    email5 = :email5,
                    tel_fijo1 = :tel_fijo1,
                    tel_fijo2 = :tel_fijo2,
                    tel_fijo3 = :tel_fijo3,
                    tel_cel1 = :tel_cel1,
                    tel_cel2 = :tel_cel2,
                    tel_cel3 = :tel_cel3,
                    contabilidad_nombre = :contabilidad_nombre,
                    contabilidad_telefono = :contabilidad_telefono,
                    representante_legal_nombre = :rep_legal_nombre,
                    representante_legal_email = :rep_legal_email,
                    representante_legal_telefono = :rep_legal_telefono,
                    email_canonical = :email_canonical
                WHERE id_facturacion = :id';

        $params = $this->buildParams($cooperativaId, $data, $canonical);
        $params[':id'] = [$existing['id'], PDO::PARAM_INT];

        try {
            $this->db->execute($sql, $params);
        } catch (\Throwable $e) {
            throw new RuntimeException('No se pudo actualizar la información de facturación.', 0, $e);
        }

        return (int)$existing['id'];
    }

    private function buildJoins(): string
    {
        return ' LEFT JOIN ' . self::TABLE . ' df ON df.id_cooperativa = coop.id_cooperativa'
            . ' LEFT JOIN ' . self::PROV_TABLE . ' prov ON prov.id = COALESCE(df.provincia_id, coop.provincia_id)'
            . ' LEFT JOIN ' . self::CANTON_TABLE . ' cant ON cant.id = COALESCE(df.canton_id, coop.canton_id)';
    }

    private function buildFilters(array $filters, array &$params): string
    {
        $conditions = [];

        $q = isset($filters['q']) ? trim((string)$filters['q']) : '';
        if ($q !== '') {
            $conditions[] = '(
                unaccent(lower(coop.nombre)) LIKE unaccent(lower(:q_like))
                OR unaccent(lower(COALESCE(df.direccion, concat_ws(\' \', coop.direccion_calle, coop.direccion_interseccion)))) LIKE unaccent(lower(:q_like))
                OR lower(COALESCE(df.email1, coop.email)) LIKE lower(:q_like)
                OR coop.ruc LIKE :q_like
            )';
            $params[':q_like'] = ['%' . $q . '%', PDO::PARAM_STR];
        }

        if (isset($filters['provincia']) && $filters['provincia'] !== '') {
            $conditions[] = 'COALESCE(df.provincia_id, coop.provincia_id) = :provincia';
            $params[':provincia'] = [(int)$filters['provincia'], PDO::PARAM_INT];
        }

        if (isset($filters['canton']) && $filters['canton'] !== '') {
            $conditions[] = 'COALESCE(df.canton_id, coop.canton_id) = :canton';
            $params[':canton'] = [(int)$filters['canton'], PDO::PARAM_INT];
        }

        if (isset($filters['estado']) && $filters['estado'] !== '') {
                $estado = strtolower(trim((string)$filters['estado']));
            if (in_array($estado, ['completo', 'incompleto'], true)) {
                $direccionExpr = "NULLIF(trim(COALESCE(df.direccion, concat_ws(' ', coop.direccion_calle, coop.direccion_interseccion))), '')";
                $provExpr = "NULLIF(trim(COALESCE(prov.nombre, df.provincia, coop.provincia)), '')";
                $cantonExpr = "NULLIF(trim(COALESCE(cant.nombre, df.canton, coop.canton)), '')";
                $rucExpr = "NULLIF(trim(COALESCE(coop.ruc, '')), '')";
                $emailExpr = "NULLIF(trim(COALESCE(df.email1, df.email2, df.email3, df.email4, df.email5, coop.email)), '')";
                $telExpr = "NULLIF(trim(COALESCE(df.tel_fijo1, df.tel_fijo2, df.tel_fijo3, df.tel_cel1, df.tel_cel2, df.tel_cel3, coop.telefono_fijo_1, coop.telefono_movil, coop.telefono)), '')";

                if ($estado === 'completo') {
                    $conditions[] = $rucExpr . ' IS NOT NULL AND ' . $direccionExpr . ' IS NOT NULL AND ' . $provExpr . ' IS NOT NULL AND ' . $cantonExpr . ' IS NOT NULL AND ' . $emailExpr . ' IS NOT NULL AND ' . $telExpr . ' IS NOT NULL';
                } else {
                    $conditions[] = '(' . $rucExpr . ' IS NULL OR ' . $direccionExpr . ' IS NULL OR ' . $provExpr . ' IS NULL OR ' . $cantonExpr . ' IS NULL OR ' . $emailExpr . ' IS NULL OR ' . $telExpr . ' IS NULL)';
                }
            }
        }

        if (empty($conditions)) {
            return '';
        }

        return ' WHERE ' . implode(' AND ', $conditions);
    }

    private function mapRegistro(array $row): array
    {
        $emails = [];
        for ($i = 1; $i <= 5; $i++) {
            $key = 'email' . $i;
            if (!empty($row[$key])) {
                $emails[] = (string)$row[$key];
            }
        }
        if (!$emails && !empty($row['entidad_email'])) {
            $emails[] = (string)$row['entidad_email'];
        }

        $telefonosFijos = [];
        for ($i = 1; $i <= 3; $i++) {
            $key = 'tel_fijo' . $i;
            if (!empty($row[$key])) {
                $telefonosFijos[] = (string)$row[$key];
            }
        }

        $telefonosCel = [];
        for ($i = 1; $i <= 3; $i++) {
            $key = 'tel_cel' . $i;
            if (!empty($row[$key])) {
                $telefonosCel[] = (string)$row[$key];
            }
        }
        if (!$telefonosFijos && !empty($row['entidad_telefono_fijo'])) {
            $telefonosFijos[] = (string)$row['entidad_telefono_fijo'];
        }
        if (!$telefonosCel) {
            if (!empty($row['entidad_telefono_movil'])) {
                $telefonosCel[] = (string)$row['entidad_telefono_movil'];
            } elseif (!empty($row['entidad_telefono'])) {
                $telefonosCel[] = (string)$row['entidad_telefono'];
            }
        }

        $direccion = trim((string)($row['direccion'] ?? ''));
        $provinciaNombre = (string)($row['provincia_nombre'] ?? $row['provincia'] ?? '');
        $cantonNombre = (string)($row['canton_nombre'] ?? $row['canton'] ?? '');

        $servicios = [];
        if (!empty($row['servicios_json'])) {
            $decoded = json_decode((string)$row['servicios_json'], true);
            if (is_array($decoded)) {
                $servicios = array_values(array_filter(array_map(static function ($value) {
                    return is_string($value) && trim($value) !== '' ? trim($value) : '';
                }, $decoded)));
            }
        }
        $serviciosText = (string)($row['servicios_text'] ?? '');
        if ($serviciosText === '' && $servicios) {
            $serviciosText = implode(', ', $servicios);
        }

        $contactoEmailRaw = (string)($row['email1'] ?? '');
        $contactoEmail = $contactoEmailRaw;
        if ($contactoEmail === '' && !empty($row['entidad_email'])) {
            $contactoEmail = (string)$row['entidad_email'];
        }

        $faltantes = [];
        if (trim((string)($row['ruc'] ?? '')) === '') {
            $faltantes[] = 'RUC / Cédula';
        }
        if ($direccion === '') {
            $faltantes[] = 'Dirección';
        }
        if ($provinciaNombre === '') {
            $faltantes[] = 'Provincia';
        }
        if ($cantonNombre === '') {
            $faltantes[] = 'Cantón';
        }
        if (!$emails) {
            $faltantes[] = 'Correo';
        }
        if (!$telefonosFijos && !$telefonosCel) {
            $faltantes[] = 'Teléfono';
        }

        return [
            'id'                   => (int)($row['id'] ?? $row['id_facturacion'] ?? 0),
            'id_cooperativa'       => (int)($row['id_cooperativa'] ?? 0),
            'cooperativa'          => (string)($row['cooperativa'] ?? ''),
            'ruc'                  => (string)($row['ruc'] ?? ''),
            'direccion'            => $direccion,
            'provincia'            => (string)($row['provincia'] ?? ''),
            'canton'               => (string)($row['canton'] ?? ''),
            'provincia_id'         => isset($row['provincia_id']) ? (int)$row['provincia_id'] : null,
            'canton_id'            => isset($row['canton_id']) ? (int)$row['canton_id'] : null,
            'emails'               => $emails,
            'telefonos_fijos'      => $telefonosFijos,
            'telefonos_cel'        => $telefonosCel,
            'contabilidad_nombre'  => (string)($row['contabilidad_nombre'] ?? ''),
            'contabilidad_telefono'=> (string)($row['contabilidad_telefono'] ?? ''),
            'representante_legal_nombre' => (string)($row['representante_legal_nombre'] ?? ''),
            'representante_legal_email' => (string)($row['representante_legal_email'] ?? ''),
            'representante_legal_telefono' => (string)($row['representante_legal_telefono'] ?? ''),
            'contacto_email'       => $contactoEmail,
            'contacto_completo'    => ($row['contabilidad_nombre'] ?? '') !== '' || ($row['contabilidad_telefono'] ?? '') !== '' || $contactoEmailRaw !== '',
            'fecha_registro'       => isset($row['fecha_registro']) ? (string)$row['fecha_registro'] : null,
            'provincia_nombre'     => $provinciaNombre,
            'canton_nombre'        => $cantonNombre,
            'servicios'            => $servicios,
            'servicios_text'       => $serviciosText,
            'total_facturacion'    => isset($row['total_facturacion']) ? (float)$row['total_facturacion'] : 0.0,
            'datos_incompletos'    => $faltantes ? true : false,
            'datos_faltantes'      => $faltantes,
            'raw'                  => $row,
        ];
    }

    private function buildParams(int $cooperativaId, array $data, ?string $canonical): array
    {
        return [
            ':cooperativa'          => [$cooperativaId, PDO::PARAM_INT],
            ':direccion'            => [$data['direccion'] ?? null, $this->paramType($data['direccion'] ?? null)],
            ':provincia'            => [$data['provincia'] ?? null, $this->paramType($data['provincia'] ?? null)],
            ':canton'               => [$data['canton'] ?? null, $this->paramType($data['canton'] ?? null)],
            ':provincia_id'         => [$data['provincia_id'] ?? null, $this->paramType($data['provincia_id'] ?? null, true)],
            ':canton_id'            => [$data['canton_id'] ?? null, $this->paramType($data['canton_id'] ?? null, true)],
            ':email1'               => [$data['email1'] ?? null, $this->paramType($data['email1'] ?? null)],
            ':email2'               => [$data['email2'] ?? null, $this->paramType($data['email2'] ?? null)],
            ':email3'               => [$data['email3'] ?? null, $this->paramType($data['email3'] ?? null)],
            ':email4'               => [$data['email4'] ?? null, $this->paramType($data['email4'] ?? null)],
            ':email5'               => [$data['email5'] ?? null, $this->paramType($data['email5'] ?? null)],
            ':tel_fijo1'            => [$data['tel_fijo1'] ?? null, $this->paramType($data['tel_fijo1'] ?? null)],
            ':tel_fijo2'            => [$data['tel_fijo2'] ?? null, $this->paramType($data['tel_fijo2'] ?? null)],
            ':tel_fijo3'            => [$data['tel_fijo3'] ?? null, $this->paramType($data['tel_fijo3'] ?? null)],
            ':tel_cel1'             => [$data['tel_cel1'] ?? null, $this->paramType($data['tel_cel1'] ?? null)],
            ':tel_cel2'             => [$data['tel_cel2'] ?? null, $this->paramType($data['tel_cel2'] ?? null)],
            ':tel_cel3'             => [$data['tel_cel3'] ?? null, $this->paramType($data['tel_cel3'] ?? null)],
            ':contabilidad_nombre'  => [$data['contabilidad_nombre'] ?? null, $this->paramType($data['contabilidad_nombre'] ?? null)],
            ':contabilidad_telefono'=> [$data['contabilidad_telefono'] ?? null, $this->paramType($data['contabilidad_telefono'] ?? null)],
            ':rep_legal_nombre'     => [$data['representante_legal_nombre'] ?? null, $this->paramType($data['representante_legal_nombre'] ?? null)],
            ':rep_legal_email'      => [$data['representante_legal_email'] ?? null, $this->paramType($data['representante_legal_email'] ?? null)],
            ':rep_legal_telefono'   => [$data['representante_legal_telefono'] ?? null, $this->paramType($data['representante_legal_telefono'] ?? null)],
            ':email_canonical'      => [$canonical, $this->paramType($canonical)],
        ];
    }

    private function paramType($value, bool $forceInt = false): int
    {
        if ($forceInt) {
            return $value === null || $value === '' ? PDO::PARAM_NULL : PDO::PARAM_INT;
        }
        if ($value === null || $value === '') {
            return PDO::PARAM_NULL;
        }
        return PDO::PARAM_STR;
    }

    private function canonicalEmail(array $data): ?string
    {
        $emails = [];
        for ($i = 1; $i <= 5; $i++) {
            $key = 'email' . $i;
            if (!empty($data[$key])) {
                $emails[] = strtolower(trim((string)$data[$key]));
            }
        }
        return $emails[0] ?? null;
    }
}
