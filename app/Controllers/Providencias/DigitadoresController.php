<?php
declare(strict_types=1);

namespace App\Controllers\Providencias;

use App\Services\Shared\Breadcrumbs;
use App\Services\Shared\Pagination;
use App\Services\Providencias\DigitadoresService;

final class DigitadoresController
{
    private DigitadoresService $service;

    public function __construct(?DigitadoresService $service = null)
    {
        $this->service = $service ?? new DigitadoresService();
    }

    public function index(): void
    {
        $crumbs = Breadcrumbs::make(array(
            array('href'=>'/providencias', 'label'=>'Providencias'),
            array('label'=>'Digitadores')
        ));

        $filtros = array(
            'estado'       => isset($_GET['estado']) ? trim($_GET['estado']) : '',
            'digitador'    => isset($_GET['digitador']) ? trim($_GET['digitador']) : '',
            'tipo_archivo' => isset($_GET['tipo_archivo']) ? trim($_GET['tipo_archivo']) : '',
            'mes'          => isset($_GET['mes']) ? trim($_GET['mes']) : '',
        );

        $pg = Pagination::fromRequest($_GET, 1, 20, 100);

        try {
            $resultado = $this->service->listarAgrupados($pg->page, $pg->perPage, $filtros);
        } catch (\Throwable $e) {
            $resultado = array(
                'agrupados'          => array(),
                'total'              => 0,
                'page'               => 1,
                'perPage'            => 20,
                'meses_disponibles'  => array(),
            );
            $error = 'Error al cargar archivos: ' . $e->getMessage();
        }

        view('providencias/digitadores/index', array(
            'layout'             => 'layout_with_topbar',
            'title'              => 'Providencias · Digitadores',
            'crumbs'             => $crumbs,
            'agrupados'          => $resultado['agrupados'],
            'total'              => $resultado['total'],
            'page'               => $resultado['page'],
            'perPage'            => $resultado['perPage'],
            'meses_disponibles'  => $resultado['meses_disponibles'],
            'filtros'            => $filtros,
            'error'              => isset($error) ? $error : null,
            'toast'              => $this->consumeToast(),
            'extraStyles'        => array('/css/providencias-digitadores.css'),
            'extraScripts'       => array('/js/providencias-digitadores.js'),
        ));
    }

    public function createForm(): void
    {
        $crumbs = Breadcrumbs::make(array(
            array('href'=>'/providencias', 'label'=>'Providencias'),
            array('href'=>'/providencias/digitadores', 'label'=>'Digitadores'),
            array('label'=>'Nuevo Archivo')
        ));

        view('providencias/digitadores/create', array(
            'layout'       => 'layout_with_topbar',
            'title'        => 'Providencias · Nuevo Archivo Digitador',
            'crumbs'       => $crumbs,
            'toast'        => $this->consumeToast(),
            'extraStyles'  => array(
                '/css/providencias-variables.css',
                '/css/providencias-digitadores-form.css'
            ),
            'extraScripts' => array(),
        ));
    }

    public function store(): void
    {
        $idUsuario = 0;
        if (isset($_SESSION['auth']['id'])) {
            $idUsuario = (int)$_SESSION['auth']['id'];
        } elseif (isset($_SESSION['user_id'])) {
            $idUsuario = (int)$_SESSION['user_id'];
        } elseif (isset($_SESSION['usuario_id'])) {
            $idUsuario = (int)$_SESSION['usuario_id'];
        }

        if ($idUsuario === 0) {
            $this->setToast('error', 'Usuario no autenticado');
            redirect('/providencias/digitadores/crear');
            return;
        }

        try {
            $id = $this->service->crear($_POST, $idUsuario);

            $this->setToast('success', 'Archivo digitador registrado correctamente');
            redirect('/providencias/digitadores');
        } catch (\Throwable $e) {
            $this->setToast('error', $e->getMessage());
            redirect('/providencias/digitadores/crear');
        }
    }

    private function setToast(string $variant, string $message): void
    {
        $_SESSION['flash_toast'] = array(
            'variant' => $variant,
            'message' => $message
        );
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

    public function updateStatusBatch(): void
    {
        $idUsuario = 0;
        if (isset($_SESSION['auth']['id'])) {
            $idUsuario = (int)$_SESSION['auth']['id'];
        } elseif (isset($_SESSION['user_id'])) {
            $idUsuario = (int)$_SESSION['user_id'];
        } elseif (isset($_SESSION['usuario_id'])) {
            $idUsuario = (int)$_SESSION['usuario_id'];
        }

        if ($idUsuario === 0) {
            http_response_code(401);
            header('Content-Type: application/json');
            echo json_encode(array('status'=>'error', 'message'=>'Usuario no autenticado'));
            return;
        }

        $ids = isset($_POST['ids']) && is_array($_POST['ids']) ? $_POST['ids'] : array();
        $nuevoEstado = isset($_POST['estado']) ? trim($_POST['estado']) : '';

        try {
            $this->service->actualizarEstadoMasivo($ids, $nuevoEstado, $idUsuario);

            header('Content-Type: application/json');
            echo json_encode(array('status'=>'success', 'message'=>'Estados actualizados correctamente'));
        } catch (\Throwable $e) {
            http_response_code(400);
            header('Content-Type: application/json');
            echo json_encode(array('status'=>'error', 'message'=>$e->getMessage()));
        }
    }

    public function show(int $id): void
    {
        try {
            $archivo = $this->service->obtenerPorId($id);

            if (!$archivo) {
                http_response_code(404);
                header('Content-Type: application/json');
                echo json_encode(array('status'=>'error', 'message'=>'Archivo no encontrado'));
                return;
            }

            header('Content-Type: application/json');
            echo json_encode(array('status'=>'success', 'data'=>$archivo));
        } catch (\Throwable $e) {
            http_response_code(500);
            header('Content-Type: application/json');
            echo json_encode(array('status'=>'error', 'message'=>$e->getMessage()));
        }
    }

    public function delete(int $id): void
    {
        try {
            $this->service->eliminar($id);

            $this->setToast('success', 'Archivo digitador eliminado correctamente');
            redirect('/providencias/digitadores');
        } catch (\Throwable $e) {
            $this->setToast('error', 'Error al eliminar: ' . $e->getMessage());
            redirect('/providencias/digitadores');
        }
    }
}
