<?php
declare(strict_types=1);

namespace App\Controllers\Shared;

use App\Repositories\RRHH\EmpleadoRepository;
use App\Repositories\Superusuario\UsuarioRepository;
use App\Services\Shared\Breadcrumbs;
use function redirect;
use function view;

final class PerfilController
{
    private EmpleadoRepository $empleados;
    private UsuarioRepository $usuarios;

    public function __construct(
        ?EmpleadoRepository $empleados = null,
        ?UsuarioRepository $usuarios = null
    ) {
        $this->empleados = $empleados ?? new EmpleadoRepository();
        $this->usuarios = $usuarios ?? new UsuarioRepository();
    }

    public function index(): void
    {
        $userId = isset($_SESSION['auth']['id']) ? (int)$_SESSION['auth']['id'] : 0;
        if ($userId < 1) {
            redirect('/login');
            return;
        }

        $usuario = $this->usuarios->findById($userId);
        if ($usuario === null) {
            redirect('/login');
            return;
        }

        $empleado = $this->empleados->findByUsuarioId($userId);

        view('shared/perfil/index', [
            'layout' => 'layout_with_topbar',
            'title' => 'Mi Perfil',
            'crumbs' => Breadcrumbs::make([
                ['label' => 'Mi Perfil'],
            ]),
            'usuario' => $usuario,
            'empleado' => $empleado,
            'toast' => $this->consumeToast(),
            'extraStyles' => ['/css/perfil.css'],
            'extraScripts' => ['/js/perfil.js'],
        ]);
    }

    public function update(): void
    {
        header('Content-Type: application/json; charset=UTF-8');

        $userId = isset($_SESSION['auth']['id']) ? (int)$_SESSION['auth']['id'] : 0;
        if ($userId < 1) {
            http_response_code(401);
            echo json_encode(['ok' => false, 'errors' => ['No autorizado']], JSON_UNESCAPED_UNICODE);
            return;
        }

        $usuario = $this->usuarios->findById($userId);
        if ($usuario === null) {
            http_response_code(404);
            echo json_encode(['ok' => false, 'errors' => ['Usuario no encontrado']], JSON_UNESCAPED_UNICODE);
            return;
        }

        $empleado = $this->empleados->findByUsuarioId($userId);

        $input = $_POST;
        $errors = $this->validateInput($input, $usuario);

        if (!empty($errors)) {
            http_response_code(400);
            echo json_encode(['ok' => false, 'errors' => $errors], JSON_UNESCAPED_UNICODE);
            return;
        }

        $passwordHash = null;
        if (isset($input['password']) && trim($input['password']) !== '') {
            $passwordHash = md5(trim($input['password']));
        }

        $userData = [
            'username' => $usuario['username'],
            'id_rol' => $usuario['rol_id'],
            'nombre_completo' => trim($input['nombre_completo']),
            'email' => trim($input['email']),
            'activo' => $usuario['activo'],
            'departamento' => $usuario['departamento'],
            'password' => $passwordHash,
        ];

        try {
            $this->usuarios->updateUser($userId, $userData);

            if ($empleado !== null) {
                $empleadoData = [
                    'tipo_empleado' => $empleado['tipo_empleado'],
                    'nombre_completo' => trim($input['nombre_completo']),
                    'identificacion' => trim($input['identificacion'] ?? $empleado['identificacion']),
                    'nacionalidad' => $empleado['nacionalidad'],
                    'fecha_nacimiento' => $empleado['fecha_nacimiento'],
                    'direccion' => trim($input['direccion'] ?? $empleado['direccion']),
                    'celular' => trim($input['celular'] ?? $empleado['celular']),
                    'correo_personal' => trim($input['correo_personal'] ?? $empleado['correo_personal']),
                    'cargo' => $empleado['cargo'],
                    'correo_empresarial' => trim($input['correo_empresarial'] ?? $empleado['correo_empresarial']),
                    'telefono_empresa' => $empleado['telefono_empresa'],
                    'fecha_inicio' => $empleado['fecha_inicio'],
                    'fecha_fin' => $empleado['fecha_fin'],
                    'salario_base' => $empleado['salario_base'],
                    'departamento_id' => $empleado['departamento_id'],
                    'afiliado_iess' => $empleado['afiliado_iess'],
                    'fecha_afiliacion_iess' => $empleado['fecha_afiliacion_iess'],
                    'fecha_desvinculacion_iess' => $empleado['fecha_desvinculacion_iess'],
                    'activo' => $empleado['activo'],
                    'actualizado_por' => $userId,
                ];
                $this->empleados->update((int)$empleado['id'], $empleadoData);
            }

            $_SESSION['auth']['name'] = trim($input['nombre_completo']);
            $_SESSION['auth']['email'] = trim($input['email']);

            echo json_encode(['ok' => true, 'message' => 'Perfil actualizado correctamente'], JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $e) {
            http_response_code(500);
            echo json_encode(['ok' => false, 'errors' => ['Error al actualizar el perfil']], JSON_UNESCAPED_UNICODE);
        }
    }

    private function validateInput(array $input, array $usuario): array
    {
        $errors = [];

        if (!isset($input['nombre_completo']) || trim($input['nombre_completo']) === '') {
            $errors[] = 'El nombre completo es requerido';
        }

        if (!isset($input['email']) || trim($input['email']) === '') {
            $errors[] = 'El correo electrónico es requerido';
        } elseif (!filter_var(trim($input['email']), FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'El correo electrónico no es válido';
        }

        if (isset($input['password']) && trim($input['password']) !== '') {
            $password = trim($input['password']);
            if (strlen($password) < 6) {
                $errors[] = 'La contraseña debe tener al menos 6 caracteres';
            }

            if (isset($input['password_confirm']) && trim($input['password_confirm']) !== $password) {
                $errors[] = 'Las contraseñas no coinciden';
            }
        }

        return $errors;
    }

    private function setToast(string $variant, string $message): void
    {
        $_SESSION['flash_toast'] = [
            'variant' => $variant,
            'message' => $message,
        ];
    }

    private function consumeToast(): ?array
    {
        if (!isset($_SESSION['flash_toast']) || !is_array($_SESSION['flash_toast'])) {
            return null;
        }
        $toast = $_SESSION['flash_toast'];
        unset($_SESSION['flash_toast']);
        return $toast;
    }
}
