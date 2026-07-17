<?php
declare(strict_types=1);

namespace App\Controllers\Cumplimiento;

use App\Repositories\Cumplimiento\ContactoRepository;
use App\Services\Shared\Breadcrumbs;
use App\Services\Shared\Pagination;
use RuntimeException;
use function redirect;
use function view;

final class ContactosController
{
    private ContactoRepository $repo;

    public function __construct(?ContactoRepository $repo = null)
    {
        $this->repo = $repo ?? new ContactoRepository();
    }

    public function index(): void
    {
        $filters = is_array($_GET) ? $_GET : [];
        $pager   = Pagination::fromRequest($filters, 1, 6, 0);
        $result  = $this->repo->paginate($filters, $pager->page, $pager->perPage);

        $crumbs = Breadcrumbs::make([
            ['href' => '/cumplimiento', 'label' => 'Cumplimiento'],
            ['label' => 'Contactos'],
        ]);

        view('cumplimiento/contactos/index', [
            'layout'       => 'layout_with_topbar',
            'title'        => 'Cumplimiento · Contactos',
            'crumbs'       => $crumbs,
            'items'        => $result['items'],
            'total'        => $result['total'],
            'page'         => $result['page'],
            'perPage'      => $result['perPage'],
            'filters'      => $filters,
            'entidades'    => $this->repo->listadoEntidades(),
            'toast'        => $this->consumeToast(),
            'extraStyles'  => ['/css/cumplimiento.css'],
            'extraScripts' => [],
        ]);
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
            $this->setToast('error', implode(' ', $validated['errors']));
            redirect('/cumplimiento/contactos');
            return;
        }

        $data = $validated['data'];
        $data['creado_por'] = $this->currentUserId();

        try {
            $this->repo->create($data);
            $this->setToast('success', 'Contacto registrado correctamente.');
        } catch (RuntimeException $e) {
            $this->setToast('error', $e->getMessage());
        }

        redirect('/cumplimiento/contactos');
    }

    public function update($id): void
    {
        $id = (int)$id;
        if ($id < 1) {
            redirect('/cumplimiento/contactos');
            return;
        }

        $validated = $this->validatePayload($_POST);
        if (!$validated['ok']) {
            $this->setToast('error', implode(' ', $validated['errors']));
            redirect('/cumplimiento/contactos');
            return;
        }

        $data = $validated['data'];
        $data['actualizado_por'] = $this->currentUserId();

        try {
            $this->repo->update($id, $data);
            $this->setToast('success', 'Contacto actualizado.');
        } catch (RuntimeException $e) {
            $this->setToast('error', $e->getMessage());
        }

        redirect('/cumplimiento/contactos');
    }

    public function delete(): void
    {
        $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
        if ($id < 1) {
            redirect('/cumplimiento/contactos');
            return;
        }

        try {
            $this->repo->delete($id);
            $this->setToast('success', 'Contacto desactivado.');
        } catch (RuntimeException $e) {
            $this->setToast('error', $e->getMessage());
        }

        redirect('/cumplimiento/contactos');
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
                'term'  => $item['nombre'] ?? '',
                'label' => trim(($item['nombre'] ?? '') . ' · ' . ($item['cooperativa'] ?? '')),
            ];
        }

        echo json_encode(['items' => $result], JSON_UNESCAPED_UNICODE);
    }

    private function validatePayload(array $source): array
    {
        $data = [
            'id_cooperativa' => isset($source['id_cooperativa']) ? (int)$source['id_cooperativa'] : 0,
            'nombre'         => trim((string)($source['nombre'] ?? '')),
            'cargo'          => trim((string)($source['cargo'] ?? '')),
            'telefono'       => trim((string)($source['telefono'] ?? '')),
            'email'          => trim((string)($source['email'] ?? '')),
            'canal'          => trim((string)($source['canal'] ?? '')),
            'notas'          => trim((string)($source['notas'] ?? '')),
            'activo'         => isset($source['activo']) ? (bool)$source['activo'] : true,
        ];

        $errors = [];
        if ($data['id_cooperativa'] <= 0) {
            $errors[] = 'Selecciona la entidad del contacto.';
        }
        if ($data['nombre'] === '') {
            $errors[] = 'Ingresa el nombre del contacto.';
        }
        if ($data['telefono'] === '' && $data['email'] === '') {
            $errors[] = 'Registra al menos un medio de contacto.';
        }
        if ($data['email'] !== '' && !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'El correo del contacto es inválido.';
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
}
