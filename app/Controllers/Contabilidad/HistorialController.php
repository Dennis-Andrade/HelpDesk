<?php
declare(strict_types=1);

namespace App\Controllers\Contabilidad;

use App\Repositories\Contabilidad\ContratoRepository;
use App\Repositories\Contabilidad\HistorialRepository;
use App\Services\Contabilidad\PlanPagosService;
use App\Services\Contabilidad\CronogramaService;
use App\Support\Logger;
use function json_encode;
use function trim;

final class HistorialController
{
    private const IVA_RATE = 0.15;

    private HistorialRepository $historial;
    private ContratoRepository $contratos;
    private CronogramaService $cronograma;

    public function __construct(?HistorialRepository $historial = null)
    {
        $this->historial = $historial ?? new HistorialRepository();
        $this->contratos = new ContratoRepository();
        $this->cronograma = new CronogramaService();
    }

    public function list(): void
    {
        header('Content-Type: application/json; charset=UTF-8');
        $contratoId = isset($_GET['contrato']) ? (int)$_GET['contrato'] : 0;
        if ($contratoId <= 0) {
            echo json_encode(['ok' => true, 'items' => []]);
            return;
        }

        try {
            $items = $this->historial->listByContrato($contratoId);
        } catch (\Throwable $e) {
            Logger::error($e, 'HistorialController::list');
            http_response_code(500);
            echo json_encode(['ok' => false, 'errors' => ['No se pudo obtener el historial.']]);
            return;
        }

        echo json_encode(['ok' => true, 'items' => $items]);
    }

    public function store(): void
    {
        header('Content-Type: application/json; charset=UTF-8');
        $parsed = $this->parseInput($_POST);
        if ($parsed['errors']) {
            http_response_code(422);
            echo json_encode(['ok' => false, 'errors' => $parsed['errors']]);
            return;
        }

        try {
            $newId = $this->historial->create($parsed['data']);
            $item  = $this->historial->find($newId);
            if (isset($parsed['data']['id_contratacion'])) {
                $this->syncContratoEstado((int)$parsed['data']['id_contratacion']);
            }
            $this->registrarCronogramaPago($parsed['data'], $item ?? [], 'manual');
        } catch (\Throwable $e) {
            Logger::error($e, 'HistorialController::store');
            http_response_code(500);
            echo json_encode(['ok' => false, 'errors' => ['No se pudo guardar el pago.']]);
            return;
        }

        echo json_encode(['ok' => true, 'item' => $item]);
    }

    public function delete($id): void
    {
        header('Content-Type: application/json; charset=UTF-8');
        $id = (int)$id;
        if ($id <= 0) {
            http_response_code(400);
            echo json_encode(['ok' => false, 'errors' => ['Registro inválido.']]);
            return;
        }

        try {
            $current = $this->historial->find($id);
            $this->historial->delete($id);
            if ($current && isset($current['id_contratacion'])) {
                $this->syncContratoEstado((int)$current['id_contratacion']);
            }
        } catch (\Throwable $e) {
            Logger::error($e, 'HistorialController::delete');
            http_response_code(500);
            echo json_encode(['ok' => false, 'errors' => ['No se pudo eliminar el registro.']]);
            return;
        }

        echo json_encode(['ok' => true]);
    }

    public function plan(): void
    {
        header('Content-Type: application/json; charset=UTF-8');
        $input = $_POST;
        $contratoId = isset($input['contrato_id']) ? (int)$input['contrato_id'] : 0;
        if ($contratoId <= 0) {
            http_response_code(422);
            echo json_encode(['ok' => false, 'errors' => ['Contrato inválido.']]);
            return;
        }

        $options = [
            'fecha_inicio' => $input['fecha_inicio'] ?? null,
            'periodos' => isset($input['periodos']) ? (int)$input['periodos'] : 0,
            'dias_vencimiento' => isset($input['dias_vencimiento']) ? (int)$input['dias_vencimiento'] : 5,
        ];

        $service = new PlanPagosService();
        $result = $service->generar($contratoId, $options);

        if (!$result['ok']) {
            http_response_code(422);
            echo json_encode(['ok' => false, 'errors' => $result['errors'] ?? ['No se pudo generar el plan.']]);
            return;
        }

        $this->syncContratoEstado($contratoId);

        echo json_encode(['ok' => true, 'created' => (int)$result['created']]);
    }

