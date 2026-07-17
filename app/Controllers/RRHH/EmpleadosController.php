<?php
declare(strict_types=1);

namespace App\Controllers\RRHH;

use App\Repositories\RRHH\EmpleadoRepository;
use App\Repositories\Superusuario\UsuarioRepository;
use App\Services\Shared\Breadcrumbs;
use App\Services\Shared\Pagination;
use App\Support\ContratoStorage;
use RuntimeException;
use function redirect;
use function view;

final class EmpleadosController
{
    private EmpleadoRepository $repo;
    private UsuarioRepository $usuarioRepo;
    private ContratoStorage $contratoStorage;

    public function __construct(?EmpleadoRepository $repo = null, ?UsuarioRepository $usuarioRepo = null, ?ContratoStorage $contratoStorage = null)
    {
        $this->repo = $repo ?? new EmpleadoRepository();
        $this->usuarioRepo = $usuarioRepo ?? new UsuarioRepository();
        $this->contratoStorage = $contratoStorage ?? new ContratoStorage();
    }

    public function index(): void
    {
        $filters = is_array($_GET) ? $_GET : [];
        $pager   = Pagination::fromRequest($filters, 1, 15, 0);
        $result  = $this->repo->paginate($filters, $pager->page, $pager->perPage);

        $crumbs = Breadcrumbs::make([
            ['href' => '/rrhh', 'label' => 'Recursos Humanos'],
            ['label' => 'Empleados'],
        ]);

        view('rrhh/empleados/index', [
            'layout'         => 'layout_with_topbar',
            'title'          => 'RRHH · Empleados',
            'crumbs'         => $crumbs,
            'items'          => $result['items'],
            'total'          => $result['total'],
            'page'           => $result['page'],
            'perPage'        => $result['perPage'],
            'filters'        => $filters,
            'departamentos'  => $this->repo->listadoDepartamentos(),
            'toast'          => $this->consumeToast(),
            'extraStyles'    => ['/css/rrhh_style/empleados-style.css'],
            'extraScripts'   => ['/js/rrhh-empleados.js'],
        ]);
    }

    public function createForm(): void
    {
        $crumbs = Breadcrumbs::make([
            ['href' => '/rrhh', 'label' => 'Recursos Humanos'],
            ['href' => '/rrhh/empleados', 'label' => 'Empleados'],
            ['label' => 'Nuevo empleado'],
        ]);

        view('rrhh/empleados/crear', [
            'layout'         => 'layout_with_topbar',
            'title'          => 'RRHH · Nuevo Empleado',
            'crumbs'         => $crumbs,
            'departamentos'  => $this->repo->listadoDepartamentos(),
            'roles'          => $this->usuarioRepo->roles(),
            'toast'          => $this->consumeToast(),
            'extraStyles'    => ['/css/rrhh_style/empleados-style.css'],
            'extraScripts'   => [],
        ]);
    }

    public function show(): void
    {
        $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

        if ($id <= 0) {
            $this->setToast('error', 'Empleado no encontrado.');
            redirect('/rrhh/empleados');
            return;
        }

        try {
            $empleado = $this->repo->find($id);
        } catch (RuntimeException $e) {
            $this->setToast('error', $e->getMessage());
            redirect('/rrhh/empleados');
            return;
        }

        if (!$empleado) {
            $this->setToast('error', 'Empleado no encontrado.');
            redirect('/rrhh/empleados');
            return;
        }

        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode(['empleado' => $empleado], JSON_UNESCAPED_UNICODE);
    }

    public function downloadContrato(int $id): void
    {
        if ($id <= 0) {
            $this->setToast('error', 'Empleado no encontrado.');
            redirect('/rrhh/empleados');
            return;
        }

        try {
            $empleado = $this->repo->find($id);
        } catch (RuntimeException $e) {
            $this->setToast('error', $e->getMessage());
            redirect('/rrhh/empleados');
            return;
        }

        if (!$empleado || empty($empleado['contrato_archivo'])) {
            $this->setToast('error', 'El empleado no tiene contrato adjunto.');
            redirect('/rrhh/empleados');
            return;
        }

        $relativePath = $empleado['contrato_archivo'];
        $fullPath = dirname(__DIR__, 3) . '/storage/' . $relativePath;

        if (!file_exists($fullPath)) {
            $this->setToast('error', 'El archivo del contrato no existe.');
            redirect('/rrhh/empleados');
            return;
        }

        $filename = basename($fullPath);
        $empleadoNombre = str_replace(' ', '_', $empleado['nombre_completo'] ?? 'empleado');
        $downloadName = 'contrato_' . $empleadoNombre . '_' . $filename;

        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="' . $downloadName . '"');
        header('Content-Length: ' . filesize($fullPath));
        header('Cache-Control: no-cache, must-revalidate');
        header('Pragma: public');

        readfile($fullPath);
        exit;
    }

