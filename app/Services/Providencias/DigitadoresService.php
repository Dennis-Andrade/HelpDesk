<?php
declare(strict_types=1);

namespace App\Services\Providencias;

use App\Repositories\Providencias\DigitadoresRepository;
use RuntimeException;

final class DigitadoresService
{
    private DigitadoresRepository $repository;

    public function __construct(?DigitadoresRepository $repository = null)
    {
        $this->repository = $repository ?? new DigitadoresRepository();
    }

    public function listarAgrupados(int $page, int $perPage, array $filtros = array()): array
    {
        $page    = max(1, $page);
        $perPage = max(10, min(100, $perPage));
        $offset  = ($page - 1) * $perPage;

        try {
            $total = $this->repository->contar($filtros);
            $agrupados = $this->repository->agrupadosPorMes($perPage, $offset, $filtros);
            $mesesDisponibles = $this->repository->obtenerMesesConRegistros();
        } catch (\Throwable $e) {
            throw new RuntimeException('Error al listar archivos digitadores', 0, $e);
        }

        return array(
            'agrupados'          => $agrupados,
            'total'              => $total,
            'page'               => $page,
            'perPage'            => $perPage,
            'meses_disponibles'  => $mesesDisponibles,
        );
    }

    public function crear(array $datos, int $idUsuario): int
    {
        $nombreArchivo = isset($datos['nombre_archivo']) ? trim($datos['nombre_archivo']) : '';
        if ($nombreArchivo === '') {
            throw new RuntimeException('El nombre del archivo es obligatorio');
        }

        $asunto = isset($datos['asunto']) ? trim($datos['asunto']) : '';
        if ($asunto === '') {
            throw new RuntimeException('El asunto es obligatorio');
        }

        $digitador = isset($datos['digitador']) ? trim($datos['digitador']) : '';
        if ($digitador === '') {
            throw new RuntimeException('El digitador es obligatorio');
        }

        $extension = pathinfo($nombreArchivo, PATHINFO_EXTENSION);
        $extension = $extension !== '' ? strtolower($extension) : 'desconocido';

        $tipoArchivo = $this->determinarTipoArchivo($extension);

        $datosGuardar = array(
            'nombre_archivo'       => $nombreArchivo,
            'extension'            => $extension,
            'tipo_archivo'         => $tipoArchivo,
            'asunto'               => $asunto,
            'digitador'            => $digitador,
            'descripcion'          => isset($datos['descripcion']) ? trim($datos['descripcion']) : null,
            'fecha_registro'       => isset($datos['fecha_registro']) ? $datos['fecha_registro'] : date('Y-m-d'),
            'fecha_revision'       => isset($datos['fecha_revision']) && $datos['fecha_revision'] !== '' ? $datos['fecha_revision'] : null,
            'estado'               => 'Registrado',
            'id_usuario_registro'  => $idUsuario,
            'observaciones'        => isset($datos['observaciones']) ? trim($datos['observaciones']) : null,
        );

        try {
            return $this->repository->crear($datosGuardar);
        } catch (\Throwable $e) {
            throw new RuntimeException('Error al registrar el archivo digitador', 0, $e);
        }
    }

    public function actualizarEstadoMasivo(array $ids, string $nuevoEstado, int $idUsuario): bool
    {
        $estadosPermitidos = array('Registrado', 'En proceso', 'Incompleto', 'Completado');

        if (!in_array($nuevoEstado, $estadosPermitidos, true)) {
            throw new RuntimeException('Estado no válido');
        }

        if (empty($ids)) {
            throw new RuntimeException('No se seleccionaron archivos');
        }

        try {
            return $this->repository->actualizarEstado($ids, $nuevoEstado, $idUsuario);
        } catch (\Throwable $e) {
            throw new RuntimeException('Error al actualizar estado de archivos', 0, $e);
        }
    }

    public function obtenerPorId(int $id): ?array
    {
        try {
            return $this->repository->obtenerPorId($id);
        } catch (\Throwable $e) {
            throw new RuntimeException('Error al obtener archivo digitador', 0, $e);
        }
    }

    public function eliminar(int $id): bool
    {
        try {
            return $this->repository->eliminar($id);
        } catch (\Throwable $e) {
            throw new RuntimeException('Error al eliminar archivo digitador', 0, $e);
        }
    }

    private function determinarTipoArchivo(string $extension): string
    {
        $extension = strtolower($extension);

        $mapaTipos = array(
            'pdf'  => 'pdf',
            'xlsx' => 'excel',
            'xls'  => 'excel',
            'csv'  => 'excel',
            'doc'  => 'word',
            'docx' => 'word',
        );

        return isset($mapaTipos[$extension]) ? $mapaTipos[$extension] : 'otro';
    }
}
