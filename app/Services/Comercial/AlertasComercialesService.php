<?php
declare(strict_types=1);
namespace App\Services\Comercial;
use App\Repositories\Comercial\AlertaComercialRepository;
use App\Repositories\Shared\NotificacionesRepository;
final class AlertasComercialesService
{
    private AlertaComercialRepository $alertas;
    private NotificacionesRepository $notificaciones;
    public function __construct(
        ?AlertaComercialRepository $alertas = null,
        ?NotificacionesRepository $notificaciones = null
    ) {
        $this->alertas = $alertas ?? new AlertaComercialRepository();
        $this->notificaciones = $notificaciones ?? new NotificacionesRepository();
    }
    public function procesarPendientes(int $usuarioId): void
    {
        if ($usuarioId < 1) {
            return;
        }
        $pendientes = $this->alertas->obtenerPendientesPorUsuario($usuarioId, 60);
        if (!$pendientes) {
            return;
        }
        foreach ($pendientes as $alerta) {
            $alertaId = isset($alerta['id']) ? (int)$alerta['id'] : 0;
            if ($alertaId < 1) {
                continue;
            }
            $titulo = isset($alerta['titulo']) ? (string)$alerta['titulo'] : 'Alerta comercial';
            $mensaje = $this->construirMensaje($alerta);
            $url = $this->resolverUrl($alerta);
            try {
                $this->notificaciones->crearSiNoExiste(
                    $usuarioId,
                    'alerta_comercial',
                    $titulo,
                    $mensaje,
                    $url,
                    $alertaId
                );
                $this->alertas->marcarNotificada($alertaId);
            } catch (\Throwable $e) {
            }
        }
    }
    private function construirMensaje(array $alerta): string
    {
        $detalle = isset($alerta['mensaje']) ? trim((string)$alerta['mensaje']) : '';
        $entidad = isset($alerta['entidad_nombre']) ? trim((string)$alerta['entidad_nombre']) : '';
        $fechaRaw = isset($alerta['fecha_alerta']) ? (string)$alerta['fecha_alerta'] : '';
        $fecha = '';
        if ($fechaRaw !== '') {
            $timestamp = strtotime($fechaRaw);
            if ($timestamp !== false) {
                $fecha = date('d/m/Y H:i', $timestamp);
            }
        }
        $partes = [];
        if ($detalle !== '') {
            $partes[] = $detalle;
        }
        if ($entidad !== '') {
            $partes[] = 'Entidad: ' . $entidad;
        }
        if ($fecha !== '') {
            $partes[] = 'Recordatorio: ' . $fecha;
        }
        return $partes ? implode(' · ', $partes) : 'Recordatorio comercial';
    }
    private function resolverUrl(array $alerta): string
    {
        $ticketId = isset($alerta['ticket_id']) ? (int)$alerta['ticket_id'] : 0;
        $ticketProspectoId = isset($alerta['ticket_prospecto_id']) ? (int)$alerta['ticket_prospecto_id'] : 0;
        $prospectoId = isset($alerta['prospecto_id']) ? (int)$alerta['prospecto_id'] : 0;
        if ($ticketId > 0) {
            if ($ticketProspectoId > 0) {
                return '/comercial/gestion/ver?id=' . $ticketId;
            }
            return '/comercial/gestiones-entidades/tickets/ver?id=' . $ticketId;
        }
        if ($prospectoId > 0) {
            return '/comercial/prospectos/editar?id=' . $prospectoId;
        }
        return '/comercial/gestion';
    }
}