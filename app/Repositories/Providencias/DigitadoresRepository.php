<?php
declare(strict_types=1);

namespace App\Repositories\Providencias;

use App\Repositories\BaseRepository;
use PDO;

final class DigitadoresRepository extends BaseRepository
{
    private const T_DIGITADORES = 'public.providencias_digitadores_archivos';

    public function listar(int $limit, int $offset, array $filtros = array()): array
    {
        $conditions = array('1=1');
        $params = array();

        if (isset($filtros['estado']) && $filtros['estado'] !== '') {
            $conditions[] = 'estado = :estado';
            $params[':estado'] = array($filtros['estado'], PDO::PARAM_STR);
        }

        if (isset($filtros['digitador']) && $filtros['digitador'] !== '') {
            $conditions[] = 'digitador ILIKE :digitador';
            $params[':digitador'] = array('%' . $filtros['digitador'] . '%', PDO::PARAM_STR);
        }

        if (isset($filtros['tipo_archivo']) && $filtros['tipo_archivo'] !== '') {
            $conditions[] = 'tipo_archivo = :tipo_archivo';
            $params[':tipo_archivo'] = array($filtros['tipo_archivo'], PDO::PARAM_STR);
        }

        if (isset($filtros['mes']) && $filtros['mes'] !== '') {
            $conditions[] = "to_char(fecha_registro, 'YYYY-MM') = :mes";
            $params[':mes'] = array($filtros['mes'], PDO::PARAM_STR);
        }

        $where = implode(' AND ', $conditions);

        $sql = implode("\n", array(
            'SELECT',
            '    id,',
            '    nombre_archivo,',
            '    extension,',
            '    tipo_archivo,',
            '    asunto,',
            '    digitador,',
            '    descripcion,',
            '    fecha_registro,',
            '    fecha_revision,',
            '    estado,',
            '    id_usuario_registro,',
            '    id_usuario_revisa,',
            '    observaciones,',
            '    created_at,',
            '    updated_at',
            'FROM ' . self::T_DIGITADORES,
            'WHERE ' . $where,
            'ORDER BY fecha_registro DESC, created_at DESC',
            'LIMIT :limit OFFSET :offset'
        ));

        $params[':limit'] = array($limit, PDO::PARAM_INT);
        $params[':offset'] = array($offset, PDO::PARAM_INT);

        return $this->db->fetchAll($sql, $params);
    }

    public function contar(array $filtros = array()): int
    {
        $conditions = array('1=1');
        $params = array();

        if (isset($filtros['estado']) && $filtros['estado'] !== '') {
            $conditions[] = 'estado = :estado';
            $params[':estado'] = array($filtros['estado'], PDO::PARAM_STR);
        }

        if (isset($filtros['digitador']) && $filtros['digitador'] !== '') {
            $conditions[] = 'digitador ILIKE :digitador';
            $params[':digitador'] = array('%' . $filtros['digitador'] . '%', PDO::PARAM_STR);
        }

        if (isset($filtros['tipo_archivo']) && $filtros['tipo_archivo'] !== '') {
            $conditions[] = 'tipo_archivo = :tipo_archivo';
            $params[':tipo_archivo'] = array($filtros['tipo_archivo'], PDO::PARAM_STR);
        }

        if (isset($filtros['mes']) && $filtros['mes'] !== '') {
            $conditions[] = "to_char(fecha_registro, 'YYYY-MM') = :mes";
            $params[':mes'] = array($filtros['mes'], PDO::PARAM_STR);
        }

        $where = implode(' AND ', $conditions);

        $sql = 'SELECT COUNT(*) AS total FROM ' . self::T_DIGITADORES . ' WHERE ' . $where;
        $row = $this->db->fetch($sql, $params);

        return isset($row['total']) ? (int)$row['total'] : 0;
    }

    public function agrupadosPorMes(int $limit, int $offset, array $filtros = array()): array
    {
        $archivos = $this->listar($limit, $offset, $filtros);

        $agrupados = array();
        foreach ($archivos as $archivo) {
            $fechaRegistro = isset($archivo['fecha_registro']) ? (string)$archivo['fecha_registro'] : '';
            if ($fechaRegistro === '') {
                continue;
            }

            $partes = explode('-', $fechaRegistro);
            if (count($partes) < 2) {
                continue;
            }

            $mesKey = $partes[0] . '-' . $partes[1];

            if (!isset($agrupados[$mesKey])) {
                $agrupados[$mesKey] = array();
            }

            $agrupados[$mesKey][] = $archivo;
        }

        return $agrupados;
    }