    public function store(): void
    {
        $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;

        if ($id > 0) {
            $this->update($id);
            return;
        }

        $validated = $this->validatePayload($_POST);
        if (!$validated['ok']) {
            $this->renderCreateFormWithError(implode(' ', $validated['errors']), $_POST);
            return;
        }

        $data = $validated['data'];
        $data['creado_por'] = $this->currentUserId();

        if (isset($_FILES['contrato']) && $_FILES['contrato']['error'] === UPLOAD_ERR_OK) {
            try {
                $data['contrato_archivo'] = $this->contratoStorage->store($_FILES['contrato']);
            } catch (RuntimeException $e) {
                $this->renderCreateFormWithError('Error al subir el contrato: ' . $e->getMessage(), $_POST);
                return;
            }
        }

        $usuarioId = null;
        if (isset($_POST['crear_usuario']) && $_POST['crear_usuario'] === '1') {
            $usuarioData = $this->validateUsuarioData($_POST);
            if (!$usuarioData['ok']) {
                $this->renderCreateFormWithError('Error en datos de usuario: ' . implode(' ', $usuarioData['errors']), $_POST);
                return;
            }

            try {
                $usuario = $this->usuarioRepo->createUser($usuarioData['data']);
                $usuarioId = $usuario['id'] ?? null;
            } catch (RuntimeException $e) {
                $this->renderCreateFormWithError('Error al crear usuario: ' . $e->getMessage(), $_POST);
                return;
            }
        }

        if ($usuarioId) {
            $data['usuario_id'] = $usuarioId;
        }

        try {
            $this->repo->create($data);
            $this->setToast('success', 'Empleado registrado correctamente.' . ($usuarioId ? ' Usuario del sistema creado.' : ''));
        } catch (RuntimeException $e) {
            $this->setToast('error', $e->getMessage());
        }

        redirect('/rrhh/empleados');
    }

    public function update(int $id): void
    {
        if ($id < 1) {
            redirect('/rrhh/empleados');
            return;
        }

        $validated = $this->validatePayload($_POST);
        if (!$validated['ok']) {
            $this->setToast('error', implode(' ', $validated['errors']));
            redirect('/rrhh/empleados');
            return;
        }

        $data = $validated['data'];
        $data['actualizado_por'] = $this->currentUserId();

        try {
            $this->repo->update($id, $data);
            $this->setToast('success', 'Empleado actualizado correctamente.');
        } catch (RuntimeException $e) {
            $this->setToast('error', $e->getMessage());
        }

        redirect('/rrhh/empleados');
    }

    public function delete(): void
    {
        $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
        if ($id < 1) {
            redirect('/rrhh/empleados');
            return;
        }

        try {
            $this->repo->delete($id);
            $this->setToast('success', 'Empleado desactivado.');
        } catch (RuntimeException $e) {
            $this->setToast('error', $e->getMessage());
        }

        redirect('/rrhh/empleados');
    }

