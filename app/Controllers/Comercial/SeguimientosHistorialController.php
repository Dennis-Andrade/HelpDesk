<?php
declare(strict_types=1);
namespace App\Controllers\Comercial;
use App\Repositories\Comercial\SeguimientoRepository;
use App\Repositories\Comercial\TicketRepository;
use App\Repositories\Comercial\EntidadRepository;
use App\Repositories\Comercial\ProspectoRepository;
use function redirect;
use function view;
final class SeguimientosHistorialController
{
    private SeguimientoRepository $seguimientos;
    private TicketRepository $tickets;
    private EntidadRepository $entidades;
    private ProspectoRepository $prospectos;
    public function __construct(
        ?SeguimientoRepository $seguimientos = null,
        ?TicketRepository $tickets = null,
        ?EntidadRepository $entidades = null,
        ?ProspectoRepository $prospectos = null
    ) {
        $this->seguimientos = $seguimientos ?? new SeguimientoRepository();
        $this->tickets = $tickets ?? new TicketRepository();
        $this->entidades = $entidades ?? new EntidadRepository();
        $this->prospectos = $prospectos ?? new ProspectoRepository();
    }
    public function index(): void
    {
        $filters = is_array($_GET) ? $_GET : [];
        $fechaSeleccionada = isset($filters['fecha']) && $filters['fecha'] !== ''
            ? trim((string)$filters['fecha'])
            : date('Y-m-d');
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaSeleccionada)) {
            $fechaSeleccionada = date('Y-m-d');
        }
        if (isset($filters['q'])) {
            $term = trim((string)$filters['q']);
            if (mb_strlen($term) < 3) {
                unset($filters['q']);
            } else {
                $filters['q'] = $term;
            }
        }
        $filtrosQuery = $filters;
        $filtrosQuery['fecha'] = $fechaSeleccionada;
        $items = $this->obtenerSeguimientosPorFecha($filtrosQuery);
        $items = $this->enriquecerItems($items);
        $fechasDisponibles = $this->obtenerFechasConSeguimientos($filters);
        $fechaAnterior = $this->obtenerFechaAnterior($fechaSeleccionada, $fechasDisponibles);
        $fechaSiguiente = $this->obtenerFechaSiguiente($fechaSeleccionada, $fechasDisponibles);
        $servicios = $this->entidades->servicios();
        view('comercial/seguimientos-historial/index', [
            'layout' => 'layout_with_topbar',
            'title' => 'Historial de Seguimientos',
            'items' => $items,
            'fechaSeleccionada' => $fechaSeleccionada,
            'fechaAnterior' => $fechaAnterior,
            'fechaSiguiente' => $fechaSiguiente,
            'fechasDisponibles' => $fechasDisponibles,
            'filters' => $filters,
            'responsables' => $this->tickets->listadoUsuarios(),
            'tipos' => $this->seguimientos->catalogoTipos(),
            'canales' => $this->seguimientos->catalogoCanales(),
            'servicios' => $servicios,
            'toast' => $this->consumeToast(),
            'extraStyles' => [],
            'extraScripts' => [],
        ]);
    }
    private function obtenerSeguimientosPorFecha(array $filters): array
    {
        $result = $this->seguimientos->paginate($filters, 1, 500);
        return $result['items'] ?? [];
    }
    private function enriquecerItems(array $items): array
    {
        $serviciosCatalogo = $this->entidades->servicios();
        $serviciosMap = [];
        foreach ($serviciosCatalogo as $srv) {
            $id = (int)($srv['id_servicio'] ?? 0);
            $nombre = (string)($srv['nombre_servicio'] ?? '');
            if ($id > 0) {
                $serviciosMap[$id] = $nombre;
            }
        }
        $enriched = [];
        foreach ($items as $item) {
            $ticketId = (int)($item['ticket_id'] ?? 0);
            if ($ticketId > 0) {
                $ticket = $this->tickets->find($ticketId);
                if ($ticket) {
                    $item['ticket_data'] = $ticket;
                    $prospectoId = (int)($ticket['prospecto_id'] ?? 0);
                    if ($prospectoId > 0) {
                        $prospecto = $this->prospectos->find($prospectoId);
                        if ($prospecto) {
                            $item['prospecto_data'] = $prospecto;
                            $productosIds = $prospecto['productos_ofertados'] ?? [];
                            if (!is_array($productosIds)) {
                                $productosIds = [];
                            }
                            $serviciosConPrecio = [];
                            foreach ($productosIds as $srvId) {
                                $srvId = (int)$srvId;
                                $nombre = $serviciosMap[$srvId] ?? 'Servicio ' . $srvId;
                                $precio = $this->obtenerPrecioServicio($nombre, $prospecto);
                                $serviciosConPrecio[] = [
                                    'id' => $srvId,
                                    'nombre' => $nombre,
                                    'precio' => $precio,
                                ];
                            }
                            $item['servicios_ofertados'] = $serviciosConPrecio;
                            $item['valor_propuesta'] = $prospecto['valor_propuesta'] ?? null;
                            $item['precio_venta'] = $prospecto['precio_venta'] ?? null;
                            $item['total_propuesta'] = $prospecto['total_propuesta'] ?? null;
                            $item['propuesta_periodo'] = $prospecto['propuesta_periodo'] ?? 'mensual';
                        }
                    }
                }
            }
            $enriched[] = $item;
        }
        return $enriched;
    }
    private function obtenerPrecioServicio(string $nombre, array $prospecto): ?float
    {
        $norm = strtolower(trim($nombre));
        if ($norm === '') {
            return null;
        }
        $valor = null;
        if (strpos($norm, 'matrix') !== false) {
            $valor = $prospecto['matrix_precio'] ?? null;
        } elseif (strpos($norm, 'providencias') !== false || $norm === 'pj') {
            $valor = $prospecto['pj_precio'] ?? null;
        } elseif (strpos($norm, 'sic') !== false || strpos($norm, 'sistema de información') !== false) {
            $licPago = isset($prospecto['sic_licencias_pago']) ? (int)$prospecto['sic_licencias_pago'] : 0;
            $precioLic = isset($prospecto['sic_licencias_pago_precio']) ? (float)$prospecto['sic_licencias_pago_precio'] : 0.0;
            $core = isset($prospecto['sic_core_precio']) ? (float)$prospecto['sic_core_precio'] : 0.0;
            $calc = ($licPago * $precioLic) + $core;
            $valor = $calc > 0 ? $calc : null;
        } elseif (strpos($norm, 'sispla') !== false) {
            $valor = $prospecto['sispla_precio'] ?? null;
        } elseif (strpos($norm, 'core') !== false) {
            $valor = $prospecto['corefin_precio'] ?? null;
        } elseif (strpos($norm, 'riesgo') !== false) {
            $valor = $prospecto['riesgos_precio'] ?? null;
        } elseif (strpos($norm, 'protec') !== false) {
            $valor = $prospecto['protecdatos_precio'] ?? null;
        }
        if ($valor === null || $valor === '') {
            return null;
        }
        $num = (float)$valor;
        return $num > 0 ? $num : null;
    }
    private function obtenerFechasConSeguimientos(array $filters): array
    {
        return $this->seguimientos->fechasConSeguimientos($filters);
    }
    private function obtenerFechaAnterior(string $fechaActual, array $fechasDisponibles): ?string
    {
        foreach ($fechasDisponibles as $fecha) {
            if ($fecha < $fechaActual) {
                return $fecha;
            }
        }
        return null;
    }
    private function obtenerFechaSiguiente(string $fechaActual, array $fechasDisponibles): ?string
    {
        $reversed = array_reverse($fechasDisponibles);
        foreach ($reversed as $fecha) {
            if ($fecha > $fechaActual) {
                return $fecha;
            }
        }
        return null;
    }
    public function show(int $id): void
    {
        header('Content-Type: application/json; charset=UTF-8');
        $id = (int)$id;
        if ($id < 1) {
            http_response_code(400);
            echo json_encode(['ok' => false, 'errors' => ['ID inválido']], JSON_UNESCAPED_UNICODE);
            return;
        }
        $item = $this->seguimientos->findById($id);
        if ($item === null) {
            http_response_code(404);
            echo json_encode(['ok' => false, 'errors' => ['Seguimiento no encontrado']], JSON_UNESCAPED_UNICODE);
            return;
        }
        echo json_encode(['ok' => true, 'item' => $item], JSON_UNESCAPED_UNICODE);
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