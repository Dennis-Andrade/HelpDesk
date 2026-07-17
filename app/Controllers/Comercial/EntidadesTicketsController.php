<?php
declare(strict_types=1);
namespace App\Controllers\Comercial;
use App\Controllers\Shared\BaseTicketController;
use App\Repositories\Comercial\SeguimientoRepository;
use App\Repositories\Comercial\TicketRepository;
use App\Repositories\Comercial\ProspectoHistorialRepository;
use App\Services\Comercial\TicketExportService;
use App\Services\Shared\Pagination;
use RuntimeException;
use function redirect;
use function view;
final class EntidadesTicketsController extends BaseTicketController
{
    private const DEPARTAMENTO_ID = 1;
    private const ORIGEN = 'entidad';
    private const PROSPECTOS_ROUTE = '/comercial/gestion';
    private const CATEGORIAS = [
        'Revisión de contrato',
        'Cambio de servicio',
        'Actualización de datos',
        'Renovación de contrato',
    ];
    public function __construct(
        ?TicketRepository $repo = null,
        ?TicketExportService $exporter = null,
        ?SeguimientoRepository $seguimientos = null
    ) {
        $this->repo = $repo ?? new TicketRepository();
        $this->exporter = $exporter ?? new TicketExportService($this->repo);
        $this->seguimientos = $seguimientos ?? new SeguimientoRepository();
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
            'categorias' => self::CATEGORIAS,
            'cooperativas' => $this->repo->listadoCooperativas(),
            'prospectos' => [],
            'responsables' => $this->repo->listadoUsuarios(),
            'reportantes' => $this->repo->listadoUsuarios(),
            'prioridades' => $this->repo->catalogoPrioridades(),
            'estados' => $this->repo->catalogoEstados(),
            'departamentos' => $this->repo->listadoDepartamentos(),
            'tiposDepartamento' => $this->repo->tiposPorDepartamento(),
            'departamentoId' => $this->getDepartamentoId(),
            'toast' => $this->consumeToast(),
            'basePath' => $this->getModuleRoute() . '/tickets',
            'mode' => self::ORIGEN,
            'extraStyles' => [],
            'extraScripts' => [],
        ]);
    }
    public function createForm(): void
    {
        $crumbs = \App\Services\Shared\Breadcrumbs::make([
            ['href' => $this->getModuleRoute(), 'label' => $this->getModuleName()],
            ['href' => $this->getModuleRoute() . '/tickets', 'label' => $this->getTitlePlural()],
            ['label' => 'Nuevo ticket'],
        ]);
        view($this->getViewPath() . '/create', [
            'layout' => 'layout_with_topbar',
            'title' => 'Nueva ' . $this->getTitleSingular(),
            'crumbs' => $crumbs,
            'categorias' => self::CATEGORIAS,
            'cooperativas' => $this->repo->listadoCooperativas(),
            'responsables' => $this->repo->listadoUsuarios(),
            'reportantes' => $this->repo->listadoUsuarios(),
            'prioridades' => $this->repo->catalogoPrioridades(),
            'estados' => $this->repo->catalogoEstados(),
            'departamentos' => $this->repo->listadoDepartamentos(),
            'tiposDepartamento' => $this->repo->tiposPorDepartamento(),
            'toast' => $this->consumeToast(),
            'action' => $this->getModuleRoute() . '/tickets',
            'basePath' => $this->getModuleRoute() . '/tickets',
            'mode' => self::ORIGEN,
            'extraStyles' => [],
            'extraScripts' => [],
        ]);
    }
    public function show(): void
    {
        $id = (int)($_GET['id'] ?? 0);
        if ($id < 1) {
            redirect($this->getModuleRoute() . '/tickets');
            return;
        }
        $ticket = $this->repo->find($id);
        if ($ticket === null) {
            $this->setToast('error', 'Ticket no encontrado.');
            redirect($this->getModuleRoute() . '/tickets');
            return;
        }
        if (!$this->canAccessTicket($ticket)) {
            $this->setToast('error', 'Acceso denegado.');
            redirect($this->getModuleRoute() . '/tickets');
            return;
        }
        $crumbs = \App\Services\Shared\Breadcrumbs::make([
            ['href' => $this->getModuleRoute(), 'label' => $this->getModuleName()],
            ['href' => $this->getModuleRoute() . '/tickets', 'label' => $this->getTitlePlural()],
            ['label' => 'Detalle'],
        ]);
        try {
            $historial = $this->seguimientos !== null ? $this->seguimientos->listadoPorTicket($id) : [];
        } catch (RuntimeException $e) {
            $historial = [];
            $this->setToast('error', 'No se pudo cargar el historial del ticket.');
        }
        $prospectoHistorial = [];
        try {
            $historialRepo = new ProspectoHistorialRepository();
            $prospectoHistorial = $historialRepo->listarPorTicket($id);
        } catch (RuntimeException $e) {
            $prospectoHistorial = [];
        }
        view($this->getViewPath() . '/show', [
            'layout' => 'layout_with_topbar',
            'title' => 'Seguimiento del ticket',
            'crumbs' => $crumbs,
            'ticket' => $ticket,
            'historial' => $historial,
            'responsables' => $this->repo->listadoUsuarios(),
            'seguimientoTipos' => $this->seguimientos !== null ? $this->seguimientos->catalogoTipos() : [],
            'redirectTo' => $this->getModuleRoute() . '/tickets/ver?id=' . $id,
            'basePath' => $this->getModuleRoute() . '/tickets',
            'toast' => $this->consumeToast(),
            'currentUserId' => $this->currentUserId(),
            'departamentoId' => $this->getDepartamentoId(),
            'departamentos' => $this->repo->listadoDepartamentos(),
            'prospectoHistorial' => $prospectoHistorial,
            'extraStyles' => [],
            'extraScripts' => [],
        ]);
    }
    public function editForm(): void
    {
        $id = (int)($_GET['id'] ?? 0);
        if ($id < 1) {
            redirect($this->getModuleRoute() . '/tickets');
            return;
        }
        $ticket = $this->repo->find($id);
        if ($ticket === null) {
            $this->setToast('error', 'Ticket no encontrado.');
            redirect($this->getModuleRoute() . '/tickets');
            return;
        }
        if (!empty($ticket['prospecto_id'])) {
            redirect(self::PROSPECTOS_ROUTE);
            return;
        }
        $crumbs = \App\Services\Shared\Breadcrumbs::make([
            ['href' => $this->getModuleRoute(), 'label' => $this->getModuleName()],
            ['href' => $this->getModuleRoute() . '/tickets', 'label' => $this->getTitlePlural()],
            ['label' => 'Editar ticket'],
        ]);
        view($this->getViewPath() . '/edit', [
            'layout' => 'layout_with_topbar',
            'title' => 'Editar ' . $this->getTitleSingular(),
            'crumbs' => $crumbs,
            'item' => $ticket,
            'categorias' => self::CATEGORIAS,
            'cooperativas' => $this->repo->listadoCooperativas(),
            'responsables' => $this->repo->listadoUsuarios(),
            'reportantes' => $this->repo->listadoUsuarios(),
            'prioridades' => $this->repo->catalogoPrioridades(),
            'estados' => $this->repo->catalogoEstados(),
            'departamentos' => $this->repo->listadoDepartamentos(),
            'tiposDepartamento' => $this->repo->tiposPorDepartamento(),
            'toast' => $this->consumeToast(),
            'action' => $this->getModuleRoute() . '/tickets/' . $id,
            'basePath' => $this->getModuleRoute() . '/tickets',
            'mode' => self::ORIGEN,
            'extraStyles' => [],
            'extraScripts' => [],
        ]);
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
            redirect($this->getModuleRoute() . '/tickets');
            return;
        }
        if ($result === null) {
            $this->setToast('error', 'No se pudo generar la exportación.');
            redirect($this->getModuleRoute() . '/tickets');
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
        return '/comercial/gestiones-entidades';
    }
    protected function getViewPath(): string
    {
        return 'comercial/tickets';
    }
    protected function getTitleSingular(): string
    {
        return 'Gestión de Entidad';
    }
    protected function getTitlePlural(): string
    {
        return 'Gestiones Entidades';
    }
    protected function getDepartamentoId(): int
    {
        return self::DEPARTAMENTO_ID;
    }
    protected function moduleKeyFromRoute(): string
    {
        return 'comercial';
    }
}