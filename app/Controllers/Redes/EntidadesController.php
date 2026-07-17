<?php
declare(strict_types=1);

namespace App\Controllers\Redes;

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

        view('comercial/entidades/index', [
            'layout'       => 'layout_with_topbar',
            'title'        => 'Redes · Entidades',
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
            'modulePrefix' => 'redes',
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
            Logger::error($e, 'EntidadesController::suggest');
            http_response_code(500);
            echo json_encode(['items' => [], 'error' => 'No se pudo obtener sugerencias'], JSON_UNESCAPED_UNICODE);
            return;
        }

        $items = [];
        foreach ($result['items'] as $row) {
            $id = isset($row['id']) ? (int)$row['id'] : (int)($row['id_entidad'] ?? 0);
            $nombre = isset($row['nombre']) ? trim((string)$row['nombre']) : '';
            if ($id < 1 || $nombre === '') {
                continue;
            }

            $labelParts = [$nombre];
            $ruc = isset($row['ruc']) && $row['ruc'] !== '' ? (string)$row['ruc'] : null;
            if ($ruc !== null) {
                $labelParts[] = 'RUC ' . $ruc;
            }

            $provincia = isset($row['provincia_nombre']) ? trim((string)$row['provincia_nombre']) : '';
            $canton    = isset($row['canton_nombre']) ? trim((string)$row['canton_nombre']) : '';
            $ubicacionLabel = trim($provincia . ($provincia !== '' && $canton !== '' ? ' - ' : '') . $canton);
            if ($ubicacionLabel !== '') {
                $labelParts[] = $ubicacionLabel;
            }

            $items[] = [
                'id'    => $id,
                'term'  => $nombre,
                'label' => implode(' · ', $labelParts),
                'ruc'   => $ruc,
            ];
        }

        echo json_encode(['items' => $items], JSON_UNESCAPED_UNICODE);
    }

    public function show(): void
    {
        $id = (int)($_GET['id'] ?? 0);
        $this->showJson($id);
    }

    public function showJson($id): void
    {
        $id = (int)$id;
        if ($id < 1) {
            $this->respondEntidadJson(['error' => 'ID inválido'], 400);
            return;
        }

        try {
            $data = $this->loadEntidadDetalle($id);
            if ($data === null) {
                $this->respondEntidadJson(['error' => 'Entidad no encontrada'], 404);
                return;
            }

            $this->respondEntidadJson($data, 200);
        } catch (\Throwable $e) {
            Logger::error($e, 'EntidadesController::showJson');
            $this->respondEntidadJson(['error' => 'Error interno'], 500);
        }
    }

    public function createForm(): void
    {
        $crumbs = Breadcrumbs::make([
            ['href' => '/redes', 'label' => 'Redes Sociales'],
            ['href' => '/redes/entidades', 'label' => 'Entidades'],
            ['label' => 'Crear'],
        ]);

        $repo = $this->entidades;
        view('redes/entidades/create', [
            'layout'     => 'layout_with_topbar',
            'title'      => 'Nueva Entidad',
            'crumbs'     => $crumbs,
            'provincias' => $this->ubicaciones->provincias(),
            'segmentos'  => $repo->segmentos(),
            'servicios'  => $repo->servicios(),
            'tipos'      => self::TIPOS_ENTIDAD,
            'action'     => '/redes/entidades',
            'extraStyles'  => [],
            'extraScripts' => [],
        ]);
    }

    public function create(): void
    {
        $repo = $this->entidades;
        $res  = $this->validator->validarEntidad($_POST);

        $logoFile = isset($_FILES['logo']) && is_array($_FILES['logo']) ? $_FILES['logo'] : null;
        $newLogoPath = null;

        if ($this->hasUploadedFile($logoFile)) {
            $logoUpload = $this->logoStorage->store($logoFile);
            if ($logoUpload['error'] !== null) {
                $res['errors']['logo'] = $logoUpload['error'];
                $res['ok'] = false;
            } else {
                $newLogoPath = $logoUpload['path'];
                $res['data']['logo_path'] = $newLogoPath;
            }
        } else {
            $res['data']['logo_path'] = null;
        }

        if (!$res['ok']) {
            if ($newLogoPath !== null) {
                $this->logoStorage->delete($newLogoPath);
                $res['data']['logo_path'] = null;
            }
            http_response_code(400);
            $crumbs = [
                ['href' => '/redes', 'label' => 'Redes Sociales'],
                ['href' => '/redes/entidades', 'label' => 'Entidades'],
                ['label' => 'Crear'],
            ];
            view('redes/entidades/create', [
                'layout'     => 'layout_with_topbar',
                'title'      => 'Nueva Entidad',
                'crumbs'     => $crumbs,
                'provincias' => $this->ubicaciones->provincias(),
                'cantones'   => $this->ubicaciones->cantones((int)($res['data']['provincia_id'] ?? 0)),
                'segmentos'  => $repo->segmentos(),
                'servicios'  => $repo->servicios(),
                'tipos'      => self::TIPOS_ENTIDAD,
                'errors'     => $res['errors'],
                'old'        => $res['data'],
                'action'     => '/redes/entidades',
                'extraStyles'  => [],
                'extraScripts' => [],
            ]);
            return;
        }

        unset($res['data']['remove_logo']);

        try {
            $newId = $repo->create($res['data']);
            $repo->replaceServicios($newId, $res['data']['servicios'] ?? []);
        } catch (\Throwable $e) {
            if ($newLogoPath !== null) {
                $this->logoStorage->delete($newLogoPath);
            }
            Logger::error($e, 'Redes\EntidadesController::create');
            redirect('/redes/entidades?error=1');
            return;
        }

        redirect('/redes/entidades?created=1');
    }

    public function editForm(): void
    {
        $id = (int)($_GET['id'] ?? 0);
        if ($id < 1) {
            redirect('/redes/entidades');
        }

        $repo = $this->entidades;
        $row  = $repo->findById($id);
        if (!$row) {
            redirect('/redes/entidades');
        }

        $row['id']             = (int)($row['id'] ?? $row['id_cooperativa'] ?? $id);
        $row['id_entidad']     = (int)($row['id_entidad'] ?? $row['id'] ?? $id);
        $row['id_cooperativa'] = (int)($row['id_cooperativa'] ?? $row['id'] ?? $id);
        $row['servicios']      = $repo->serviciosDeEntidad($id);

        try {
            $detalle = $repo->findDetalles($id);
        } catch (\Throwable $e) {
            $detalle = null;
            Logger::error($e, 'Redes\EntidadesController::editForm detalle');
        }

        if (is_array($detalle)) {
            if (!isset($row['facturacion_total']) && isset($detalle['total_facturacion'])) {
                $row['facturacion_total'] = (float)$detalle['total_facturacion'];
            }
            if (!isset($row['sic_licencias']) && isset($detalle['sic_licencias'])) {
                $row['sic_licencias'] = (int)$detalle['sic_licencias'];
            }
            if (!isset($row['fecha_registro']) && isset($detalle['fecha_registro'])) {
                $row['fecha_registro'] = $detalle['fecha_registro'];
            }
            if ((empty($row['provincia_id']) || (int)$row['provincia_id'] === 0) && isset($detalle['provincia_id'])) {
                $row['provincia_id'] = (int)$detalle['provincia_id'];
            }
            if ((empty($row['canton_id']) || (int)$row['canton_id'] === 0) && isset($detalle['canton_id'])) {
                $row['canton_id'] = (int)$detalle['canton_id'];
            }
        }

        $crumbs = Breadcrumbs::make([
            ['href' => '/redes', 'label' => 'Redes Sociales'],
            ['href' => '/redes/entidades', 'label' => 'Entidades'],
            ['label' => 'Editar'],
        ]);

        view('redes/entidades/edit', [
            'layout'     => 'layout_with_topbar',
            'title'      => 'Editar Entidad',
            'crumbs'     => $crumbs,
            'item'       => $row,
            'provincias' => $this->ubicaciones->provincias(),
            'cantones'   => $this->ubicaciones->cantones((int)($row['provincia_id'] ?? 0)),
            'segmentos'  => $repo->segmentos(),
            'servicios'  => $repo->servicios(),
            'tipos'      => self::TIPOS_ENTIDAD,
            'action'     => '/redes/entidades/' . $id,
            'extraStyles'  => [],
            'extraScripts' => [],
        ]);
    }

    public function update($id): void
    {
        $id = (int)$id;
        if ($id < 1) {
            $id = (int)($_POST['id'] ?? 0);
        }
        if ($id < 1) {
            redirect('/redes/entidades');
            return;
        }

        $repo = $this->entidades;
        $existing = $repo->findById($id);
        if (!$existing) {
            redirect('/redes/entidades');
            return;
        }

        $res  = $this->validator->validarEntidad($_POST);

        $existingLogo = $this->normalizeLogoPath($existing['logo_path'] ?? null);
        $logoFile = isset($_FILES['logo']) && is_array($_FILES['logo']) ? $_FILES['logo'] : null;
        $newLogoPath = null;
        $logoToDelete = null;

        if ($this->hasUploadedFile($logoFile)) {
            $logoUpload = $this->logoStorage->store($logoFile);
            if ($logoUpload['error'] !== null) {
                $res['errors']['logo'] = $logoUpload['error'];
                $res['ok'] = false;
                $res['data']['logo_path'] = $existingLogo;
            } else {
                $newLogoPath = $logoUpload['path'];
                $res['data']['logo_path'] = $newLogoPath;
                $logoToDelete = $existingLogo;
                unset($res['data']['remove_logo']);
            }
        } elseif ($this->shouldRemoveLogo($_POST)) {
            if ($newLogoPath !== null) {
                $this->logoStorage->delete($newLogoPath);
                $newLogoPath = null;
            }
            $res['data']['logo_path'] = null;
            $res['data']['remove_logo'] = '1';
            if ($existingLogo !== null) {
                $logoToDelete = $existingLogo;
            }
        } else {
            $res['data']['logo_path'] = $existingLogo;
            unset($res['data']['remove_logo']);
        }

        if (!$res['ok']) {
            if ($newLogoPath !== null) {
                $this->logoStorage->delete($newLogoPath);
                $res['data']['logo_path'] = $existingLogo;
            }
            http_response_code(400);
            $row                    = array_merge($existing, $res['data']);
            $row['id']              = $id;
            $row['id_entidad']      = $id;
            $row['id_cooperativa']  = $id;
            $row['servicios']       = $repo->serviciosDeEntidad($id);
            $crumbs = [
                ['href' => '/redes', 'label' => 'Redes Sociales'],
                ['href' => '/redes/entidades', 'label' => 'Entidades'],
                ['label' => 'Editar'],
            ];
            view('redes/entidades/edit', [
                'layout'     => 'layout_with_topbar',
                'title'      => 'Editar Entidad',
                'crumbs'     => $crumbs,
                'item'       => $row,
                'provincias' => $this->ubicaciones->provincias(),
                'cantones'   => $this->ubicaciones->cantones((int)($row['provincia_id'] ?? 0)),
                'segmentos'  => $repo->segmentos(),
                'servicios'  => $repo->servicios(),
                'tipos'      => self::TIPOS_ENTIDAD,
                'errors'     => $res['errors'],
                'action'     => '/redes/entidades/' . $id,
                'extraStyles'  => [],
                'extraScripts' => [],
            ]);
            return;
        }

        unset($res['data']['remove_logo']);

        try {
            $repo->update($id, $res['data']);
            $repo->replaceServicios($id, $res['data']['servicios'] ?? []);
        } catch (\Throwable $e) {
            if ($newLogoPath !== null) {
                $this->logoStorage->delete($newLogoPath);
            }
            Logger::error($e, 'Redes\EntidadesController::update');
            redirect('/redes/entidades?error=1');
            return;
        }

        if ($logoToDelete !== null) {
            $this->logoStorage->delete($logoToDelete);
        }

        redirect('/redes/entidades?ok=1');
    }

    public function delete(): void
    {
        $id = (int)($_POST['id'] ?? 0);
        if ($id < 1) {
            redirect('/redes/entidades');
            return;
        }

        try {
            $this->entidades->delete($id);
        } catch (\Throwable $e) {
            Logger::error($e, 'Redes\EntidadesController::delete');
            redirect('/redes/entidades?error=1');
            return;
        }

        redirect('/redes/entidades?deleted=1');
    }

    private function hasUploadedFile(?array $file): bool
    {
        if ($file === null) {
            return false;
        }
        return isset($file['error']) && (int)$file['error'] === \UPLOAD_ERR_OK;
    }

    private function shouldRemoveLogo(array $data): bool
    {
        if (!isset($data['remove_logo'])) {
            return false;
        }
        $value = $data['remove_logo'];
        if ($value === null) {
            return false;
        }
        if (is_string($value)) {
            return in_array(strtolower($value), ['1', 'true', 'yes', 'on'], true);
        }
        return (bool)$value;
    }

    private function normalizeLogoPath($value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }
        return (string)$value;
    }

    private function loadEntidadDetalle(int $id): ?array
    {
        $repo = $this->entidades;
        $entidad = $repo->findById($id);
        if ($entidad === null) {
            return null;
        }

        $entidad['servicios'] = $repo->serviciosDeEntidad($id);
        $detalle = $repo->findDetalles($id);
        if (is_array($detalle)) {
            $entidad = array_merge($entidad, $detalle);
        }

        return $entidad;
    }

    private function respondEntidadJson(array $data, int $status = 200): void
    {
        header('Content-Type: application/json; charset=UTF-8');
        http_response_code($status);
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
    }
}
