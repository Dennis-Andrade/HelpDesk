<?php
declare(strict_types=1);
namespace App\Services\Comercial;
use App\Repositories\Comercial\ProspectoRepository;
use App\Services\Shared\ValidationService;
final class BuscarProspectosService
{
    private ProspectoRepository $repository;
    private ValidationService $validator;
    public function __construct(?ProspectoRepository $repository = null, ?ValidationService $validator = null)
    {
        $this->repository = $repository ?? new ProspectoRepository();
        $this->validator = $validator ?? new ValidationService();
    }
    public function buscar(string $q, int $page, int $perPage = 10, array $filters = []): array
    {
        $normalizedFilters = $this->normalizarFiltros($filters, $q);
        $term = $normalizedFilters['q'];
        if ($page < 1) {
            $page = 1;
        }
        if ($perPage < 1) {
            $perPage = 10;
        } elseif ($perPage > 60) {
            $perPage = 60;
        }
        $result = $this->repository->search($term, $page, $perPage, $normalizedFilters);
        $items = array_map(function (array $row): array {
            return $this->mapProspecto($row);
        }, $result['items']);
        return [
            'items' => $items,
            'total' => (int)($result['total'] ?? 0),
            'page' => (int)($result['page'] ?? $page),
            'perPage' => (int)($result['perPage'] ?? $perPage),
        ];
    }
    private function mapProspecto(array $row): array
    {
        return [
            'id' => isset($row['id']) ? (int)$row['id'] : 0,
            'nombre' => isset($row['nombre']) ? (string)$row['nombre'] : '',
            'tipo_entidad' => isset($row['tipo_entidad']) ? (string)$row['tipo_entidad'] : '',
            'segmento_id' => isset($row['segmento_id']) ? (int)$row['segmento_id'] : null,
            'grupo_entidad' => isset($row['grupo_entidad']) ? (int)$row['grupo_entidad'] : null,
            'ruc' => isset($row['ruc']) ? (string)$row['ruc'] : '',
            'representante_legal_nombre' => isset($row['representante_legal_nombre']) ? (string)$row['representante_legal_nombre'] : '',
            'representante_legal_celular' => isset($row['representante_legal_celular']) ? (string)$row['representante_legal_celular'] : '',
            'oficial_cumplimiento_nombre' => isset($row['oficial_cumplimiento_nombre']) ? (string)$row['oficial_cumplimiento_nombre'] : '',
            'telefono_fijo' => isset($row['telefono_fijo']) ? (string)$row['telefono_fijo'] : '',
            'correo_empresarial' => isset($row['correo_empresarial']) ? (string)$row['correo_empresarial'] : '',
            'provincia_id' => isset($row['provincia_id']) ? (int)$row['provincia_id'] : null,
            'provincia_nombre' => isset($row['provincia_nombre']) ? (string)$row['provincia_nombre'] : '',
            'canton_id' => isset($row['canton_id']) ? (int)$row['canton_id'] : null,
            'canton_nombre' => isset($row['canton_nombre']) ? (string)$row['canton_nombre'] : '',
            'core_financiero' => isset($row['core_financiero']) ? (string)$row['core_financiero'] : '',
            'created_at' => isset($row['created_at']) ? (string)$row['created_at'] : '',
        ];
    }
    public function normalizarFiltros(array $filters, ?string $q = null): array
    {
        $term = trim((string)($q ?? $filters['q'] ?? ''));
        if ($term !== '' && !$this->validator->stringLength($term, 3, 120)) {
            $term = '';
        }
        $provinciaId = isset($filters['provincia']) ? (int)$filters['provincia'] : (int)($filters['provincia_id'] ?? 0);
        if ($provinciaId <= 0) {
            $provinciaId = null;
        }
        $cantonId = isset($filters['canton']) ? (int)$filters['canton'] : (int)($filters['canton_id'] ?? 0);
        if ($cantonId <= 0) {
            $cantonId = null;
        }
        $segmentoId = isset($filters['segmento']) ? (int)$filters['segmento'] : (int)($filters['segmento_id'] ?? 0);
        if ($segmentoId <= 0) {
            $segmentoId = null;
        }
        $grupo = isset($filters['grupo']) ? (int)$filters['grupo'] : (int)($filters['grupo_entidad'] ?? 0);
        if ($grupo <= 0) {
            $grupo = null;
        }
        $tipoEntidadRaw = trim((string)($filters['tipo'] ?? $filters['tipo_entidad'] ?? ''));
        $tipoEntidadNormalized = $tipoEntidadRaw !== '' ? str_replace(' ', '_', strtolower($tipoEntidadRaw)) : null;
        $tiposPermitidos = [
            'cooperativa',
            'mutualista',
            'sujeto_no_financiero',
            'sujeto_financiero',
            'caja_ahorros',
            'casa_valores',
            'banca_segundo_piso',
            'sujeto_natural',
            'sujeto_juridico',
        ];
        if ($tipoEntidadNormalized !== null && !in_array($tipoEntidadNormalized, $tiposPermitidos, true)) {
            $tipoEntidadNormalized = null;
        }
        return [
            'q' => $term,
            'provincia_id' => $provinciaId,
            'canton_id' => $cantonId,
            'segmento_id' => $segmentoId,
            'grupo_entidad' => $grupo,
            'tipo_entidad' => $tipoEntidadNormalized,
        ];
    }
}