    public function suggest(): void
    {
        header('Content-Type: application/json; charset=UTF-8');
        $term = isset($_GET['q']) ? trim((string)$_GET['q']) : '';
        if (mb_strlen($term) < 2) {
            echo json_encode(['items' => []], JSON_UNESCAPED_UNICODE);
            return;
        }

        try {
            $items = $this->repo->suggest($term, 10);
        } catch (RuntimeException $e) {
            http_response_code(500);
            echo json_encode(['items' => [], 'error' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
            return;
        }

        $result = [];
        foreach ($items as $item) {
            $result[] = [
                'term'  => $item['nombre_completo'] ?? '',
                'label' => trim(($item['nombre_completo'] ?? '') . ' · ' . ($item['identificacion'] ?? '')),
            ];
        }

        echo json_encode(['items' => $result], JSON_UNESCAPED_UNICODE);
    }

    private function validatePayload(array $source): array
    {
        $data = [
            'tipo_empleado'              => trim((string)($source['tipo_empleado'] ?? '')),
            'nombre_completo'            => trim((string)($source['nombre_completo'] ?? '')),
            'identificacion'             => trim((string)($source['identificacion'] ?? '')),
            'nacionalidad'               => trim((string)($source['nacionalidad'] ?? '')),
            'fecha_nacimiento'           => trim((string)($source['fecha_nacimiento'] ?? '')),
            'direccion'                  => trim((string)($source['direccion'] ?? '')),
            'celular'                    => trim((string)($source['celular'] ?? '')),
            'correo_personal'            => trim((string)($source['correo_personal'] ?? '')),
            'cargo'                      => trim((string)($source['cargo'] ?? '')),
            'correo_empresarial'         => trim((string)($source['correo_empresarial'] ?? '')),
            'telefono_empresa'           => trim((string)($source['telefono_empresa'] ?? '')),
            'fecha_inicio'               => trim((string)($source['fecha_inicio'] ?? '')),
            'fecha_fin'                  => trim((string)($source['fecha_fin'] ?? '')),
            'salario_base'               => trim((string)($source['salario_base'] ?? '')),
            'departamento_id'            => isset($source['departamento_id']) && $source['departamento_id'] !== '' ? (int)$source['departamento_id'] : null,
            'afiliado_iess'              => isset($source['afiliado_iess']) && $source['afiliado_iess'] === '1',
            'fecha_afiliacion_iess'      => trim((string)($source['fecha_afiliacion_iess'] ?? '')),
            'fecha_desvinculacion_iess'  => trim((string)($source['fecha_desvinculacion_iess'] ?? '')),
            'activo'                     => isset($source['activo']) ? (bool)$source['activo'] : true,
        ];

        $errors = [];
        if ($data['tipo_empleado'] === '' || !in_array($data['tipo_empleado'], ['interno', 'outsourcing'], true)) {
            $errors[] = 'Selecciona el tipo de empleado.';
        }
        if ($data['nombre_completo'] === '') {
            $errors[] = 'Ingresa el nombre completo del empleado.';
        }
        if ($data['identificacion'] === '') {
            $errors[] = 'Ingresa la identificación del empleado.';
        }
        if ($data['nacionalidad'] === '') {
            $errors[] = 'Ingresa la nacionalidad del empleado.';
        }
        if ($data['fecha_nacimiento'] === '') {
            $errors[] = 'Ingresa la fecha de nacimiento.';
        }
        if ($data['cargo'] === '') {
            $errors[] = 'Ingresa el cargo del empleado.';
        }
        if ($data['fecha_inicio'] === '') {
            $errors[] = 'Ingresa la fecha de inicio laboral.';
        }
        if ($data['salario_base'] === '' || (float)$data['salario_base'] <= 0) {
            $errors[] = 'Ingresa el salario base del empleado.';
        }

        if (isset($source['contactos_emergencia']) && is_array($source['contactos_emergencia'])) {
            $data['contactos_emergencia'] = $source['contactos_emergencia'];
        }

        return [
            'ok'     => empty($errors),
            'data'   => $data,
            'errors' => $errors,
        ];
    }

    private function currentUserId(): ?int
    {
        if (!empty($_SESSION['auth']['id'])) {
            return (int)$_SESSION['auth']['id'];
        }
        return null;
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

    private function validateUsuarioData(array $source): array
    {
        $errors = [];

        $username = trim((string)($source['usuario_username'] ?? ''));
        if ($username === '') {
            $errors[] = 'El nombre de usuario es requerido.';
        } elseif (strlen($username) < 3) {
            $errors[] = 'El nombre de usuario debe tener al menos 3 caracteres.';
        }

        $password = trim((string)($source['usuario_password'] ?? ''));
        if ($password === '') {
            $errors[] = 'La contraseña es requerida.';
        } elseif (strlen($password) < 6) {
            $errors[] = 'La contraseña debe tener al menos 6 caracteres.';
        }

        $email = trim((string)($source['usuario_email'] ?? ''));
        if ($email === '') {
            $errors[] = 'El correo electrónico es requerido.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'El correo electrónico no es válido.';
        }

        $nombreCompleto = trim((string)($source['nombre_completo'] ?? ''));
        if ($nombreCompleto === '') {
            $errors[] = 'El nombre completo es requerido para crear el usuario.';
        }

        $idRol = isset($source['usuario_rol']) ? (int)$source['usuario_rol'] : 0;
        if ($idRol <= 0) {
            $errors[] = 'Selecciona un rol para el usuario.';
        }

        $departamento = isset($source['departamento_id']) && $source['departamento_id'] !== '' ? (int)$source['departamento_id'] : null;

        $data = [
            'username'        => $username,
            'password'        => md5($password),             'id_rol'          => $idRol,
            'nombre_completo' => $nombreCompleto,
            'email'           => $email,
            'activo'          => true,
            'departamento'    => $departamento ? $this->getDepartamentoNombre($departamento) : null,
        ];

        return [
            'ok'     => empty($errors),
            'data'   => $data,
            'errors' => $errors,
        ];
    }

    private function getDepartamentoNombre(?int $id): ?string
    {
        if ($id === null || $id <= 0) {
            return null;
        }

        $departamentos = $this->repo->listadoDepartamentos();
        foreach ($departamentos as $dept) {
            if ($dept['id'] === $id) {
                return $dept['nombre'];
            }
        }

        return null;
    }

    private function renderCreateFormWithError(string $errorMessage, array $formData): void
    {
        $crumbs = Breadcrumbs::make([
            ['href' => '/rrhh', 'label' => 'Recursos Humanos'],
            ['href' => '/rrhh/empleados', 'label' => 'Empleados'],
            ['label' => 'Nuevo empleado'],
        ]);

        view('rrhh/empleados/crear', [
            'layout'         => 'layout_with_topbar',
            'title'          => 'RRHH · Nuevo Empleado',
            'crumbs'         => $crumbs,
            'departamentos'  => $this->repo->listadoDepartamentos(),
            'roles'          => $this->usuarioRepo->roles(),
            'toast'          => ['variant' => 'error', 'message' => $errorMessage],
            'formData'       => $formData,
            'extraStyles'    => ['/css/rrhh_style/empleados-style.css'],
            'extraScripts'   => [],
        ]);
    }
}
