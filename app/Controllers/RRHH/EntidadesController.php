<?php
declare(strict_types=1);

namespace App\Controllers\RRHH;

use App\Repositories\Comercial\EntidadRepository;
use App\Services\Comercial\BuscarEntidadesService;
use App\Services\Shared\Breadcrumbs;
use App\Services\Shared\Pagination;
use App\Services\Shared\ValidationService;
use App\Services\Shared\UbicacionesService;
use App\Services\Shared\EntidadLogoStorage;
use App\Support\Logger;
use function redirect;
use function view;

final class EntidadesController
{
    private const TIPOS_ENTIDAD = [
        'cooperativa',
        'mutualista',
        'caja_ahorros',
        'casa_valores',
        'banca_segundo_piso',
    ];

    private BuscarEntidadesService $buscarEntidades;
    private EntidadRepository $entidades;
    private ValidationService $validator;
    private UbicacionesService $ubicaciones;
    private EntidadLogoStorage $logoStorage;

    public function __construct(
        ?BuscarEntidadesService $buscarEntidades = null,
        ?EntidadRepository $entidades = null,
        ?ValidationService $validator = null,
        ?UbicacionesService $ubicaciones = null,
        ?EntidadLogoStorage $logoStorage = null
    ) {
        $this->entidades       = $entidades ?? new EntidadRepository();
        $this->validator       = $validator ?? new ValidationService();
        $this->ubicaciones     = $ubicaciones ?? new UbicacionesService();
        $this->buscarEntidades = $buscarEntidades ?? new BuscarEntidadesService($this->entidades, $this->validator);
        $this->logoStorage     = $logoStorage ?? new EntidadLogoStorage();
    }

    public function index(): void
    {
        $inputFilters = is_array($_GET) ? $_GET : [];
        $normalizedFilters = $this->buscarEntidades->normalizarFiltros($inputFilters, $inputFilters['q'] ?? null);
        $q       = $normalizedFilters['q'];
        $pager   = Pagination::fromRequest($inputFilters, 1, 10, 0);
        $result  = $this->buscarEntidades->buscar($q, $pager->page, $pager->perPage, $normalizedFilters);
        $repo    = $this->entidades;

        $toastMessage = null;
        if (isset($_GET['created']) && $_GET['created'] === '1') {
            $toastMessage = 'Entidad creada correctamente';
        } elseif (isset($_GET['ok']) && $_GET['ok'] === '1') {
            $toastMessage = 'Entidad actualizada correctamente';
        } elseif (isset($_GET['deleted']) && $_GET['deleted'] === '1') {
            $toastMessage = 'Entidad eliminada correctamente';
        }

        $crumbs = Breadcrumbs::make([
            ['href' => '/rrhh', 'label' => 'Recursos Humanos'],
            ['label' => 'Entidades'],
        ]);

        view('comercial/entidades/index', [
            'layout'       => 'layout_with_topbar',
            'title'        => 'RRHH · Entidades',
            'crumbs'       => $crumbs,
            'items'        => $result['items'],
            'total'        => $result['total'],
            'page'         => $result['page'],
            'perPage'      => $result['perPage'],
            'q'            => $q,
            'filters'      => $normalizedFilters,
            'provincias'   => $this->ubicaciones->provincias(),
            'cantones'     => $normalizedFilters['provincia_id'] ? $this->ubicaciones->cantones((int)$normalizedFilters['provincia_id']) : [],
            'servicios'    => $repo->servicios(),
            'segmentos'    => $repo->segmentos(),
            'tiposEntidad' => self::TIPOS_ENTIDAD,
            'toastMessage' => $toastMessage,
            'modulePrefix' => 'rrhh',
            'extraStyles'  => [],
            'extraScripts' => [],
        ]);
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
            $result = $this->buscarEntidades->buscar($term, 1, 7);
        } catch (\Throwable $e) {
            Logger::error($e, 'RRHH\\EntidadesController::suggest');
            http_response_code(500);
            echo json_encode(['items' => [], 'error' => 'No se pudo obtener sugerencias'], JSON_UNESCAPED_UNICODE);
            return;
        }

        $items = [];
        foreach ($result['items'] as $ent) {
            $items[] = [
                'id'    => $ent['id'] ?? 0,
                'term'  => trim($ent['nombre'] ?? ''),
                'label' => trim($ent['nombre'] ?? ''),
            ];
        }

