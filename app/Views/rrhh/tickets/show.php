<?php
if (!function_exists('rrhh_ticket_detail_h')) {
    function rrhh_ticket_detail_h($value): string
    {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }
}
if (!function_exists('rrhh_ticket_detail_format')) {
    function rrhh_ticket_detail_format(?string $value, string $format = 'd/m/Y H:i'): string
    {
        if ($value === null || trim($value) === '') {
            return '-';
        }
        $timestamp = strtotime($value);
        if ($timestamp === false) {
            return rrhh_ticket_detail_h($value);
        }
        return date($format, $timestamp);
    }
}
$ticket        = is_array($ticket ?? null) ? $ticket : [];
$historial     = is_array($historial ?? null) ? $historial : [];
$responsables  = is_array($responsables ?? null) ? $responsables : [];
$seguimientoTipos = is_array($seguimientoTipos ?? null) ? $seguimientoTipos : [];
$toast         = isset($toast) && is_array($toast) ? $toast : null;
$redirectTo    = isset($redirectTo) ? (string)$redirectTo : '/rrhh/tickets';
$currentUserId = isset($currentUserId) ? (int)$currentUserId : null;
$departamentoId = isset($departamentoId) ? (int)$departamentoId : 0;
$departamentos  = is_array($departamentos ?? null) ? $departamentos : [];
$ticketId      = isset($ticket['id']) ? (int)$ticket['id'] : 0;
$codigo        = isset($ticket['codigo']) ? (string)$ticket['codigo'] : '';
$asunto        = isset($ticket['asunto']) ? (string)$ticket['asunto'] : '';
$estado        = isset($ticket['estado']) ? (string)$ticket['estado'] : '';
$prioridad     = isset($ticket['prioridad']) ? (string)$ticket['prioridad'] : '';
$categoria     = isset($ticket['categoria']) ? (string)$ticket['categoria'] : '';
$cooperativa   = isset($ticket['cooperativa']) ? (string)$ticket['cooperativa'] : 'Sin cooperativa';
$cooperativaId = isset($ticket['id_cooperativa']) ? (int)$ticket['id_cooperativa'] : 0;
$descripcion   = isset($ticket['descripcion']) ? (string)$ticket['descripcion'] : '';
$observaciones = isset($ticket['observaciones']) ? (string)$ticket['observaciones'] : '';
$ticketArchivoNombre = isset($ticket['archivo_nombre']) ? (string)$ticket['archivo_nombre'] : '';
$ticketArchivoPath = isset($ticket['archivo_path']) ? (string)$ticket['archivo_path'] : '';
$fechaApertura = isset($ticket['fecha_apertura']) ? (string)$ticket['fecha_apertura'] : '';
$fechaCierre   = isset($ticket['fecha_cierre']) ? (string)$ticket['fecha_cierre'] : '';
$ticketCerrado = strcasecmp(trim($estado), 'Cerrado') === 0;
$destinoDepto  = isset($ticket['destino_departamento_id']) ? (int)$ticket['destino_departamento_id'] : 0;
$esDerivado    = $destinoDepto > 0 && $destinoDepto !== $departamentoId;
$derivadoDesde = stripos($observaciones, 'Derivado desde') !== false;
$destinoNombre = '';
foreach ($departamentos as $depto) {
    if (!isset($depto['id'], $depto['nombre'])) { continue; }
    if ((int)$depto['id'] === $destinoDepto) {
        $destinoNombre = (string)$depto['nombre'];
        break;
    }
}
$crumbs = $crumbs ?? [];
include __DIR__ . '/../../partials/breadcrumbs.php';
?>
<section class="ticket-detail ent-container">
  <header class="ticket-detail__header card">
    <div class="ticket-detail__titles">
      <p class="ticket-detail__code"><?= rrhh_ticket_detail_h($codigo) ?></p>
      <h1 class="ent-title"><?= rrhh_ticket_detail_h($asunto !== '' ? $asunto : 'Ticket sin asunto') ?></h1>
      <p class="ticket-detail__subtitle"><?= rrhh_ticket_detail_h($cooperativa) ?></p>
    </div>
    <dl class="ticket-detail__meta">
      <div>
        <dt>Estado</dt>
        <dd><span class="ticket-detail__badge"><?= rrhh_ticket_detail_h($estado) ?></span></dd>
      </div>
      <div>
        <dt>Prioridad</dt>
        <dd><span class="ticket-detail__badge"><?= rrhh_ticket_detail_h($prioridad) ?></span></dd>
      </div>
      <div>
        <dt>Categoria</dt>
        <dd><span class="ticket-detail__badge"><?= rrhh_ticket_detail_h($categoria) ?></span></dd>
      </div>
      <?php if ($esDerivado): ?>
        <div>
          <dt>Derivado a</dt>
          <dd><span class="ticket-detail__badge" style="background-color:#f97316;color:#fff;"><?= rrhh_ticket_detail_h($destinoNombre !== '' ? $destinoNombre : 'Otro modulo') ?></span></dd>
        </div>
      <?php elseif ($derivadoDesde): ?>
        <div>
          <dt>Derivado desde</dt>
          <dd><span class="ticket-detail__badge" style="background-color:#f97316;color:#fff;">Otro modulo</span></dd>
        </div>
      <?php endif; ?>
      <div>
        <dt>Apertura</dt>
        <dd><?= rrhh_ticket_detail_h(rrhh_ticket_detail_format($fechaApertura)) ?></dd>
      </div>
      <div>
        <dt>Cierre</dt>
        <dd><?= $fechaCierre !== '' ? rrhh_ticket_detail_h(rrhh_ticket_detail_format($fechaCierre)) : 'Pendiente' ?></dd>
      </div>
    </dl>
    <div class="ticket-detail__actions">
      <a class="btn btn-outline" href="/rrhh/tickets">
        <span class="material-symbols-outlined" aria-hidden="true">arrow_back</span>
        Volver al listado
      </a>
    </div>
  </header>
  <?php if ($toast !== null): ?>
    <div class="ent-toast ent-toast--<?= rrhh_ticket_detail_h($toast['variant'] ?? 'info') ?>" role="status">
      <?= rrhh_ticket_detail_h($toast['message'] ?? '') ?>
    </div>
  <?php endif; ?>
  <section class="card ticket-detail__body">
    <h2 class="ticket-detail__section-title">Descripcion</h2>
    <p class="ticket-detail__description"><?= $descripcion !== '' ? nl2br(rrhh_ticket_detail_h($descripcion)) : 'Sin descripcion registrada.' ?></p>
    <?php if ($observaciones !== ''): ?>
      <div class="ticket-detail__solution">
        <h3>Observaciones</h3>
        <p><?= nl2br(rrhh_ticket_detail_h($observaciones)) ?></p>
      </div>
    <?php endif; ?>
    <?php if ($ticketArchivoNombre !== '' && $ticketArchivoPath !== ''): ?>
      <div class="ticket-detail__solution">
        <h3>Archivo adjunto</h3>
        <a
          href="/storage/<?= rrhh_ticket_detail_h(ltrim($ticketArchivoPath, '/')) ?>"
          target="_blank"
          rel="noopener">
          <?= rrhh_ticket_detail_h($ticketArchivoNombre) ?>
        </a>
      </div>
    <?php endif; ?>
  </section>
  <section class="card ticket-followup">
    <div class="ticket-followup__head">
      <div>
        <h2 class="ticket-detail__section-title">Historial de seguimiento</h2>
        <p class="ticket-followup__caption">
          <?= count($historial) ?> gestiones registradas para este ticket.
        </p>
      </div>
      <?php if (!$ticketCerrado && !$esDerivado): ?>
        <button type="button" class="btn btn-secondary" data-action="followup-open">
          <span class="material-symbols-outlined" aria-hidden="true">note_add</span>
          Nuevo seguimiento
        </button>
      <?php endif; ?>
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
            $responsable      = isset($item['responsable']) ? (string)$item['responsable'] : '';
            $tipo             = isset($item['tipo']) ? (string)$item['tipo'] : '';
            $canal            = isset($item['canal']) ? (string)$item['canal'] : '';
            $descripcionSeg   = isset($item['descripcion']) ? (string)$item['descripcion'] : '';
            $observacionesSeg = isset($item['observaciones']) ? (string)$item['observaciones'] : '';
            $archivoNombre    = isset($item['archivo_nombre']) ? (string)$item['archivo_nombre'] : '';
            $archivoPath      = isset($item['archivo_path']) ? (string)$item['archivo_path'] : '';
          ?>
          <article class="ticket-followup-card">
            <div class="ticket-followup-card__meta">
              <span>
                <strong><?= rrhh_ticket_detail_h($tipo) ?></strong>
                <?php if ($canal !== ''): ?>
                  - <?= rrhh_ticket_detail_h($canal) ?>
                <?php endif; ?>
                <?php if ($responsable !== ''): ?>
                  - <?= rrhh_ticket_detail_h($responsable) ?>
                <?php endif; ?>
              </span>
              <span>
                <?= rrhh_ticket_detail_h(rrhh_ticket_detail_format($seguimientoFecha, 'd/m/Y')) ?>
                <?php if ($seguimientoFin !== ''): ?>
                  - <?= rrhh_ticket_detail_h(rrhh_ticket_detail_format($seguimientoFin, 'd/m/Y')) ?>
                <?php endif; ?>
              </span>
            </div>
            <p class="ticket-followup-card__description">
              <?= nl2br(rrhh_ticket_detail_h($descripcionSeg)) ?>
            </p>
            <?php if ($observacionesSeg !== ''): ?>
              <div class="ticket-followup-card__obs">
                <strong>Observaciones:</strong> <?= nl2br(rrhh_ticket_detail_h($observacionesSeg)) ?>
              </div>
            <?php endif; ?>
            <?php if ($archivoNombre !== '' && $archivoPath !== ''): ?>
              <a
                class="ticket-followup-card__attachment"
                href="/storage/<?= rrhh_ticket_detail_h(ltrim($archivoPath, '/')) ?>"
                target="_blank"
                rel="noopener">
                <span class="material-symbols-outlined" aria-hidden="true">attach_file</span>
                <?= rrhh_ticket_detail_h($archivoNombre) ?>
              </a>
            <?php endif; ?>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </section>