    public function auto(): void
    {
        header('Content-Type: application/json; charset=UTF-8');
        $contratoId = isset($_POST['contrato_id']) ? (int)$_POST['contrato_id'] : 0;
        if ($contratoId <= 0) {
            http_response_code(422);
            echo json_encode(['ok' => false, 'errors' => ['Contrato inválido.']]);
            return;
        }

        $contrato = $this->contratos->find($contratoId);
        if ($contrato === null) {
            http_response_code(404);
            echo json_encode(['ok' => false, 'errors' => ['Contrato no encontrado.']]);
            return;
        }

        $fecha = date('Y-m-d');
        $periodo = $this->periodoAuto($fecha);

        $existing = $this->historial->findByContratoPeriodo($contratoId, $periodo);
        try {
            if ($existing) {
                $data = $existing;
                $montoTotal = isset($existing['monto_total']) ? (float)$existing['monto_total'] : 0.0;
                $data['fecha_emision'] = $data['fecha_emision'] ?: $fecha;
                $data['fecha_pago'] = $fecha;
                $data['monto_pagado'] = $montoTotal;
                $data['estado'] = 'pagado';
                $data['dias_mora'] = $this->calcularDiasMora($data['fecha_vencimiento'] ?? null, $fecha);
                $data['origen'] = 'automatico';
                $this->historial->update((int)$existing['id'], $data);
                $item = $this->historial->find((int)$existing['id']);
            } else {
                $base = isset($contrato['valor_base']) ? (float)$contrato['valor_base'] : (float)($contrato['valor_contratado'] ?? 0);
                $iva = isset($contrato['valor_iva']) ? (float)$contrato['valor_iva'] : round($base * self::IVA_RATE, 2);
                $total = isset($contrato['valor_total']) ? (float)$contrato['valor_total'] : round($base + $iva, 2);
                if ($total <= 0) {
                    http_response_code(422);
                    echo json_encode(['ok' => false, 'errors' => ['El contrato no tiene montos válidos.']]);
                    return;
                }
                $data = [
                    'id_cooperativa' => (int)($contrato['id_cooperativa'] ?? 0),
                    'id_contratacion' => $contratoId,
                    'periodo' => $periodo,
                    'fecha_emision' => $fecha,
                    'fecha_vencimiento' => $fecha,
                    'fecha_pago' => $fecha,
                    'monto_base' => $base,
                    'monto_iva' => $iva,
                    'monto_total' => $total,
                    'monto_pagado' => $total,
                    'dias_mora' => 0,
                    'origen' => 'automatico',
                    'estado' => 'pagado',
                    'observaciones' => '',
                ];
                $newId = $this->historial->create($data);
                $item = $this->historial->find($newId);
            }
        } catch (\Throwable $e) {
            Logger::error($e, 'HistorialController::auto');
            http_response_code(500);
            echo json_encode(['ok' => false, 'errors' => ['No se pudo registrar el pago.']]);
            return;
        }

        $this->syncContratoEstado($contratoId);
        $this->registrarCronogramaPago($item ?? [], $item ?? [], 'automático');
        echo json_encode(['ok' => true, 'item' => $item]);
    }

    public function pay($id): void
    {
        header('Content-Type: application/json; charset=UTF-8');
        $id = (int)$id;
        if ($id <= 0) {
            http_response_code(400);
            echo json_encode(['ok' => false, 'errors' => ['Registro inválido.']]);
            return;
        }

        $current = $this->historial->find($id);
        if ($current === null) {
            http_response_code(404);
            echo json_encode(['ok' => false, 'errors' => ['Registro no encontrado.']]);
            return;
        }
        $estadoActual = strtolower((string)($current['estado'] ?? ''));
        if ($estadoActual === 'anulado') {
            http_response_code(422);
            echo json_encode(['ok' => false, 'errors' => ['El registro está anulado.']]);
            return;
        }

        $payload = $_POST;
        $montoPagado = $this->toFloat($payload['monto_pagado'] ?? ($current['monto_total'] ?? 0));
        $fechaPago = trim((string)($payload['fecha_pago'] ?? date('Y-m-d')));

        if ($montoPagado < 0) {
            $montoPagado = 0;
        }

        $total = isset($current['monto_total']) ? (float)$current['monto_total'] : 0.0;
        if ($montoPagado > $total && $total > 0) {
            $montoPagado = $total;
        }

        $estado = $montoPagado >= $total && $total > 0 ? 'pagado' : ($montoPagado > 0 ? 'parcial' : 'pendiente');
        $diasMora = $this->calcularDiasMora($current['fecha_vencimiento'] ?? null, $fechaPago);

        $data = $current;
        $data['fecha_pago'] = $fechaPago;
        $data['monto_pagado'] = $montoPagado;
        $data['estado'] = $estado;
        $data['dias_mora'] = $diasMora;
        $data['origen'] = $data['origen'] ?? 'manual';

        try {
            $this->historial->update($id, $data);
            if (isset($current['id_contratacion'])) {
                $this->syncContratoEstado((int)$current['id_contratacion']);
            }
            $this->registrarCronogramaPago($data, $current, 'rápido');
        } catch (\Throwable $e) {
            Logger::error($e, 'HistorialController::pay');
            http_response_code(500);
            echo json_encode(['ok' => false, 'errors' => ['No se pudo registrar el pago.']]);
            return;
        }

        $updated = $this->historial->find($id);
        echo json_encode(['ok' => true, 'item' => $updated]);
    }

