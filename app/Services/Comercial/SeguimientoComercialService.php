<?php
declare(strict_types=1);
namespace App\Services\Comercial;
use App\Repositories\Comercial\SeguimientoRepository;
use App\Repositories\Comercial\TicketRepository;
use App\Repositories\Comercial\ProspectoRepository;
use App\Repositories\Comercial\ProspectoHistorialRepository;
use App\Repositories\Comercial\EntidadRepository;
use App\Repositories\Comercial\AlertaComercialRepository;
use App\Repositories\Shared\NotificacionesRepository;
use App\Services\Shared\FileService;
use App\Services\Shared\ValidationService;
use RuntimeException;
final class SeguimientoComercialService
{
    private SeguimientoRepository $seguimientos;
    private TicketRepository $tickets;
    private ProspectoRepository $prospectos;
    private ProspectoEstadoService $estadoService;
    private FileService $files;
    private ProspectoHistorialRepository $historial;
    private ProspectoHistorialDocService $historialDocService;
    private EntidadRepository $entidades;
    private BitacoraService $bitacora;
    private AlertaComercialRepository $alertas;
    private NotificacionesRepository $notificaciones;
    public function __construct(
        ?SeguimientoRepository $seguimientos = null,
        ?TicketRepository $tickets = null,
        ?ProspectoRepository $prospectos = null,
        ?ProspectoEstadoService $estadoService = null,
        ?FileService $files = null,
        ?ProspectoHistorialRepository $historial = null,
        ?ProspectoHistorialDocService $historialDocService = null,
        ?EntidadRepository $entidades = null,
        ?BitacoraService $bitacora = null,
        ?AlertaComercialRepository $alertas = null,
        ?NotificacionesRepository $notificaciones = null
    ) {
        $this->seguimientos = $seguimientos ?? new SeguimientoRepository();
        $this->tickets = $tickets ?? new TicketRepository();
        $this->prospectos = $prospectos ?? new ProspectoRepository();
        $this->estadoService = $estadoService ?? new ProspectoEstadoService($this->prospectos, $this->tickets);
        $this->files = $files ?? new FileService();
        $this->historial = $historial ?? new ProspectoHistorialRepository();
        $this->historialDocService = $historialDocService ?? new ProspectoHistorialDocService();
        $this->entidades = $entidades ?? new EntidadRepository();
        $this->bitacora = $bitacora ?? new BitacoraService();
        $this->alertas = $alertas ?? new AlertaComercialRepository();
        $this->notificaciones = $notificaciones ?? new NotificacionesRepository();
    }
    public function crear(array $input, array $files, int $userId): array
    {
        $errors = [];
        $ticketId = (int)($input['ticket_id'] ?? 0);
        if ($ticketId <= 0) {
            $errors[] = 'El ticket es obligatorio.';
        }
        $titulo = trim((string)($input['titulo'] ?? ''));
        if ($titulo === '' || mb_strlen($titulo) > 150) {
            $errors[] = 'El título es obligatorio (máximo 150 caracteres).';
        }
        $tipo = trim((string)($input['tipo'] ?? ''));
        if (!in_array($tipo, ['Propuesta', 'Contrato'], true)) {
            $errors[] = 'Selecciona el tipo de gestión.';
        }
        $estadoGestion = $this->normalizarEstadoGestion($tipo, (string)($input['estado_gestion'] ?? ''));
        if ($estadoGestion === null) {
            $errors[] = 'Selecciona el estado de gestión.';
        }
        $recordatorioFecha = $this->parseRecordatorioFecha($input['recordatorio_fecha'] ?? null);
        $recordatorioDetalle = trim((string)($input['recordatorio_detalle'] ?? ''));
        $fecha = $this->normalizarFecha((string)($input['fecha_inicio'] ?? $input['fecha'] ?? ''));
        if ($fecha === null) {
            $errors[] = 'La fecha del seguimiento es inválida.';
        }
        $fechaRegistro = $fecha !== null ? $this->fechaConHora($fecha) : null;
        $observaciones = trim((string)($input['observaciones'] ?? ''));
        if ($errors) {
            return ['ok' => false, 'errors' => $errors];
        }
        $ticket = $this->tickets->find($ticketId);
        if ($ticket === null) {
            return ['ok' => false, 'errors' => ['Ticket no encontrado.']];
        }
        if ($tipo === 'Contrato' && $estadoGestion === 'Cerrado') {
            $prospectoId = isset($ticket['prospecto_id']) ? (int)$ticket['prospecto_id'] : 0;
            if ($prospectoId > 0) {
                $prospecto = $this->prospectos->find($prospectoId);
                if ($prospecto !== null) {
                    $validation = $this->validarProspectoParaCierre($prospecto);
                    if ($validation !== null) {
                        return [
                            'ok' => false,
                            'errors' => [$validation],
                            'redirect' => '/comercial/gestion/editar?id=' . $ticketId,
                        ];
                    }
                }
            }
        }
        $cooperativaId = isset($ticket['id_cooperativa']) && (int)$ticket['id_cooperativa'] > 0 ? (int)$ticket['id_cooperativa'] : null;
        $responsableId = isset($input['responsable_id']) && (int)$input['responsable_id'] > 0 ? (int)$input['responsable_id'] : $userId;
        $esFinal = in_array($estadoGestion, ['Aprobada', 'Rechazada', 'Cerrado', 'Cancelado'], true);
        $fechaFin = $esFinal ? $fecha : null;
        $datosTicketExtra = $ticket;
        $esCierreContratoTemp = ($tipo === 'Contrato' && $estadoGestion === 'Cerrado');
        if ($esCierreContratoTemp) {
            $tipoContrato = $this->parseString($input['tipo_contrato'] ?? null);
            $fechaSuscripcion = $this->parseString($input['fecha_suscripcion'] ?? null);
            if ($tipoContrato !== null) {
                $datosTicketExtra['tipo_contrato'] = $tipoContrato;
            }
            if ($fechaSuscripcion !== null) {
                $datosTicketExtra['fecha_suscripcion'] = $fechaSuscripcion;
            }
        }
        $data = [
            'id_cooperativa' => $cooperativaId,
            'fecha_inicio' => $fecha,
            'fecha_fin' => $fechaFin,
            'tipo' => $tipo,
            'canal' => null,
            'descripcion' => $observaciones,
            'observaciones' => null,
            'responsable_id' => $responsableId,
            'ticket_id' => $ticketId,
            'id_contacto' => null,
            'creado_por' => $userId,
            'titulo' => $titulo,
            'estado_gestion' => $estadoGestion,
            'datos_ticket' => json_encode($datosTicketExtra, JSON_UNESCAPED_UNICODE),
        ];
        $seguimientoId = 0;
        try {
            $seguimientoId = $this->seguimientos->create($data);
        } catch (RuntimeException $e) {
            return ['ok' => false, 'errors' => [$e->getMessage()]];
        }
        $entidadNombre = $ticket['cooperativa'] ?? null;
        $this->bitacora->seguimientoCreado($ticketId, $tipo, $estadoGestion, $entidadNombre, $userId);
        $archivoErrores = [];
        $adjuntos = $this->normalizarArchivos($files);
        $primerArchivo = null;
        foreach ($adjuntos as $archivo) {
            try {
                $resultado = $this->files->guardar(
                    $archivo,
                    'comercial',
                    'seguimientos',
                    'comercial_seguimiento',
                    $seguimientoId,
                    $userId
                );
                if ($primerArchivo === null && isset($resultado['ruta_relativa'])) {
                    $primerArchivo = [
                        'ruta' => $resultado['ruta_relativa'],
                        'nombre' => $archivo['name'] ?? null,
                        'tipo' => $archivo['type'] ?? null,
                    ];
                }
            } catch (RuntimeException $e) {
                $archivoErrores[] = $e->getMessage();
            }
        }
        if ($primerArchivo !== null) {
            $this->seguimientos->actualizarArchivoPrincipal(
                $seguimientoId,
                $primerArchivo['ruta'],
                $primerArchivo['nombre'],
                $primerArchivo['tipo']
            );
        }
        $adjuntosContrato = $this->normalizarLista($files['adjuntos_contrato'] ?? []);
        foreach ($adjuntosContrato as $archivo) {
            try {
                $this->files->guardar(
                    $archivo,
                    'comercial',
                    'contratos',
                    'comercial_ticket',
                    $ticketId,
                    $userId
                );
            } catch (RuntimeException $e) {
                $archivoErrores[] = $e->getMessage();
            }
        }
        $prospectoId = isset($ticket['prospecto_id']) ? (int)$ticket['prospecto_id'] : 0;
        $esProceso = ($tipo === 'Propuesta' && $estadoGestion === 'En evaluación')
            || ($tipo === 'Contrato' && $estadoGestion === 'En negociación');
        $esCierreContrato = ($tipo === 'Contrato' && $estadoGestion === 'Cerrado');
        $esFinal = in_array($estadoGestion, ['Aprobada', 'Rechazada', 'Cerrado', 'Cancelado'], true);
        $propuestaData = $this->extraerPropuesta($input);
        if ($propuestaData['valor_propuesta'] !== null && $propuestaData['precio_venta'] === null) {
            $propuestaData['precio_venta'] = $propuestaData['valor_propuesta'];
        }
        if ($prospectoId > 0 && $this->tieneDatosPropuesta($propuestaData)) {
            $prospectoActual = $this->prospectos->find($prospectoId);
            $propuestaData = $this->mergePropuesta(is_array($prospectoActual) ? $prospectoActual : [], $propuestaData);
            $this->prospectos->actualizarPropuesta($prospectoId, $propuestaData, $userId);
        }
        if ($esCierreContrato && $prospectoId > 0) {
            $this->actualizarRepresentanteLegal($prospectoId, $input, $userId);
        }
        if ($esFinal) {
            $this->limpiarRecordatorios($ticketId, $prospectoId, $userId);
        } elseif ($esProceso && $recordatorioFecha !== null) {
            $this->limpiarRecordatorios($ticketId, $prospectoId, $userId);
            $this->crearRecordatorio($seguimientoId, $prospectoId, $recordatorioFecha, $recordatorioDetalle, $tipo, $ticket, $userId);
        }
        if ($prospectoId > 0) {
            $prospecto = $this->prospectos->find($prospectoId);
            try {
                $historialId = $this->historial->crear([
                    'prospecto_id' => $prospectoId,
                    'ticket_id' => $ticketId,
                    'seguimiento_id' => $seguimientoId,
                    'tipo_registro' => 'seguimiento',
                    'estado_prospecto' => $ticket['estado'] ?? null,
                    'categoria' => $tipo,
                    'estado_gestion' => $estadoGestion,
                    'valor_propuesta' => $prospecto['valor_propuesta'] ?? $propuestaData['valor_propuesta'],
                    'precio_venta' => $prospecto['precio_venta'] ?? $propuestaData['precio_venta'],
                    'total_propuesta' => $prospecto['total_propuesta'] ?? $propuestaData['total_propuesta'],
                    'observaciones' => $observaciones,
                    'fecha_registro' => $fechaRegistro,
                    'creado_por' => $userId,
                ]);
                if ($historialId > 0 && $prospecto !== null) {
                    try {
                        $serviciosCatalogo = $this->entidades->servicios();
                        $fileRepo = new \App\Repositories\Shared\FileRepository();
                        $adjuntosTicket = $fileRepo->buscarPorEntidad('comercial_ticket', $ticketId);
                        $docResult = $this->historialDocService->generarDocumento(
                            $prospecto,
                            $serviciosCatalogo,
                            $tipo,
                            $estadoGestion,
                            $historialId,
                            $userId,
                            $adjuntosTicket
                        );
                        $this->historial->actualizarArchivo(
                            $historialId,
                            $docResult['archivo_path'],
                            $docResult['archivo_nombre']
                        );
                    } catch (RuntimeException $e) {
                    }
                }
            } catch (RuntimeException $e) {
            }
        }
        $mensajeExtra = null;
        $errorEstado = null;
        try {
            $estadoResult = $this->estadoService->aplicarDesdeSeguimiento($datosTicketExtra, $tipo, $estadoGestion, $userId);
            $mensajeExtra = $estadoResult['message'] ?? null;
        } catch (RuntimeException $e) {
            $errorEstado = $e->getMessage();
            $archivoErrores[] = $errorEstado;
        }
        $mensajes = [];
        if ($mensajeExtra) {
            $mensajes[] = $mensajeExtra;
        }
        if ($archivoErrores) {
            $mensajes[] = implode(' ', $archivoErrores);
        }
        return [
            'ok' => true,
            'id' => $seguimientoId,
            'message' => $mensajes ? implode(' ', $mensajes) : null,
        ];
    }
    private function normalizarFecha(string $value): ?string
    {
        $value = trim($value);
        if ($value === '') {
            $value = date('Y-m-d');
        }
        $dt = \DateTimeImmutable::createFromFormat('Y-m-d', $value);
        if ($dt instanceof \DateTimeImmutable) {
            return $dt->format('Y-m-d');
        }
        return null;
    }
    private function validarProspectoParaCierre(array $prospecto): ?string
    {
        $validator = new ValidationService();
        $res = $validator->validarProspecto($prospecto);
        if ($res['ok']) {
            return null;
        }
        $labels = $this->labelsErroresProspecto($res['errors'] ?? []);
        if ($labels) {
            return 'Completa los datos del prospecto: ' . implode(', ', $labels) . '.';
        }
        return 'Completa los datos del prospecto antes de cerrar el contrato.';
    }
    private function labelsErroresProspecto(array $errors): array
    {
        $map = [
            'ruc' => 'RUC',
            'telefono_fijo' => 'Teléfono fijo',
            'telefono_movil' => 'Celular',
            'correo_empresarial' => 'Correo empresarial',
            'provincia_id' => 'Provincia',
            'canton_id' => 'Cantón',
            'representante_legal_nombre' => 'Representante legal',
            'representante_legal_cedula' => 'Cédula representante',
            'representante_legal_celular' => 'Celular representante',
            'representante_legal_correo' => 'Correo representante',
        ];
        $labels = [];
        foreach ($map as $key => $label) {
            if (array_key_exists($key, $errors)) {
                $labels[] = $label;
            }
        }
        return $labels;
    }
    private function fechaConHora(string $fecha): string
    {
        $fecha = trim($fecha);
        if ($fecha === '') {
            $fecha = date('Y-m-d');
        }
        return $fecha . ' ' . date('H:i:s');
    }
    private function normalizarEstadoGestion(string $tipo, string $estado): ?string
    {
        $tipo = trim($tipo);
        $estado = trim($estado);
        if ($estado === '') {
            return null;
        }
        if ($tipo === 'Propuesta') {
            if ($estado === 'En revisión') {
                $estado = 'En evaluación';
            }
            if ($estado === 'No aprobada') {
                $estado = 'Rechazada';
            }
            return in_array($estado, ['En evaluación', 'Aprobada', 'Rechazada'], true) ? $estado : null;
        }
        if ($tipo === 'Contrato') {
            if ($estado === 'En formalización') {
                $estado = 'En negociación';
            }
            if ($estado === 'Concretado' || $estado === 'Cierre exitoso') {
                $estado = 'Cerrado';
            }
            if ($estado === 'No concretado') {
                $estado = 'Cancelado';
            }
            return in_array($estado, ['En negociación', 'Cerrado', 'Cancelado'], true) ? $estado : null;
        }
        return null;
    }
    private function normalizarArchivos(array $files): array
    {
        if (isset($files['adjuntos'])) {
            return $this->normalizarLista($files['adjuntos']);
        }
        if (isset($files['adjunto'])) {
            return $this->normalizarLista($files['adjunto']);
        }
        return [];
    }
    private function normalizarLista($raw): array
    {
        if (!is_array($raw) || !isset($raw['name'])) {
            return [];
        }
        if (!is_array($raw['name'])) {
            if ((int)($raw['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
                return [];
            }
            return [$raw];
        }
        $files = [];
        $count = count($raw['name']);
        for ($i = 0; $i < $count; $i += 1) {
            $error = (int)($raw['error'][$i] ?? UPLOAD_ERR_NO_FILE);
            if ($error === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            $files[] = [
                'name' => $raw['name'][$i] ?? '',
                'type' => $raw['type'][$i] ?? '',
                'tmp_name' => $raw['tmp_name'][$i] ?? '',
                'error' => $error,
                'size' => $raw['size'][$i] ?? 0,
            ];
        }
        return $files;
    }
    private function extraerPropuesta(array $input): array
    {
        $productos = $input['productos_ofertados'] ?? [];
        if (!is_array($productos)) {
            $productos = [$productos];
        }
        $productosIds = [];
        foreach ($productos as $item) {
            $id = (int)$item;
            if ($id > 0 && !in_array($id, $productosIds, true)) {
                $productosIds[] = $id;
            }
        }
        $valorPropuesta = $this->parseFloat($input['valor_propuesta'] ?? null);
        $precioVenta = $this->parseFloat($input['precio_venta'] ?? null);
        if ($precioVenta === null && $valorPropuesta !== null) {
            $precioVenta = $valorPropuesta;
        }
        $ivaPorcentaje = $this->parseFloat($input['iva_porcentaje'] ?? null);
        $ivaValor = $this->parseFloat($input['iva_valor'] ?? null);
        $totalPropuesta = $this->parseFloat($input['total_propuesta'] ?? null);
        if ($precioVenta !== null && $ivaPorcentaje !== null && $ivaValor === null) {
            $ivaValor = round($precioVenta * ($ivaPorcentaje / 100), 2);
        }
        if ($precioVenta !== null && $ivaValor !== null && $totalPropuesta === null) {
            $totalPropuesta = $precioVenta + $ivaValor;
        }
        return [
            'productos_ofertados' => $productosIds,
            'matrix_precio' => $this->parseFloat($input['matrix_precio'] ?? null),
            'pj_precio' => $this->parseFloat($input['pj_precio'] ?? null),
            'sic_licencias_gratuitas' => $this->parseInt($input['sic_licencias_gratuitas'] ?? null),
            'sic_licencias_pago' => $this->parseInt($input['sic_licencias_pago'] ?? null),
            'sic_licencias_pago_precio' => $this->parseFloat($input['sic_licencias_pago_precio'] ?? null),
            'sic_licencias_core' => $this->parseString($input['sic_licencias_core'] ?? null),
            'sic_core_precio' => $this->parseFloat($input['sic_core_precio'] ?? null),
            'sispla_listas_automaticas' => $this->parseString($input['sispla_listas_automaticas'] ?? null),
            'sispla_precio' => $this->parseFloat($input['sispla_precio'] ?? null),
            'sispla_sa_precio' => $this->parseFloat($input['sispla_sa_precio'] ?? null),
            'corefin_precio' => $this->parseFloat($input['corefin_precio'] ?? null),
            'riesgos_precio' => $this->parseFloat($input['riesgos_precio'] ?? null),
            'protecdatos_precio' => $this->parseFloat($input['protecdatos_precio'] ?? null),
            'valor_propuesta' => $valorPropuesta,
            'precio_venta' => $precioVenta,
            'descuento_porcentaje' => $this->parseFloat($input['descuento_porcentaje'] ?? null),
            'iva_porcentaje' => $ivaPorcentaje,
            'iva_valor' => $ivaValor,
            'total_propuesta' => $totalPropuesta,
            'observaciones_propuesta' => $this->parseString($input['observaciones_propuesta'] ?? null),
            'propuesta_periodo' => $this->parseString($input['propuesta_periodo'] ?? null),
        ];
    }
    private function tieneDatosPropuesta(array $data): bool
    {
        if (!empty($data['productos_ofertados'])) {
            return true;
        }
        $keys = [
            'matrix_precio',
            'pj_precio',
            'sic_licencias_gratuitas',
            'sic_licencias_pago',
            'sic_licencias_pago_precio',
            'sic_licencias_core',
            'sic_core_precio',
            'sispla_listas_automaticas',
            'sispla_precio',
            'sispla_sa_precio',
            'corefin_precio',
            'riesgos_precio',
            'protecdatos_precio',
            'valor_propuesta',
            'precio_venta',
            'descuento_porcentaje',
            'iva_porcentaje',
            'iva_valor',
            'total_propuesta',
            'observaciones_propuesta',
            'propuesta_periodo',
        ];
        foreach ($keys as $key) {
            if (array_key_exists($key, $data) && $data[$key] !== null && $data[$key] !== '') {
                return true;
            }
        }
        return false;
    }
    private function mergePropuesta(array $base, array $incoming): array
    {
        $merged = $incoming;
        $productosIncoming = $incoming['productos_ofertados'] ?? [];
        if (empty($productosIncoming)) {
            $merged['productos_ofertados'] = isset($base['productos_ofertados']) && is_array($base['productos_ofertados'])
                ? $base['productos_ofertados']
                : [];
        }
        $keys = [
            'matrix_precio',
            'pj_precio',
            'sic_licencias_gratuitas',
            'sic_licencias_pago',
            'sic_licencias_pago_precio',
            'sic_licencias_core',
            'sic_core_precio',
            'sispla_listas_automaticas',
            'sispla_precio',
            'sispla_sa_precio',
            'corefin_precio',
            'riesgos_precio',
            'protecdatos_precio',
            'valor_propuesta',
            'precio_venta',
            'descuento_porcentaje',
            'iva_porcentaje',
            'iva_valor',
            'total_propuesta',
            'observaciones_propuesta',
        ];
        foreach ($keys as $key) {
            if (!array_key_exists($key, $incoming) || $incoming[$key] === null) {
                $merged[$key] = $base[$key] ?? null;
            }
        }
        return $merged;
    }
    private function parseFloat($value): ?float
    {
        if ($value === null) {
            return null;
        }
        $value = trim((string)$value);
        if ($value === '') {
            return null;
        }
        return (float)$value;
    }
    private function parseInt($value): ?int
    {
        if ($value === null) {
            return null;
        }
        $value = trim((string)$value);
        if ($value === '') {
            return null;
        }
        return (int)$value;
    }
    private function parseString($value): ?string
    {
        if ($value === null) {
            return null;
        }
        $value = trim((string)$value);
        return $value !== '' ? $value : null;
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
    private function limpiarRecordatorios(int $ticketId, int $prospectoId, int $userId): void
    {
        if ($userId < 1) {
            return;
        }
        $alertasIds = [];
        if ($prospectoId > 0) {
            $alertasIds = $this->alertas->eliminarPorProspecto($prospectoId, $userId);
        }
        if ($ticketId > 0) {
            $idsTicket = $this->alertas->eliminarPorTicket($ticketId, $userId);
            if ($idsTicket) {
                $alertasIds = array_merge($alertasIds, $idsTicket);
            }
        }
        if ($alertasIds) {
            $this->notificaciones->eliminarPorAlertas($userId, $alertasIds);
        }
    }
    private function crearRecordatorio(
        int $seguimientoId,
        int $prospectoId,
        string $fecha,
        string $detalle,
        string $tipo,
        array $ticket,
        int $userId
    ): void {
        if ($userId < 1) {
            return;
        }
        $entidad = isset($ticket['cooperativa']) ? (string)$ticket['cooperativa'] : '';
        $titulo = 'Alerta: trabajo pendiente de revisión';
        if ($entidad !== '') {
            $titulo .= ' · ' . $entidad;
        }
        $this->alertas->crear([
            'seguimiento_id' => $seguimientoId,
            'usuario_id' => $userId,
            'prospecto_id' => $prospectoId > 0 ? $prospectoId : null,
            'fecha_alerta' => $fecha,
            'titulo' => $titulo,
            'mensaje' => $detalle,
            'tipo_solicitud' => $tipo,
        ]);
    }
    private function actualizarRepresentanteLegal(int $prospectoId, array $input, int $userId): void
    {
        $repNombre = $this->parseString($input['representante_legal_nombre'] ?? null);
        $repCedula = $this->parseString($input['representante_legal_cedula'] ?? null);
        $repCorreo = $this->parseString($input['representante_legal_correo'] ?? null);
        $repCelular = $this->parseString($input['representante_legal_celular'] ?? null);
        if ($repNombre === null) {
            return;
        }
        $dataRepresentante = [
            'representante_legal_nombre' => $repNombre,
            'representante_legal_cedula' => $repCedula,
            'representante_legal_correo' => $repCorreo,
            'representante_legal_celular' => $repCelular,
        ];
        try {
            $this->prospectos->actualizarRepresentante($prospectoId, $dataRepresentante, $userId);
        } catch (RuntimeException $e) {
        }
    }
}