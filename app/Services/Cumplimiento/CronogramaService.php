<?php
declare(strict_types=1);

namespace App\Services\Cumplimiento;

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
                'modulo' => 'cumplimiento',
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

    public function ticketCreado(int $ticketId, string $asunto, ?string $entidadNombre = null, ?int $usuarioId = null): int
    {
        $descripcion = 'Solicitud registrada: ' . $asunto;
        if ($entidadNombre) {
            $descripcion .= ' · Entidad: ' . $entidadNombre;
        }

        return $this->registrar(
            'ticket_creado',
            $usuarioId,
            'ticket',
            $ticketId,
            $entidadNombre,
            $descripcion,
            ['asunto' => $asunto]
        );
    }

    public function ticketActualizado(int $ticketId, string $estado, ?int $usuarioId = null): int
    {
        $descripcion = 'Estado de la solicitud actualizado a ' . $estado;

        return $this->registrar(
            'ticket_actualizado',
            $usuarioId,
            'ticket',
            $ticketId,
            null,
            $descripcion,
            ['estado' => $estado]
        );
    }

    public function ticketCerrado(int $ticketId, string $estado, ?int $usuarioId = null): int
    {
        $descripcion = 'Solicitud finalizada con estado ' . $estado;

        return $this->registrar(
            'ticket_cerrado',
            $usuarioId,
            'ticket',
            $ticketId,
            null,
            $descripcion,
            ['estado' => $estado]
        );
    }

    public function seguimientoCreado(int $ticketId, string $tipo, string $estadoGestion, ?string $entidadNombre = null, ?int $usuarioId = null): int
    {
        $descripcion = 'Seguimiento ' . $tipo . ' · Estado: ' . $estadoGestion;
        if ($entidadNombre) {
            $descripcion .= ' · Entidad: ' . $entidadNombre;
        }

        return $this->registrar(
            'seguimiento_ticket',
            $usuarioId,
            'ticket',
            $ticketId,
            $entidadNombre,
            $descripcion,
            ['tipo' => $tipo, 'estado_gestion' => $estadoGestion]
        );
    }

    public function documentoSubido(int $documentoId, string $titulo, ?string $servicio = null, ?int $usuarioId = null): int
    {
        $descripcion = 'Documento subido: ' . $titulo;
        if ($servicio) {
            $descripcion .= ' · Servicio: ' . $servicio;
        }

        return $this->registrar(
            'documento_subido',
            $usuarioId,
            'documento',
            $documentoId,
            $titulo,
            $descripcion,
            ['titulo' => $titulo, 'servicio' => $servicio]
        );
    }

    public function documentoEliminado(int $documentoId, string $titulo, ?int $usuarioId = null): int
    {
        $descripcion = 'Documento eliminado: ' . $titulo;

        return $this->registrar(
            'documento_eliminado',
            $usuarioId,
            'documento',
            $documentoId,
            $titulo,
            $descripcion,
            ['titulo' => $titulo]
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
