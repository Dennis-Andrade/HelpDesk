<?php
declare(strict_types=1);

namespace App\Services\Superusuario;

use App\Repositories\Superusuario\UsuarioRepository;
use App\Support\Logger;
use PDOException;

final class UsuarioService
{
    private UsuarioRepository $repository;

    private array $rolesCache = [];

    public function __construct(?UsuarioRepository $repository = null)
    {
        $this->repository = $repository ?? new UsuarioRepository();
    }

    public function listar(array $filters): array
    {
        $page = isset($filters['page']) ? (int)$filters['page'] : 1;
        $perPage = isset($filters['perPage']) ? (int)$filters['perPage'] : 10;
        $perPage = max(5, min(50, $perPage));
        $page = max(1, $page);

        $term = trim((string)($filters['q'] ?? ''));
        $rol = $this->normalizeId($filters['rol'] ?? null);
        $estado = $this->normalizeEstado($filters['estado'] ?? null);

        $result = $this->repository->paginateUsers($term, $rol, $estado, $page, $perPage);

        return [
            'items'   => $result['items'],
            'page'    => $page,
            'perPage' => $perPage,
            'total'   => (int)$result['total'],
        ];
    }

    public function roles(): array
    {
        if ($this->rolesCache === []) {
            $this->rolesCache = $this->repository->roles();
        }
        return $this->rolesCache;
    }

    public function crear(array $input): array
    {
        $validation = $this->validate($input, true);
        if (!$validation['ok']) {
            return $validation;
        }

        try {
            $user = $this->repository->createUser($validation['data']);
            return ['ok' => true, 'data' => $user];
        } catch (\Throwable $e) {
            Logger::error($e, 'Superusuario\\UsuarioService::crear');
            $errors = $this->mapUniqueErrors($e);
            if ($errors !== []) {
                return ['ok' => false, 'errors' => $errors];
            }
            return ['ok' => false, 'errors' => ['general' => 'No se pudo crear el usuario']];
        }
    }

    public function actualizar(int $id, array $input): array
    {
        if ($id < 1) {
            return ['ok' => false, 'errors' => ['general' => 'ID inválido']];
        }

        $validation = $this->validate($input, false);
        if (!$validation['ok']) {
            return $validation;
        }

        try {
            $user = $this->repository->updateUser($id, $validation['data']);
            if ($user === null) {
                return ['ok' => false, 'errors' => ['general' => 'Usuario no encontrado']];
            }
            return ['ok' => true, 'data' => $user];
        } catch (\Throwable $e) {
            Logger::error($e, 'Superusuario\\UsuarioService::actualizar');
            $errors = $this->mapUniqueErrors($e);
            if ($errors !== []) {
                return ['ok' => false, 'errors' => $errors];
            }
            return ['ok' => false, 'errors' => ['general' => 'No se pudo actualizar el usuario']];
        }
    }

    public function eliminar(int $id): bool
    {
        if ($id < 1) {
            return false;
        }
        try {
            return $this->repository->deleteLogical($id);
        } catch (\Throwable $e) {
            Logger::error($e, 'Superusuario\\UsuarioService::eliminar');
            return false;
        }
    }

    public function resumen(): array
    {
        return $this->repository->resumen();
    }

    public function resumenPorRol(): array
    {
        return $this->repository->resumenPorRol();
    }

    public function recientes(int $limit = 6): array
    {
        return $this->repository->actividadReciente($limit);
    }

    private function validate(array $input, bool $isCreate): array
    {
        $username = trim((string)($input['username'] ?? ''));
        $nombre = trim((string)($input['nombre'] ?? $input['nombre_completo'] ?? ''));
        $email = trim((string)($input['email'] ?? ''));
        $rolId = $this->normalizeId($input['id_rol'] ?? $input['rol'] ?? null);
        $activo = $this->normalizeBool($input['activo'] ?? true);
        $departamento = trim((string)($input['departamento'] ?? ''));
        $password = (string)($input['password'] ?? '');

        $errors = [];

        if ($username === '' || !preg_match('/^[a-zA-Z0-9._-]{4,32}$/', $username)) {
            $errors['username'] = 'Usuario debe tener entre 4 y 32 caracteres alfanuméricos';
        }

        if ($nombre === '' || mb_strlen($nombre) < 3) {
            $errors['nombre'] = 'Nombre completo es obligatorio';
        }

        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Correo electrónico inválido';
        }

        if ($rolId === null || !$this->roleExistsInCache($rolId)) {
            $errors['id_rol'] = 'Seleccione un rol válido';
        }

        if ($departamento !== '' && mb_strlen($departamento) > 20) {
            $errors['departamento'] = 'Departamento no puede exceder 20 caracteres';
        }

        if ($isCreate) {
            if ($password === '' || mb_strlen($password) < 8) {
                $errors['password'] = 'La clave debe tener al menos 8 caracteres';
            }
        } elseif ($password !== '' && mb_strlen($password) < 8) {
            $errors['password'] = 'La clave debe tener al menos 8 caracteres';
        }

        if ($errors !== []) {
            return ['ok' => false, 'errors' => $errors];
        }

        $payload = [
            'username'        => strtolower($username),
            'password'        => $password === '' ? null : $this->hashPassword($password),
            'id_rol'          => $rolId ?? 0,
            'nombre_completo' => $nombre,
            'email'           => strtolower($email),
            'activo'          => $activo,
            'departamento'    => $departamento !== '' ? mb_substr($departamento, 0, 20) : null,
        ];

        if ($isCreate && $payload['password'] === null) {
            $payload['password'] = $this->hashPassword(bin2hex(random_bytes(4)));
        }

        return ['ok' => true, 'data' => $payload];
    }

    private function roleExistsInCache(int $roleId): bool
    {
        foreach ($this->roles() as $role) {
            if ($role['id'] === $roleId) {
                return true;
            }
        }
        return false;
    }

    private function normalizeEstado($value): ?string
    {
        if (!is_string($value)) {
            return null;
        }
        $value = strtolower(trim($value));
        if ($value === 'activos' || $value === 'inactivos') {
            return $value;
        }
        return null;
    }

    private function normalizeId($value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }
        if (is_numeric($value)) {
            $int = (int)$value;
            return $int > 0 ? $int : null;
        }
        return null;
    }

    private function normalizeBool($value): bool
    {
        if (is_bool($value)) {
            return $value;
        }
        if (is_string($value)) {
            return in_array(strtolower($value), ['1', 'true', 'on', 'yes', 'si'], true);
        }
        if (is_numeric($value)) {
            return ((int)$value) === 1;
        }
        return false;
    }

    private function hashPassword(string $plain): string
    {
        return strtolower(md5($plain));
    }

    private function mapUniqueErrors(\Throwable $e): array
    {
        if (!$e instanceof PDOException) {
            return [];
        }
        $sqlState = $e->errorInfo[0] ?? null;
        if ($sqlState !== '23505') {
            return [];
        }

        $detail = $e->errorInfo[2] ?? '';
        $errors = [];
        if (strpos($detail, 'usuarios_username_key') !== false) {
            $errors['username'] = 'El usuario ya existe';
        } elseif (strpos($detail, 'usuarios_email_key') !== false) {
            $errors['email'] = 'El correo ya existe';
        } else {
            $errors['general'] = 'Datos duplicados';
        }

        return $errors;
    }
}