        echo json_encode(['items' => $items], JSON_UNESCAPED_UNICODE);
    }

    public function createForm(): void
    {
        $crumbs = Breadcrumbs::make([
            ['href' => '/rrhh', 'label' => 'Recursos Humanos'],
            ['href' => '/rrhh/entidades', 'label' => 'Entidades'],
            ['label' => 'Nueva entidad'],
        ]);

        view('comercial/entidades/crear', [
            'layout'       => 'layout_with_topbar',
            'title'        => 'RRHH · Nueva Entidad',
            'crumbs'       => $crumbs,
            'provincias'   => $this->ubicaciones->provincias(),
            'tiposEntidad' => self::TIPOS_ENTIDAD,
            'servicios'    => $this->entidades->servicios(),
            'segmentos'    => $this->entidades->segmentos(),
            'modulePrefix' => 'rrhh',
            'extraStyles'  => [],
            'extraScripts' => [],
        ]);
    }

    public function create(): void
    {
        $data = $_POST;
        $validation = $this->validator->validarEntidad($data);

        if (!$validation['ok']) {
            $_SESSION['flash_error'] = implode('<br>', $validation['errors']);
            redirect('/rrhh/entidades/crear');
            return;
        }

        $logoPath = null;
        if (isset($_FILES['logo']) && $_FILES['logo']['error'] === UPLOAD_ERR_OK) {
            $logoResult = $this->logoStorage->store($_FILES['logo']);
            if (isset($logoResult['path'])) {
                $logoPath = $logoResult['path'];
            }
        }

        $validation['data']['logo_path'] = $logoPath;

        try {
            $this->entidades->create($validation['data']);
        } catch (\Exception $e) {
            Logger::error($e, 'RRHH\\EntidadesController::create');
            $_SESSION['flash_error'] = 'Error al crear la entidad: ' . $e->getMessage();
            redirect('/rrhh/entidades/crear');
            return;
        }

        redirect('/rrhh/entidades?created=1');
    }

    public function editForm(): void
    {
        $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
        if ($id <= 0) {
            redirect('/rrhh/entidades');
            return;
        }

        try {
            $entidad = $this->entidades->find($id);
        } catch (\Exception $e) {
            Logger::error($e, 'RRHH\\EntidadesController::editForm');
            redirect('/rrhh/entidades');
            return;
        }

        if (!$entidad) {
            redirect('/rrhh/entidades');
            return;
        }

        $crumbs = Breadcrumbs::make([
            ['href' => '/rrhh', 'label' => 'Recursos Humanos'],
            ['href' => '/rrhh/entidades', 'label' => 'Entidades'],
            ['label' => 'Editar entidad'],
        ]);

        view('comercial/entidades/editar', [
            'layout'       => 'layout_with_topbar',
            'title'        => 'RRHH · Editar Entidad',
            'crumbs'       => $crumbs,
            'entidad'      => $entidad,
            'provincias'   => $this->ubicaciones->provincias(),
            'cantones'     => $entidad['provincia_id'] ? $this->ubicaciones->cantones((int)$entidad['provincia_id']) : [],
            'tiposEntidad' => self::TIPOS_ENTIDAD,
            'servicios'    => $this->entidades->servicios(),
            'segmentos'    => $this->entidades->segmentos(),
            'modulePrefix' => 'rrhh',
            'extraStyles'  => [],
            'extraScripts' => [],
        ]);
    }

    public function update(): void
    {
        $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
        if ($id <= 0) {
            redirect('/rrhh/entidades');
            return;
        }

        $data = $_POST;
        $validation = $this->validator->validarEntidad($data);

        if (!$validation['ok']) {
            $_SESSION['flash_error'] = implode('<br>', $validation['errors']);
            redirect('/rrhh/entidades/editar?id=' . $id);
            return;
        }

        $logoPath = null;
        if (isset($_FILES['logo']) && $_FILES['logo']['error'] === UPLOAD_ERR_OK) {
            $logoResult = $this->logoStorage->store($_FILES['logo']);
            if (isset($logoResult['path'])) {
                $logoPath = $logoResult['path'];
            }
        }

        if ($logoPath !== null) {
            $validation['data']['logo_path'] = $logoPath;
        }

        try {
            $this->entidades->update($id, $validation['data']);
        } catch (\Exception $e) {
            Logger::error($e, 'RRHH\\EntidadesController::update');
            $_SESSION['flash_error'] = 'Error al actualizar la entidad: ' . $e->getMessage();
            redirect('/rrhh/entidades/editar?id=' . $id);
            return;
        }

        redirect('/rrhh/entidades?ok=1');
    }

    public function delete(): void
    {
        $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
        if ($id <= 0) {
            redirect('/rrhh/entidades');
            return;
        }

        try {
            $this->entidades->delete($id);
        } catch (\Exception $e) {
            Logger::error($e, 'RRHH\\EntidadesController::delete');
            $_SESSION['flash_error'] = 'Error al eliminar la entidad: ' . $e->getMessage();
        }

        redirect('/rrhh/entidades?deleted=1');
    }
}
