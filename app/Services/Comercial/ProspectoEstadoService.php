<?php
declare(strict_types=1);
namespace App\Services\Comercial;
use App\Repositories\Comercial\ProspectoRepository;
use App\Repositories\Comercial\TicketRepository;
use App\Repositories\Comercial\EntidadRepository;
use App\Repositories\Comercial\ProspectoHistorialRepository;
use App\Repositories\Contabilidad\ContratoRepository;
use App\Repositories\Auth\UserRepository;
use App\Repositories\Shared\FileRepository;
use App\Repositories\Shared\NotificacionesRepository;
use App\Services\Shared\ContactosEntidadService;
use RuntimeException;
final class ProspectoEstadoService
{
    private ProspectoRepository $prospectos;
    private TicketRepository $tickets;
    private EntidadRepository $entidades;
    private ContratoRepository $contratos;
    private ProspectoHistorialRepository $historial;
    private FileRepository $archivos;
    private ContactosEntidadService $contactos;
    private NotificacionesRepository $notificaciones;
    private UserRepository $usuarios;
    private BitacoraService $bitacora;
    public function __construct(
        ?ProspectoRepository $prospectos = null,
        ?TicketRepository $tickets = null,
        ?EntidadRepository $entidades = null,
        ?ContratoRepository $contratos = null,
        ?ProspectoHistorialRepository $historial = null,
        ?FileRepository $archivos = null,
        ?ContactosEntidadService $contactos = null,
        ?NotificacionesRepository $notificaciones = null,
        ?UserRepository $usuarios = null,
        ?BitacoraService $bitacora = null
    ) {
        $this->prospectos = $prospectos ?? new ProspectoRepository();
        $this->tickets = $tickets ?? new TicketRepository();
        $this->entidades = $entidades ?? new EntidadRepository();
        $this->contratos = $contratos ?? new ContratoRepository();
        $this->historial = $historial ?? new ProspectoHistorialRepository();
        $this->archivos = $archivos ?? new FileRepository();
        $this->contactos = $contactos ?? new ContactosEntidadService();
        $this->notificaciones = $notificaciones ?? new NotificacionesRepository();
        $this->usuarios = $usuarios ?? new UserRepository();
        $this->bitacora = $bitacora ?? new BitacoraService();
    }
    public function aplicarDesdeSeguimiento(array $ticket, string $tipoGestion, string $estadoGestion, ?int $userId = null): array
    {
        $prospectoId = isset($ticket['prospecto_id']) ? (int)$ticket['prospecto_id'] : 0;
        if ($prospectoId <= 0) {
            return ['ok' => true, 'message' => null];
        }
        $tipo = trim($tipoGestion);
        $estado = trim($estadoGestion);
        if ($tipo === 'Propuesta') {
            if ($estado === 'En revisión') {
                $estado = 'En evaluación';
            }
            if ($estado === 'No aprobada') {
                $estado = 'Rechazada';
            }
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
        }
        if ($tipo === 'Propuesta') {
            if ($estado === 'Aprobada') {
                $this->prospectos->actualizarEtapaComercial($prospectoId, 'contrato');
                $ticketId = isset($ticket['id']) ? (int)$ticket['id'] : 0;
                if ($ticketId > 0) {
                    $this->tickets->actualizarCategoria($ticketId, 'Contrato');
                }
                $prospecto = $this->prospectos->find($prospectoId);
                $nombreProspecto = $prospecto['nombre'] ?? 'Prospecto';
                $this->bitacora->propuestaAprobada($ticketId, $prospectoId, $nombreProspecto, $userId);
                return ['ok' => true, 'message' => 'La propuesta fue aprobada y pasó a contrato.'];
            }
            if ($estado === 'Rechazada') {
                $this->prospectos->actualizarEstadoComercial($prospectoId, 'desactivado', null, null, null);
                $prospecto = $this->prospectos->find($prospectoId);
                $nombreProspecto = $prospecto['nombre'] ?? 'Prospecto';
                $ticketId = isset($ticket['id']) ? (int)$ticket['id'] : 0;
                $this->bitacora->propuestaRechazada($ticketId, $prospectoId, $nombreProspecto, $userId);
                return ['ok' => true, 'message' => 'El prospecto quedó desactivado.'];
            }
            return ['ok' => true, 'message' => null];
        }
        if ($tipo !== 'Contrato') {
            return ['ok' => true, 'message' => null];
        }
        if ($estado === 'Cerrado') {
            $prospecto = $this->prospectos->find($prospectoId);
            if ($prospecto === null) {
                throw new RuntimeException('Prospecto no encontrado.');
            }
            $nombreProspecto = trim((string)($prospecto['nombre'] ?? ''));
            if ($nombreProspecto === '') {
                throw new RuntimeException('El prospecto no tiene nombre registrado.');
            }
            $entidadId = isset($prospecto['entidad_id']) ? (int)$prospecto['entidad_id'] : 0;
            $esNuevaEntidad = $entidadId <= 0;
            if ($esNuevaEntidad) {
                $datosEntidad = $this->mapearProspectoAEntidad($prospecto);
                $existente = $this->entidades->findByNombre($nombreProspecto);
                if ($existente !== null && isset($existente['id']) && (int)$existente['id'] > 0) {
                    $entidadId = (int)$existente['id'];
                    $esNuevaEntidad = false;
                } else {
                    try {
                        $entidadId = $this->entidades->create($datosEntidad);
                    } catch (\Throwable $e) {
                        $errorMsg = $e->getMessage();
                        $prevMsg = $e->getPrevious() !== null ? $e->getPrevious()->getMessage() : '';
                        if ($prevMsg !== '' && strpos($errorMsg, $prevMsg) === false) {
                            $errorMsg = $prevMsg;
                        }
                        if (strpos($errorMsg, 'SQLSTATE') !== false) {
                            if (strpos($errorMsg, 'duplicate') !== false || strpos($errorMsg, 'unique') !== false) {
                                $errorMsg = 'Ya existe una entidad con ese nombre o RUC.';
                            } elseif (strpos($errorMsg, 'check') !== false || strpos($errorMsg, 'violates') !== false) {
                                $errorMsg = 'Datos del prospecto no válidos para crear entidad. Verifique RUC, teléfonos y correo.';
                            } elseif (strpos($errorMsg, 'not-null') !== false || strpos($errorMsg, 'null value') !== false) {
                                $errorMsg = 'Faltan datos obligatorios del prospecto para crear la entidad.';
                            } else {
                                preg_match('/ERROR:\s*(.+?)(?:\n|$)/', $errorMsg, $matches);
                                if (!empty($matches[1])) {
                                    $errorMsg = trim($matches[1]);
                                }
                            }
                        }
                        throw new RuntimeException('Error al crear la entidad: ' . $errorMsg);
                    }
                    if ($entidadId <= 0) {
                        throw new RuntimeException('No se pudo crear la entidad correctamente.');
                    }
                    $this->bitacora->entidadCreada($entidadId, $nombreProspecto, $userId);
                }
            }
            $productosOfertados = $this->extraerProductosOfertados($prospecto);
            if (!empty($productosOfertados)) {
                try {
                    $this->entidades->replaceServicios($entidadId, $productosOfertados);
                } catch (\Throwable $e) {
                }
            }
            $contratoId = $this->crearContratoDesdeProspecto($prospecto, $entidadId, $productosOfertados, $ticket);
            if ($contratoId > 0) {
                $ticketId = isset($ticket['id']) ? (int)$ticket['id'] : 0;
                $this->transferirAnexosContrato($ticketId, $contratoId, $userId);
            }
            $this->prospectos->actualizarEstadoComercial($prospectoId, 'convertido', 'contrato', $entidadId, null);
            $ticketId = isset($ticket['id']) ? (int)$ticket['id'] : 0;
            if ($ticketId > 0) {
                $this->tickets->asociarEntidad($ticketId, $entidadId, false);
                $this->tickets->cerrarTicket($ticketId);
            }
            $this->contactos->copiarContactos('comercial', 'prospecto', $prospectoId, 'entidad', $entidadId, $userId);
            $this->notificarNuevaEntidad($nombreProspecto, $entidadId);
            $this->bitacora->contratoCerrado($ticketId, $prospectoId, $nombreProspecto, $entidadId, $userId);
            return [
                'ok' => true,
                'message' => 'Contrato cerrado y prospecto convertido en entidad.',
                'entidad_id' => $entidadId,
                'contrato_id' => $contratoId,
                'prospecto_id' => $prospectoId,
                'prospecto' => $prospecto,
            ];
        }
        if ($estado === 'Cancelado') {
            $this->prospectos->actualizarEstadoComercial($prospectoId, 'desactivado', null, null, null);
            $prospecto = $this->prospectos->find($prospectoId);
            $nombreProspecto = $prospecto['nombre'] ?? 'Prospecto';
            $ticketId = isset($ticket['id']) ? (int)$ticket['id'] : 0;
            if ($ticketId > 0) {
                $this->tickets->cerrarTicket($ticketId);
            }
            $this->bitacora->contratoCancelado($ticketId, $prospectoId, $nombreProspecto, $userId);
            return ['ok' => true, 'message' => 'El prospecto quedó desactivado y el seguimiento fue cerrado.'];
        }
        return ['ok' => true, 'message' => null];
    }
    private function notificarNuevaEntidad(string $nombre, int $entidadId): void
    {
        $usuarios = $this->usuarios->listarIdsActivos();
        if (!$usuarios) {
            return;
        }
        $titulo = 'Nueva entidad creada';
        $mensaje = 'Se creó la entidad ' . $nombre;
        $url = '/comercial/entidades/editar?id=' . $entidadId;
        foreach ($usuarios as $id) {
            $this->notificaciones->crear((int)$id, 'entidad', $titulo, $mensaje, $url);
        }
    }
    private function mapearProspectoAEntidad(array $prospecto): array
    {
        $tipoEntidad = trim((string)($prospecto['tipo_entidad'] ?? ''));
        if ($tipoEntidad === '') {
            $tipoEntidad = 'cooperativa';
        }
        $provinciaId = isset($prospecto['provincia_id']) && (int)$prospecto['provincia_id'] > 0
            ? (int)$prospecto['provincia_id']
            : null;
        $cantonId = isset($prospecto['canton_id']) && (int)$prospecto['canton_id'] > 0
            ? (int)$prospecto['canton_id']
            : null;
        $segmentoId = isset($prospecto['segmento_id']) && (int)$prospecto['segmento_id'] > 0
            ? (int)$prospecto['segmento_id']
            : null;
        $grupoEntidad = isset($prospecto['grupo_entidad']) && (int)$prospecto['grupo_entidad'] > 0
            ? (int)$prospecto['grupo_entidad']
            : null;
        $coreFinancieroActual = trim((string)($prospecto['core_financiero_actual'] ?? ''));
        if ($coreFinancieroActual === '') {
            $coreFinancieroActual = trim((string)($prospecto['core_financiero'] ?? ''));
        }
        return [
            'nombre' => trim((string)($prospecto['nombre'] ?? '')),
            'nit' => $this->validarRuc($prospecto['ruc'] ?? null),
            'telefono_fijo' => $this->validarTelefono($prospecto['telefono_fijo'] ?? null),
            'telefono_movil' => $this->validarTelefono($prospecto['telefono_movil'] ?? null),
            'email' => $this->validarEmail($prospecto['correo_empresarial'] ?? null),
            'provincia_id' => $provinciaId,
            'canton_id' => $cantonId,
            'tipo_entidad' => $tipoEntidad,
            'id_segmento' => $segmentoId,
            'grupo_entidad' => $grupoEntidad,
            'activa' => true,
            'notas' => null,
            'logo_path' => null,
            'direccion_calle' => trim((string)($prospecto['direccion'] ?? '')),
            'direccion_interseccion' => null,
            'core_financiero_actual' => $coreFinancieroActual !== '' ? $coreFinancieroActual : null,
            'entorno_instalacion' => null,
            'red' => $prospecto['red'] ?? null,
        ];
    }
    private function validarRuc($value): ?string
    {
        if ($value === null) {
            return null;
        }
        $value = trim((string)$value);
        if ($value === '') {
            return null;
        }
        $soloDigitos = preg_replace('/[^0-9]/', '', $value);
        if (strlen($soloDigitos) >= 10 && strlen($soloDigitos) <= 13) {
            return $soloDigitos;
        }
        return null;
    }
    private function validarTelefono($value): ?string
    {
        if ($value === null) {
            return null;
        }
        $value = trim((string)$value);
        if ($value === '') {
            return null;
        }
        $limpio = preg_replace('/[^0-9+ -]/', '', $value);
        if (strlen($limpio) >= 7 && strlen($limpio) <= 15) {
            return $limpio;
        }
        return null;
    }
    private function validarEmail($value): ?string
    {
        if ($value === null) {
            return null;
        }
        $value = trim((string)$value);
        if ($value === '') {
            return null;
        }
        if (preg_match('/^[^@\s]+@[^@\s]+\.[^@\s]+$/', $value)) {
            return $value;
        }
        return null;
    }
    private function extraerProductosOfertados(array $prospecto): array
    {
        $productos = $prospecto['productos_ofertados'] ?? [];
        if (is_string($productos) && $productos !== '') {
            $decoded = json_decode($productos, true);
            if (is_array($decoded)) {
                $productos = $decoded;
            }
        }
        if (!is_array($productos)) {
            return [];
        }
        $ids = [];
        foreach ($productos as $item) {
            $id = is_array($item) ? (int)($item['id'] ?? $item[0] ?? 0) : (int)$item;
            if ($id > 0 && !in_array($id, $ids, true)) {
                $ids[] = $id;
            }
        }
        return $ids;
    }
    private function crearContratoDesdeProspecto(array $prospecto, int $entidadId, array $serviciosIds, array $ticketData = []): int
    {
        if (empty($serviciosIds)) {
            return 0;
        }
        $precioVenta = isset($prospecto['precio_venta']) ? (float)$prospecto['precio_venta'] : null;
        $valorPropuesta = isset($prospecto['valor_propuesta']) ? (float)$prospecto['valor_propuesta'] : null;
        $totalPropuesta = isset($prospecto['total_propuesta']) ? (float)$prospecto['total_propuesta'] : null;
        $ivaValor = isset($prospecto['iva_valor']) ? (float)$prospecto['iva_valor'] : null;
        $valorBase = $precioVenta ?? $valorPropuesta ?? 0.0;
        if ($valorBase <= 0) {
            return 0;
        }
        if ($ivaValor === null && $valorBase > 0) {
            $ivaPorcentaje = isset($prospecto['iva_porcentaje']) ? (float)$prospecto['iva_porcentaje'] : 15.0;
            $ivaValor = round($valorBase * ($ivaPorcentaje / 100), 2);
        }
        if ($totalPropuesta === null && $valorBase > 0) {
            $totalPropuesta = $valorBase + ($ivaValor ?? 0);
        }
        $licenciasSicMatrix = isset($prospecto['sic_licencias_pago']) ? (int)$prospecto['sic_licencias_pago'] : 0;
        $licenciasSicGratis = isset($prospecto['sic_licencias_gratuitas']) ? (int)$prospecto['sic_licencias_gratuitas'] : 0;
        $numeroLicencias = $licenciasSicMatrix + $licenciasSicGratis;
        $servicioPrincipal = $serviciosIds[0] ?? null;
        $periodoFacturacion = $this->mapearPeriodoFacturacion($prospecto['propuesta_periodo'] ?? null);
        $codigoRed = $this->validarCodigoRed($prospecto['red'] ?? null);
        $tipoContrato = $this->mapearTipoContrato($ticketData['tipo_contrato'] ?? null);
        $fechaContratacion = $this->validarFechaSuscripcion($ticketData['fecha_suscripcion'] ?? null) ?? date('Y-m-d');
        $observaciones = $this->construirObservacionesContrato($prospecto);
        $prospectoId = isset($prospecto['id']) ? (int)$prospecto['id'] : 0;
        $ticketId = isset($ticketData['id']) ? (int)$ticketData['id'] : 0;
        $documentoContrato = $this->obtenerDocumentoContratoHistorial($prospectoId, $ticketId);
        $contratoData = [
            'id_cooperativa' => $entidadId,
            'id_servicio' => $servicioPrincipal,
            'servicios_ids' => $serviciosIds,
            'fecha_contratacion' => $fechaContratacion,
            'fecha_caducidad' => null,
            'fecha_desvinculacion' => null,
            'fecha_finalizacion' => null,
            'periodo_facturacion' => $periodoFacturacion,
            'tipo_contrato' => $tipoContrato,
            'terminacion_contrato' => null,
            'estado_pago' => 'PENDIENTE',
            'activo' => true,
            'valor_base' => $valorBase,
            'valor_contratado' => $valorBase,
            'valor_individual' => null,
            'valor_grupal' => null,
            'valor_iva' => $ivaValor,
            'valor_total' => $totalPropuesta,
            'numero_licencias' => $numeroLicencias > 0 ? $numeroLicencias : null,
            'licencias_sic_matrix' => $licenciasSicMatrix,
            'licencias_sic_gratis' => $licenciasSicGratis,
            'fecha_ultimo_pago' => null,
            'documento_contable' => $documentoContrato,
            'observaciones' => $observaciones,
            'codigo_red' => $codigoRed,
        ];
        try {
            $contratoId = $this->contratos->create($contratoData);
            return $contratoId;
        } catch (\Throwable $e) {
            return 0;
        }
    }
    private function mapearPeriodoFacturacion(?string $propuestaPeriodo): string
    {
        if ($propuestaPeriodo === null || trim($propuestaPeriodo) === '') {
            return 'Mensual';
        }
        $periodo = strtolower(trim($propuestaPeriodo));
        $mapeo = [
            'mensual' => 'Mensual',
            'trimestral' => 'Trimestral',
            'semestral' => 'Semestral',
            'anual' => 'Anual',
            'indefinido' => 'Indefinido',
        ];
        return $mapeo[$periodo] ?? 'Mensual';
    }
    private function obtenerDocumentoContratoHistorial(int $prospectoId, int $ticketId): ?string
    {
        if ($prospectoId < 1 && $ticketId < 1) {
            return null;
        }
        $registro = $this->historial->buscarUltimoDocumentoContrato($prospectoId, $ticketId);
        if ($registro === null) {
            return null;
        }
        $path = isset($registro['archivo_path']) ? trim((string)$registro['archivo_path']) : '';
        return $path !== '' ? $path : null;
    }
    private function transferirAnexosContrato(int $ticketId, int $contratoId, ?int $userId): void
    {
        if ($ticketId < 1 || $contratoId < 1) {
            return;
        }
        $origen = $this->archivos->buscarPorEntidad('comercial_ticket', $ticketId);
        if (!$origen) {
            return;
        }
        $existentes = $this->archivos->buscarPorEntidad('contrataciones_servicios', $contratoId);
        $existentesMap = [];
        foreach ($existentes as $item) {
            $ruta = isset($item['ruta_relativa']) ? (string)$item['ruta_relativa'] : '';
            if ($ruta !== '') {
                $existentesMap[$ruta] = true;
            }
        }
        $storageRoot = rtrim(dirname(__DIR__, 3) . '/storage', '/');
        foreach ($origen as $archivo) {
            $ruta = isset($archivo['ruta_relativa']) ? (string)$archivo['ruta_relativa'] : '';
            $ruta = ltrim($ruta, '/');
            if ($ruta === '' || isset($existentesMap[$ruta])) {
                continue;
            }
            if (strpos($ruta, 'storage/') === 0) {
                $ruta = substr($ruta, 8);
            }
            $fullPath = $storageRoot . '/' . $ruta;
            if (!is_file($fullPath)) {
                continue;
            }
            $nombreOriginal = isset($archivo['nombre_original']) ? (string)$archivo['nombre_original'] : '';
            $nombreAlmacenado = isset($archivo['nombre_almacenado']) ? (string)$archivo['nombre_almacenado'] : '';
            $extension = isset($archivo['extension']) ? (string)$archivo['extension'] : strtolower(pathinfo($nombreOriginal, PATHINFO_EXTENSION));
            $mime = isset($archivo['mime_type']) ? (string)$archivo['mime_type'] : '';
            $tamano = isset($archivo['tamano_bytes']) ? (int)$archivo['tamano_bytes'] : (int)filesize($fullPath);
            $hash = isset($archivo['hash_archivo']) ? (string)$archivo['hash_archivo'] : null;
            try {
                $this->archivos->guardar([
                    'modulo' => 'contabilidad',
                    'submodulo' => 'contratos',
                    'tipo_entidad' => 'contrataciones_servicios',
                    'id_entidad' => $contratoId,
                    'nombre_original' => $nombreOriginal !== '' ? $nombreOriginal : $nombreAlmacenado,
                    'nombre_almacenado' => $nombreAlmacenado !== '' ? $nombreAlmacenado : basename($ruta),
                    'ruta_relativa' => $ruta,
                    'extension' => $extension,
                    'mime_type' => $mime !== '' ? $mime : 'application/octet-stream',
                    'tamano_bytes' => $tamano,
                    'hash_archivo' => $hash,
                    'descripcion' => 'Anexo trasladado desde gestión comercial',
                    'usuario_id' => $userId,
                ]);
            } catch (\Throwable $e) {
            }
            $existentesMap[$ruta] = true;
        }
    }
    private function mapearTipoContrato(?string $tipoContrato): string
    {
        if ($tipoContrato === null || trim($tipoContrato) === '') {
            return 'Indefinido';
        }
        $tipo = trim($tipoContrato);
        $mapeo = [
            'indefinido' => 'Indefinido',
            'fijo' => 'Fijo',
            'temporal' => 'Temporal',
            'anual' => 'Anual',
            'semestral' => 'Semestral',
            'trimestral' => 'Trimestral',
        ];
        $tipoNormalizado = strtolower($tipo);
        return $mapeo[$tipoNormalizado] ?? $tipo;
    }
    private function validarFechaSuscripcion(?string $fecha): ?string
    {
        if ($fecha === null || trim($fecha) === '') {
            return null;
        }
        $fecha = trim($fecha);
        $dt = date_create($fecha);
        if ($dt === false) {
            return null;
        }
        return $dt->format('Y-m-d');
    }
    private function validarCodigoRed(?string $red): ?string
    {
        if ($red === null || trim($red) === '') {
            return null;
        }
        $red = strtoupper(trim($red));
        return $red !== '' ? $red : null;
    }
    private function construirObservacionesContrato(array $prospecto): ?string
    {
        $partes = [];
        $obsOriginal = trim((string)($prospecto['observaciones_propuesta'] ?? ''));
        if ($obsOriginal !== '') {
            $partes[] = $obsOriginal;
        }
        $descuento = isset($prospecto['descuento_porcentaje']) ? (float)$prospecto['descuento_porcentaje'] : null;
        if ($descuento !== null && $descuento > 0) {
            $partes[] = "Descuento aplicado: {$descuento}%";
        }
        $detallesPrecios = [];
        if (isset($prospecto['matrix_precio']) && (float)$prospecto['matrix_precio'] > 0) {
            $detallesPrecios[] = "MATRIX: $" . number_format((float)$prospecto['matrix_precio'], 2);
        }
        if (isset($prospecto['pj_precio']) && (float)$prospecto['pj_precio'] > 0) {
            $detallesPrecios[] = "PJ: $" . number_format((float)$prospecto['pj_precio'], 2);
        }
        if (isset($prospecto['sic_licencias_pago_precio']) && (float)$prospecto['sic_licencias_pago_precio'] > 0) {
            $detallesPrecios[] = "SIC Licencias: $" . number_format((float)$prospecto['sic_licencias_pago_precio'], 2);
        }
        if (isset($prospecto['sic_core_precio']) && (float)$prospecto['sic_core_precio'] > 0) {
            $detallesPrecios[] = "SIC Core: $" . number_format((float)$prospecto['sic_core_precio'], 2);
        }
        if (isset($prospecto['sispla_precio']) && (float)$prospecto['sispla_precio'] > 0) {
            $detallesPrecios[] = "SISPLA: $" . number_format((float)$prospecto['sispla_precio'], 2);
        }
        if (isset($prospecto['sispla_sa_precio']) && (float)$prospecto['sispla_sa_precio'] > 0) {
            $detallesPrecios[] = "SISPLA SA: $" . number_format((float)$prospecto['sispla_sa_precio'], 2);
        }
        if (isset($prospecto['corefin_precio']) && (float)$prospecto['corefin_precio'] > 0) {
            $detallesPrecios[] = "CoreFin: $" . number_format((float)$prospecto['corefin_precio'], 2);
        }
        if (isset($prospecto['riesgos_precio']) && (float)$prospecto['riesgos_precio'] > 0) {
            $detallesPrecios[] = "Riesgos: $" . number_format((float)$prospecto['riesgos_precio'], 2);
        }
        if (isset($prospecto['protecdatos_precio']) && (float)$prospecto['protecdatos_precio'] > 0) {
            $detallesPrecios[] = "Protec. Datos: $" . number_format((float)$prospecto['protecdatos_precio'], 2);
        }
        if (!empty($detallesPrecios)) {
            $partes[] = "Detalle de servicios: " . implode(', ', $detallesPrecios);
        }
        if (empty($partes)) {
            return null;
        }
        return implode("\n", $partes);
    }
}