    private function parseInput(array $post): array
    {
        $data = [
            'id_cooperativa'   => isset($post['id_cooperativa']) ? (int)$post['id_cooperativa'] : 0,
            'id_contratacion'  => isset($post['id_contratacion']) && $post['id_contratacion'] !== '' ? (int)$post['id_contratacion'] : null,
            'periodo'          => trim((string)($post['periodo'] ?? '')),
            'fecha_emision'    => trim((string)($post['fecha_emision'] ?? '')),
            'fecha_vencimiento'=> trim((string)($post['fecha_vencimiento'] ?? '')),
            'fecha_pago'       => trim((string)($post['fecha_pago'] ?? '')),
            'monto_base'       => $this->toFloat($post['monto_base'] ?? 0),
            'monto_iva'        => $this->toFloat($post['monto_iva'] ?? 0),
            'retencion_iva'    => $this->toFloat($post['retencion_iva'] ?? 0),
            'retencion_fuente' => $this->toFloat($post['retencion_fuente'] ?? 0),
            'monto_total'      => $this->toFloat($post['monto_total'] ?? 0),
            'estado'           => trim((string)($post['estado'] ?? 'pendiente')),
            'observaciones'    => trim((string)($post['observaciones'] ?? '')),
            'detalles'         => trim((string)($post['detalles'] ?? '')),
            'comprobante_path' => substr(trim((string)($post['comprobante_path'] ?? '')), 0, 250),
            'monto_pagado'     => $this->toFloat($post['monto_pagado'] ?? 0),
            'dias_mora'        => 0,
            'origen'           => 'manual',
        ];

        $errors = [];
        if ($data['id_cooperativa'] <= 0) {
            $errors['id_cooperativa'] = 'Selecciona la entidad.';
        }
        if ($data['periodo'] === '') {
            $errors['periodo'] = 'Indica el periodo o referencia.';
        }
        if ($data['fecha_emision'] === '') {
            $errors['fecha_emision'] = 'Define la fecha de emisión.';
        }
        if ($data['monto_base'] <= 0) {
            $errors['monto_base'] = 'Ingresa un monto base válido.';
        }

        if ($data['monto_iva'] === 0.0) {
            $data['monto_iva'] = round($data['monto_base'] * self::IVA_RATE, 2);
        }
        if ($data['retencion_iva'] < 0) {
            $data['retencion_iva'] = 0.0;
        }
        if ($data['retencion_fuente'] < 0) {
            $data['retencion_fuente'] = 0.0;
        }
        if ($data['monto_total'] === 0.0) {
            $data['monto_total'] = round($data['monto_base'] + $data['monto_iva'] - $data['retencion_iva'] - $data['retencion_fuente'], 2);
        }

        if ($data['monto_pagado'] < 0) {
            $data['monto_pagado'] = 0.0;
        }
        if ($data['monto_pagado'] <= 0 && strtolower($data['estado']) === 'pagado' && $data['monto_total'] > 0) {
            $data['monto_pagado'] = $data['monto_total'];
        }
        if ($data['monto_pagado'] > $data['monto_total'] && $data['monto_total'] > 0) {
            $data['monto_pagado'] = $data['monto_total'];
        }

        if ($data['monto_pagado'] >= $data['monto_total'] && $data['monto_total'] > 0) {
            $data['estado'] = 'pagado';
        } elseif ($data['monto_pagado'] > 0) {
            $data['estado'] = 'parcial';
        }

        $data['dias_mora'] = $this->calcularDiasMora($data['fecha_vencimiento'], $data['fecha_pago']);

        if (strtolower($data['estado']) === 'parcial' && $data['monto_pagado'] <= 0) {
            $errors['monto_pagado'] = 'Define el monto pagado para registrar un pago parcial.';
        }

        return ['data' => $data, 'errors' => $errors];
    }

