<?php
declare(strict_types=1);
namespace App\Services\Comercial;
use App\Repositories\Comercial\BitacoraRepository;
final class BitacoraService
{
    private BitacoraRepository $repo;
    private const ACCIONES = [
        'prospecto_creado' => 'Prospecto creado',
        'prospecto_editado' => 'Prospecto editado',
        'prospecto_eliminado' => 'Prospecto eliminado',
        'prospecto_convertido' => 'Prospecto convertido a entidad',
        'seguimiento_creado' => 'Seguimiento registrado',
        'seguimiento_editado' => 'Seguimiento editado',
        'propuesta_aprobada' => 'Propuesta aprobada',
        'propuesta_rechazada' => 'Propuesta rechazada',
        'contrato_cerrado' => 'Contrato cerrado',
        'contrato_cancelado' => 'Contrato cancelado',
        'contrato_digital_creado' => 'Contrato digital creado',
        'entidad_creada' => 'Entidad creada',
        'entidad_editada' => 'Entidad editada',
        'ticket_creado' => 'Ticket creado',
        'ticket_editado' => 'Ticket editado',
        'ticket_cerrado' => 'Ticket cerrado',
        'documento_generado' => 'Documento generado',
        'contacto_creado' => 'Contacto creado',
        'contacto_editado' => 'Contacto editado',
        'contacto_eliminado' => 'Contacto eliminado',
        'entidad_eliminada' => 'Entidad eliminada',
    ];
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
        $descripcionFinal = $descripcion ?? (self::ACCIONES[$accion] ?? $accion);
        try {
            return $this->repo->registrar([
                'usuario_id' => $usuarioId,
                'accion' => $accion,
                'modulo' => 'comercial',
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
    public function prospectoCreado(int $prospectoId, string $nombre, ?int $usuarioId = null): int
    {
        return $this->registrar(
            'prospecto_creado',
            $usuarioId,
            'prospecto',
            $prospectoId,
            $nombre,
            "Se registró el prospecto: {$nombre}"
        );
    }
    public function prospectoEditado(int $prospectoId, string $nombre, ?int $usuarioId = null): int
    {
        return $this->registrar(
            'prospecto_editado',
            $usuarioId,
            'prospecto',
            $prospectoId,
            $nombre,
            "Se editó el prospecto: {$nombre}"
        );
    }
    public function prospectoConvertido(int $prospectoId, string $nombre, int $entidadId, ?int $usuarioId = null): int
    {
        return $this->registrar(
            'prospecto_convertido',
            $usuarioId,
            'prospecto',
            $prospectoId,
            $nombre,
            "El prospecto {$nombre} fue convertido a entidad",
            ['entidad_id' => $entidadId]
        );
    }
    public function seguimientoCreado(
        int $ticketId,
        string $tipo,
        string $estadoGestion,
        ?string $entidadNombre = null,
        ?int $usuarioId = null
    ): int {
        $descripcion = "Seguimiento de {$tipo} - Estado: {$estadoGestion}";
        if ($entidadNombre) {
            $descripcion .= " para {$entidadNombre}";
        }
        return $this->registrar(
            'seguimiento_creado',
            $usuarioId,
            'ticket',
            $ticketId,
            $entidadNombre,
            $descripcion,
            ['tipo' => $tipo, 'estado_gestion' => $estadoGestion]
        );
    }
    public function propuestaAprobada(int $ticketId, int $prospectoId, string $nombre, ?int $usuarioId = null): int
    {
        return $this->registrar(
            'propuesta_aprobada',
            $usuarioId,
            'prospecto',
            $prospectoId,
            $nombre,
            "La propuesta de {$nombre} fue aprobada y pasó a contrato",
            ['ticket_id' => $ticketId]
        );
    }
    public function propuestaRechazada(int $ticketId, int $prospectoId, string $nombre, ?int $usuarioId = null): int
    {
        return $this->registrar(
            'propuesta_rechazada',
            $usuarioId,
            'prospecto',
            $prospectoId,
            $nombre,
            "La propuesta de {$nombre} fue rechazada",
            ['ticket_id' => $ticketId]
        );
    }
    public function contratoCerrado(int $ticketId, int $prospectoId, string $nombre, int $entidadId, ?int $usuarioId = null): int
    {
        return $this->registrar(
            'contrato_cerrado',
            $usuarioId,
            'prospecto',
            $prospectoId,
            $nombre,
            "El contrato de {$nombre} fue cerrado exitosamente y se creó la entidad",
            ['ticket_id' => $ticketId, 'entidad_id' => $entidadId]
        );
    }
    public function contratoCancelado(int $ticketId, int $prospectoId, string $nombre, ?int $usuarioId = null): int
    {
        return $this->registrar(
            'contrato_cancelado',
            $usuarioId,
            'prospecto',
            $prospectoId,
            $nombre,
            "El contrato de {$nombre} fue cancelado",
            ['ticket_id' => $ticketId]
        );
    }
    public function entidadCreada(int $entidadId, string $nombre, ?int $usuarioId = null): int
    {
        return $this->registrar(
            'entidad_creada',
            $usuarioId,
            'entidad',
            $entidadId,
            $nombre,
            "Se registró la entidad: {$nombre}"
        );
    }
    public function entidadEditada(int $entidadId, string $nombre, ?int $usuarioId = null): int
    {
        return $this->registrar(
            'entidad_editada',
            $usuarioId,
            'entidad',
            $entidadId,
            $nombre,
            "Se editó la entidad: {$nombre}"
        );
    }
    public function ticketCreado(int $ticketId, string $codigo, ?string $entidadNombre = null, ?int $usuarioId = null): int
    {
        $descripcion = "Se creó el ticket {$codigo}";
        if ($entidadNombre) {
            $descripcion .= " para {$entidadNombre}";
        }
        return $this->registrar(
            'ticket_creado',
            $usuarioId,
            'ticket',
            $ticketId,
            $entidadNombre,
            $descripcion
        );
    }
    public function ticketCerrado(int $ticketId, string $codigo, ?string $entidadNombre = null, ?int $usuarioId = null): int
    {
        return $this->registrar(
            'ticket_cerrado',
            $usuarioId,
            'ticket',
            $ticketId,
            $entidadNombre,
            "Se cerró el ticket {$codigo}"
        );
    }
    public function contactoCreado(int $contactoId, string $nombre, ?string $entidadNombre = null, ?int $usuarioId = null): int
    {
        $descripcion = "Se registró el contacto: {$nombre}";
        if ($entidadNombre) {
            $descripcion .= " ({$entidadNombre})";
        }
        return $this->registrar(
            'contacto_creado',
            $usuarioId,
            'contacto',
            $contactoId,
            $nombre,
            $descripcion
        );
    }
    public function contactoEditado(int $contactoId, string $nombre, ?string $entidadNombre = null, ?int $usuarioId = null): int
    {
        $descripcion = "Se editó el contacto: {$nombre}";
        if ($entidadNombre) {
            $descripcion .= " ({$entidadNombre})";
        }
        return $this->registrar(
            'contacto_editado',
            $usuarioId,
            'contacto',
            $contactoId,
            $nombre,
            $descripcion
        );
    }
    public function contactoEliminado(int $contactoId, string $nombre, ?int $usuarioId = null): int
    {
        return $this->registrar(
            'contacto_eliminado',
            $usuarioId,
            'contacto',
            $contactoId,
            $nombre,
            "Se desactivó el contacto: {$nombre}"
        );
    }
    public function entidadEliminada(int $entidadId, string $nombre, ?int $usuarioId = null): int
    {
        return $this->registrar(
            'entidad_eliminada',
            $usuarioId,
            'entidad',
            $entidadId,
            $nombre,
            "Se eliminó la entidad: {$nombre}"
        );
    }
    public function listar(array $filters = [], int $limit = 50, int $offset = 0): array
    {
        return $this->repo->listar($filters, $limit, $offset);
    }
    public function contarTotal(array $filters = []): int
    {
        return $this->repo->contarTotal($filters);
    }
    public function listarPorEntidad(string $entidadTipo, int $entidadId, int $limit = 20): array
    {
        return $this->repo->listarPorEntidad($entidadTipo, $entidadId, $limit);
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