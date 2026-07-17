<?php
declare(strict_types=1);

namespace App\Repositories\Superusuario;

use App\Repositories\BaseRepository;
use PDO;

final class UsuarioRepository extends BaseRepository
{
    public function paginateUsers(string $term, ?int $roleId, ?string $estado, int $page, int $perPage): array
    {
        $conditions = [];
        $params = [];

        if ($term !== '') {
            $conditions[] = '(LOWER(u.username) LIKE :term OR LOWER(u.email) LIKE :term OR LOWER(u.nombre_completo) LIKE :term)';
            $params[':term'] = '%' . mb_strtolower($term) . '%';
        }

        if ($roleId !== null) {
            $conditions[] = 'u.id_rol = :rol';
            $params[':rol'] = [$roleId, PDO::PARAM_INT];
        }

        if ($estado === 'activos') {
            $conditions[] = 'u.activo IS TRUE';
        } elseif ($estado === 'inactivos') {
            $conditions[] = 'u.activo IS FALSE';
        }

        $where = '';
        if ($conditions !== []) {
            $where = 'WHERE ' . implode(' AND ', $conditions);
        }

        $offset = ($page - 1) * $perPage;

        $itemsSql = <<<SQL
SELECT
    u.id_usuario AS id,
    u.username,
    u.nombre_completo AS nombre,
    u.email,
    r.nombre_rol AS rol,
    r.id_rol AS rol_id,
    u.activo,
    COALESCE(u.departamento, '') AS departamento,
    to_char(u.fecha_creacion, 'YYYY-MM-DD HH24:MI') AS fecha_creacion
FROM public.usuarios u
JOIN public.roles r ON r.id_rol = u.id_rol
$where
ORDER BY u.fecha_creacion DESC
LIMIT :limit OFFSET :offset
SQL;

        $itemsParams = $params;
        $itemsParams[':limit'] = [$perPage, PDO::PARAM_INT];
        $itemsParams[':offset'] = [$offset, PDO::PARAM_INT];

        $rows = $this->db->fetchAll($itemsSql, $itemsParams);
        $items = [];
        foreach ($rows as $row) {
            $items[] = [
                'id'             => (int)($row['id'] ?? 0),
                'username'       => (string)($row['username'] ?? ''),
                'nombre'         => (string)($row['nombre'] ?? ''),
                'email'          => (string)($row['email'] ?? ''),
                'rol'            => (string)($row['rol'] ?? ''),
                'rol_id'         => (int)($row['rol_id'] ?? 0),
                'activo'         => isset($row['activo']) ? (bool)$row['activo'] : false,
                'departamento'   => $row['departamento'] !== '' ? (string)$row['departamento'] : null,
                'fecha_creacion' => (string)($row['fecha_creacion'] ?? ''),
            ];
        }

        $countSql = "SELECT COUNT(*) AS total FROM public.usuarios u {$where}";
        $countRow = $this->db->fetch($countSql, $params);
        $total = isset($countRow['total']) ? (int)$countRow['total'] : 0;

        return ['items' => $items, 'total' => $total];
    }

    public function roles(): array
    {
        $sql = 'SELECT id_rol AS id, nombre_rol AS nombre FROM public.roles ORDER BY nombre_rol ASC';
        $rows = $this->db->fetchAll($sql);
        $items = [];
        foreach ($rows as $row) {
            $items[] = [
                'id'     => (int)($row['id'] ?? 0),
                'nombre' => (string)($row['nombre'] ?? ''),
            ];
        }
        return $items;
    }

    public function createUser(array $data): array
    {
        $sql = <<<SQL
INSERT INTO public.usuarios (username, password_md5, id_rol, nombre_completo, email, activo, departamento)
VALUES (:username, :password, :rol, :nombre, :email, :activo, :depto)
RETURNING id_usuario AS id
SQL;

        $params = [
            ':username' => $data['username'],
            ':password' => $data['password'],
            ':rol'      => [$data['id_rol'], PDO::PARAM_INT],
            ':nombre'   => $data['nombre_completo'],
            ':email'    => $data['email'],
            ':activo'   => [$data['activo'] ? 1 : 0, PDO::PARAM_BOOL],
            ':depto'    => $data['departamento'],
        ];

        $row = $this->db->fetch($sql, $params);
        $id = isset($row['id']) ? (int)$row['id'] : 0;
        return $this->findById($id) ?? [];
    }

