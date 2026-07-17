<?php
use App\Services\Shared\Pagination;
function alerta_h($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
function alerta_fecha(?string $value): string
{
    if ($value === null || $value === '') {
        return 'Sin fecha';
    }
    $timestamp = strtotime($value);
    if ($timestamp === false) {
        return (string)$value;
    }
    $hoy = strtotime('today');
    $manana = strtotime('tomorrow');
    $ayer = strtotime('yesterday');
    $fechaDate = strtotime(date('Y-m-d', $timestamp));
    if ($fechaDate === $hoy) {
        return 'Hoy ' . date('H:i', $timestamp);
    } elseif ($fechaDate === $manana) {
        return 'Mañana ' . date('H:i', $timestamp);
    } elseif ($fechaDate === $ayer) {
        return 'Ayer ' . date('H:i', $timestamp);
    }
    $dias = ['domingo', 'lunes', 'martes', 'miércoles', 'jueves', 'viernes', 'sábado'];
    $meses = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
    $diaSemana = $dias[(int)date('w', $timestamp)];
    $dia = date('j', $timestamp);
    $mes = $meses[(int)date('n', $timestamp) - 1];
    $hora = date('H:i', $timestamp);
    return ucfirst($diaSemana) . ' ' . $dia . ' de ' . $mes . ', ' . $hora;
}
function alerta_tiempo_relativo(?string $value): string
{
    if ($value === null || $value === '') {
        return '';
    }
    $timestamp = strtotime($value);
    if ($timestamp === false) {
        return '';
    }
    $ahora = time();
    $diff = $timestamp - $ahora;
    $diffDias = floor($diff / 86400);
    if ($diff < 0) {
        $diffAbs = abs($diff);
        if ($diffAbs < 3600) {
            $mins = floor($diffAbs / 60);
            return 'Hace ' . $mins . ' min';
        } elseif ($diffAbs < 86400) {
            $horas = floor($diffAbs / 3600);
            return 'Hace ' . $horas . ' hora' . ($horas > 1 ? 's' : '');
        } else {
            $dias = floor($diffAbs / 86400);
            return 'Hace ' . $dias . ' día' . ($dias > 1 ? 's' : '');
        }
    } else {
        if ($diff < 3600) {
            $mins = floor($diff / 60);
            return 'En ' . $mins . ' min';
        } elseif ($diff < 86400) {
            $horas = floor($diff / 3600);
            return 'En ' . $horas . ' hora' . ($horas > 1 ? 's' : '');
        } else {
            $dias = floor($diff / 86400);
            return 'En ' . $dias . ' día' . ($dias > 1 ? 's' : '');
        }
    }
}
$items = isset($items) && is_array($items) ? $items : [];
$toast = isset($toast) && is_array($toast) ? $toast : null;
$total = isset($total) ? (int)$total : 0;
$page = isset($page) ? (int)$page : 1;
$perPage = isset($perPage) ? (int)$perPage : 12;
$pagination = Pagination::fromRequest([
    'page' => $page,
    'perPage' => $perPage,
], 1, $perPage, $total);
$pages = $pagination->pages();
$prev = max(1, $page - 1);
$next = min($pages, $page + 1);
$currentUrl = $_SERVER['REQUEST_URI'] ?? '/comercial/alertas';
$grupos = [
    'vencida' => ['label' => 'Pendientes atrasadas', 'icon' => 'warning', 'items' => [], 'class' => 'urgencia-vencida'],
    'hoy' => ['label' => 'Pendientes de hoy', 'icon' => 'schedule', 'items' => [], 'class' => 'urgencia-hoy'],
    'futura' => ['label' => 'Pendientes futuras', 'icon' => 'event_upcoming', 'items' => [], 'class' => 'urgencia-futura'],
];
foreach ($items as $item) {
    $urgencia = isset($item['urgencia']) ? (string)$item['urgencia'] : 'futura';
    if (isset($grupos[$urgencia])) {
        $grupos[$urgencia]['items'][] = $item;
    } else {
        $grupos['futura']['items'][] = $item;
    }
}
?>
<section class="ent-list ent-list--cards" aria-labelledby="alertas-title">
  <?php $crumbs = [['href'=>'/comercial/dashboard','label'=>'Comercial'], ['label'=>'Notificaciones']]; ?>
  <?php include __DIR__ . '/../../partials/breadcrumbs.php'; ?>
  <header class="ent-toolbar">
    <div class="ent-toolbar__lead">
      <h1 id="alertas-title" class="ent-title">Notificaciones Comerciales</h1>
      <p class="ent-toolbar__caption">
        Recordatorios programados para gestiones comerciales &middot;
        <?= alerta_h((string)$total) ?> registros &middot; Página <?= alerta_h((string)$page) ?> de <?= alerta_h((string)$pages) ?>
      </p>
    </div>
  </header>
  <?php if ($toast !== null): ?>
    <div id="ent-toast" class="ent-toast ent-toast--<?= alerta_h($toast['variant'] ?? 'info') ?>" role="status" aria-live="polite">
      <?= alerta_h($toast['message'] ?? '') ?>
    </div>
  <?php endif; ?>
  <?php if (!$items): ?>
    <div class="card alerta-empty">No hay notificaciones programadas.</div>
  <?php else: ?>
    <?php foreach ($grupos as $grupoKey => $grupo): ?>
      <?php if (!empty($grupo['items'])): ?>
        <div class="alertas-section alertas-section--<?= alerta_h($grupoKey) ?>">
          <div class="alertas-section__header <?= alerta_h($grupo['class']) ?>">
            <span class="material-symbols-outlined"><?= alerta_h($grupo['icon']) ?></span>
            <h2><?= alerta_h($grupo['label']) ?></h2>
            <span class="alertas-section__count"><?= count($grupo['items']) ?></span>
          </div>
          <div class="alertas-grid">
            <?php foreach ($grupo['items'] as $alerta): ?>
              <?php
                $id = isset($alerta['id']) ? (int)$alerta['id'] : 0;
                $fechaRaw = isset($alerta['fecha_alerta']) ? (string)$alerta['fecha_alerta'] : '';
                $fechaTexto = alerta_fecha($fechaRaw);
                $tiempoRelativo = alerta_tiempo_relativo($fechaRaw);
                $timestamp = $fechaRaw !== '' ? strtotime($fechaRaw) : false;
                $esProgramada = $timestamp !== false && $timestamp > time();
                if ($grupoKey === 'vencida') {
                    $estado = 'Atrasada';
                    $estadoClass = 'alerta-badge--pendiente';
                } elseif ($grupoKey === 'hoy') {
                    $estado = 'Para hoy';
                    $estadoClass = 'alerta-badge--pendiente';
                } else {
                    $estado = $esProgramada ? 'Programada' : 'Pendiente';
                    $estadoClass = $esProgramada ? 'alerta-badge--programada' : 'alerta-badge--pendiente';
                }
                $entidad = isset($alerta['entidad_nombre']) ? (string)$alerta['entidad_nombre'] : '';
                $tipo = isset($alerta['tipo_solicitud']) ? (string)$alerta['tipo_solicitud'] : '';
                $mensaje = isset($alerta['mensaje']) ? (string)$alerta['mensaje'] : '';
                $ticketId = isset($alerta['ticket_id']) ? (int)$alerta['ticket_id'] : 0;
                $ticketProspectoId = isset($alerta['ticket_prospecto_id']) ? (int)$alerta['ticket_prospecto_id'] : 0;
                $prospectoId = isset($alerta['prospecto_id']) ? (int)$alerta['prospecto_id'] : 0;
                if ($ticketId > 0) {
                    $url = $ticketProspectoId > 0
                        ? '/comercial/gestion/ver?id=' . $ticketId
                        : '/comercial/gestiones-entidades/tickets/ver?id=' . $ticketId;
                } elseif ($prospectoId > 0) {
                    $url = '/comercial/prospectos/editar?id=' . $prospectoId;
                } else {
                    $url = '/comercial/gestion';
                }
                $cardClass = 'alerta-card--' . $grupoKey;
              ?>
              <article class="alerta-card <?= alerta_h($cardClass) ?>">
                <div class="alerta-card__header">
                  <div>
                    <h3 class="alerta-card__title"><?= alerta_h($alerta['titulo'] ?? 'Notificación') ?></h3>
                    <?php if ($entidad !== ''): ?>
                      <p class="alerta-card__subtitle"><?= alerta_h($entidad) ?></p>
                    <?php endif; ?>
                  </div>
                  <span class="alerta-badge <?= alerta_h($estadoClass) ?>"><?= alerta_h($estado) ?></span>
                </div>
                <div class="alerta-card__meta">
                  <span class="alerta-card__fecha">
                    <span class="material-symbols-outlined">schedule</span>
                    <?= alerta_h($fechaTexto) ?>
                  </span>
                  <?php if ($tiempoRelativo !== ''): ?>
                    <span class="alerta-card__tiempo-relativo alerta-card__tiempo-relativo--<?= $grupoKey ?>"><?= alerta_h($tiempoRelativo) ?></span>
                  <?php endif; ?>
                </div>
                <?php if ($tipo !== ''): ?>
                  <div class="alerta-card__tipo">
                    <span class="material-symbols-outlined">label</span>
                    <?= alerta_h($tipo) ?>
                  </div>
                <?php endif; ?>
                <?php if ($mensaje !== ''): ?>
                  <p class="alerta-card__message"><?= alerta_h($mensaje) ?></p>
                <?php endif; ?>
                <div class="alerta-card__actions">
                  <a class="btn btn-primary" href="<?= alerta_h($url) ?>">
                    <span class="material-symbols-outlined" aria-hidden="true">open_in_new</span>
                    Ver gestión
                  </a>
                  <form method="post" action="/comercial/alertas/<?= $id ?>/eliminar" onsubmit="return confirm('¿Eliminar esta notificación?');">
                    <input type="hidden" name="redirect_to" value="<?= alerta_h($currentUrl) ?>">
                    <button type="submit" class="btn btn-outline btn-alerta-eliminar">
                      <span class="material-symbols-outlined" aria-hidden="true">delete</span>
                      Eliminar
                    </button>
                  </form>
                </div>
              </article>
            <?php endforeach; ?>
          </div>
        </div>
      <?php endif; ?>
    <?php endforeach; ?>
  <?php endif; ?>
  <?php if ($pages > 1): ?>
    <nav class="pagination" aria-label="Paginación">
      <a class="btn btn-outline<?= $page <= 1 ? ' disabled' : '' ?>" href="/comercial/alertas?page=<?= $prev ?>&perPage=<?= $perPage ?>">Anterior</a>
      <span aria-live="polite">Página <?= alerta_h((string)$page) ?> de <?= alerta_h((string)$pages) ?></span>
      <a class="btn btn-outline<?= $page >= $pages ? ' disabled' : '' ?>" href="/comercial/alertas?page=<?= $next ?>&perPage=<?= $perPage ?>">Siguiente</a>
    </nav>
  <?php endif; ?>
</section>