    private function toFloat($value): float
    {
        if ($value === null || $value === '') {
            return 0.0;
        }
        return (float)str_replace(',', '.', (string)$value);
    }

    private function calcularDiasMora($fechaVencimiento, $fechaPago): int
    {
        if ($fechaVencimiento === null || $fechaVencimiento === '' || $fechaPago === null || $fechaPago === '') {
            return 0;
        }
        $venc = date_create((string)$fechaVencimiento);
        $pago = date_create((string)$fechaPago);
        if (!$venc || !$pago) {
            return 0;
        }
        if ($pago <= $venc) {
            return 0;
        }
        $diff = $venc->diff($pago);
        return (int)$diff->format('%a');
    }

    private function periodoAuto(string $fecha): string
    {
        $dt = date_create($fecha);
        if (!$dt) {
            return $fecha;
        }
        $meses = ['Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'];
        $mes = (int)$dt->format('n');
        $anio = $dt->format('Y');
        $label = $meses[$mes - 1] ?? $fecha;
        return $label . ' ' . $anio;
    }

    private function syncContratoEstado(int $contratoId): void
    {
        if ($contratoId <= 0) {
            return;
        }

        $resumen = $this->historial->resumenEstadosPorContrato($contratoId);
        $estado = 'pendiente';
        if (!empty($resumen['vencido'])) {
            $estado = 'vencido';
        } elseif (!empty($resumen['parcial'])) {
            $estado = 'parcial';
        } elseif (!empty($resumen['pendiente'])) {
            $estado = 'pendiente';
        } elseif (!empty($resumen['pagado'])) {
            $estado = 'pagado';
        } elseif (!empty($resumen['anulado'])) {
            $estado = 'anulado';
        }

        $this->contratos->actualizarEstadoPago($contratoId, $estado);
    }

    private function registrarCronogramaPago(array $data, array $item, string $modo): void
    {
        $idCoop = isset($data['id_cooperativa']) ? (int)$data['id_cooperativa'] : (int)($item['id_cooperativa'] ?? 0);
        $idContr = isset($data['id_contratacion']) ? (int)$data['id_contratacion'] : (int)($item['id_contratacion'] ?? 0);
        $periodo = (string)($data['periodo'] ?? $item['periodo'] ?? '');
        $estado = (string)($data['estado'] ?? $item['estado'] ?? '');
        $montoTotal = isset($data['monto_total']) ? (float)$data['monto_total'] : (float)($item['monto_total'] ?? 0);
        $montoPagado = isset($data['monto_pagado']) ? (float)$data['monto_pagado'] : (float)($item['monto_pagado'] ?? 0);
        $fecha = (string)($data['fecha_pago'] ?? $item['fecha_pago'] ?? $data['fecha_emision'] ?? $item['fecha_emision'] ?? date('Y-m-d'));

        $partes = [];
        $partes[] = 'Pago ' . $modo;
        if ($periodo !== '') {
            $partes[] = 'Periodo ' . $periodo;
        }
        if ($montoPagado > 0) {
            $partes[] = 'Pago $' . number_format($montoPagado, 2);
        }
        if ($montoTotal > 0) {
            $partes[] = 'Total $' . number_format($montoTotal, 2);
        }
        if ($estado !== '') {
            $partes[] = 'Estado ' . $estado;
        }
        $descripcion = implode(' · ', array_filter($partes));

        $this->cronograma->registrar([
            'id_cooperativa' => $idCoop,
            'id_contratacion' => $idContr > 0 ? $idContr : null,
            'fecha' => $fecha,
            'tipo' => 'Pago',
            'canal' => $modo === 'automático' ? 'Automático' : 'Plataforma',
            'descripcion' => $descripcion,
            'responsable_id' => $this->currentUserId(),
            'creado_por' => $this->currentUserId(),
        ]);
    }

    private function currentUserId(): int
    {
        return isset($_SESSION['auth']['id']) ? (int)$_SESSION['auth']['id'] : 0;
    }
}
