<?php
declare(strict_types=1);
namespace App\Services\Comercial;
use App\Repositories\Contabilidad\ContratoRepository;
use App\Services\Shared\FileService;
use RuntimeException;
final class ContratoDigitalService
{
    private ContratoRepository $contratos;
    private FileService $files;
    private BitacoraService $bitacora;
    public function __construct(
        ?ContratoRepository $contratos = null,
        ?FileService $files = null,
        ?BitacoraService $bitacora = null
    ) {
        $this->contratos = $contratos ?? new ContratoRepository();
        $this->files = $files ?? new FileService();
        $this->bitacora = $bitacora ?? new BitacoraService();
    }
    public function crearDesdeProspecto(
        array $prospecto,
        array $ticket,
        int $entidadId,
        array $input,
        ?array $archivoContrato,
        int $userId
    ): array {
        $periodo = $this->normalizarPeriodo((string)($input['contrato_periodo_renovacion'] ?? ''));
        $fechaRenovacion = $this->normalizarFecha((string)($input['contrato_fecha_renovacion'] ?? ''));
        $fechaContratacion = date('Y-m-d');
        $tipoContrato = $periodo === 'indefinido' ? 'Indefinido' : 'Definido';
        if ($periodo === 'indefinido') {
            $fechaRenovacion = null;
        }
        $serviciosIds = [];
        $productosOfertados = $prospecto['productos_ofertados'] ?? [];
        if (is_array($productosOfertados)) {
            foreach ($productosOfertados as $id) {
                $sid = (int)$id;
                if ($sid > 0 && !in_array($sid, $serviciosIds, true)) {
                    $serviciosIds[] = $sid;
                }
            }
        }
        $valorBase = isset($prospecto['precio_venta']) ? (float)$prospecto['precio_venta'] : 0.0;
        if ($valorBase <= 0 && isset($prospecto['valor_propuesta'])) {
            $valorBase = (float)$prospecto['valor_propuesta'];
        }
        $valorIva = isset($prospecto['iva_valor']) ? (float)$prospecto['iva_valor'] : round($valorBase * 0.15, 2);
        $valorTotal = isset($prospecto['total_propuesta']) ? (float)$prospecto['total_propuesta'] : ($valorBase + $valorIva);
        $observaciones = sprintf(
            'Contrato generado desde prospecto comercial. Ticket: %s. Prospecto: %s.',
            $ticket['codigo'] ?? 'N/A',
            $prospecto['nombre'] ?? 'N/A'
        );
        $documentoPath = null;
        if ($archivoContrato !== null && $this->esArchivoValido($archivoContrato)) {
            try {
                $resultado = $this->files->guardar(
                    $archivoContrato,
                    'contabilidad',
                    'contratos',
                    'contrataciones_servicios',
                    0,
                    $userId
                );
                $documentoPath = $resultado['ruta_relativa'] ?? null;
            } catch (RuntimeException $e) {
            }
        }
        $data = [
            'id_cooperativa' => $entidadId,
            'id_servicio' => !empty($serviciosIds) ? $serviciosIds[0] : null,
            'servicios_ids' => $serviciosIds,
            'fecha_contratacion' => $fechaContratacion,
            'fecha_caducidad' => $fechaRenovacion,
            'fecha_desvinculacion' => null,
            'fecha_finalizacion' => null,
            'periodo_facturacion' => $periodo !== '' ? $periodo : null,
            'tipo_contrato' => $tipoContrato,
            'terminacion_contrato' => null,
            'estado_pago' => 'PENDIENTE',
            'activo' => true,
            'valor_base' => $valorBase,
            'valor_contratado' => $valorBase,
            'valor_individual' => null,
            'valor_grupal' => null,
            'valor_iva' => $valorIva,
            'valor_total' => $valorTotal,
            'numero_licencias' => $prospecto['sic_licencias_pago'] ?? null,
            'licencias_sic_matrix' => $prospecto['sic_licencias_pago'] ?? 0,
            'licencias_sic_gratis' => $prospecto['sic_licencias_gratuitas'] ?? 0,
            'fecha_ultimo_pago' => null,
            'documento_contable' => $documentoPath,
            'observaciones' => $observaciones,
            'codigo_red' => null,
        ];
        $contratoId = 0;
        try {
            $contratoId = $this->contratos->create($data);
        } catch (RuntimeException $e) {
            return ['ok' => false, 'error' => $e->getMessage()];
        }
        if ($contratoId <= 0) {
            return ['ok' => false, 'error' => 'No se pudo crear el contrato digital.'];
        }
        if ($documentoPath !== null) {
            try {
                $this->contratos->update($contratoId, array_merge($data, [
                    'documento_contable' => $documentoPath,
                ]));
            } catch (RuntimeException $e) {
            }
        }
        $nombreEntidad = $prospecto['nombre'] ?? 'Nueva entidad';
        $this->bitacora->registrar(
            'contrato_digital_creado',
            $userId,
            'contrato',
            $contratoId,
            $nombreEntidad,
            sprintf('Contrato digital creado para %s desde cierre de propuesta comercial.', $nombreEntidad),
            [
                'prospecto_id' => $prospecto['id'] ?? null,
                'ticket_id' => $ticket['id'] ?? null,
                'entidad_id' => $entidadId,
                'periodo' => $periodo,
                'valor_total' => $valorTotal,
            ]
        );
        return [
            'ok' => true,
            'id' => $contratoId,
            'message' => 'Contrato digital registrado exitosamente.',
        ];
    }
    private function normalizarPeriodo(string $value): string
    {
        $value = strtolower(trim($value));
        $validos = ['mensual', 'trimestral', 'anual', 'indefinido'];
        return in_array($value, $validos, true) ? $value : '';
    }
    private function normalizarFecha(string $value): ?string
    {
        $value = trim($value);
        if ($value === '') {
            return null;
        }
        $dt = \DateTimeImmutable::createFromFormat('Y-m-d', $value);
        if ($dt instanceof \DateTimeImmutable) {
            return $dt->format('Y-m-d');
        }
        return null;
    }
    private function esArchivoValido(?array $archivo): bool
    {
        if ($archivo === null) {
            return false;
        }
        if (!isset($archivo['tmp_name'], $archivo['error'])) {
            return false;
        }
        if ((int)$archivo['error'] !== UPLOAD_ERR_OK) {
            return false;
        }
        if (!is_uploaded_file($archivo['tmp_name'])) {
            return false;
        }
        return true;
    }
}