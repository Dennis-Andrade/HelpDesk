<?php
declare(strict_types=1);

namespace App\Repositories\Shared;

use App\Repositories\BaseRepository;
use PDO;
use RuntimeException;

final class ContactosEntidadRepository extends BaseRepository
{
    public function listarPorEntidad(string $modulo, string $tipo, int $idEntidad): array
    {
        if ($idEntidad <= 0) {
            return [];
        }

        $sql = 'SELECT id, modulo, tipo_entidad, entidad_id, rol, nombre, telefono, correo, cargo, whatsapp, notas, activo, creado_por, actualizado_por, created_at, updated_at
            FROM public.contactos_entidad
            WHERE modulo = :modulo AND tipo_entidad = :tipo AND entidad_id = :entidad AND activo = true
            ORDER BY rol';

        try {
            $rows = $this->db->fetchAll($sql, [
                ':modulo' => [$modulo, PDO::PARAM_STR],
                ':tipo' => [$tipo, PDO::PARAM_STR],
                ':entidad' => [$idEntidad, PDO::PARAM_INT],
            ]);
        } catch (\Throwable $e) {
            throw new RuntimeException('No se pudieron obtener los contactos.', 0, $e);
        }

        $items = [];
        foreach ($rows as $row) {
            $rol = isset($row['rol']) ? (string)$row['rol'] : '';
            if ($rol === '') {
                continue;
            }
            $items[$rol] = $this->mapRow($row);
        }

        return $items;
    }

    public function upsert(array $data): int
    {
        $modulo = (string)($data['modulo'] ?? 'comercial');
        $tipo = (string)($data['tipo_entidad'] ?? '');
        $entidadId = (int)($data['entidad_id'] ?? 0);
        $rol = (string)($data['rol'] ?? '');

        if ($tipo === '' || $entidadId <= 0 || $rol === '') {
            throw new RuntimeException('Datos de contacto incompletos.');
        }

        $existing = $this->db->fetch(
            'SELECT id FROM public.contactos_entidad WHERE modulo = :modulo AND tipo_entidad = :tipo AND entidad_id = :entidad AND rol = :rol LIMIT 1',
            [
                ':modulo' => [$modulo, PDO::PARAM_STR],
                ':tipo' => [$tipo, PDO::PARAM_STR],
                ':entidad' => [$entidadId, PDO::PARAM_INT],
                ':rol' => [$rol, PDO::PARAM_STR],
            ]
        );

        $nombre = trim((string)($data['nombre'] ?? ''));
        if ($nombre === '') {
            throw new RuntimeException('El nombre del contacto es obligatorio.');
        }

        $telefono = $this->nullableString($data['telefono'] ?? null);
        $correo = $this->nullableString($data['correo'] ?? null);
        $cargo = $this->nullableString($data['cargo'] ?? null);
        $whatsapp = $this->nullableString($data['whatsapp'] ?? null);
        $notas = $this->nullableString($data['notas'] ?? null);
        $creadoPor = isset($data['creado_por']) && $data['creado_por'] > 0 ? (int)$data['creado_por'] : null;
        $actualizadoPor = isset($data['actualizado_por']) && $data['actualizado_por'] > 0 ? (int)$data['actualizado_por'] : null;

        if ($existing && isset($existing['id'])) {
            $id = (int)$existing['id'];
            $sql = 'UPDATE public.contactos_entidad
                SET nombre = :nombre,
                    telefono = :telefono,
                    correo = :correo,
                    cargo = :cargo,
                    whatsapp = :whatsapp,
                    notas = :notas,
                    activo = true,
                    actualizado_por = :actualizado_por,
                    updated_at = NOW()
                WHERE id = :id';

            $params = [
                ':id' => [$id, PDO::PARAM_INT],
                ':nombre' => [$nombre, PDO::PARAM_STR],
                ':telefono' => $telefono,
                ':correo' => $correo,
                ':cargo' => $cargo,
                ':whatsapp' => $whatsapp,
                ':notas' => $notas,
                ':actualizado_por' => [$actualizadoPor, $actualizadoPor === null ? PDO::PARAM_NULL : PDO::PARAM_INT],
            ];

            try {
                $this->db->execute($sql, $params);
            } catch (\Throwable $e) {
                throw new RuntimeException('No se pudo actualizar el contacto.', 0, $e);
            }

            return $id;
        }

        $sql = 'INSERT INTO public.contactos_entidad
            (modulo, tipo_entidad, entidad_id, rol, nombre, telefono, correo, cargo, whatsapp, notas, activo, creado_por, actualizado_por, created_at, updated_at)
            VALUES (:modulo, :tipo, :entidad, :rol, :nombre, :telefono, :correo, :cargo, :whatsapp, :notas, true, :creado_por, :actualizado_por, NOW(), NOW())
            RETURNING id';

        $params = [
            ':modulo' => [$modulo, PDO::PARAM_STR],
            ':tipo' => [$tipo, PDO::PARAM_STR],
            ':entidad' => [$entidadId, PDO::PARAM_INT],
            ':rol' => [$rol, PDO::PARAM_STR],
            ':nombre' => [$nombre, PDO::PARAM_STR],
            ':telefono' => $telefono,
            ':correo' => $correo,
            ':cargo' => $cargo,
            ':whatsapp' => $whatsapp,
            ':notas' => $notas,
            ':creado_por' => [$creadoPor, $creadoPor === null ? PDO::PARAM_NULL : PDO::PARAM_INT],
            ':actualizado_por' => [$actualizadoPor, $actualizadoPor === null ? PDO::PARAM_NULL : PDO::PARAM_INT],
        ];

        try {
            $rows = $this->db->execute($sql, $params);
        } catch (\Throwable $e) {
            throw new RuntimeException('No se pudo crear el contacto.', 0, $e);
        }

        $row = is_array($rows) && isset($rows[0]['id']) ? $rows[0] : null;
        if (!$row) {
            throw new RuntimeException('No se pudo registrar el contacto.');
        }
        return (int)$row['id'];
    }