    public function obtenerMesesConRegistros(): array
    {
        $sql = implode("\n", array(
            'SELECT DISTINCT',
            "    to_char(fecha_registro, 'YYYY-MM') AS mes",
            'FROM ' . self::T_DIGITADORES,
            'ORDER BY mes DESC'
        ));

        $rows = $this->db->fetchAll($sql);

        $meses = array();
        foreach ($rows as $row) {
            $mes = isset($row['mes']) ? (string)$row['mes'] : '';
            if ($mes !== '') {
                $meses[] = $mes;
            }
        }

        return $meses;
    }

    public function crear(array $datos): int
    {
        $sql = implode("\n", array(
            'INSERT INTO ' . self::T_DIGITADORES,
            '(nombre_archivo, extension, tipo_archivo, asunto, digitador, descripcion,',
            ' fecha_registro, fecha_revision, estado, id_usuario_registro, observaciones)',
            'VALUES',
            '(:nombre_archivo, :extension, :tipo_archivo, :asunto, :digitador, :descripcion,',
            ' :fecha_registro, :fecha_revision, :estado, :id_usuario_registro, :observaciones)',
            'RETURNING id'
        ));

        $params = array(
            ':nombre_archivo'       => array($datos['nombre_archivo'], PDO::PARAM_STR),
            ':extension'            => array($datos['extension'], PDO::PARAM_STR),
            ':tipo_archivo'         => array($datos['tipo_archivo'], PDO::PARAM_STR),
            ':asunto'               => array($datos['asunto'], PDO::PARAM_STR),
            ':digitador'            => array($datos['digitador'], PDO::PARAM_STR),
            ':descripcion'          => array($datos['descripcion'] ?? null, PDO::PARAM_STR),
            ':fecha_registro'       => array($datos['fecha_registro'] ?? date('Y-m-d'), PDO::PARAM_STR),
            ':fecha_revision'       => array($datos['fecha_revision'] ?? null, PDO::PARAM_STR),
            ':estado'               => array($datos['estado'] ?? 'Registrado', PDO::PARAM_STR),
            ':id_usuario_registro'  => array($datos['id_usuario_registro'], PDO::PARAM_INT),
            ':observaciones'        => array($datos['observaciones'] ?? null, PDO::PARAM_STR),
        );

        $row = $this->db->fetch($sql, $params);

        return isset($row['id']) ? (int)$row['id'] : 0;
    }

    public function actualizarEstado(array $ids, string $nuevoEstado, int $idUsuarioRevisa): bool
    {
        if (empty($ids)) {
            return false;
        }

        $placeholders = array();
        $params = array();

        foreach ($ids as $index => $id) {
            $key = ':id' . $index;
            $placeholders[] = $key;
            $params[$key] = array((int)$id, PDO::PARAM_INT);
        }

        $inClause = implode(',', $placeholders);

        $sql = implode("\n", array(
            'UPDATE ' . self::T_DIGITADORES,
            'SET',
            '    estado = :estado,',
            '    id_usuario_revisa = :id_usuario_revisa,',
            '    fecha_revision = CURRENT_DATE,',
            '    updated_at = NOW()',
            'WHERE id IN (' . $inClause . ')'
        ));

        $params[':estado'] = array($nuevoEstado, PDO::PARAM_STR);
        $params[':id_usuario_revisa'] = array($idUsuarioRevisa, PDO::PARAM_INT);

        $this->db->execute($sql, $params);

        return true;
    }

    public function obtenerPorId(int $id): ?array
    {
        $sql = implode("\n", array(
            'SELECT',
            '    id,',
            '    nombre_archivo,',
            '    extension,',
            '    tipo_archivo,',
            '    asunto,',
            '    digitador,',
            '    descripcion,',
            '    fecha_registro,',
            '    fecha_revision,',
            '    estado,',
            '    id_usuario_registro,',
            '    id_usuario_revisa,',
            '    observaciones,',
            '    created_at,',
            '    updated_at',
            'FROM ' . self::T_DIGITADORES,
            'WHERE id = :id'
        ));

        $row = $this->db->fetch($sql, array(
            ':id' => array($id, PDO::PARAM_INT),
        ));

        return $row ?: null;
    }

    public function eliminar(int $id): bool
    {
        $sql = 'DELETE FROM ' . self::T_DIGITADORES . ' WHERE id = :id';

        $this->db->execute($sql, array(
            ':id' => array($id, PDO::PARAM_INT),
        ));

        return true;
    }
}
