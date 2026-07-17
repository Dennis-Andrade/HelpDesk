<?php
declare(strict_types=1);

namespace App\Repositories\RRHH;

use App\Repositories\BaseRepository;
use PDO;
use RuntimeException;
use Throwable;

final class EmpleadoRepository extends BaseRepository
{
    private const TABLE = 'public.rrhh_empleados';
    private const DEPARTAMENTOS_TABLE = 'public.departamentos';
    private const CONTACTOS_TABLE = 'public.rrhh_contactos_emergencia';

    public function paginate(array $filters, int $page, int $perPage): array
    {
        $page    = max(1, $page);
        $perPage = max(5, min(60, $perPage));
        $offset  = ($page - 1) * $perPage;

        $params = [];
        $where  = $this->buildFilters($filters, $params);

        $countSql = 'SELECT COUNT(*) AS total FROM ' . self::TABLE . ' e'
            . ' LEFT JOIN ' . self::DEPARTAMENTOS_TABLE . ' d ON d.id = e.departamento_id'
            . ($where !== '' ? ' ' . $where : '');

        try {
            $row = $this->db->fetch($countSql, $params);
        } catch (Throwable $e) {
            throw new RuntimeException('No se pudo contar los empleados.', 0, $e);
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

        $params[':limit']  = [$perPage, PDO::PARAM_INT];
        $params[':offset'] = [$offset, PDO::PARAM_INT];

        $sql = 'SELECT e.id, e.tipo_empleado, e.nombre_completo, e.identificacion, e.nacionalidad,'
            . ' e.fecha_nacimiento, e.direccion, e.celular, e.correo_personal,'
            . ' e.cargo, e.correo_empresarial, e.telefono_empresa, e.fecha_inicio, e.fecha_fin,'
            . ' e.salario_base, e.departamento_id, e.afiliado_iess, e.fecha_afiliacion_iess,'
            . ' e.fecha_desvinculacion_iess, e.contrato_archivo, e.usuario_id, e.activo, e.created_at, e.updated_at,'
            . ' d.nombre AS departamento_nombre'
            . ' FROM ' . self::TABLE . ' e'
            . ' LEFT JOIN ' . self::DEPARTAMENTOS_TABLE . ' d ON d.id = e.departamento_id'
            . ($where !== '' ? ' ' . $where : '')
            . ' ORDER BY e.activo DESC, e.nombre_completo ASC'
            . ' LIMIT :limit OFFSET :offset';

        try {
            $rows = $this->db->fetchAll($sql, $params);
        } catch (Throwable $e) {
            throw new RuntimeException('No se pudieron obtener los empleados.', 0, $e);
        }

        return [
            'items'   => array_map([$this, 'mapRow'], $rows),
            'total'   => $total,
            'page'    => $page,
            'perPage' => $perPage,
        ];
    }

    public function listadoDepartamentos(): array
    {
        $sql = 'SELECT id, nombre FROM ' . self::DEPARTAMENTOS_TABLE . ' ORDER BY nombre ASC';

        try {
            $rows = $this->db->fetchAll($sql);
        } catch (Throwable $e) {
            throw new RuntimeException('No se pudieron obtener los departamentos.', 0, $e);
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

    public function listadoActivos(): array
    {
        $sql = 'SELECT id, nombre_completo, identificacion, cargo'
            . ' FROM ' . self::TABLE
            . ' WHERE activo = true'
            . ' ORDER BY nombre_completo ASC';

        try {
            $rows = $this->db->fetchAll($sql);
        } catch (Throwable $e) {
            throw new RuntimeException('No se pudieron obtener los empleados activos.', 0, $e);
        }

        $items = [];
        foreach ($rows as $row) {
            if (!isset($row['id'], $row['nombre_completo'])) {
                continue;
            }
            $items[] = [
                'id'              => (int)$row['id'],
                'nombre_completo' => (string)$row['nombre_completo'],
                'identificacion'  => isset($row['identificacion']) ? (string)$row['identificacion'] : '',
                'cargo'           => isset($row['cargo']) ? (string)$row['cargo'] : '',
            ];
        }

        return $items;
    }

    public function suggest(string $term, int $limit = 10): array
    {
        $term = trim($term);
        if ($term === '') {
            return [];
        }
        $limit = max(1, min(20, $limit));

        $sql = 'SELECT e.id, e.nombre_completo, e.identificacion, e.cargo, e.correo_empresarial,'
            . ' d.nombre AS departamento_nombre'
            . ' FROM ' . self::TABLE . ' e'
            . ' LEFT JOIN ' . self::DEPARTAMENTOS_TABLE . ' d ON d.id = e.departamento_id'
            . ' WHERE e.activo = true'
            . ' AND (unaccent(lower(e.nombre_completo)) LIKE unaccent(lower(:q))'
            . '      OR e.identificacion ILIKE :q'
            . '      OR unaccent(lower(e.cargo)) LIKE unaccent(lower(:q)))'
            . ' ORDER BY e.nombre_completo ASC LIMIT :limit';

        $params = [
            ':q'     => ['%' . $term . '%', PDO::PARAM_STR],
            ':limit' => [$limit, PDO::PARAM_INT],
        ];

        try {
            $rows = $this->db->fetchAll($sql, $params);
        } catch (Throwable $e) {
            throw new RuntimeException('No se pudieron obtener sugerencias de empleados.', 0, $e);
        }

        return array_map([$this, 'mapRow'], $rows);
    }

    public function findByUsuarioId(int $usuarioId): ?array
    {
        if ($usuarioId <= 0) {
            return null;
        }

        $sql = 'SELECT e.id, e.tipo_empleado, e.nombre_completo, e.identificacion, e.nacionalidad,'
            . ' e.fecha_nacimiento, e.direccion, e.celular, e.correo_personal,'
            . ' e.cargo, e.correo_empresarial, e.telefono_empresa, e.fecha_inicio, e.fecha_fin,'
            . ' e.salario_base, e.departamento_id, e.afiliado_iess, e.fecha_afiliacion_iess,'
            . ' e.fecha_desvinculacion_iess, e.activo, e.created_at, e.updated_at,'
            . ' d.nombre AS departamento_nombre'
            . ' FROM ' . self::TABLE . ' e'
            . ' LEFT JOIN ' . self::DEPARTAMENTOS_TABLE . ' d ON d.id = e.departamento_id'
            . ' WHERE e.usuario_id = :usuario_id';

        try {
            $row = $this->db->fetch($sql, [':usuario_id' => [$usuarioId, PDO::PARAM_INT]]);
        } catch (Throwable $e) {
            throw new RuntimeException('No se pudo obtener el empleado por usuario.', 0, $e);
        }

        if (!$row) {
            return null;
        }

        $empleado = $this->mapRow($row);
        $empleadoId = (int)($row['id'] ?? 0);
        if ($empleadoId > 0) {
            $empleado['contactos_emergencia'] = $this->getContactosEmergencia($empleadoId);
        }

        return $empleado;
    }

    public function find(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }

        $sql = 'SELECT e.id, e.tipo_empleado, e.nombre_completo, e.identificacion, e.nacionalidad,'
            . ' e.fecha_nacimiento, e.direccion, e.celular, e.correo_personal,'
            . ' e.cargo, e.correo_empresarial, e.telefono_empresa, e.fecha_inicio, e.fecha_fin,'
            . ' e.salario_base, e.departamento_id, e.afiliado_iess, e.fecha_afiliacion_iess,'
            . ' e.fecha_desvinculacion_iess, e.activo, e.created_at, e.updated_at,'
            . ' d.nombre AS departamento_nombre'
            . ' FROM ' . self::TABLE . ' e'
            . ' LEFT JOIN ' . self::DEPARTAMENTOS_TABLE . ' d ON d.id = e.departamento_id'
            . ' WHERE e.id = :id';

        try {
            $row = $this->db->fetch($sql, [':id' => [$id, PDO::PARAM_INT]]);
        } catch (Throwable $e) {
            throw new RuntimeException('No se pudo obtener el empleado solicitado.', 0, $e);
        }

        if (!$row) {
            return null;
        }

        $empleado = $this->mapRow($row);
        $empleado['contactos_emergencia'] = $this->getContactosEmergencia($id);

        return $empleado;
    }

    public function create(array $data): int
    {
        $sql = 'INSERT INTO ' . self::TABLE . ' (
                tipo_empleado, nombre_completo, identificacion, nacionalidad, fecha_nacimiento,
                direccion, celular, correo_personal, cargo, correo_empresarial, telefono_empresa,
                fecha_inicio, fecha_fin, salario_base, departamento_id, afiliado_iess,
                fecha_afiliacion_iess, fecha_desvinculacion_iess, contrato_archivo, usuario_id, activo, creado_por, created_at
            ) VALUES (
                :tipo_empleado, :nombre_completo, :identificacion, :nacionalidad, :fecha_nacimiento,
                :direccion, :celular, :correo_personal, :cargo, :correo_empresarial, :telefono_empresa,
                :fecha_inicio, :fecha_fin, :salario_base, :departamento_id, :afiliado_iess,
                :fecha_afiliacion_iess, :fecha_desvinculacion_iess, :contrato_archivo, :usuario_id, :activo, :creado_por, NOW()
            ) RETURNING id';

        $params = [
            ':tipo_empleado'              => [$data['tipo_empleado'], PDO::PARAM_STR],
            ':nombre_completo'            => [$data['nombre_completo'], PDO::PARAM_STR],
            ':identificacion'             => [$data['identificacion'], PDO::PARAM_STR],
            ':nacionalidad'               => [$data['nacionalidad'], PDO::PARAM_STR],
            ':fecha_nacimiento'           => [$data['fecha_nacimiento'], PDO::PARAM_STR],
            ':direccion'                  => [$data['direccion'] ?? null, $this->nullableStr($data['direccion'] ?? null)],
            ':celular'                    => [$data['celular'] ?? null, $this->nullableStr($data['celular'] ?? null)],
            ':correo_personal'            => [$data['correo_personal'] ?? null, $this->nullableStr($data['correo_personal'] ?? null)],
            ':cargo'                      => [$data['cargo'], PDO::PARAM_STR],
            ':correo_empresarial'         => [$data['correo_empresarial'] ?? null, $this->nullableStr($data['correo_empresarial'] ?? null)],
            ':telefono_empresa'           => [$data['telefono_empresa'] ?? null, $this->nullableStr($data['telefono_empresa'] ?? null)],
            ':fecha_inicio'               => [$data['fecha_inicio'], PDO::PARAM_STR],
            ':fecha_fin'                  => [$data['fecha_fin'] ?? null, $this->nullableStr($data['fecha_fin'] ?? null)],
            ':salario_base'               => [$data['salario_base'], PDO::PARAM_STR],
            ':departamento_id'            => [$data['departamento_id'] ?? null, $this->nullableInt($data['departamento_id'] ?? null)],
            ':afiliado_iess'              => [isset($data['afiliado_iess']) ? (bool)$data['afiliado_iess'] : false, PDO::PARAM_BOOL],
            ':fecha_afiliacion_iess'      => [$data['fecha_afiliacion_iess'] ?? null, $this->nullableStr($data['fecha_afiliacion_iess'] ?? null)],
            ':fecha_desvinculacion_iess'  => [$data['fecha_desvinculacion_iess'] ?? null, $this->nullableStr($data['fecha_desvinculacion_iess'] ?? null)],
            ':contrato_archivo'           => [$data['contrato_archivo'] ?? null, $this->nullableStr($data['contrato_archivo'] ?? null)],
            ':usuario_id'                 => [$data['usuario_id'] ?? null, $this->nullableInt($data['usuario_id'] ?? null)],
            ':activo'                     => [isset($data['activo']) ? (bool)$data['activo'] : true, PDO::PARAM_BOOL],
            ':creado_por'                 => [$data['creado_por'] ?? null, $this->nullableInt($data['creado_por'] ?? null)],
        ];

        try {
            $rows = $this->db->execute($sql, $params);
        } catch (Throwable $e) {
            throw new RuntimeException('No se pudo registrar el empleado.', 0, $e);
        }

        $row = is_array($rows) && isset($rows[0]['id']) ? $rows[0] : null;
        $empleadoId = $row ? (int)$row['id'] : 0;

        if ($empleadoId > 0 && isset($data['contactos_emergencia']) && is_array($data['contactos_emergencia'])) {
            $this->saveContactosEmergencia($empleadoId, $data['contactos_emergencia']);
        }

        return $empleadoId;
    }

    public function update(int $id, array $data): void
    {
        $sql = 'UPDATE ' . self::TABLE . ' SET
                tipo_empleado = :tipo_empleado,
                nombre_completo = :nombre_completo,
                identificacion = :identificacion,
                nacionalidad = :nacionalidad,
                fecha_nacimiento = :fecha_nacimiento,
                direccion = :direccion,
                celular = :celular,
                correo_personal = :correo_personal,
                cargo = :cargo,
                correo_empresarial = :correo_empresarial,
                telefono_empresa = :telefono_empresa,
                fecha_inicio = :fecha_inicio,
                fecha_fin = :fecha_fin,
                salario_base = :salario_base,
                departamento_id = :departamento_id,
                afiliado_iess = :afiliado_iess,
                fecha_afiliacion_iess = :fecha_afiliacion_iess,
                fecha_desvinculacion_iess = :fecha_desvinculacion_iess,
                activo = :activo,
                actualizado_por = :actualizado_por,
                updated_at = NOW()
            WHERE id = :id';

        $params = [
            ':tipo_empleado'              => [$data['tipo_empleado'], PDO::PARAM_STR],
            ':nombre_completo'            => [$data['nombre_completo'], PDO::PARAM_STR],
            ':identificacion'             => [$data['identificacion'], PDO::PARAM_STR],
            ':nacionalidad'               => [$data['nacionalidad'], PDO::PARAM_STR],
            ':fecha_nacimiento'           => [$data['fecha_nacimiento'], PDO::PARAM_STR],
            ':direccion'                  => [$data['direccion'] ?? null, $this->nullableStr($data['direccion'] ?? null)],
            ':celular'                    => [$data['celular'] ?? null, $this->nullableStr($data['celular'] ?? null)],
            ':correo_personal'            => [$data['correo_personal'] ?? null, $this->nullableStr($data['correo_personal'] ?? null)],
            ':cargo'                      => [$data['cargo'], PDO::PARAM_STR],
            ':correo_empresarial'         => [$data['correo_empresarial'] ?? null, $this->nullableStr($data['correo_empresarial'] ?? null)],
            ':telefono_empresa'           => [$data['telefono_empresa'] ?? null, $this->nullableStr($data['telefono_empresa'] ?? null)],
            ':fecha_inicio'               => [$data['fecha_inicio'], PDO::PARAM_STR],
            ':fecha_fin'                  => [$data['fecha_fin'] ?? null, $this->nullableStr($data['fecha_fin'] ?? null)],
            ':salario_base'               => [$data['salario_base'], PDO::PARAM_STR],
            ':departamento_id'            => [$data['departamento_id'] ?? null, $this->nullableInt($data['departamento_id'] ?? null)],
            ':afiliado_iess'              => [isset($data['afiliado_iess']) ? (bool)$data['afiliado_iess'] : false, PDO::PARAM_BOOL],
            ':fecha_afiliacion_iess'      => [$data['fecha_afiliacion_iess'] ?? null, $this->nullableStr($data['fecha_afiliacion_iess'] ?? null)],
            ':fecha_desvinculacion_iess'  => [$data['fecha_desvinculacion_iess'] ?? null, $this->nullableStr($data['fecha_desvinculacion_iess'] ?? null)],
            ':activo'                     => [isset($data['activo']) ? (bool)$data['activo'] : true, PDO::PARAM_BOOL],
            ':actualizado_por'            => [$data['actualizado_por'] ?? null, $this->nullableInt($data['actualizado_por'] ?? null)],
            ':id'                         => [$id, PDO::PARAM_INT],
        ];

        try {
            $this->db->execute($sql, $params);
        } catch (Throwable $e) {
            throw new RuntimeException('No se pudo actualizar el empleado.', 0, $e);
        }

        if (isset($data['contactos_emergencia']) && is_array($data['contactos_emergencia'])) {
            $this->deleteContactosEmergencia($id);
            $this->saveContactosEmergencia($id, $data['contactos_emergencia']);
        }
    }

    public function delete(int $id): void
    {
        $sql = 'UPDATE ' . self::TABLE . ' SET activo = false, updated_at = NOW() WHERE id = :id';
        try {
            $this->db->execute($sql, [':id' => [$id, PDO::PARAM_INT]]);
        } catch (Throwable $e) {
            throw new RuntimeException('No se pudo desactivar el empleado.', 0, $e);
        }
    }

    private function getContactosEmergencia(int $empleadoId): array
    {
        $sql = 'SELECT id, nombre_completo, direccion, contacto, relacion'
            . ' FROM ' . self::CONTACTOS_TABLE
            . ' WHERE empleado_id = :empleado_id'
            . ' ORDER BY id ASC';

        try {
            $rows = $this->db->fetchAll($sql, [':empleado_id' => [$empleadoId, PDO::PARAM_INT]]);
        } catch (Throwable $e) {
            return [];
        }

        return array_map(function ($row) {
            return [
                'id'              => isset($row['id']) ? (int)$row['id'] : 0,
                'nombre_completo' => isset($row['nombre_completo']) ? (string)$row['nombre_completo'] : '',
                'direccion'       => isset($row['direccion']) ? (string)$row['direccion'] : '',
                'contacto'        => isset($row['contacto']) ? (string)$row['contacto'] : '',
                'relacion'        => isset($row['relacion']) ? (string)$row['relacion'] : '',
            ];
        }, $rows);
    }

    private function saveContactosEmergencia(int $empleadoId, array $contactos): void
    {
        foreach ($contactos as $contacto) {
            if (!isset($contacto['nombre_completo'], $contacto['contacto'], $contacto['relacion'])) {
                continue;
            }

            $sql = 'INSERT INTO ' . self::CONTACTOS_TABLE . ' (
                    empleado_id, nombre_completo, direccion, contacto, relacion, created_at
                ) VALUES (
                    :empleado_id, :nombre_completo, :direccion, :contacto, :relacion, NOW()
                )';

            $params = [
                ':empleado_id'    => [$empleadoId, PDO::PARAM_INT],
                ':nombre_completo' => [$contacto['nombre_completo'], PDO::PARAM_STR],
                ':direccion'      => [$contacto['direccion'] ?? null, $this->nullableStr($contacto['direccion'] ?? null)],
                ':contacto'       => [$contacto['contacto'], PDO::PARAM_STR],
                ':relacion'       => [$contacto['relacion'], PDO::PARAM_STR],
            ];

            try {
                $this->db->execute($sql, $params);
            } catch (Throwable $e) {
            }
        }
    }

