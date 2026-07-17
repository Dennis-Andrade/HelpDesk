<?php
declare(strict_types=1);

namespace App\Services\Contabilidad;

use App\Repositories\Contabilidad\SeguimientoRepository;
use App\Repositories\Comercial\EntidadRepository;

final class CronogramaService
{
    private const ENTIDAD_INTERNA = 'INTERNO - CONTABILIDAD';

    private SeguimientoRepository $seguimientos;
    private EntidadRepository $entidades;
    private ?int $entidadInternaId = null;

    public function __construct(?SeguimientoRepository $seguimientos = null, ?EntidadRepository $entidades = null)
    {
        $this->seguimientos = $seguimientos ?? new SeguimientoRepository();
        $this->entidades = $entidades ?? new EntidadRepository();
    }

    public function registrar(array $data): void
    {
        $idCooperativa = isset($data['id_cooperativa']) ? (int)$data['id_cooperativa'] : 0;
        if ($idCooperativa <= 0) {
            $idCooperativa = $this->entidadInternaId();
        }
        if ($idCooperativa <= 0) {
            return;
        }

        $descripcion = trim((string)($data['descripcion'] ?? ''));
        if ($descripcion === '') {
            return;
        }

        $payload = [
            'id_cooperativa' => $idCooperativa,
            'id_contratacion' => $data['id_contratacion'] ?? null,
            'fecha_inicio' => $data['fecha'] ?? date('Y-m-d'),
            'fecha_fin' => $data['fecha_fin'] ?? null,
            'tipo' => $data['tipo'] ?? 'Otro',
            'canal' => $data['canal'] ?? 'Plataforma',
            'descripcion' => $descripcion,
            'observaciones' => $data['observaciones'] ?? '',
            'responsable_id' => $data['responsable_id'] ?? null,
            'ticket_id' => $data['ticket_id'] ?? null,
            'datos_ticket' => $data['datos_ticket'] ?? null,
            'creado_por' => $data['creado_por'] ?? null,
        ];

        try {
            $this->seguimientos->create($payload);
        } catch (\Throwable $e) {
        }
    }

    private function entidadInternaId(): int
    {
        if ($this->entidadInternaId !== null) {
            return $this->entidadInternaId;
        }

        try {
            $entidad = $this->entidades->findByNombre(self::ENTIDAD_INTERNA);
        } catch (\Throwable $e) {
            $entidad = null;
        }

        if ($entidad && isset($entidad['id']) && (int)$entidad['id'] > 0) {
            $this->entidadInternaId = (int)$entidad['id'];
            return $this->entidadInternaId;
        }

        try {
            $id = $this->entidades->create([
                'nombre' => self::ENTIDAD_INTERNA,
                'tipo_entidad' => 'cooperativa',
                'activa' => true,
            ]);
            $this->entidadInternaId = $id;
            return $id;
        } catch (\Throwable $e) {
            return 0;
        }
    }
}