</section>
<dialog id="ticket-followup-modal" class="ent-modal ent-modal--fullscreen" aria-labelledby="ticket-followup-title">
  <div class="ent-modal__header">
    <h2 id="ticket-followup-title">Seguimiento del ticket</h2>
    <button type="button" class="ent-modal__close" data-action="followup-close" aria-label="Cerrar">
      <span class="material-symbols-outlined" aria-hidden="true">close</span>
    </button>
  </div>
  <form
    class="ticket-followup-form"
    method="post"
    action="/rrhh/seguimiento"
    enctype="multipart/form-data">
    <div class="ent-modal__body">
      <p class="ticket-edit-hint">
        Registra los avances y adjunta evidencia (PDF, Word, Excel, CSV, JPG o PNG - max. 8 MB).
      </p>
      <input type="hidden" name="ticket_id" value="<?= rrhh_ticket_detail_h((string)$ticketId) ?>">
      <input type="hidden" name="id_cooperativa" value="<?= rrhh_ticket_detail_h((string)$cooperativaId) ?>">
      <input type="hidden" name="redirect_to" value="<?= rrhh_ticket_detail_h($redirectTo) ?>">
      <div class="form-grid">
        <div class="form-field">
          <label for="followup-fecha-inicio">Fecha de seguimiento <span class="required">*</span></label>
          <input
            id="followup-fecha-inicio"
            type="date"
            name="fecha_inicio"
            required
            value="<?= rrhh_ticket_detail_h(date('Y-m-d')) ?>">
        </div>
        <div class="form-field">
          <label for="followup-fecha-fin">Fecha de finalizacion</label>
          <input
            id="followup-fecha-fin"
            type="date"
            name="fecha_fin">
        </div>
        <div class="form-field">
          <label for="followup-tipo">Tipo de gestion</label>
          <select id="followup-tipo" name="tipo" required>
            <option value="">Selecciona</option>
            <?php foreach ($seguimientoTipos as $tipo): ?>
              <?php $nombre = (string)$tipo; ?>
              <option value="<?= rrhh_ticket_detail_h($nombre) ?>">
                <?= rrhh_ticket_detail_h($nombre) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-field">
          <label for="followup-responsable">Responsable</label>
          <select id="followup-responsable" name="responsable_id">
            <option value="">Selecciona</option>
            <?php foreach ($responsables as $responsable): ?>
              <?php $id = isset($responsable['id']) ? (string)$responsable['id'] : ''; ?>
              <option value="<?= rrhh_ticket_detail_h($id) ?>" <?= $currentUserId !== null && (int)$id === $currentUserId ? 'selected' : '' ?>>
                <?= rrhh_ticket_detail_h($responsable['nombre'] ?? '') ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-field">
          <label for="followup-canal">Canal</label>
          <input id="followup-canal" type="text" name="canal" placeholder="Correo, llamada, reunion">
        </div>
        <div class="form-field">
          <label for="followup-adjunto">Adjuntar archivo</label>
          <input id="followup-adjunto" type="file" name="adjunto" accept=".pdf,.doc,.docx,.xls,.xlsx,.csv,.jpg,.jpeg,.png">
        </div>
      </div>
      <div class="form-field">
        <label for="followup-descripcion">Descripcion</label>
        <textarea id="followup-descripcion" name="descripcion" rows="4" required></textarea>
      </div>
      <div class="form-field">
        <label for="followup-observaciones">Observaciones</label>
        <textarea id="followup-observaciones" name="observaciones" rows="3"></textarea>
      </div>
    </div>
    <div class="ent-modal__footer">
      <button type="button" class="btn btn-outline" data-action="followup-close">Cancelar</button>
      <button type="submit" class="btn btn-primary">
        <span class="material-symbols-outlined" aria-hidden="true">save</span>
        Guardar
      </button>
    </div>
  </form>
</dialog>