    private function deleteContactosEmergencia(int $empleadoId): void
    {
        $sql = 'DELETE FROM ' . self::CONTACTOS_TABLE . ' WHERE empleado_id = :empleado_id';
        try {
            $this->db->execute($sql, [':empleado_id' => [$empleadoId, PDO::PARAM_INT]]);
        } catch (Throwable $e) {
        }
    }

    private function mapRow(array $row): array
    {
        return [
            'id'                         => isset($row['id']) ? (int)$row['id'] : 0,
            'tipo_empleado'              => isset($row['tipo_empleado']) ? (string)$row['tipo_empleado'] : '',
            'nombre_completo'            => isset($row['nombre_completo']) ? (string)$row['nombre_completo'] : '',
            'identificacion'             => isset($row['identificacion']) ? (string)$row['identificacion'] : '',
            'nacionalidad'               => isset($row['nacionalidad']) ? (string)$row['nacionalidad'] : '',
            'fecha_nacimiento'           => isset($row['fecha_nacimiento']) ? (string)$row['fecha_nacimiento'] : null,
            'direccion'                  => isset($row['direccion']) ? (string)$row['direccion'] : '',
            'celular'                    => isset($row['celular']) ? (string)$row['celular'] : '',
            'correo_personal'            => isset($row['correo_personal']) ? (string)$row['correo_personal'] : '',
            'cargo'                      => isset($row['cargo']) ? (string)$row['cargo'] : '',
            'correo_empresarial'         => isset($row['correo_empresarial']) ? (string)$row['correo_empresarial'] : '',
            'telefono_empresa'           => isset($row['telefono_empresa']) ? (string)$row['telefono_empresa'] : '',
            'fecha_inicio'               => isset($row['fecha_inicio']) ? (string)$row['fecha_inicio'] : null,
            'fecha_fin'                  => isset($row['fecha_fin']) ? (string)$row['fecha_fin'] : null,
            'salario_base'               => isset($row['salario_base']) ? (string)$row['salario_base'] : '0.00',
            'departamento_id'            => isset($row['departamento_id']) ? (int)$row['departamento_id'] : null,
            'departamento_nombre'        => isset($row['departamento_nombre']) ? (string)$row['departamento_nombre'] : '',
            'afiliado_iess'              => isset($row['afiliado_iess']) ? (bool)$row['afiliado_iess'] : false,
            'fecha_afiliacion_iess'      => isset($row['fecha_afiliacion_iess']) ? (string)$row['fecha_afiliacion_iess'] : null,
            'fecha_desvinculacion_iess'  => isset($row['fecha_desvinculacion_iess']) ? (string)$row['fecha_desvinculacion_iess'] : null,
            'contrato_archivo'           => isset($row['contrato_archivo']) ? (string)$row['contrato_archivo'] : '',
            'usuario_id'                 => isset($row['usuario_id']) ? (int)$row['usuario_id'] : null,
            'activo'                     => isset($row['activo']) ? (bool)$row['activo'] : true,
            'created_at'                 => isset($row['created_at']) ? (string)$row['created_at'] : null,
            'updated_at'                 => isset($row['updated_at']) ? (string)$row['updated_at'] : null,
        ];
    }

