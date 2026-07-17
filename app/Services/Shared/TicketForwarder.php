<?php
declare(strict_types=1);

namespace App\Services\Shared;

use App\Repositories\Comercial\TicketRepository as ComercialTicketRepository;
use App\Repositories\Contabilidad\TicketRepository as ContabilidadTicketRepository;
use App\Repositories\Cumplimiento\TicketRepository as CumplimientoTicketRepository;
use App\Repositories\Providencias\TicketRepository as ProvidenciasTicketRepository;
use App\Repositories\Redes\TicketRepository as RedesTicketRepository;
use App\Repositories\RRHH\TicketRepository as RRHHTicketRepository;
use App\Repositories\Shared\BaseTicketRepository;
use App\Repositories\Sistemas\TicketRepository as SistemasTicketRepository;
use RuntimeException;

final class TicketForwarder
{
    public const DEP_COMERCIAL     = 1;
    public const DEP_CONTABILIDAD  = 2;
    public const DEP_SISTEMAS      = 3;
    public const DEP_CUMPLIMIENTO  = 4;
    public const DEP_PROVIDENCIAS  = 6;
    public const DEP_REDES         = 7;
    public const DEP_RRHH          = 8;

    private array $repositories;

    private BaseTicketRepository $sourceRepository;

    public function __construct(BaseTicketRepository $sourceRepository, ?array $repositories = null)
    {
        $this->sourceRepository = $sourceRepository;
        $this->repositories = $repositories ?: [
            self::DEP_COMERCIAL    => new ComercialTicketRepository(),
            self::DEP_CONTABILIDAD => new ContabilidadTicketRepository(),
            self::DEP_SISTEMAS     => new SistemasTicketRepository(),
            self::DEP_CUMPLIMIENTO => new CumplimientoTicketRepository(),
            self::DEP_PROVIDENCIAS => new ProvidenciasTicketRepository(),
            self::DEP_REDES        => new RedesTicketRepository(),
            self::DEP_RRHH         => new RRHHTicketRepository(),
        ];
    }

    public function forward(array $data, int $destinoDepartamentoId, string $moduloOrigen): void
    {
        $repoDestino = $this->repositories[$destinoDepartamentoId] ?? null;
        if ($repoDestino === null) {
            throw new RuntimeException('El departamento de destino no está soportado.');
        }

        $tipoNombre = $this->resolveTipoNombre($destinoDepartamentoId, $data['destino_tipo_id'] ?? null);
        $payload = $data;
        $payload['responsable_id'] = null;
        $payload['destino_departamento_id'] = null;
        $payload['destino_tipo_id'] = null;
        if ($tipoNombre !== '') {
            $payload['categoria'] = $tipoNombre;
        }
        $payload['observaciones'] = $this->appendOrigenNota(
            isset($data['observaciones']) ? (string)$data['observaciones'] : '',
            $moduloOrigen,
            $tipoNombre
        );

        $repoDestino->create($payload);
    }

    private function resolveTipoNombre(int $departamentoId, $tipoId): string
    {
        $tipoId = (int)$tipoId;
        if ($tipoId <= 0) {
            return '';
        }

        $tipos = $this->sourceRepository->tiposPorDepartamento();
        if (!isset($tipos[$departamentoId])) {
            return '';
        }

        foreach ($tipos[$departamentoId] as $tipo) {
            if (!isset($tipo['id'])) {
                continue;
            }
            if ((int)$tipo['id'] === $tipoId) {
                return isset($tipo['nombre']) ? (string)$tipo['nombre'] : '';
            }
        }

        return '';
    }

    private function appendOrigenNota(string $observaciones, string $origen, string $tipoNombre): string
    {
        $nota = 'Derivado desde ' . $origen;
        if ($tipoNombre !== '') {
            $nota .= ' - Categoria destino: ' . $tipoNombre;
        }

        if ($observaciones === '') {
            return $nota;
        }

        return $observaciones . ' - ' . $nota;
    }
}
