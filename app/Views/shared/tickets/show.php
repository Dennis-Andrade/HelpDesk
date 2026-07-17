<?php
function ticket_view_h($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
$ticket = $ticket ?? [];
$historial = is_array($historial ?? null) ? $historial : [];
$modulo = isset($modulo) ? (string)$modulo : '';
$codigo = isset($ticket['codigo']) ? (string)$ticket['codigo'] : '';
$asunto = isset($ticket['asunto']) ? (string)$ticket['asunto'] : '';
$cooperativa = isset($ticket['cooperativa']) ? (string)$ticket['cooperativa'] : '';
$descripcion = isset($ticket['descripcion']) ? (string)$ticket['descripcion'] : '';
$observaciones = isset($ticket['observaciones']) ? (string)$ticket['observaciones'] : '';
$estado = isset($ticket['estado']) ? (string)$ticket['estado'] : '';
$prioridad = isset($ticket['prioridad']) ? (string)$ticket['prioridad'] : '';
$reportado = isset($ticket['reportado_por']) ? (string)$ticket['reportado_por'] : '';
$responsable = isset($ticket['responsable_nombre']) ? (string)$ticket['responsable_nombre'] : '';
$fecha = isset($ticket['fecha_apertura']) ? (string)$ticket['fecha_apertura'] : '';
?>
<section class="ent-container">
  <header class="ticket-detail__header">
    <div>
      <?php if ($codigo !== ''): ?>
        <p class="ticket-detail__code"><?= ticket_view_h($codigo) ?></p>
      <?php endif; ?>
      <h1 class="ent-title"><?= ticket_view_h($asunto !== '' ? $asunto : 'Detalle del ticket') ?></h1>
      <?php if ($modulo !== ''): ?>
        <p class="ticket-detail__subtitle"><?= ticket_view_h($modulo) ?></p>
      <?php endif; ?>
    </div>
  </header>
  <dl class="ticket-detail__meta">
    <div>
      <dt>Estado</dt>
      <dd><?= ticket_view_h($estado) ?></dd>
    </div>
    <div>
      <dt>Prioridad</dt>
      <dd><?= ticket_view_h($prioridad) ?></dd>
    </div>
    <div>
      <dt>Cooperativa</dt>
      <dd><?= ticket_view_h($cooperativa) ?></dd>
    </div>
    <div>
      <dt>Responsable</dt>
      <dd><?= ticket_view_h($responsable !== '' ? $responsable : 'Sin asignar') ?></dd>
    </div>
    <div>
      <dt>Reportado por</dt>
      <dd><?= ticket_view_h($reportado) ?></dd>
    </div>
    <div>
      <dt>Fecha</dt>
      <dd><?= ticket_view_h($fecha) ?></dd>
    </div>
  </dl>
  <section class="ticket-detail__body">
    <h2 class="ticket-detail__section-title">Descripción</h2>
    <p class="ticket-detail__description"><?= nl2br(ticket_view_h($descripcion)) ?></p>
    <?php if ($observaciones !== ''): ?>
      <div class="ticket-detail__solution">
        <h3>Observaciones</h3>
        <p><?= nl2br(ticket_view_h($observaciones)) ?></p>
      </div>
    <?php endif; ?>
  </section>
  <section class="card ticket-followup">
    <div class="ticket-followup__head">
      <div>
        <h2 class="ticket-detail__section-title">Historial de seguimiento</h2>
        <p class="ticket-followup__caption"><?= count($historial) ?> gestiones registradas para este ticket.</p>
      </div>
    </div>
    <?php if (!$historial): ?>
      <div class="ticket-followup__empty">
        <span class="material-symbols-outlined" aria-hidden="true">event_available</span>
        <p>Aun no se registran seguimientos para este ticket.</p>
      </div>
    <?php else: ?>
      <div class="ticket-followup__list">
        <?php foreach ($historial as $item): ?>
          <?php
            $seguimientoFecha = isset($item['fecha_actividad']) ? (string)$item['fecha_actividad'] : '';
            $seguimientoFin   = isset($item['fecha_finalizacion']) ? (string)$item['fecha_finalizacion'] : '';
            $responsableSeg   = isset($item['responsable']) ? (string)$item['responsable'] : '';
            $tipoSeg          = isset($item['tipo']) ? (string)$item['tipo'] : '';
            $canal            = isset($item['canal']) ? (string)$item['canal'] : '';
            $descripcionSeg   = isset($item['descripcion']) ? (string)$item['descripcion'] : '';
            $observacionesSeg = isset($item['observaciones']) ? (string)$item['observaciones'] : '';
            $archivoNombre    = isset($item['archivo_nombre']) ? (string)$item['archivo_nombre'] : '';
            $archivoPath      = isset($item['archivo_path']) ? (string)$item['archivo_path'] : '';
          ?>
          <article class="ticket-followup-card">
            <div class="ticket-followup-card__meta">
              <span>
                <strong><?= ticket_view_h($tipoSeg) ?></strong>
                <?php if ($canal !== ''): ?>
                  - <?= ticket_view_h($canal) ?>
                <?php endif; ?>
                <?php if ($responsableSeg !== ''): ?>
                  - <?= ticket_view_h($responsableSeg) ?>
                <?php endif; ?>
              </span>
              <span>
                <?= ticket_view_h($seguimientoFecha) ?>
                <?php if ($seguimientoFin !== ''): ?>
                  &ndash; <?= ticket_view_h($seguimientoFin) ?>
                <?php endif; ?>
              </span>
            </div>
            <p class="ticket-followup-card__description"><?= nl2br(ticket_view_h($descripcionSeg)) ?></p>
            <?php if ($observacionesSeg !== ''): ?>
              <div class="ticket-followup-card__obs">
                <strong>Observaciones:</strong> <?= nl2br(ticket_view_h($observacionesSeg)) ?>
              </div>
            <?php endif; ?>
            <?php if ($archivoNombre !== '' && $archivoPath !== ''): ?>
              <a class="ticket-followup-card__attachment" href="/storage/<?= ticket_view_h(ltrim($archivoPath, '/')) ?>" target="_blank" rel="noopener">
                <span class="material-symbols-outlined" aria-hidden="true">attach_file</span>
                <?= ticket_view_h($archivoNombre) ?>
              </a>
            <?php endif; ?>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </section>
</section>