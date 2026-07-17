<?php
declare(strict_types=1);

namespace App\Services\Sistemas;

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
                'modulo' => 'sistemas',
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
        $descripcion = 'Ticket registrado: ' . $asunto;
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
        $descripcion = 'Estado del ticket actualizado a ' . $estado;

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
        $descripcion = 'Ticket finalizado con estado ' . $estado;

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

    public function inventarioCreado(int $inventarioId, string $nombre, string $estado, ?int $usuarioId = null): int
    {
        $descripcion = 'Equipo registrado: ' . $nombre . ' · Estado: ' . $estado;

        return $this->registrar(
            'inventario_creado',
            $usuarioId,
            'inventario',
            $inventarioId,
            $nombre,
            $descripcion,
            ['estado' => $estado]
        );
    }

    public function inventarioActualizado(int $inventarioId, string $nombre, ?int $usuarioId = null): int
    {
        $descripcion = 'Equipo actualizado: ' . $nombre;

        return $this->registrar(
            'inventario_editado',
            $usuarioId,
            'inventario',
            $inventarioId,
            $nombre,
            $descripcion
        );
    }

    public function inventarioEstado(int $inventarioId, string $estado, ?int $usuarioId = null, ?string $nombre = null): int
    {
        $descripcion = 'Cambio de estado de inventario a ' . $estado;
        if ($nombre) {
            $descripcion = 'Equipo ' . $nombre . ' · Estado: ' . $estado;
        }

        return $this->registrar(
            'inventario_estado',
            $usuarioId,
            'inventario',
            $inventarioId,
            $nombre,
            $descripcion,
            ['estado' => $estado]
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