    private function buildFilters(array $filters, array &$params): string
    {
        $conditions = [];

        $q = isset($filters['q']) ? trim((string)$filters['q']) : '';
        if ($q !== '') {
            $conditions[] = '('
                . 'unaccent(lower(e.nombre_completo)) LIKE unaccent(lower(:q))'
                . ' OR e.identificacion ILIKE :q'
                . ' OR unaccent(lower(e.cargo)) LIKE unaccent(lower(:q))'
                . ')';
            $params[':q'] = ['%' . $q . '%', PDO::PARAM_STR];
        }

        $tipo = isset($filters['tipo']) ? trim((string)$filters['tipo']) : '';
        if ($tipo !== '') {
            $conditions[] = 'e.tipo_empleado = :tipo';
            $params[':tipo'] = [$tipo, PDO::PARAM_STR];
        }

        $dept = isset($filters['departamento_id']) ? (int)$filters['departamento_id'] : 0;
        if ($dept > 0) {
            $conditions[] = 'e.departamento_id = :dept';
            $params[':dept'] = [$dept, PDO::PARAM_INT];
        }

        $cargo = isset($filters['cargo']) ? trim((string)$filters['cargo']) : '';
        if ($cargo !== '') {
            $conditions[] = 'unaccent(lower(e.cargo)) LIKE unaccent(lower(:cargo))';
            $params[':cargo'] = ['%' . $cargo . '%', PDO::PARAM_STR];
        }

        $estado = isset($filters['estado']) ? trim((string)$filters['estado']) : '';
        if ($estado === 'activos') {
            $conditions[] = 'e.activo = true';
        } elseif ($estado === 'inactivos') {
            $conditions[] = 'e.activo = false';
        }

        $iess = isset($filters['iess']) ? trim((string)$filters['iess']) : '';
        if ($iess === 'afiliados') {
            $conditions[] = 'e.afiliado_iess = true';
        } elseif ($iess === 'no_afiliados') {
            $conditions[] = 'e.afiliado_iess = false';
        }

        return $conditions ? ' WHERE ' . implode(' AND ', $conditions) : '';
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