    public function listarAgenda(string $modulo, string $term, ?string $tipo, int $page, int $perPage): array
    {
        $page = max(1, $page);
        $perPage = max(5, min(60, $perPage));
        $offset = ($page - 1) * $perPage;

        $term = trim($term);
        $qLike = '%' . $term . '%';
        $hasQ = $term !== '' ? 1 : 0;

        $where = 'WHERE (:tipo::text IS NULL OR base.tipo_entidad = :tipo::text)
            AND (
                :has_q = 0
                OR unaccent(lower(base.nombre)) LIKE unaccent(lower(:q_like))
                OR COALESCE(base.ruc, \'\') ILIKE :q_like
                OR unaccent(lower(COALESCE(rep.nombre, base.rep_nombre, \'\'))) LIKE unaccent(lower(:q_like))
                OR unaccent(lower(COALESCE(ofi.nombre, base.ofi_nombre, \'\'))) LIKE unaccent(lower(:q_like))
                OR unaccent(lower(COALESCE(sis.nombre, \'\'))) LIKE unaccent(lower(:q_like))
            )';

        $baseSql = '
            SELECT \'entidad\'::text AS tipo_entidad, c.id_cooperativa AS entidad_id, c.nombre, c.ruc,
                NULL::text AS rep_nombre, NULL::text AS rep_telefono, NULL::text AS rep_correo,
                NULL::text AS ofi_nombre, NULL::text AS ofi_telefono, NULL::text AS ofi_correo
            FROM public.cooperativas c
            UNION ALL
            SELECT \'prospecto\'::text AS tipo_entidad, p.id AS entidad_id, p.nombre, p.ruc,
                p.representante_legal_nombre AS rep_nombre,
                p.representante_legal_celular AS rep_telefono,
                p.representante_legal_correo AS rep_correo,
                p.oficial_cumplimiento_nombre AS ofi_nombre,
                p.oficial_cumplimiento_celular AS ofi_telefono,
                p.oficial_cumplimiento_correo AS ofi_correo
            FROM public.comercial_prospectos p
            WHERE COALESCE(p.estado_comercial, \'activo\') <> \'convertido\'
        ';

        $countSql = '
            SELECT COUNT(*) AS total
            FROM (' . $baseSql . ') base
            LEFT JOIN public.contactos_entidad rep
                ON rep.modulo = :modulo AND rep.tipo_entidad = base.tipo_entidad AND rep.entidad_id = base.entidad_id AND rep.rol = \'representante_legal\' AND rep.activo = true
            LEFT JOIN public.contactos_entidad ofi
                ON ofi.modulo = :modulo AND ofi.tipo_entidad = base.tipo_entidad AND ofi.entidad_id = base.entidad_id AND ofi.rol = \'oficial_cumplimiento\' AND ofi.activo = true
            LEFT JOIN public.contactos_entidad sis
                ON sis.modulo = :modulo AND sis.tipo_entidad = base.tipo_entidad AND sis.entidad_id = base.entidad_id AND sis.rol = \'sistemas\' AND sis.activo = true
            ' . $where;

        $params = [
            ':modulo' => [$modulo, PDO::PARAM_STR],
            ':tipo' => [$tipo, $tipo === null ? PDO::PARAM_NULL : PDO::PARAM_STR],
            ':has_q' => [$hasQ, PDO::PARAM_INT],
            ':q_like' => [$qLike, PDO::PARAM_STR],
        ];

        try {
            $row = $this->db->fetch($countSql, $params);
        } catch (\Throwable $e) {
            throw new RuntimeException('No se pudo contar la agenda.', 0, $e);
        }

        $total = $row ? (int)$row['total'] : 0;
        if ($total === 0) {
            return ['items' => [], 'total' => 0];
        }

        $sql = '
            SELECT base.tipo_entidad, base.entidad_id, base.nombre, base.ruc,
                rep.id AS rep_id, COALESCE(rep.nombre, base.rep_nombre) AS rep_nombre, COALESCE(rep.telefono, base.rep_telefono) AS rep_telefono, COALESCE(rep.correo, base.rep_correo) AS rep_correo, rep.cargo AS rep_cargo, rep.whatsapp AS rep_whatsapp, rep.notas AS rep_notas,
                ofi.id AS ofi_id, COALESCE(ofi.nombre, base.ofi_nombre) AS ofi_nombre, COALESCE(ofi.telefono, base.ofi_telefono) AS ofi_telefono, COALESCE(ofi.correo, base.ofi_correo) AS ofi_correo, ofi.cargo AS ofi_cargo, ofi.whatsapp AS ofi_whatsapp, ofi.notas AS ofi_notas,
                sis.id AS sis_id, sis.nombre AS sis_nombre, sis.telefono AS sis_telefono, sis.correo AS sis_correo, sis.cargo AS sis_cargo, sis.whatsapp AS sis_whatsapp, sis.notas AS sis_notas
            FROM (' . $baseSql . ') base
            LEFT JOIN public.contactos_entidad rep
                ON rep.modulo = :modulo AND rep.tipo_entidad = base.tipo_entidad AND rep.entidad_id = base.entidad_id AND rep.rol = \'representante_legal\' AND rep.activo = true
            LEFT JOIN public.contactos_entidad ofi
                ON ofi.modulo = :modulo AND ofi.tipo_entidad = base.tipo_entidad AND ofi.entidad_id = base.entidad_id AND ofi.rol = \'oficial_cumplimiento\' AND ofi.activo = true
            LEFT JOIN public.contactos_entidad sis
                ON sis.modulo = :modulo AND sis.tipo_entidad = base.tipo_entidad AND sis.entidad_id = base.entidad_id AND sis.rol = \'sistemas\' AND sis.activo = true
            ' . $where . '
            ORDER BY base.nombre ASC
            LIMIT :limit OFFSET :offset';

        $params[':limit'] = [$perPage, PDO::PARAM_INT];
        $params[':offset'] = [$offset, PDO::PARAM_INT];

        try {
            $rows = $this->db->fetchAll($sql, $params);
        } catch (\Throwable $e) {
            throw new RuntimeException('No se pudo cargar la agenda.', 0, $e);
        }

        $items = [];
        foreach ($rows as $row) {
            $items[] = [
                'tipo_entidad' => (string)($row['tipo_entidad'] ?? ''),
                'entidad_id' => isset($row['entidad_id']) ? (int)$row['entidad_id'] : 0,
                'nombre' => (string)($row['nombre'] ?? ''),
                'ruc' => isset($row['ruc']) ? (string)$row['ruc'] : null,
                'representante_legal' => $this->mapRol($row, 'rep'),
                'oficial_cumplimiento' => $this->mapRol($row, 'ofi'),
                'sistemas' => $this->mapRol($row, 'sis'),
            ];
        }

        return ['items' => $items, 'total' => $total];
    }

    public function cambiarEstado(int $id, bool $activo): bool
    {
        if ($id <= 0) {
            return false;
        }

        $sql = 'UPDATE public.contactos_entidad SET activo = :activo, updated_at = NOW() WHERE id = :id';
        try {
            $this->db->execute($sql, [
                ':id' => [$id, PDO::PARAM_INT],
                ':activo' => [$activo, PDO::PARAM_BOOL],
            ]);
        } catch (\Throwable $e) {
            throw new RuntimeException('No se pudo actualizar el contacto.', 0, $e);
        }

        return true;
    }

    private function mapRol(array $row, string $prefix): array
    {
        $id = isset($row[$prefix . '_id']) ? (int)$row[$prefix . '_id'] : 0;
        return [
            'id' => $id > 0 ? $id : null,
            'nombre' => (string)($row[$prefix . '_nombre'] ?? ''),
            'telefono' => (string)($row[$prefix . '_telefono'] ?? ''),
            'correo' => (string)($row[$prefix . '_correo'] ?? ''),
            'cargo' => (string)($row[$prefix . '_cargo'] ?? ''),
            'whatsapp' => (string)($row[$prefix . '_whatsapp'] ?? ''),
            'notas' => (string)($row[$prefix . '_notas'] ?? ''),
        ];
    }

    private function mapRow(array $row): array
    {
        return [
            'id' => isset($row['id']) ? (int)$row['id'] : 0,
            'modulo' => (string)($row['modulo'] ?? ''),
            'tipo_entidad' => (string)($row['tipo_entidad'] ?? ''),
            'entidad_id' => isset($row['entidad_id']) ? (int)$row['entidad_id'] : 0,
            'rol' => (string)($row['rol'] ?? ''),
            'nombre' => (string)($row['nombre'] ?? ''),
            'telefono' => (string)($row['telefono'] ?? ''),
            'correo' => (string)($row['correo'] ?? ''),
            'cargo' => (string)($row['cargo'] ?? ''),
            'whatsapp' => (string)($row['whatsapp'] ?? ''),
            'notas' => (string)($row['notas'] ?? ''),
            'activo' => isset($row['activo']) ? (bool)$row['activo'] : false,
        ];
    }

    private function nullableString($value): array
    {
        if ($value === null) {
            return [null, PDO::PARAM_NULL];
        }
        $value = trim((string)$value);
        if ($value === '') {
            return [null, PDO::PARAM_NULL];
        }
        return [$value, PDO::PARAM_STR];
    }
}