    public function updateUser(int $id, array $data): ?array
    {
        $set = [
            'username = :username',
            'id_rol = :rol',
            'nombre_completo = :nombre',
            'email = :email',
            'activo = :activo',
            'departamento = :depto',
        ];
        $params = [
            ':id'       => [$id, PDO::PARAM_INT],
            ':username' => $data['username'],
            ':rol'      => [$data['id_rol'], PDO::PARAM_INT],
            ':nombre'   => $data['nombre_completo'],
            ':email'    => $data['email'],
            ':activo'   => [$data['activo'] ? 1 : 0, PDO::PARAM_BOOL],
            ':depto'    => $data['departamento'],
        ];

        if ($data['password'] !== null) {
            $set[] = 'password_md5 = :password';
            $params[':password'] = $data['password'];
        }

        $sql = 'UPDATE public.usuarios SET ' . implode(', ', $set) . ' WHERE id_usuario = :id';
        $this->db->execute($sql, $params);

        return $this->findById($id);
    }

    public function findById(int $id): ?array
    {
        if ($id < 1) {
            return null;
        }

        $sql = <<<SQL
SELECT
    u.id_usuario AS id,
    u.username,
    u.nombre_completo AS nombre,
    u.email,
    r.nombre_rol AS rol,
    r.id_rol AS rol_id,
    u.activo,
    COALESCE(u.departamento, '') AS departamento,
    to_char(u.fecha_creacion, 'YYYY-MM-DD HH24:MI') AS fecha_creacion
FROM public.usuarios u
JOIN public.roles r ON r.id_rol = u.id_rol
WHERE u.id_usuario = :id
LIMIT 1
SQL;

        $row = $this->db->fetch($sql, [':id' => [$id, PDO::PARAM_INT]]);
        if ($row === null) {
            return null;
        }

        return [
            'id'             => (int)($row['id'] ?? 0),
            'username'       => (string)($row['username'] ?? ''),
            'nombre'         => (string)($row['nombre'] ?? ''),
            'email'          => (string)($row['email'] ?? ''),
            'rol'            => (string)($row['rol'] ?? ''),
            'rol_id'         => (int)($row['rol_id'] ?? 0),
            'activo'         => isset($row['activo']) ? (bool)$row['activo'] : false,
            'departamento'   => $row['departamento'] !== '' ? (string)$row['departamento'] : null,
            'fecha_creacion' => (string)($row['fecha_creacion'] ?? ''),
        ];
    }

    public function toggleActivo(int $id, bool $activo): bool
    {
        $sql = 'UPDATE public.usuarios SET activo = :activo WHERE id_usuario = :id';
        $this->db->execute($sql, [
            ':activo' => [$activo ? 1 : 0, PDO::PARAM_BOOL],
            ':id'     => [$id, PDO::PARAM_INT],
        ]);
        return true;
    }

    public function deleteLogical(int $id): bool
    {
        return $this->toggleActivo($id, false);
    }

    public function resumen(): array
    {
        $sql = <<<SQL
SELECT
    COUNT(*) AS total,
    COUNT(*) FILTER (WHERE activo IS TRUE) AS activos,
    COUNT(*) FILTER (WHERE activo IS NOT TRUE) AS inactivos
FROM public.usuarios
SQL;

        $row = $this->db->fetch($sql) ?? [];
        return [
            'total'     => (int)($row['total'] ?? 0),
            'activos'   => (int)($row['activos'] ?? 0),
            'inactivos' => (int)($row['inactivos'] ?? 0),
        ];
    }

    public function resumenPorRol(): array
    {
        $sql = <<<SQL
SELECT
    r.nombre_rol AS rol,
    COUNT(u.id_usuario) AS total
FROM public.roles r
LEFT JOIN public.usuarios u ON u.id_rol = r.id_rol
GROUP BY r.nombre_rol
ORDER BY total DESC, r.nombre_rol ASC
SQL;

        $rows = $this->db->fetchAll($sql);
        $items = [];
        foreach ($rows as $row) {
            $items[] = [
                'rol'   => (string)($row['rol'] ?? ''),
                'total' => (int)($row['total'] ?? 0),
            ];
        }
        return $items;
    }

    public function actividadReciente(int $limit = 6): array
    {
        $sql = <<<SQL
SELECT
    u.id_usuario AS id,
    u.username,
    u.nombre_completo AS nombre,
    r.nombre_rol AS rol,
    u.activo,
    to_char(u.fecha_creacion, 'YYYY-MM-DD HH24:MI') AS fecha_creacion
FROM public.usuarios u
JOIN public.roles r ON r.id_rol = u.id_rol
ORDER BY u.fecha_creacion DESC
LIMIT :limit
SQL;

        $rows = $this->db->fetchAll($sql, [':limit' => [$limit, PDO::PARAM_INT]]);
        $items = [];
        foreach ($rows as $row) {
            $items[] = [
                'id'             => (int)($row['id'] ?? 0),
                'username'       => (string)($row['username'] ?? ''),
                'nombre'         => (string)($row['nombre'] ?? ''),
                'rol'            => (string)($row['rol'] ?? ''),
                'activo'         => isset($row['activo']) ? (bool)$row['activo'] : false,
                'fecha_creacion' => (string)($row['fecha_creacion'] ?? ''),
            ];
        }

        return $items;
    }
}
