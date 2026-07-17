<?php
declare(strict_types=1);

namespace App\Controllers\Superusuario;

use App\Services\Superusuario\UsuarioService;
use App\Support\Logger;

use function \csrf_verify;

final class UsuariosController
{
    private UsuarioService $usuarios;

    public function __construct(?UsuarioService $usuarios = null)
    {
        $this->usuarios = $usuarios ?? new UsuarioService();
    }

    public function paginate(): void
    {
        $this->jsonResponse(function () {
            $data = $this->usuarios->listar($_GET ?? []);
            return ['status' => 'ok', 'data' => $data];
        }, 'Superusuario\\UsuariosController::paginate');
    }

    public function create(): void
    {
        $this->jsonResponse(function () {
            $payload = $this->payload();
            $this->guardCsrf($payload);
            $result = $this->usuarios->crear($payload);
            if (!$result['ok']) {
                return ['status' => 'error', 'errors' => $result['errors'] ?? []];
            }
            return ['status' => 'ok', 'data' => $result['data'] ?? []];
        }, 'Superusuario\\UsuariosController::create');
    }

    public function update($id): void
    {
        $this->jsonResponse(function () use ($id) {
            $userId = (int)$id;
            $payload = $this->payload();
            $this->guardCsrf($payload);
            $result = $this->usuarios->actualizar($userId, $payload);
            if (!$result['ok']) {
                return ['status' => 'error', 'errors' => $result['errors'] ?? []];
            }
            return ['status' => 'ok', 'data' => $result['data'] ?? []];
        }, 'Superusuario\\UsuariosController::update');
    }

    public function delete($id): void
    {
        $this->jsonResponse(function () use ($id) {
            $payload = $this->payload();
            $this->guardCsrf($payload);
            $userId = (int)$id;
            $ok = $this->usuarios->eliminar($userId);
            if (!$ok) {
                return ['status' => 'error', 'errors' => ['general' => 'No se pudo eliminar']];
            }
            return ['status' => 'ok'];
        }, 'Superusuario\\UsuariosController::delete');
    }

    public function resumen(): void
    {
        $this->jsonResponse(function () {
            return [
                'status' => 'ok',
                'data'   => [
                    'cards' => $this->usuarios->resumen(),
                    'roles' => $this->usuarios->resumenPorRol(),
                ],
            ];
        }, 'Superusuario\\UsuariosController::resumen');
    }

    public function recientes(): void
    {
        $this->jsonResponse(function () {
            return [
                'status' => 'ok',
                'data'   => $this->usuarios->recientes(),
            ];
        }, 'Superusuario\\UsuariosController::recientes');
    }

    private function jsonResponse(callable $fn, string $context): void
    {
        header('Content-Type: application/json; charset=UTF-8');
        try {
            $payload = $fn();
            if (!is_array($payload)) {
                echo json_encode(['status' => 'error', 'errors' => ['general' => 'Respuesta inválida']], JSON_UNESCAPED_UNICODE);
                return;
            }

            $status = $payload['status'] ?? 'ok';
            http_response_code($status === 'ok' ? 200 : 422);
            echo json_encode($payload, JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $e) {
            Logger::error($e, $context);
            http_response_code(500);
            echo json_encode(
                ['status' => 'error', 'errors' => ['general' => 'Error interno']],
                JSON_UNESCAPED_UNICODE
            );
        }
    }

    private function payload(): array
    {
        if (!empty($_POST)) {
            return $_POST;
        }

        $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
        if (stripos($contentType, 'application/json') !== false) {
            $raw = file_get_contents('php://input');
            if ($raw !== false && $raw !== '') {
                $decoded = json_decode($raw, true);
                if (is_array($decoded)) {
                    return $decoded;
                }
            }
        }

        return [];
    }

    private function guardCsrf(array $payload): void
    {
        $token = null;
        if (isset($payload['_csrf']) && is_string($payload['_csrf'])) {
            $token = $payload['_csrf'];
        } elseif (isset($_SERVER['HTTP_X_CSRF_TOKEN']) && is_string($_SERVER['HTTP_X_CSRF_TOKEN'])) {
            $token = $_SERVER['HTTP_X_CSRF_TOKEN'];
        }

        if (!csrf_verify($token)) {
            http_response_code(419);
            echo json_encode(
                ['status' => 'error', 'errors' => ['general' => 'CSRF token inválido']],
                JSON_UNESCAPED_UNICODE
            );
            exit;
        }
    }
}
