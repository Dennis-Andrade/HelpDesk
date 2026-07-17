<?php
declare(strict_types=1);

namespace App\Services\Sistemas;

use App\Repositories\Sistemas\TicketRepository;
use App\Repositories\Comercial\EntidadRepository;
use App\Repositories\Shared\NotificacionesRepository;
use App\Services\Sistemas\CronogramaService;

final class InventarioTicketService
{
    private const ENTIDAD_NOMBRE = 'VIP G';

    private TicketRepository $tickets;
    private EntidadRepository $entidades;
    private NotificacionesRepository $notificaciones;
    private CronogramaService $cronograma;
    private ?int $vipId = null;

    public function __construct(
        ?TicketRepository $tickets = null,
        ?EntidadRepository $entidades = null,
        ?NotificacionesRepository $notificaciones = null,
        ?CronogramaService $cronograma = null
    ) {
        $this->tickets = $tickets ?? new TicketRepository();
        $this->entidades = $entidades ?? new EntidadRepository();
        $this->notificaciones = $notificaciones ?? new NotificacionesRepository();
        $this->cronograma = $cronograma ?? new CronogramaService();
    }

    public function crearPorDano(array $equipo, ?int $usuarioId = null): ?int
    {
        $inventarioId = isset($equipo['id']) ? (int)$equipo['id'] : 0;
        if ($inventarioId <= 0) {
            return null;
        }

        $existente = $this->tickets->findActivoPorInventario($inventarioId);
        if ($existente !== null && isset($existente['id'])) {
            return (int)$existente['id'];
        }

        $vipId = $this->vipId();
        if ($vipId <= 0) {
            return null;
        }

        $nombre = trim((string)($equipo['nombre'] ?? 'Equipo'));
        $codigo = trim((string)($equipo['codigo'] ?? ''));
        $serie = trim((string)($equipo['serie'] ?? ''));
        $marca = trim((string)($equipo['marca'] ?? ''));
        $modelo = trim((string)($equipo['modelo'] ?? ''));
        $responsable = trim((string)($equipo['responsable'] ?? ''));
        $contacto = trim((string)($equipo['responsable_contacto'] ?? ''));
        $fechaEntrega = trim((string)($equipo['fecha_entrega'] ?? ''));
        $comentarios = trim((string)($equipo['comentarios'] ?? ''));

        $asunto = 'Reparación de equipo: ' . ($nombre !== '' ? $nombre : 'Equipo') . ($codigo !== '' ? ' (' . $codigo . ')' : '');

        $detalle = [];
        if ($nombre !== '') { $detalle[] = 'Equipo: ' . $nombre; }
        if ($codigo !== '') { $detalle[] = 'Código: ' . $codigo; }
        if ($serie !== '') { $detalle[] = 'Serie: ' . $serie; }
        if ($marca !== '' || $modelo !== '') { $detalle[] = 'Modelo: ' . trim($marca . ' ' . $modelo); }
        if ($responsable !== '') { $detalle[] = 'Responsable: ' . $responsable; }
        if ($contacto !== '') { $detalle[] = 'Contacto: ' . $contacto; }
        if ($fechaEntrega !== '') { $detalle[] = 'Fecha de entrega: ' . $fechaEntrega; }
        $detalle[] = 'Estado registrado: Dañado';
        if ($comentarios !== '') { $detalle[] = 'Observaciones: ' . $comentarios; }

        $descripcion = implode("\n", $detalle);
        if ($descripcion === '') {
            $descripcion = 'Solicitud de reparación de equipo registrado como dañado.';
        }

        $uid = $usuarioId ?? $this->currentUserId();

        $data = [
            'id_cooperativa' => $vipId,
            'asunto' => $asunto,
            'categoria' => 'Soporte técnico',
            'prioridad' => 'Medio',
            'estado' => 'Abierto',
            'descripcion' => $descripcion,
            'observaciones' => $comentarios !== '' ? $comentarios : null,
            'id_usuario_reporta' => $uid ?? 0,
            'responsable_id' => null,
            'fecha_apertura' => date('Y-m-d H:i:s'),
            'fecha_cierre' => null,
            'destino_departamento_id' => null,
            'destino_tipo_id' => null,
            'creado_por' => $uid ?? null,
            'inventario_id' => $inventarioId,
        ];

        try {
            $ticketId = $this->tickets->create($data);
        } catch (\Throwable $e) {
            return null;
        }
        if ($ticketId > 0) {
            $this->cronograma->ticketCreado($ticketId, $asunto, self::ENTIDAD_NOMBRE, $uid);
            $this->notificarUsuarios($ticketId, $asunto);
        }

        return $ticketId > 0 ? $ticketId : null;
    }

    private function vipId(): int
    {
        if ($this->vipId !== null) {
            return $this->vipId;
        }

        try {
            $entidad = $this->entidades->findByNombre(self::ENTIDAD_NOMBRE);
        } catch (\Throwable $e) {
            $entidad = null;
        }

        if ($entidad && isset($entidad['id']) && (int)$entidad['id'] > 0) {
            $this->vipId = (int)$entidad['id'];
            return $this->vipId;
        }

        try {
            $id = $this->entidades->create([
                'nombre' => self::ENTIDAD_NOMBRE,
                'tipo_entidad' => 'cooperativa',
                'activa' => true,
            ]);
            $this->vipId = $id;
            return $id;
        } catch (\Throwable $e) {
            return 0;
        }
    }

    private function currentUserId(): ?int
    {
        $id = $_SESSION['auth']['id_usuario'] ?? $_SESSION['auth']['id'] ?? null;
        return $id !== null ? (int)$id : null;
    }

    private function notificarUsuarios(int $ticketId, string $asunto): void
    {
        $usuarios = $this->tickets->listadoUsuarios();
        if (!$usuarios) {
            return;
        }
        $url = '/tickets/ver?modulo=sistemas&id=' . $ticketId;
        $mensaje = 'Nuevo ticket generado por inventario: ' . $asunto;

        foreach ($usuarios as $usuario) {
            $uid = isset($usuario['id']) ? (int)$usuario['id'] : 0;
            if ($uid <= 0) {
                continue;
            }
            try {
                $this->notificaciones->crear($uid, 'ticket', 'Nuevo ticket de inventario', $mensaje, $url);
            } catch (\Throwable $e) {
            }
        }
    }
}
