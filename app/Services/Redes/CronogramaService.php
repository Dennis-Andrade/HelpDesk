<?php
declare(strict_types=1);

namespace App\Services\Redes;

use App\Repositories\Comercial\BitacoraRepository;

final class CronogramaService
{
    private BitacoraRepository $repo;

    public function __construct(?BitacoraRepository $repo = null)
    {
        $this->repo = $repo ?? new BitacoraRepository();
    }

    public function registrar(
        string $accion,
        ?int $usuarioId = null,
        ?string $entidadTipo = null,
        ?int $entidadId = null,
        ?string $entidadNombre = null,
        ?string $descripcion = null,
        ?array $datosAdicionales = null
    ): int {
        $usuarioId = $usuarioId ?? $this->getCurrentUserId();
        $descripcionFinal = $descripcion ?? $accion;

        try {
            return $this->repo->registrar([
                'usuario_id' => $usuarioId,
                'accion' => $accion,
                'modulo' => 'redes',
                'entidad_tipo' => $entidadTipo,
                'entidad_id' => $entidadId,
                'entidad_nombre' => $entidadNombre,
                'descripcion' => $descripcionFinal,
                'datos_adicionales' => $datosAdicionales ? json_encode($datosAdicionales, JSON_UNESCAPED_UNICODE) : null,
                'ip_address' => $this->getClientIp(),
            ]);
        } catch (\Throwable $e) {
            return 0;
        }
    }

    public function monitoreoCreado(int $id, string $tipo, ?string $fecha, int $peps, ?int $usuarioId = null): int
    {
        $descripcion = 'Monitoreo PEPs registrado';
        if ($tipo !== '') {
            $descripcion .= ' · ' . $tipo;
        }
        if ($fecha !== null && $fecha !== '') {
            $descripcion .= ' · Fecha: ' . $fecha;
        }
        if ($peps > 0) {
            $descripcion .= ' · PEPs: ' . $peps;
        }

        return $this->registrar(
            'peps_creado',
            $usuarioId,
            'monitoreo_peps',
            $id,
            null,
            $descripcion,
            ['tipo' => $tipo, 'fecha' => $fecha, 'peps' => $peps]
        );
    }

    public function monitoreoActualizado(int $id, string $tipo, ?string $fecha, int $peps, ?int $usuarioId = null): int
    {
        $descripcion = 'Monitoreo PEPs actualizado';
        if ($tipo !== '') {
            $descripcion .= ' · ' . $tipo;
        }
        if ($fecha !== null && $fecha !== '') {
            $descripcion .= ' · Fecha: ' . $fecha;
        }
        if ($peps > 0) {
            $descripcion .= ' · PEPs: ' . $peps;
        }

        return $this->registrar(
            'peps_actualizado',
            $usuarioId,
            'monitoreo_peps',
            $id,
            null,
            $descripcion,
            ['tipo' => $tipo, 'fecha' => $fecha, 'peps' => $peps]
        );
    }

    public function monitoreoEliminado(int $id, string $tipo, ?string $fecha, int $peps, ?int $usuarioId = null): int
    {
        $descripcion = 'Monitoreo PEPs eliminado';
        if ($tipo !== '') {
            $descripcion .= ' · ' . $tipo;
        }
        if ($fecha !== null && $fecha !== '') {
            $descripcion .= ' · Fecha: ' . $fecha;
        }
        if ($peps > 0) {
            $descripcion .= ' · PEPs: ' . $peps;
        }

        return $this->registrar(
            'peps_eliminado',
            $usuarioId,
            'monitoreo_peps',
            $id,
            null,
            $descripcion,
            ['tipo' => $tipo, 'fecha' => $fecha, 'peps' => $peps]
        );
    }

    public function llamadaCreada(int $id, string $entidadNombre, ?string $fecha, ?int $usuarioId = null): int
    {
        $descripcion = 'Llamada registrada';
        if ($entidadNombre !== '') {
            $descripcion .= ' · Entidad: ' . $entidadNombre;
        }
        if ($fecha !== null && $fecha !== '') {
            $descripcion .= ' · Fecha: ' . $fecha;
        }

        return $this->registrar(
            'llamada_registrada',
            $usuarioId,
            'llamada',
            $id,
            $entidadNombre !== '' ? $entidadNombre : null,
            $descripcion,
            ['fecha' => $fecha]
        );
    }

    public function llamadaActualizada(int $id, string $entidadNombre, ?string $fecha, ?int $usuarioId = null): int
    {
        $descripcion = 'Llamada actualizada';
        if ($entidadNombre !== '') {
            $descripcion .= ' · Entidad: ' . $entidadNombre;
        }
        if ($fecha !== null && $fecha !== '') {
            $descripcion .= ' · Fecha: ' . $fecha;
        }

        return $this->registrar(
            'llamada_actualizada',
            $usuarioId,
            'llamada',
            $id,
            $entidadNombre !== '' ? $entidadNombre : null,
            $descripcion,
            ['fecha' => $fecha]
        );
    }

    public function llamadaEliminada(int $id, string $entidadNombre, ?string $fecha, ?int $usuarioId = null): int
    {
        $descripcion = 'Llamada eliminada';
        if ($entidadNombre !== '') {
            $descripcion .= ' · Entidad: ' . $entidadNombre;
        }
        if ($fecha !== null && $fecha !== '') {
            $descripcion .= ' · Fecha: ' . $fecha;
        }

        return $this->registrar(
            'llamada_eliminada',
            $usuarioId,
            'llamada',
            $id,
            $entidadNombre !== '' ? $entidadNombre : null,
            $descripcion,
            ['fecha' => $fecha]
        );
    }

    public function documentoSubido(int $id, string $titulo, ?int $usuarioId = null): int
    {
        $descripcion = 'Documento subido';
        if ($titulo !== '') {
            $descripcion .= ' · ' . $titulo;
        }

        return $this->registrar(
            'documento_subido',
            $usuarioId,
            'documento',
            $id,
            $titulo !== '' ? $titulo : null,
            $descripcion
        );
    }

    public function documentoEliminado(int $id, string $titulo, ?int $usuarioId = null): int
    {
        $descripcion = 'Documento eliminado';
        if ($titulo !== '') {
            $descripcion .= ' · ' . $titulo;
        }

        return $this->registrar(
            'documento_eliminado',
            $usuarioId,
            'documento',
            $id,
            $titulo !== '' ? $titulo : null,
            $descripcion
        );
    }

    private function getCurrentUserId(): ?int
    {
        $id = $_SESSION['auth']['id_usuario'] ?? $_SESSION['auth']['id'] ?? null;
        return $id !== null ? (int)$id : null;
    }

    private function getClientIp(): ?string
    {
        $ip = $_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['HTTP_CLIENT_IP'] ?? $_SERVER['REMOTE_ADDR'] ?? null;
        if ($ip !== null && strpos($ip, ',') !== false) {
            $ip = trim(explode(',', $ip)[0]);
        }
        return $ip;
    }
}
