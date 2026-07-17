<?php
declare(strict_types=1);
namespace App\Controllers\Comercial;
use App\Controllers\Shared\BaseTicketController;
use App\Repositories\Comercial\EntidadRepository;
use App\Repositories\Comercial\ProspectoRepository;
use App\Repositories\Comercial\TicketRepository;
use App\Repositories\Comercial\SeguimientoRepository;
use App\Repositories\Comercial\ActividadEconomicaRepository;
use App\Repositories\Shared\FileRepository;
use App\Services\Comercial\TicketExportService;
use App\Services\Comercial\ActividadEconomicaService;
use App\Services\Comercial\ProspectoArchivoService;
use App\Services\Comercial\ProspectoContratoService;
use App\Services\Comercial\SeguimientoComercialService;
use App\Services\Comercial\BitacoraService;
use App\Services\Shared\ContactosEntidadService;
use App\Services\Shared\Pagination;
use App\Services\Shared\UbicacionesService;
use App\Services\Shared\ValidationService;
use App\Repositories\Shared\NotificacionesRepository;
use App\Repositories\Comercial\ProspectoHistorialRepository;
use App\Repositories\Comercial\AlertaComercialRepository;
use App\Repositories\Shared\RedRepository;
use App\Support\ZipHelper;
use RuntimeException;
use function redirect;
use function view;
final class TicketsController extends BaseTicketController
{
    private const DEPARTAMENTO_ID = 1;
    private const ORIGEN = 'prospecto';
    private const ENTIDADES_ROUTE = '/comercial/gestiones-entidades/tickets';
    private ProspectoRepository $prospectos;
    private ValidationService $validator;
    private UbicacionesService $ubicaciones;
    private EntidadRepository $entidades;
    private ActividadEconomicaRepository $actividades;
    private ActividadEconomicaService $actividadService;
    private RedRepository $redes;
    private ProspectoArchivoService $archivoService;
    private ProspectoContratoService $contratoService;
    private SeguimientoComercialService $seguimientoService;
    private BitacoraService $bitacora;
    public function __construct(
        ?TicketRepository $repo = null,
        ?TicketExportService $exporter = null,
        ?SeguimientoRepository $seguimientos = null,
        ?ProspectoRepository $prospectos = null,
        ?ValidationService $validator = null,
        ?UbicacionesService $ubicaciones = null,
        ?EntidadRepository $entidades = null,
        ?ActividadEconomicaRepository $actividades = null,
        ?ActividadEconomicaService $actividadService = null,
        ?RedRepository $redes = null,
        ?ProspectoArchivoService $archivoService = null,
        ?ProspectoContratoService $contratoService = null,
        ?SeguimientoComercialService $seguimientoService = null,
        ?BitacoraService $bitacora = null
    ) {
        $this->repo = $repo ?? new TicketRepository();
        $this->exporter = $exporter ?? new TicketExportService($this->repo);
        $this->seguimientos = $seguimientos ?? new SeguimientoRepository();
        $this->prospectos = $prospectos ?? new ProspectoRepository();
        $this->validator = $validator ?? new ValidationService();
        $this->ubicaciones = $ubicaciones ?? new UbicacionesService();
        $this->entidades = $entidades ?? new EntidadRepository();
        $this->actividades = $actividades ?? new ActividadEconomicaRepository();
        $this->actividadService = $actividadService ?? new ActividadEconomicaService($this->actividades);
        $this->redes = $redes ?? new RedRepository();
        $this->archivoService = $archivoService ?? new ProspectoArchivoService();
        $this->contratoService = $contratoService ?? new ProspectoContratoService();
        $this->seguimientoService = $seguimientoService ?? new SeguimientoComercialService($this->seguimientos, $this->repo, $this->prospectos);
        $this->bitacora = $bitacora ?? new BitacoraService();
    }
    public function show(): void
    {
        $id = (int)($_GET['id'] ?? 0);
        if ($id < 1) {
            redirect($this->getModuleRoute() . '/gestion');
            return;
        }
        $ticket = $this->repo->find($id);
        if ($ticket === null) {
            $this->setToast('error', 'Gestión no encontrada.');
            redirect($this->getModuleRoute() . '/gestion');
            return;
        }
        if (!$this->canAccessTicket($ticket)) {
            $this->setToast('error', 'Acceso denegado.');
            redirect($this->getModuleRoute() . '/gestion');
            return;
        }
        $crumbs = \App\Services\Shared\Breadcrumbs::make([
            ['href' => $this->getModuleRoute(), 'label' => $this->getModuleName()],
            ['href' => $this->getModuleRoute() . '/gestion', 'label' => $this->getTitlePlural()],
            ['label' => 'Detalle'],
        ]);
        try {
            $historial = $this->seguimientos !== null ? $this->seguimientos->listadoPorTicket($id) : [];
        } catch (RuntimeException $e) {
            $historial = [];
            $this->setToast('error', 'No se pudo cargar el historial de la gestión.');
        }
        $prospecto = null;
        $prospectoHistorial = [];
        $prospectoId = isset($ticket['prospecto_id']) ? (int)$ticket['prospecto_id'] : 0;
        $historialRepo = new ProspectoHistorialRepository();
        if ($prospectoId > 0) {
            try {
                $prospecto = $this->prospectos->find($prospectoId);
            } catch (RuntimeException $e) {
                $prospecto = null;
            }
            try {
                $prospectoHistorial = $historialRepo->listarPorProspecto($prospectoId);
            } catch (RuntimeException $e) {
                $prospectoHistorial = [];
            }
        } else {
            try {
                $prospectoHistorial = $historialRepo->listarPorTicket($id);
            } catch (RuntimeException $e) {
                $prospectoHistorial = [];
            }
        }
        $fileRepo = new FileRepository();
        $adjuntosPorSeguimiento = [];
        if ($historial) {
            $ids = [];
            foreach ($historial as $item) {
                if (isset($item['id']) && (int)$item['id'] > 0) {
                    $ids[] = (int)$item['id'];
                }
            }
            if ($ids) {
                $archivos = $fileRepo->buscarPorEntidades('comercial_seguimiento', $ids);
                foreach ($archivos as $archivo) {
                    $entidadId = isset($archivo['id_entidad']) ? (int)$archivo['id_entidad'] : 0;
                    if ($entidadId <= 0) {
                        continue;
                    }
                    if (!isset($adjuntosPorSeguimiento[$entidadId])) {
                        $adjuntosPorSeguimiento[$entidadId] = [];
                    }
                    $adjuntosPorSeguimiento[$entidadId][] = $archivo;
                }
            }
        }
        $archivosContrato = $fileRepo->buscarPorEntidad('comercial_ticket', $id);
        view($this->getViewPath() . '/show', [
            'layout'           => 'layout_with_topbar',
            'title'            => 'Seguimiento de la gestión',
            'crumbs'           => $crumbs,
            'ticket'           => $ticket,
            'historial'        => $historial,
            'responsables'     => $this->repo->listadoUsuarios(),
            'seguimientoTipos' => $this->seguimientos !== null ? $this->seguimientos->catalogoTipos() : [],
            'redirectTo'       => $this->getModuleRoute() . '/gestion/ver?id=' . $id,
            'basePath'         => $this->getModuleRoute() . '/gestion',
            'toast'            => $this->consumeToast(),
            'currentUserId'    => $this->currentUserId(),
            'departamentoId'   => $this->getDepartamentoId(),
            'departamentos'    => $this->repo->listadoDepartamentos(),
            'prospecto'        => $prospecto,
            'prospectoHistorial' => $prospectoHistorial,
            'servicios'        => $this->entidades->servicios(),
            'adjuntosPorSeguimiento' => $adjuntosPorSeguimiento,
            'archivosContrato' => $archivosContrato,
            'extraStyles'      => [
                '/css/comercial_style/comercial-entidades.css',
                '/css/comercial_style/seguimiento-style.css',
            ],
            'extraScripts'     => [],
        ]);
    }
    public function storeSeguimiento(): void
    {
        $redirectTo = isset($_POST['redirect_to']) ? trim((string)$_POST['redirect_to']) : $this->getModuleRoute() . '/gestion';
        $result = $this->seguimientoService->crear($_POST, $_FILES, $this->currentUserId());
        if (!$result['ok']) {
            $errors = $result['errors'] ?? ['No se pudo registrar el seguimiento.'];
            $this->setToast('error', implode(' ', $errors));
            if (isset($result['redirect']) && is_string($result['redirect']) && $result['redirect'] !== '') {
                redirect($result['redirect']);
                return;
            }
            redirect($redirectTo);
            return;
        }
        $message = isset($result['message']) && $result['message'] !== ''
            ? (string)$result['message']
            : 'Seguimiento registrado correctamente.';
        $this->setToast('success', $message);
        redirect($redirectTo);
    }
    private function syncContactosProspecto(int $prospectoId, array $input): void
    {
        if ($prospectoId <= 0) {
            return;
        }
        $service = new ContactosEntidadService();
        $userId = $this->currentUserId();
        $repNombre = trim((string)($input['representante_legal_nombre'] ?? ''));
        if ($repNombre !== '') {
            $service->guardar('comercial', 'prospecto', $prospectoId, 'representante_legal', [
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
            $service->guardar('comercial', 'prospecto', $prospectoId, 'oficial_cumplimiento', [
                'nombre' => $ofiNombre,
                'telefono' => $input['oficial_cumplimiento_celular'] ?? null,
                'correo' => $input['oficial_cumplimiento_correo'] ?? null,
                'cargo' => $input['oficial_cumplimiento_cargo'] ?? null,
                'whatsapp' => $input['oficial_cumplimiento_celular'] ?? null,
                'notas' => null,
            ], $userId);
        }
    }
    public function index(): void
    {
        $filters = is_array($_GET) ? $_GET : [];
        if (isset($filters['q'])) {
            $term = trim((string)$filters['q']);
            if (mb_strlen($term) < 3) {
                unset($filters['q']);
            } else {
                $filters['q'] = $term;
            }
        }
        $filters['origen'] = self::ORIGEN;
        $this->applyUserScope($filters);
        $pager = Pagination::fromRequest($filters, 1, 6, 0);
        $result = $this->repo->paginate($filters, $pager->page, $pager->perPage);
        view($this->getViewPath() . '/index', [
            'layout' => 'layout_with_topbar',
            'title' => $this->getTitlePlural(),
            'heading' => $this->getTitlePlural(),
            'items' => $result['items'],
            'total' => $result['total'],
            'page' => $result['page'],
            'perPage' => $result['perPage'],
            'filters' => $filters,
            'categorias' => $this->repo->catalogoCategorias(),
            'cooperativas' => $this->repo->listadoCooperativas(),
            'prospectos' => $this->prospectos->listado(),
            'responsables' => $this->repo->listadoUsuarios(),
            'reportantes' => $this->repo->listadoUsuarios(),
            'prioridades' => $this->repo->catalogoPrioridades(),
            'estados' => $this->repo->catalogoEstados(),
            'departamentos' => $this->repo->listadoDepartamentos(),
            'tiposDepartamento' => $this->repo->tiposPorDepartamento(),
            'departamentoId' => $this->getDepartamentoId(),
            'toast' => $this->consumeToast(),
            'basePath' => $this->getModuleRoute() . '/gestion',
            'mode' => self::ORIGEN,
            'extraStyles' => ['/css/comercial_style/contrato.css'],
            'extraScripts' => [],
        ]);
    }
    public function createForm(): void
    {
        $crumbs = \App\Services\Shared\Breadcrumbs::make([
            ['href' => $this->getModuleRoute(), 'label' => $this->getModuleName()],
            ['href' => $this->getModuleRoute() . '/gestion', 'label' => $this->getTitlePlural()],
            ['label' => 'Nuevo Prospecto'],
        ]);
        view($this->getViewPath() . '/create', [
            'layout' => 'layout_with_topbar',
            'title' => 'Nuevo ' . $this->getTitleSingular(),
            'crumbs' => $crumbs,
            'categorias' => $this->repo->catalogoCategorias(),
            'cooperativas' => $this->repo->listadoCooperativas(),
            'responsables' => $this->repo->listadoUsuarios(),
            'reportantes' => $this->repo->listadoUsuarios(),
            'prioridades' => $this->repo->catalogoPrioridades(),
            'estados' => $this->repo->catalogoEstados(),
            'departamentos' => $this->repo->listadoDepartamentos(),
            'tiposDepartamento' => $this->repo->tiposPorDepartamento(),
            'toast' => $this->consumeToast(),
            'action' => $this->getModuleRoute() . '/gestion',
            'provincias' => $this->ubicaciones->provincias(),
            'cantones' => [],
            'segmentos' => $this->entidades->segmentos(),
            'servicios' => $this->entidades->servicios(),
            'actividadesEconomicas' => $this->actividades->listado(),
            'redes' => $this->redes->listado(),
            'responsableDefault' => $this->currentUserId(),
            'basePath' => $this->getModuleRoute() . '/gestion',
            'mode' => self::ORIGEN,
            'extraStyles' => [],
            'extraScripts' => [],
        ]);
    }
    public function store(): void
    {
        $parsed = $this->parseTicketInput($_POST);
        $recordatorioFecha = $this->parseRecordatorioFecha($_POST['recordatorio_fecha'] ?? null);
        $recordatorioDetalle = trim((string)($_POST['recordatorio_detalle'] ?? ''));
        $categoria = isset($parsed['data']['categoria']) ? (string)$parsed['data']['categoria'] : '';
        if ($parsed['errors']) {
            $this->setToast('error', implode(' ', $parsed['errors']));
            redirect($this->getModuleRoute() . '/gestion/crear');
            return;
        }
        $data = $parsed['data'];
        $data['id_usuario_reporta'] = $data['id_usuario_reporta'] ?: $this->currentUserId();
        $data['creado_por'] = $this->currentUserId();
        $data['destino_departamento_id'] = null;
        $data['destino_tipo_id'] = null;
        if ($parsed['origen'] === 'prospecto') {
            $prospecto = $this->validator->validarProspecto($_POST);
            if (!$prospecto['ok']) {
                $this->setToast('error', implode(' ', $prospecto['errors']));
                redirect($this->getModuleRoute() . '/gestion/crear');
                return;
            }
            $prospectData = $prospecto['data'];
            $prospectData['creado_por'] = $this->currentUserId();
            if (empty($prospectData['propuesta_fecha'])) {
                $prospectData['propuesta_fecha'] = date('Y-m-d H:i:s');
            }
            $resolved = $this->actividadService->resolver($prospectData);
            if (!$resolved['ok']) {
                $this->setToast('error', (string)$resolved['error']);
                redirect($this->getModuleRoute() . '/gestion/crear');
                return;
            }
            $prospectData = $resolved['data'];
            try {
                $prospectoId = $this->prospectos->create($prospectData);
            } catch (RuntimeException $e) {
                $this->setToast('error', $e->getMessage());
                redirect($this->getModuleRoute() . '/gestion/crear');
                return;
            }
            if ($prospectoId <= 0) {
                $this->setToast('error', 'No se pudo registrar el prospecto.');
                redirect($this->getModuleRoute() . '/gestion/crear');
                return;
            }
            $this->syncContactosProspecto($prospectoId, $prospectData);
            $nombreProspecto = $prospectData['nombre'] ?? 'Prospecto';
            $this->bitacora->prospectoCreado($prospectoId, $nombreProspecto, $this->currentUserId());
            $data['prospecto_id'] = $prospectoId;
            $data['id_cooperativa'] = null;
        } else {
            $data['prospecto_id'] = null;
        }
        try {
            $ticketId = $this->repo->create($data);
        } catch (RuntimeException $e) {
            $this->setToast('error', $e->getMessage());
            redirect($this->getModuleRoute() . '/gestion/crear');
            return;
        }
        if (!isset($ticketId) || $ticketId < 1) {
            $this->setToast('error', 'No se pudo registrar el prospecto.');
            redirect($this->getModuleRoute() . '/gestion');
            return;
        }
        if (isset($ticketId) && $ticketId > 0) {
            $ticket = $this->repo->find($ticketId);
            if ($ticket !== null && isset($ticket['responsable_id']) && (int)$ticket['responsable_id'] > 0) {
                $codigo = isset($ticket['codigo']) ? (string)$ticket['codigo'] : 'Gestión';
                $asunto = isset($ticket['asunto']) ? (string)$ticket['asunto'] : '';
                $mensaje = trim($codigo . ' · ' . $asunto);
                $url = '/gestion/ver?modulo=' . $this->moduleKeyFromRoute() . '&id=' . $ticketId;
                try {
                    $notificaciones = new NotificacionesRepository();
                    $notificaciones->crear((int)$ticket['responsable_id'], 'asignado', 'Gestión asignada', $mensaje, $url);
                } catch (RuntimeException $e) {
                }
            }
            if (in_array($categoria, ['Propuesta', 'Contrato'], true) && isset($data['prospecto_id']) && $data['prospecto_id'] > 0 && $recordatorioFecha !== null) {
                try {
                    $prospectoNombre = $prospectData['nombre'] ?? '';
                    $titulo = 'Alerta: trabajo pendiente de revisión';
                    if ($prospectoNombre !== '') {
                        $titulo .= ' · ' . $prospectoNombre;
                    }
                    $alertas = new AlertaComercialRepository();
                    $alertas->crear([
                        'seguimiento_id' => 0,
                        'usuario_id' => $this->currentUserId(),
                        'prospecto_id' => (int)$data['prospecto_id'],
                        'fecha_alerta' => $recordatorioFecha,
                        'titulo' => $titulo,
                        'mensaje' => $recordatorioDetalle,
                        'tipo_solicitud' => $categoria,
                    ]);
                } catch (RuntimeException $e) {
                }
            }
            if (isset($data['prospecto_id']) && $data['prospecto_id'] > 0) {
                try {
                    $historialRepo = new ProspectoHistorialRepository();
                    $prospecto = $this->prospectos->find((int)$data['prospecto_id']);
                    $historialRepo->crear([
                        'prospecto_id' => (int)$data['prospecto_id'],
                        'ticket_id' => $ticketId,
                        'seguimiento_id' => null,
                        'tipo_registro' => 'creacion',
                        'estado_prospecto' => $data['estado'] ?? null,
                        'categoria' => $data['categoria'] ?? null,
                        'estado_gestion' => null,
                        'valor_propuesta' => $prospecto['valor_propuesta'] ?? null,
                        'precio_venta' => $prospecto['precio_venta'] ?? null,
                        'total_propuesta' => $prospecto['total_propuesta'] ?? null,
                        'observaciones' => 'Registro inicial del prospecto',
                        'fecha_registro' => date('Y-m-d H:i:s'),
                        'creado_por' => $this->currentUserId(),
                    ]);
                } catch (RuntimeException $e) {
                }
            }
            $ticket = $this->repo->find($ticketId);
            $codigo = $ticket['codigo'] ?? '';
            $entidadNombre = $ticket['cooperativa'] ?? null;
            $this->bitacora->ticketCreado($ticketId, $codigo, $entidadNombre, $this->currentUserId());
        }
        $this->setToast('success', 'Prospecto registrado correctamente.');
        redirect($this->getModuleRoute() . '/gestion/ver?id=' . $ticketId);
    }
    public function editForm(): void
    {
        $id = (int)($_GET['id'] ?? 0);
        if ($id < 1) {
            redirect($this->getModuleRoute() . '/gestion');
            return;
        }
        $ticket = $this->repo->find($id);
        if ($ticket === null) {
            $this->setToast('error', 'Gestión no encontrada.');
            redirect($this->getModuleRoute() . '/gestion');
            return;
        }
        if (empty($ticket['prospecto_id'])) {
            redirect(self::ENTIDADES_ROUTE);
            return;
        }
        $prospecto = null;
        if (!empty($ticket['prospecto_id'])) {
            try {
                $prospecto = $this->prospectos->find((int)$ticket['prospecto_id']);
            } catch (\Throwable $e) {
                $prospecto = null;
            }
        }
        $crumbs = \App\Services\Shared\Breadcrumbs::make([
            ['href' => $this->getModuleRoute(), 'label' => $this->getModuleName()],
            ['href' => $this->getModuleRoute() . '/gestion', 'label' => $this->getTitlePlural()],
            ['label' => 'Editar prospecto'],
        ]);
        $cantones = [];
        if (is_array($prospecto) && !empty($prospecto['provincia_id'])) {
            $cantones = $this->ubicaciones->cantones((int)$prospecto['provincia_id']);
        }
        view($this->getViewPath() . '/edit', [
            'layout' => 'layout_with_topbar',
            'title' => 'Editar ' . $this->getTitleSingular(),
            'crumbs' => $crumbs,
            'item' => $ticket,
            'prospecto' => $prospecto,
            'categorias' => $this->repo->catalogoCategorias(),
            'cooperativas' => $this->repo->listadoCooperativas(),
            'responsables' => $this->repo->listadoUsuarios(),
            'reportantes' => $this->repo->listadoUsuarios(),
            'prioridades' => $this->repo->catalogoPrioridades(),
            'estados' => $this->repo->catalogoEstados(),
            'departamentos' => $this->repo->listadoDepartamentos(),
            'tiposDepartamento' => $this->repo->tiposPorDepartamento(),
            'toast' => $this->consumeToast(),
            'action' => $this->getModuleRoute() . '/tickets/' . $id,
            'provincias' => $this->ubicaciones->provincias(),
            'cantones' => $cantones,
            'segmentos' => $this->entidades->segmentos(),
            'servicios' => $this->entidades->servicios(),
            'actividadesEconomicas' => $this->actividades->listado(),
            'redes' => $this->redes->listado(),
            'responsableDefault' => $this->currentUserId(),
            'basePath' => $this->getModuleRoute() . '/gestion',
            'mode' => self::ORIGEN,
            'extraStyles' => [],
            'extraScripts' => [],
        ]);
    }
    public function update($id): void
    {
        $id = (int)$id;
        if ($id < 1) {
            redirect($this->getModuleRoute() . '/gestion');
            return;
        }
        $registroActual = $this->repo->find($id);
        if ($registroActual === null) {
            $this->setToast('error', 'Gestión no encontrada.');
            redirect($this->getModuleRoute() . '/gestion');
            return;
        }
        if (empty($registroActual['prospecto_id'])) {
            redirect(self::ENTIDADES_ROUTE);
            return;
        }
        $parsed = $this->parseTicketInput($_POST);
        if ($parsed['errors']) {
            $this->setToast('error', implode(' ', $parsed['errors']));
            redirect($this->getModuleRoute() . '/gestion/editar?id=' . $id);
            return;
        }
        $data = $parsed['data'];
        $data['id_usuario_reporta'] = $data['id_usuario_reporta'] ?: $this->currentUserId();
        $data['creado_por'] = $this->currentUserId();
        $data['destino_departamento_id'] = null;
        $data['destino_tipo_id'] = null;
        if ($parsed['origen'] === 'prospecto') {
            $prospectoId = isset($registroActual['prospecto_id']) ? (int)$registroActual['prospecto_id'] : 0;
            $hasProspectPayload = false;
            foreach (['nombre', 'ruc', 'representante_legal_nombre', 'oficial_cumplimiento_nombre', 'telefono_fijo', 'correo_empresarial', 'provincia_id', 'canton_id', 'direccion', 'core_financiero', 'tipo_entidad', 'segmento_id', 'grupo_entidad', 'actividad_economica_id', 'actividad_economica_nueva'] as $field) {
                if (isset($_POST[$field]) && trim((string)$_POST[$field]) !== '') {
                    $hasProspectPayload = true;
                    break;
                }
            }
            if (!$hasProspectPayload && isset($_POST['productos_ofertados'])) {
                $hasProspectPayload = true;
            }
            if ($hasProspectPayload) {
                $prospecto = $this->validator->validarProspecto($_POST);
                if (!$prospecto['ok']) {
                    $this->setToast('error', implode(' ', $prospecto['errors']));
                    redirect($this->getModuleRoute() . '/gestion/editar?id=' . $id);
                    return;
                }
                $prospectData = $prospecto['data'];
                $prospectData['actualizado_por'] = $this->currentUserId();
                $resolved = $this->actividadService->resolver($prospectData);
                if (!$resolved['ok']) {
                    $this->setToast('error', (string)$resolved['error']);
                    redirect($this->getModuleRoute() . '/gestion/editar?id=' . $id);
                    return;
                }
                $prospectData = $resolved['data'];
                if ($prospectoId > 0) {
                    try {
                        $this->prospectos->update($prospectoId, $prospectData);
                    } catch (RuntimeException $e) {
                        $this->setToast('error', $e->getMessage());
                        redirect($this->getModuleRoute() . '/gestion/editar?id=' . $id);
                        return;
                    }
                } else {
                    $prospectData['creado_por'] = $this->currentUserId();
                    try {
                        $prospectoId = $this->prospectos->create($prospectData);
                    } catch (RuntimeException $e) {
                        $this->setToast('error', $e->getMessage());
                        redirect($this->getModuleRoute() . '/gestion/editar?id=' . $id);
                        return;
                    }
                }
            }
            if ($prospectoId <= 0) {
                $this->setToast('error', 'No se pudo actualizar el prospecto.');
                redirect($this->getModuleRoute() . '/gestion/editar?id=' . $id);
                return;
            }
            $data['prospecto_id'] = $prospectoId;
            $data['id_cooperativa'] = null;
        } else {
            $data['prospecto_id'] = null;
        }
        try {
            $this->repo->update($id, $data);
        } catch (RuntimeException $e) {
            $this->setToast('error', $e->getMessage());
            redirect($this->getModuleRoute() . '/gestion/editar?id=' . $id);
            return;
        }
        $this->setToast('success', 'Gestión actualizada correctamente.');
        redirect($this->getModuleRoute() . '/gestion');
    }
    public function export(): void
    {
        $filters = is_array($_GET) ? $_GET : [];
        $filters['origen'] = self::ORIGEN;
        $this->applyUserScope($filters);
        $format = isset($filters['formato']) ? (string)$filters['formato'] : 'xlsx';
        try {
            $result = $this->exporter !== null ? $this->exporter->export($filters, $format) : null;
        } catch (RuntimeException $e) {
            $this->setToast('error', $e->getMessage());
            redirect($this->getModuleRoute() . '/gestion');
            return;
        }
        if ($result === null) {
            $this->setToast('error', 'No se pudo generar la exportación.');
            redirect($this->getModuleRoute() . '/gestion');
            return;
        }
        header('Content-Type: ' . $result['contentType']);
        header('Content-Disposition: attachment; filename="' . $result['filename'] . '"');
        header('Content-Length: ' . strlen($result['body']));
        header('Cache-Control: no-store, no-cache, must-revalidate');
        echo $result['body'];
        exit;
    }
    protected function getModuleName(): string
    {
        return 'Comercial';
    }
    protected function getModuleRoute(): string
    {
        return '/comercial';
    }
    protected function getViewPath(): string
    {
        return 'comercial/tickets';
    }
    protected function getTitleSingular(): string
    {
        return 'Prospecto';
    }
    protected function getTitlePlural(): string
    {
        return 'Prospectos Registrados';
    }
    protected function getDepartamentoId(): int
    {
        return self::DEPARTAMENTO_ID;
    }
    public function contratoPrompt($id): void
    {
        $id = (int)$id;
        if ($id < 1) {
            redirect($this->getModuleRoute() . '/gestion');
            return;
        }
        $ticket = $this->repo->find($id);
        if ($ticket === null || empty($ticket['prospecto_id'])) {
            $this->setToast('error', 'Prospecto no encontrado.');
            redirect($this->getModuleRoute() . '/gestion');
            return;
        }
        if (!$this->canAccessContrato($ticket)) {
            $this->setToast('error', 'Acceso denegado.');
            redirect($this->getModuleRoute() . '/gestion');
            return;
        }
        view($this->getViewPath() . '/contrato_prompt', [
            'layout' => 'layout_with_topbar',
            'title' => 'Contrato',
            'downloadUrl' => $this->getModuleRoute() . '/tickets/' . $id . '/contrato/descargar',
            'listUrl' => $this->getModuleRoute() . '/gestion',
            'extraStyles' => ['/css/comercial_style/contrato.css'],
            'extraScripts' => ['/js/comercial-contrato-prompt.js'],
        ]);
    }
    public function downloadContrato($id): void
    {
        $id = (int)$id;
        if ($id < 1) {
            redirect($this->getModuleRoute() . '/gestion');
            return;
        }
        $ticket = $this->repo->find($id);
        if ($ticket === null || empty($ticket['prospecto_id'])) {
            $this->setToast('error', 'Prospecto no encontrado.');
            redirect($this->getModuleRoute() . '/gestion');
            return;
        }
        if (!$this->canAccessContrato($ticket)) {
            $this->setToast('error', 'Acceso denegado.');
            redirect($this->getModuleRoute() . '/gestion');
            return;
        }
        $prospectoId = (int)$ticket['prospecto_id'];
        $prospecto = $this->prospectos->find($prospectoId);
        if ($prospecto === null) {
            $this->setToast('error', 'Prospecto no encontrado.');
            redirect($this->getModuleRoute() . '/gestion');
            return;
        }
        $servicios = $this->entidades->servicios();
        $fileRepo = new FileRepository();
        $adjuntosContrato = $fileRepo->buscarPorEntidad('comercial_ticket', $id);
        $storagePath = rtrim(dirname(__DIR__, 3) . '/storage', '/');
        $documento = $this->contratoService->build($prospecto, $servicios, $adjuntosContrato, $storagePath);
        header('Content-Type: ' . $documento['contentType'] . '; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $documento['filename'] . '"');
        header('Content-Length: ' . strlen($documento['body']));
        header('Cache-Control: no-store, no-cache, must-revalidate');
        echo $documento['body'];
        exit;
    }
    public function downloadAdjuntoContrato($id): void
    {
        $idArchivo = (int)$id;
        if ($idArchivo < 1) {
            http_response_code(404);
            echo 'Archivo no encontrado';
            return;
        }
        $fileRepo = new FileRepository();
        $archivo = $fileRepo->buscarPorId($idArchivo);
        $tipoEntidad = isset($archivo) ? (string)($archivo['tipo_entidad'] ?? '') : '';
        $tiposPermitidos = ['comercial_ticket', 'comercial_seguimiento'];
        if ($archivo === null || !in_array($tipoEntidad, $tiposPermitidos, true)) {
            http_response_code(404);
            echo 'Archivo no encontrado';
            return;
        }
        if ($tipoEntidad === 'comercial_ticket') {
            $ticketId = isset($archivo['id_entidad']) ? (int)$archivo['id_entidad'] : 0;
            if ($ticketId < 1) {
                http_response_code(404);
                echo 'Archivo no encontrado';
                return;
            }
            $ticket = $this->repo->find($ticketId);
            if ($ticket === null || !$this->canAccessContrato($ticket)) {
                http_response_code(403);
                echo 'Acceso denegado';
                return;
            }
        }
        $storagePath = rtrim(dirname(__DIR__, 3) . '/storage', '/');
        $resolved = $this->resolveFilePath($archivo, $storagePath);
        if ($resolved === null) {
            http_response_code(404);
            echo 'Archivo no encontrado';
            return;
        }
        $fullPath = $resolved['full'];
        $filename = isset($archivo['nombre_original']) && $archivo['nombre_original'] !== ''
            ? (string)$archivo['nombre_original']
            : basename($fullPath);
        $mime = isset($archivo['mime_type']) ? (string)$archivo['mime_type'] : '';
        if ($mime === '') {
            $detected = mime_content_type($fullPath);
            $mime = $detected !== false && $detected !== '' ? $detected : 'application/octet-stream';
        }
        header('Content-Type: ' . $mime);
        header('Content-Length: ' . (string)filesize($fullPath));
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: private, max-age=86400');
        readfile($fullPath);
        exit;
    }
    public function downloadAdjuntosContrato($id): void
    {
        $ticketId = (int)$id;
        if ($ticketId < 1) {
            http_response_code(404);
            echo 'Archivo no encontrado';
            return;
        }
        $ticket = $this->repo->find($ticketId);
        if ($ticket === null || !$this->canAccessContrato($ticket)) {
            http_response_code(403);
            echo 'Acceso denegado';
            return;
        }
        $fileRepo = new FileRepository();
        $archivos = $fileRepo->buscarPorEntidad('comercial_ticket', $ticketId);
        if (!$archivos) {
            http_response_code(404);
            echo 'No hay anexos disponibles';
            return;
        }
        $storagePath = rtrim(dirname(__DIR__, 3) . '/storage', '/');
        $files = [];
        foreach ($archivos as $archivo) {
            $resolved = $this->resolveFilePath($archivo, $storagePath);
            if ($resolved === null) {
                continue;
            }
            $fullPath = $resolved['full'];
            $nombre = isset($archivo['nombre_original']) && $archivo['nombre_original'] !== ''
                ? (string)$archivo['nombre_original']
                : basename($fullPath);
            $files[] = [
                'path' => $fullPath,
                'name' => $nombre,
            ];
        }
        if (!$files) {
            http_response_code(404);
            echo 'No hay anexos disponibles';
            return;
        }
        $zipPath = sys_get_temp_dir() . '/anexos_' . bin2hex(random_bytes(8)) . '.zip';
        $usedNames = [];
        $added = 0;
        if (class_exists('\\ZipArchive')) {
            $zip = new \ZipArchive();
            if ($zip->open($zipPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) === true) {
                foreach ($files as $file) {
                    $nombre = ZipHelper::uniqueName($file['name'], $usedNames);
                    if ($zip->addFile($file['path'], $nombre)) {
                        $added++;
                    }
                }
                $zip->close();
            }
        }
        if ($added < 1) {
            $zipBody = ZipHelper::buildZipContent($files, $usedNames);
            if ($zipBody === null) {
                http_response_code(500);
                echo 'No se pudo generar el archivo.';
                return;
            }
            $filename = 'anexos_contrato_' . $ticketId . '_' . date('Ymd_His') . '.zip';
            header('Content-Type: application/zip');
            header('Content-Length: ' . strlen($zipBody));
            header('Content-Disposition: attachment; filename="' . $filename . '"');
            header('Cache-Control: private, max-age=86400');
            echo $zipBody;
            return;
        }
        if (!is_file($zipPath)) {
            http_response_code(500);
            echo 'No se pudo generar el archivo.';
            return;
        }
        $filename = 'anexos_contrato_' . $ticketId . '_' . date('Ymd_His') . '.zip';
        header('Content-Type: application/zip');
        header('Content-Length: ' . (string)filesize($zipPath));
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: private, max-age=86400');
        readfile($zipPath);
        if (is_file($zipPath)) {
            unlink($zipPath);
        }
        exit;
    }
    private function resolveFilePath(array $archivo, string $storagePath): ?array
    {
        $relative = isset($archivo['ruta_relativa']) ? (string)$archivo['ruta_relativa'] : '';
        $relative = ltrim($relative, '/');
        if ($relative !== '' && strpos($relative, 'storage/') === 0) {
            $relative = substr($relative, 8);
        }
        $nombre = isset($archivo['nombre_almacenado']) ? (string)$archivo['nombre_almacenado'] : '';
        $entidadId = isset($archivo['id_entidad']) ? (int)$archivo['id_entidad'] : 0;
        $createdAt = isset($archivo['created_at']) ? (string)$archivo['created_at'] : '';
        $modulo = isset($archivo['modulo']) ? (string)$archivo['modulo'] : '';
        $submodulo = isset($archivo['submodulo']) ? (string)$archivo['submodulo'] : '';
        $candidates = [];
        if ($relative !== '') {
            $candidates[] = $relative;
            if ($nombre !== '' && substr($relative, -strlen($nombre)) !== $nombre) {
                $candidates[] = rtrim($relative, '/') . '/' . $nombre;
            }
        }
        $timestamp = $createdAt !== '' ? strtotime($createdAt) : false;
        $year = $timestamp !== false ? date('Y', $timestamp) : '';
        $month = $timestamp !== false ? date('m', $timestamp) : '';
        if ($modulo !== '' && $submodulo !== '' && $nombre !== '') {
            if ($year !== '' && $month !== '' && $entidadId > 0) {
                $candidates[] = $modulo . '/' . $submodulo . '/' . $year . '/' . $month . '/' . $entidadId . '/' . $nombre;
            }
            if ($year !== '' && $month !== '') {
                $candidates[] = $modulo . '/' . $submodulo . '/' . $year . '/' . $month . '/' . $nombre;
            }
            if ($entidadId > 0) {
                $candidates[] = $modulo . '/' . $submodulo . '/' . $entidadId . '/' . $nombre;
            }
            $candidates[] = $modulo . '/' . $submodulo . '/' . $nombre;
        }
        if ($nombre !== '') {
            if ($year !== '' && $month !== '' && $entidadId > 0) {
                $candidates[] = 'contratos/' . $year . '/' . $month . '/' . $entidadId . '/' . $nombre;
            }
            if ($entidadId > 0) {
                $candidates[] = 'contratos/' . $entidadId . '/' . $nombre;
            }
            $candidates[] = 'contratos/' . $nombre;
        }
        foreach ($candidates as $candidate) {
            $candidate = ltrim($candidate, '/');
            $fullPath = $storagePath . '/' . $candidate;
            if (is_file($fullPath)) {
                return ['full' => $fullPath, 'relative' => $candidate];
            }
            $gzPath = $fullPath . '.gz';
            if (is_file($gzPath)) {
                return ['full' => $gzPath, 'relative' => $candidate . '.gz'];
            }
        }
        return null;
    }
    private function canAccessContrato(array $ticket): bool
    {
        $role = strtolower((string)($_SESSION['auth']['role'] ?? ''));
        if (in_array($role, ['administrador', 'superusuario', 'gerencia'], true)) {
            return true;
        }
        if ($role === $this->moduleKeyFromRoute()) {
            return true;
        }
        $responsableId = isset($ticket['responsable_id']) ? (int)$ticket['responsable_id'] : 0;
        $reportaId = isset($ticket['id_usuario_reporta']) ? (int)$ticket['id_usuario_reporta'] : 0;
        $current = $this->currentUserId();
        return ($responsableId > 0 && $responsableId === $current) || ($reportaId > 0 && $reportaId === $current);
    }
    private function parseTicketInput(array $input): array
    {
        $origen = self::ORIGEN;
        $data = [
            'asunto' => trim((string)($input['asunto'] ?? '')),
            'descripcion' => trim((string)($input['descripcion'] ?? '')),
            'categoria' => trim((string)($input['categoria'] ?? '')),
            'prioridad' => trim((string)($input['prioridad'] ?? '')),
            'estado' => trim((string)($input['estado'] ?? '')),
            'observaciones' => trim((string)($input['observaciones'] ?? '')),
            'id_cooperativa' => isset($input['id_cooperativa']) && $input['id_cooperativa'] !== ''
                ? (int)$input['id_cooperativa']
                : 0,
            'id_usuario_reporta' => isset($input['id_usuario_reporta']) && $input['id_usuario_reporta'] !== ''
                ? (int)$input['id_usuario_reporta']
                : 0,
            'responsable_id' => isset($input['responsable_id']) && $input['responsable_id'] !== ''
                ? (int)$input['responsable_id']
                : null,
            'fecha_apertura' => trim((string)($input['fecha_apertura'] ?? '')),
            'fecha_cierre' => trim((string)($input['fecha_cierre'] ?? '')),
        ];
        $prioridadMap = [
            'Baja' => 'Bajo',
            'Media' => 'Medio',
            'Alta' => 'Alto',
            'Prioritaria' => 'Crítico',
        ];
        if (isset($prioridadMap[$data['prioridad']])) {
            $data['prioridad'] = $prioridadMap[$data['prioridad']];
        }
        $estadoMap = [
            'Registrado' => 'Nuevo',
            'En gestión' => 'En progreso',
            'En ejecución' => 'En progreso',
            'Finalizado' => 'Cerrado',
            'No aprobado' => 'Rechazado',
        ];
        if (isset($estadoMap[$data['estado']])) {
            $data['estado'] = $estadoMap[$data['estado']];
        }
        if ($data['fecha_apertura'] === '') {
            $data['fecha_apertura'] = date('Y-m-d H:i:s');
        } else {
            $timestamp = strtotime($data['fecha_apertura']);
            if ($timestamp !== false) {
                $data['fecha_apertura'] = date('Y-m-d H:i:s', $timestamp);
            }
        }
        if ($data['fecha_cierre'] === '') {
            $data['fecha_cierre'] = null;
        } else {
            $timestamp = strtotime($data['fecha_cierre']);
            if ($timestamp !== false) {
                $data['fecha_cierre'] = date('Y-m-d H:i:s', $timestamp);
            }
        }
        $errors = [];
        if ($data['asunto'] === '') {
            $errors[] = 'Ingresa el asunto de la gestión.';
        }
        if ($data['categoria'] === '') {
            $errors[] = 'Selecciona el tipo de solicitud.';
        }
        if ($data['prioridad'] === '') {
            $errors[] = 'Selecciona la prioridad.';
        }
        if ($data['estado'] === '') {
            $errors[] = 'Selecciona el estado.';
        }
        if ($data['fecha_cierre'] !== null && strtotime($data['fecha_apertura']) !== false && strtotime($data['fecha_cierre']) !== false) {
            if (strtotime($data['fecha_cierre']) < strtotime($data['fecha_apertura'])) {
                $errors[] = 'La fecha de cierre debe ser posterior a la fecha de apertura.';
            }
        }
        return [
            'origen' => $origen,
            'data' => $data,
            'errors' => $errors,
        ];
    }
    private function parseRecordatorioFecha($value): ?string
    {
        if ($value === null) {
            return null;
        }
        $value = trim((string)$value);
        if ($value === '') {
            return null;
        }
        $value = str_replace('T', ' ', $value);
        $dt = \DateTimeImmutable::createFromFormat('Y-m-d H:i', $value);
        if ($dt instanceof \DateTimeImmutable) {
            return $dt->format('Y-m-d H:i:s');
        }
        $dt = \DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $value);
        if ($dt instanceof \DateTimeImmutable) {
            return $dt->format('Y-m-d H:i:s');
        }
        $dt = \DateTimeImmutable::createFromFormat('Y-m-d', $value);
        if ($dt instanceof \DateTimeImmutable) {
            return $dt->format('Y-m-d') . ' 09:00:00';
        }
        return null;
    }
    public function delete(): void
    {
        $id = (int)($_POST['id'] ?? 0);
        if ($id < 1) {
            redirect($this->getModuleRoute() . '/gestion');
            return;
        }
        $ticket = $this->repo->find($id);
        if ($ticket === null) {
            $this->setToast('error', 'Gestión no encontrada.');
            redirect($this->getModuleRoute() . '/gestion');
            return;
        }
        $prospectoId = isset($ticket['prospecto_id']) ? (int)$ticket['prospecto_id'] : 0;
        try {
            $this->repo->delete($id);
            if ($prospectoId > 0) {
                $this->prospectos->delete($prospectoId);
            }
            $this->setToast('success', 'Prospecto eliminado correctamente.');
        } catch (RuntimeException $e) {
            $this->setToast('error', $e->getMessage());
        }
        redirect($this->getModuleRoute() . '/gestion');
    }
    public function downloadHistorial($id): void
    {
        $id = (int)$id;
        if ($id < 1) {
            http_response_code(404);
            echo 'Documento no encontrado.';
            return;
        }
        $historialRepo = new ProspectoHistorialRepository();
        $historial = $historialRepo->find($id);
        if ($historial === null || empty($historial['archivo_path'])) {
            http_response_code(404);
            echo 'Documento no encontrado.';
            return;
        }
        $storagePath = rtrim(dirname(__DIR__, 3) . '/storage', '/');
        $fullPath = $storagePath . '/' . ltrim($historial['archivo_path'], '/');
        if (!is_file($fullPath)) {
            http_response_code(404);
            echo 'El archivo no existe en el servidor.';
            return;
        }
        $filename = $historial['archivo_nombre'] ?? basename($fullPath);
        $extension = strtolower(pathinfo($fullPath, PATHINFO_EXTENSION));
        $contentType = 'application/octet-stream';
        if ($extension === 'doc') {
            $contentType = 'application/msword';
        } elseif ($extension === 'html') {
            $contentType = 'text/html';
        } elseif ($extension === 'pdf') {
            $contentType = 'application/pdf';
        }
        header('Content-Type: ' . $contentType);
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . filesize($fullPath));
        header('Cache-Control: no-store, no-cache, must-revalidate');
        readfile($fullPath);
        exit;
    }
}