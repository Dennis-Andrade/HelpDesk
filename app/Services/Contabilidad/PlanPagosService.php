<?php
declare(strict_types=1);

namespace App\Services\Contabilidad;

use App\Repositories\Contabilidad\ContratoRepository;
use App\Repositories\Contabilidad\HistorialRepository;

final class PlanPagosService
{
    private ContratoRepository $contratos;
    private HistorialRepository $historial;

    public function __construct(?ContratoRepository $contratos = null, ?HistorialRepository $historial = null)
    {
        $this->contratos = $contratos ?? new ContratoRepository();
        $this->historial = $historial ?? new HistorialRepository();
    }

    public function generar(int $contratoId, array $options = []): array
    {
        if ($contratoId <= 0) {
            return ['ok' => false, 'errors' => ['Contrato inválido.'], 'created' => 0];
        }

        $contrato = $this->contratos->find($contratoId);
        if ($contrato === null) {
            return ['ok' => false, 'errors' => ['Contrato no encontrado.'], 'created' => 0];
        }

        $periodo = $this->resolvePeriodo($contrato);
        $intervalo = $this->intervaloMeses($periodo);
        if ($intervalo === 0) {
            return ['ok' => false, 'errors' => ['El contrato no tiene un periodo válido.'], 'created' => 0];
        }

        $fechaInicio = $this->resolveFechaInicio($contrato, $options);
        if ($fechaInicio === null) {
            return ['ok' => false, 'errors' => ['La fecha de inicio es inválida.'], 'created' => 0];
        }

        $fechaFin = $this->resolveFechaFin($contrato);
        $maxPeriodos = isset($options['periodos']) ? (int)$options['periodos'] : 0;
        $diasVencimiento = isset($options['dias_vencimiento']) ? (int)$options['dias_vencimiento'] : 5;
        if ($diasVencimiento < 0) {
            $diasVencimiento = 0;
        }

        $periodos = $this->calcularPeriodos($fechaInicio, $fechaFin, $intervalo, $maxPeriodos);
        if ($periodos < 1) {
            return ['ok' => false, 'errors' => ['No se pudieron calcular periodos del plan.'], 'created' => 0];
        }

        $existentes = $this->historial->listarPeriodos($contratoId);
        $base = isset($contrato['valor_contratado']) ? (float)$contrato['valor_contratado'] : 0.0;
        $iva = isset($contrato['valor_iva']) ? (float)$contrato['valor_iva'] : 0.0;
        $total = isset($contrato['valor_total']) ? (float)$contrato['valor_total'] : 0.0;
        if ($total <= 0 && $base > 0) {
            $total = $base + $iva;
        }
        if ($total <= 0) {
            return ['ok' => false, 'errors' => ['El contrato no tiene un valor válido para generar el plan.'], 'created' => 0];
        }

        $rows = [];
        $fecha = $fechaInicio;
        for ($i = 0; $i < $periodos; $i += 1) {
            if ($fechaFin !== null && $fecha > $fechaFin) {
                break;
            }

            $label = $this->periodoLabel($fecha, $periodo);
            if ($label !== '' && in_array($label, $existentes, true)) {
                $fecha = $this->sumarMeses($fecha, $intervalo);
                continue;
            }

            $vencimiento = $diasVencimiento > 0 ? $fecha->modify('+' . $diasVencimiento . ' days') : $fecha;

            $rows[] = [
                'id_cooperativa' => (int)($contrato['id_cooperativa'] ?? 0),
                'id_contratacion' => $contratoId,
                'periodo' => $label !== '' ? $label : $fecha->format('Y-m'),
                'fecha_emision' => $fecha->format('Y-m-d'),
                'fecha_vencimiento' => $vencimiento->format('Y-m-d'),
                'fecha_pago' => null,
                'monto_base' => $base,
                'monto_iva' => $iva,
                'monto_total' => $total,
                'monto_pagado' => 0,
                'dias_mora' => 0,
                'estado' => 'pendiente',
                'origen' => 'plan',
                'comprobante_path' => null,
                'observaciones' => null,
            ];

            $fecha = $this->sumarMeses($fecha, $intervalo);
        }

        if (!$rows) {
            return ['ok' => true, 'errors' => [], 'created' => 0];
        }

        $created = $this->historial->batchCreate($rows);

        return ['ok' => true, 'errors' => [], 'created' => $created];
    }

    private function resolvePeriodo(array $contrato): string
    {
        $periodo = trim((string)($contrato['periodo_facturacion'] ?? ''));
        if ($periodo === '') {
            $periodo = trim((string)($contrato['tipo_contrato'] ?? ''));
        }
        return $periodo;
    }

    private function intervaloMeses(string $periodo): int
    {
        $periodo = strtolower(trim($periodo));
        if ($periodo === 'mensual') {
            return 1;
        }
        if ($periodo === 'trimestral') {
            return 3;
        }
        if ($periodo === 'semestral') {
            return 6;
        }
        if ($periodo === 'anual') {
            return 12;
        }
        return 0;
    }

    private function resolveFechaInicio(array $contrato, array $options): ?\DateTimeImmutable
    {
        $raw = $options['fecha_inicio'] ?? $contrato['fecha_contratacion'] ?? null;
        if ($raw === null || $raw === '') {
            return null;
        }
        $dt = \DateTimeImmutable::createFromFormat('Y-m-d', (string)$raw);
        if ($dt instanceof \DateTimeImmutable) {
            return $dt;
        }
        $dt = date_create_immutable((string)$raw);
        return $dt instanceof \DateTimeImmutable ? $dt : null;
    }

    private function resolveFechaFin(array $contrato): ?\DateTimeImmutable
    {
        $caducidad = trim((string)($contrato['fecha_caducidad'] ?? ''));
        if ($caducidad === '') {
            return null;
        }
        $dt = \DateTimeImmutable::createFromFormat('Y-m-d', $caducidad);
        return $dt instanceof \DateTimeImmutable ? $dt : null;
    }

    private function calcularPeriodos(\DateTimeImmutable $inicio, ?\DateTimeImmutable $fin, int $intervalo, int $maxPeriodos): int
    {
        if ($fin === null) {
            return $maxPeriodos > 0 ? $maxPeriodos : 6;
        }

        $count = 0;
        $current = $inicio;
        while ($current <= $fin) {
            $count += 1;
            $current = $this->sumarMeses($current, $intervalo);
            if ($count > 300) {
                break;
            }
        }
        return $count;
    }

    private function sumarMeses(\DateTimeImmutable $date, int $meses): \DateTimeImmutable
    {
        return $date->modify('+' . $meses . ' months');
    }

    private function periodoLabel(\DateTimeImmutable $fecha, string $periodo): string
    {
        $periodo = strtolower(trim($periodo));
        $year = $fecha->format('Y');
        $month = (int)$fecha->format('n');

        if ($periodo === 'mensual') {
            return $fecha->format('Y-m');
        }
        if ($periodo === 'trimestral') {
            $quarter = (int)ceil($month / 3);
            return $year . '-Q' . $quarter;
        }
        if ($periodo === 'semestral') {
            $sem = $month <= 6 ? 1 : 2;
            return $year . '-S' . $sem;
        }
        if ($periodo === 'anual') {
            return $year;
        }

        return $fecha->format('Y-m');
    }
}
