<?php
declare(strict_types=1);
namespace App\Controllers\Comercial;
use App\Repositories\Comercial\EntidadRepository;
use App\Repositories\Comercial\ActividadEconomicaRepository;
use App\Repositories\Comercial\ProspectoRepository;
use App\Services\Comercial\BuscarProspectosService;
use App\Services\Comercial\CrearProspectoService;
use App\Services\Comercial\ActualizarProspectoService;
use App\Services\Comercial\EliminarProspectoService;
use App\Services\Comercial\ProspectoArchivoService;
use App\Services\Shared\Breadcrumbs;
use App\Services\Shared\ContactosEntidadService;
use App\Services\Shared\Pagination;
use App\Services\Shared\UbicacionesService;
use App\Services\Shared\ValidationService;
use App\Repositories\Shared\RedRepository;
use App\Support\Logger;
use function view;
use function redirect;
final class ProspectosController
{
    private BuscarProspectosService $buscarProspectos;
    private ProspectoRepository $prospectos;
    private ValidationService $validator;
    private UbicacionesService $ubicaciones;
    private EntidadRepository $entidades;
    private ActividadEconomicaRepository $actividades;
    private RedRepository $redes;
    private CrearProspectoService $crearProspecto;
    private ActualizarProspectoService $actualizarProspecto;
    private EliminarProspectoService $eliminarProspecto;
    private ProspectoArchivoService $archivoService;
    private ContactosEntidadService $contactosEntidad;
    public function __construct(
        ?BuscarProspectosService $buscarProspectos = null,
        ?ProspectoRepository $prospectos = null,
        ?ValidationService $validator = null,
        ?UbicacionesService $ubicaciones = null,
        ?EntidadRepository $entidades = null,
        ?ActividadEconomicaRepository $actividades = null,
        ?RedRepository $redes = null,
        ?CrearProspectoService $crearProspecto = null,
        ?ActualizarProspectoService $actualizarProspecto = null,
        ?EliminarProspectoService $eliminarProspecto = null,
        ?ProspectoArchivoService $archivoService = null,
        ?ContactosEntidadService $contactosEntidad = null
    ) {
        $this->prospectos = $prospectos ?? new ProspectoRepository();
        $this->validator = $validator ?? new ValidationService();
        $this->ubicaciones = $ubicaciones ?? new UbicacionesService();
        $this->entidades = $entidades ?? new EntidadRepository();
        $this->actividades = $actividades ?? new ActividadEconomicaRepository();
        $this->redes = $redes ?? new RedRepository();
        $this->buscarProspectos = $buscarProspectos ?? new BuscarProspectosService($this->prospectos, $this->validator);
        $this->crearProspecto = $crearProspecto ?? new CrearProspectoService($this->prospectos, $this->validator);
        $this->actualizarProspecto = $actualizarProspecto ?? new ActualizarProspectoService($this->prospectos, $this->validator);
        $this->eliminarProspecto = $eliminarProspecto ?? new EliminarProspectoService($this->prospectos);
        $this->archivoService = $archivoService ?? new ProspectoArchivoService();
        $this->contactosEntidad = $contactosEntidad ?? new ContactosEntidadService();
    }
    public function index(): void
    {
        $inputFilters = is_array($_GET) ? $_GET : [];
        $normalizedFilters = $this->buscarProspectos->normalizarFiltros($inputFilters, $inputFilters['q'] ?? null);
        $q = $normalizedFilters['q'];
        $pager = Pagination::fromRequest($inputFilters, 1, 10, 0);
        $result = $this->buscarProspectos->buscar($q, $pager->page, $pager->perPage, $normalizedFilters);
        $toastMessage = null;
        if (isset($_GET['created']) && $_GET['created'] === '1') {
            $toastMessage = 'Prospecto creado correctamente';
        } elseif (isset($_GET['ok']) && $_GET['ok'] === '1') {
            $toastMessage = 'Prospecto actualizado correctamente';
        } elseif (isset($_GET['deleted']) && $_GET['deleted'] === '1') {
            $toastMessage = 'Prospecto eliminado correctamente';
        }
        view('comercial/prospectos/index', [
            'layout' => 'layout_with_topbar',
            'title' => 'Prospectos',
            'items' => $result['items'],
            'total' => $result['total'],
            'page' => $result['page'],
            'perPage' => $result['perPage'],
            'q' => $q,
            'filters' => $normalizedFilters,
            'provincias' => $this->ubicaciones->provincias(),
            'cantones' => $normalizedFilters['provincia_id'] ? $this->ubicaciones->cantones((int)$normalizedFilters['provincia_id']) : [],
            'segmentos' => $this->entidades->segmentos(),
            'servicios' => $this->entidades->servicios(),
            'tiposEntidad' => ['cooperativa', 'mutualista', 'sujeto_financiero', 'sujeto_no_financiero', 'sujeto_natural', 'sujeto_juridico', 'caja_ahorros', 'casa_valores', 'banca_segundo_piso'],
            'toastMessage' => $toastMessage,
            'extraStyles' => ['/css/comercial_style/prospectos.css'],
            'extraScripts' => [],
        ]);
    }
    public function suggest(): void
    {
        header('Content-Type: application/json; charset=UTF-8');
        $term = isset($_GET['q']) ? trim((string)$_GET['q']) : '';
        if (mb_strlen($term) < 3) {
            echo json_encode(['items' => []], JSON_UNESCAPED_UNICODE);
            return;
        }
        try {
            $rows = $this->prospectos->suggest($term, 8);
        } catch (\Throwable $e) {
            Logger::error($e, 'ProspectosController::suggest');
            http_response_code(500);
            echo json_encode(['items' => [], 'error' => 'No se pudo obtener sugerencias'], JSON_UNESCAPED_UNICODE);
            return;
        }
        echo json_encode(['items' => $rows], JSON_UNESCAPED_UNICODE);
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
            $this->respondJson(['error' => 'ID inválido'], 400);
            return;
        }
        try {
            $data = $this->prospectos->find($id);
            if ($data === null) {
                $this->respondJson(['error' => 'Prospecto no encontrado'], 404);
                return;
            }
            $this->respondJson($data, 200);
        } catch (\Throwable $e) {
            Logger::error($e, 'ProspectosController::showJson');
            $this->respondJson(['error' => 'Error interno'], 500);
        }
    }
    public function createForm(): void
    {
        $crumbs = Breadcrumbs::make([
            ['href' => '/comercial', 'label' => 'Comercial'],
            ['href' => '/comercial/prospectos', 'label' => 'Prospectos'],
            ['label' => 'Crear'],
        ]);
        view('comercial/prospectos/create', [
            'layout' => 'layout_with_topbar',
            'title' => 'Nuevo Prospecto',
            'crumbs' => $crumbs,
            'provincias' => $this->ubicaciones->provincias(),
            'segmentos' => $this->entidades->segmentos(),
            'servicios' => $this->entidades->servicios(),
            'actividadesEconomicas' => $this->actividades->listado(),
            'redes' => $this->redes->listado(),
            'action' => '/comercial/prospectos',
            'extraStyles' => [],
            'extraScripts' => [],
        ]);
    }
    public function create(): void
    {
        $input = is_array($_POST) ? $_POST : [];
        $attachment = $this->archivoService->guardar($_FILES['prospecto_archivo'] ?? null);
        if ($attachment['error'] !== null) {
            http_response_code(400);
            $crumbs = [['href' => '/comercial', 'label' => 'Comercial'], ['href' => '/comercial/prospectos', 'label' => 'Prospectos'], ['label' => 'Crear']];
            view('comercial/prospectos/create', [
                'title' => 'Nuevo Prospecto',
                'crumbs' => $crumbs,
                'provincias' => $this->ubicaciones->provincias(),
                'cantones' => $this->ubicaciones->cantones((int)($input['provincia_id'] ?? 0)),
                'segmentos' => $this->entidades->segmentos(),
                'servicios' => $this->entidades->servicios(),
                'actividadesEconomicas' => $this->actividades->listado(),
                'redes' => $this->redes->listado(),
                'errors' => ['archivo' => $attachment['error']],
                'old' => $input,
                'action' => '/comercial/prospectos',
            ]);
            return;
        }
        $input['archivo_path'] = $attachment['path'];
        $input['archivo_nombre'] = $attachment['nombre'];
        $input['archivo_tipo'] = $attachment['tipo'];
        $res = $this->crearProspecto->crear($input);
        if (!$res['ok']) {
            http_response_code(400);
            $crumbs = [['href' => '/comercial', 'label' => 'Comercial'], ['href' => '/comercial/prospectos', 'label' => 'Prospectos'], ['label' => 'Crear']];
            view('comercial/prospectos/create', [
                'title' => 'Nuevo Prospecto',
                'crumbs' => $crumbs,
                'provincias' => $this->ubicaciones->provincias(),
                'cantones' => $this->ubicaciones->cantones((int)($res['data']['provincia_id'] ?? 0)),
                'segmentos' => $this->entidades->segmentos(),
                'servicios' => $this->entidades->servicios(),
                'actividadesEconomicas' => $this->actividades->listado(),
                'redes' => $this->redes->listado(),
                'errors' => $res['errors'],
                'old' => $res['data'],
                'action' => '/comercial/prospectos',
            ]);
            return;
        }
        if (isset($res['id']) && (int)$res['id'] > 0) {
            $this->syncContactos((int)$res['id'], $input, $this->currentUserId());
        }
        redirect('/comercial/prospectos?created=1');
    }
    public function editForm(): void
    {
        $id = (int)($_GET['id'] ?? 0);
        if ($id < 1) {
            redirect('/comercial/prospectos');
            return;
        }
        try {
            $prospecto = $this->prospectos->find($id);
        } catch (\Throwable $e) {
            Logger::error($e, 'ProspectosController::editForm');
            $prospecto = null;
        }
        if ($prospecto === null) {
            redirect('/comercial/prospectos');
            return;
        }
        $crumbs = Breadcrumbs::make([
            ['href' => '/comercial', 'label' => 'Comercial'],
            ['href' => '/comercial/prospectos', 'label' => 'Prospectos'],
            ['label' => 'Editar'],
        ]);
        view('comercial/prospectos/edit', [
            'layout' => 'layout_with_topbar',
            'title' => 'Editar Prospecto',
            'crumbs' => $crumbs,
            'item' => $prospecto,
            'provincias' => $this->ubicaciones->provincias(),
            'cantones' => $prospecto['provincia_id'] ? $this->ubicaciones->cantones((int)$prospecto['provincia_id']) : [],
            'segmentos' => $this->entidades->segmentos(),
            'servicios' => $this->entidades->servicios(),
            'actividadesEconomicas' => $this->actividades->listado(),
            'redes' => $this->redes->listado(),
            'action' => '/comercial/prospectos/' . $id,
            'extraStyles' => [],
            'extraScripts' => [],
        ]);
    }
    public function update($id): void
    {
        $id = (int)$id;
        if ($id < 1) {
            redirect('/comercial/prospectos');
            return;
        }
        $input = is_array($_POST) ? $_POST : [];
        $current = $this->prospectos->find($id);
        $attachment = $this->archivoService->guardar($_FILES['prospecto_archivo'] ?? null);
        if ($attachment['error'] !== null) {
            http_response_code(400);
            $crumbs = [['href' => '/comercial', 'label' => 'Comercial'], ['href' => '/comercial/prospectos', 'label' => 'Prospectos'], ['label' => 'Editar']];
            view('comercial/prospectos/edit', [
                'title' => 'Editar Prospecto',
                'crumbs' => $crumbs,
                'item' => ['id' => $id],
                'provincias' => $this->ubicaciones->provincias(),
                'cantones' => $this->ubicaciones->cantones((int)($input['provincia_id'] ?? 0)),
                'segmentos' => $this->entidades->segmentos(),
                'servicios' => $this->entidades->servicios(),
                'actividadesEconomicas' => $this->actividades->listado(),
                'redes' => $this->redes->listado(),
                'errors' => ['archivo' => $attachment['error']],
                'old' => $input,
                'action' => '/comercial/prospectos/' . $id,
            ]);
            return;
        }
        if ($attachment['path'] !== null) {
            $input['archivo_path'] = $attachment['path'];
            $input['archivo_nombre'] = $attachment['nombre'];
            $input['archivo_tipo'] = $attachment['tipo'];
        } elseif (is_array($current)) {
            $input['archivo_path'] = $current['archivo_path'] ?? null;
            $input['archivo_nombre'] = $current['archivo_nombre'] ?? null;
            $input['archivo_tipo'] = $current['archivo_tipo'] ?? null;
        }
        $res = $this->actualizarProspecto->actualizar($id, $input);
        if (!$res['ok']) {
            http_response_code(400);
            $crumbs = [['href' => '/comercial', 'label' => 'Comercial'], ['href' => '/comercial/prospectos', 'label' => 'Prospectos'], ['label' => 'Editar']];
            view('comercial/prospectos/edit', [
                'title' => 'Editar Prospecto',
                'crumbs' => $crumbs,
                'item' => ['id' => $id],
                'provincias' => $this->ubicaciones->provincias(),
                'cantones' => $this->ubicaciones->cantones((int)($res['data']['provincia_id'] ?? 0)),
                'segmentos' => $this->entidades->segmentos(),
                'servicios' => $this->entidades->servicios(),
                'actividadesEconomicas' => $this->actividades->listado(),
                'redes' => $this->redes->listado(),
                'errors' => $res['errors'],
                'old' => $res['data'],
                'action' => '/comercial/prospectos/' . $id,
            ]);
            return;
        }
        $this->syncContactos($id, $input, $this->currentUserId());
        redirect('/comercial/prospectos?ok=1');
    }
    public function activar(int $id): void
    {
        $id = (int)$id;
        if ($id < 1) {
            redirect('/comercial/prospectos');
            return;
        }
        try {
            $this->prospectos->actualizarEstadoComercial($id, 'activo', 'propuesta', null, null);
        } catch (\Throwable $e) {
            Logger::error($e, 'ProspectosController::activar');
            redirect('/comercial/prospectos?error=1');
            return;
        }
        redirect('/comercial/prospectos?ok=1');
    }
    public function delete(): void
    {
        $id = (int)($_POST['id'] ?? 0);
        if ($id < 1) {
            redirect('/comercial/prospectos');
            return;
        }
        try {
            $this->eliminarProspecto->eliminar($id);
        } catch (\Throwable $e) {
            Logger::error($e, 'ProspectosController::delete');
            redirect('/comercial/prospectos?error=1');
            return;
        }
        redirect('/comercial/prospectos?deleted=1');
    }
    private function syncContactos(int $prospectoId, array $input, ?int $userId): void
    {
        $repNombre = trim((string)($input['representante_legal_nombre'] ?? ''));
        if ($repNombre !== '') {
            $this->contactosEntidad->guardar('comercial', 'prospecto', $prospectoId, 'representante_legal', [
                'nombre' => $repNombre,
                'telefono' => $input['representante_legal_celular'] ?? null,
                'correo' => $input['representante_legal_correo'] ?? null,
                'cargo' => $input['representante_legal_cargo'] ?? null,
                'whatsapp' => $input['representante_legal_celular'] ?? null,
                'notas' => null,
            ], $userId);
        }
        $ofiNombre = trim((string)($input['oficial_cumplimiento_nombre'] ?? ''));
        if ($ofiNombre !== '') {
            $this->contactosEntidad->guardar('comercial', 'prospecto', $prospectoId, 'oficial_cumplimiento', [
                'nombre' => $ofiNombre,
                'telefono' => $input['oficial_cumplimiento_celular'] ?? null,
                'correo' => $input['oficial_cumplimiento_correo'] ?? null,
                'cargo' => $input['oficial_cumplimiento_cargo'] ?? null,
                'whatsapp' => $input['oficial_cumplimiento_celular'] ?? null,
                'notas' => null,
            ], $userId);
        }
    }
    private function respondJson(array $payload, int $status = 200): void
    {
        http_response_code($status);
        echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    }
    private function currentUserId(): ?int
    {
        if (!isset($_SESSION['auth']['id'])) {
            return null;
        }
        return (int)$_SESSION['auth']['id'];
    }
}