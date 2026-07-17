<?php
if (!function_exists('cump_ticket_detail_h')) {
    function cump_ticket_detail_h($value): string
    {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }
}
if (!function_exists('cump_ticket_detail_format')) {
    function cump_ticket_detail_format(?string $value, string $format = 'd/m/Y H:i'): string
    {
        if ($value === null || trim($value) === '') {
            return '—';
        }
        $timestamp = strtotime($value);
        if ($timestamp === false) {
            return cump_ticket_detail_h($value);
        }
        return date($format, $timestamp);
    }
}
$ticket        = is_array($ticket ?? null) ? $ticket : [];
$historial     = is_array($historial ?? null) ? $historial : [];
$responsables  = is_array($responsables ?? null) ? $responsables : [];
$seguimientoTipos = is_array($seguimientoTipos ?? null) ? $seguimientoTipos : [];
$toast         = isset($toast) && is_array($toast) ? $toast : null;
$redirectTo    = isset($redirectTo) ? (string)$redirectTo : '/cumplimiento/tickets';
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
      <p class="ticket-detail__code"><?= cump_ticket_detail_h($codigo) ?></p>
      <h1 class="ent-title"><?= cump_ticket_detail_h($asunto !== '' ? $asunto : 'Ticket sin asunto') ?></h1>
      <p class="ticket-detail__subtitle"><?= cump_ticket_detail_h($cooperativa) ?></p>
    </div>
    <dl class="ticket-detail__meta">
      <div>
        <dt>Estado</dt>
        <dd><span class="ticket-detail__badge"><?= cump_ticket_detail_h($estado) ?></span></dd>
      </div>
      <div>
        <dt>Prioridad</dt>
        <dd><span class="ticket-detail__badge"><?= cump_ticket_detail_h($prioridad) ?></span></dd>
      </div>
      <div>
        <dt>Categoría</dt>
        <dd><span class="ticket-detail__badge"><?= cump_ticket_detail_h($categoria) ?></span></dd>
      </div>
      <?php if ($esDerivado): ?>
        <div>
          <dt>Derivado a</dt>
          <dd><span class="ticket-detail__badge" style="background-color:#f97316;color:#fff;"><?= cump_ticket_detail_h($destinoNombre !== '' ? $destinoNombre : 'Otro módulo') ?></span></dd>
        </div>
      <?php elseif ($derivadoDesde): ?>
        <div>
          <dt>Derivado desde</dt>
          <dd><span class="ticket-detail__badge" style="background-color:#f97316;color:#fff;">Otro módulo</span></dd>
        </div>
      <?php endif; ?>
      <div>
        <dt>Apertura</dt>
        <dd><?= cump_ticket_detail_h(cump_ticket_detail_format($fechaApertura)) ?></dd>
      </div>
      <div>
        <dt>Cierre</dt>
        <dd><?= $fechaCierre !== '' ? cump_ticket_detail_h(cump_ticket_detail_format($fechaCierre)) : 'Pendiente' ?></dd>
      </div>
    </dl>
    <div class="ticket-detail__actions">
      <a class="btn btn-outline" href="/cumplimiento/tickets">
        <span class="material-symbols-outlined" aria-hidden="true">arrow_back</span>
        Volver al listado
      </a>
    </div>
  </header>
  <?php if ($toast !== null): ?>
    <div class="ent-toast ent-toast--<?= cump_ticket_detail_h($toast['variant'] ?? 'info') ?>" role="status">
      <?= cump_ticket_detail_h($toast['message'] ?? '') ?>
    </div>
  <?php endif; ?>
  <section class="card ticket-detail__body">
    <h2 class="ticket-detail__section-title">Descripción</h2>
    <p class="ticket-detail__description"><?= $descripcion !== '' ? nl2br(cump_ticket_detail_h($descripcion)) : 'Sin descripción registrada.' ?></p>
    <?php if ($observaciones !== ''): ?>
      <div class="ticket-detail__solution">
        <h3>Observaciones</h3>
        <p><?= nl2br(cump_ticket_detail_h($observaciones)) ?></p>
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
        <p>Aún no se registran seguimientos para este ticket.</p>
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
            $estadoGestion    = isset($item['estado_gestion']) ? (string)$item['estado_gestion'] : '';
            $observacionesSeg = isset($item['observaciones']) ? (string)$item['observaciones'] : '';
            $archivoNombre    = isset($item['archivo_nombre']) ? (string)$item['archivo_nombre'] : '';
            $archivoPath      = isset($item['archivo_path']) ? (string)$item['archivo_path'] : '';
            $estadoClase = 'ticket-followup-card__badge';
            if (strcasecmp($estadoGestion, 'Cerrado') === 0) {
                $estadoClase .= ' is-cerrado';
            } elseif (strcasecmp($estadoGestion, 'Cancelado') === 0 || strcasecmp($estadoGestion, 'Rechazado') === 0) {
                $estadoClase .= ' is-cancelado';
            } elseif ($estadoGestion !== '') {
                $estadoClase .= ' is-proceso';
            }
          ?>
          <article class="ticket-followup-card">
            <div class="ticket-followup-card__meta">
              <span>
                <strong><?= cump_ticket_detail_h($tipo) ?></strong>
                <?php if ($canal !== ''): ?>
                  · <?= cump_ticket_detail_h($canal) ?>
                <?php endif; ?>
                <?php if ($responsable !== ''): ?>
                  · <?= cump_ticket_detail_h($responsable) ?>
                <?php endif; ?>
              </span>
              <?php if ($estadoGestion !== ''): ?>
                <span class="<?= cump_ticket_detail_h($estadoClase) ?>"><?= cump_ticket_detail_h($estadoGestion) ?></span>
              <?php endif; ?>
              <span>
                <?= cump_ticket_detail_h(cump_ticket_detail_format($seguimientoFecha, 'd/m/Y')) ?>
                <?php if ($seguimientoFin !== ''): ?>
                  &ndash; <?= cump_ticket_detail_h(cump_ticket_detail_format($seguimientoFin, 'd/m/Y')) ?>
                <?php endif; ?>
              </span>
            </div>
            <?php if ($observacionesSeg !== ''): ?>
              <div class="ticket-followup-card__obs">
                <strong>Observaciones:</strong> <?= nl2br(cump_ticket_detail_h($observacionesSeg)) ?>
              </div>
            <?php endif; ?>
            <?php if ($archivoNombre !== '' && $archivoPath !== ''): ?>
              <a
                class="ticket-followup-card__attachment"
                href="/storage/<?= cump_ticket_detail_h(ltrim($archivoPath, '/')) ?>"
                target="_blank"
                rel="noopener">
                <span class="material-symbols-outlined" aria-hidden="true">attach_file</span>
                <?= cump_ticket_detail_h($archivoNombre) ?>
              </a>
            <?php endif; ?>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </section>
</section>
<dialog id="ticket-followup-modal" class="ent-modal ent-modal--fullscreen" aria-labelledby="ticket-followup-title">
  <div class="ent-modal__header ticket-followup-modal__header">
    <h2 id="ticket-followup-title" class="ticket-followup-modal__title">Seguimiento de la Solicitud</h2>
    <button type="button" class="ent-modal__close" data-action="followup-close" aria-label="Cerrar">
      <span class="material-symbols-outlined" aria-hidden="true">close</span>
    </button>
  </div>
  <form
    class="ticket-followup-form"
    method="post"
    action="/cumplimiento/seguimiento"
    enctype="multipart/form-data">
    <div class="ent-modal__body">
      <p class="ticket-edit-hint">
        Registra los avances y adjunta evidencia (PDF, Word, Excel, CSV, JPG o PNG · máx. 8&nbsp;MB).
      </p>
      <input type="hidden" name="ticket_id" value="<?= cump_ticket_detail_h((string)$ticketId) ?>">
      <input type="hidden" name="id_cooperativa" value="<?= cump_ticket_detail_h((string)$cooperativaId) ?>">
      <input type="hidden" name="redirect_to" value="<?= cump_ticket_detail_h($redirectTo) ?>">
      <div class="form-grid">
        <div class="form-field">
          <label for="followup-fecha-inicio">Fecha de seguimiento</label>
          <input
            id="followup-fecha-inicio"
            type="date"
            name="fecha_inicio"
            required
            value="<?= cump_ticket_detail_h(date('Y-m-d')) ?>">
        </div>
        <div class="form-field">
          <label for="followup-tipo">Tipo de gestión</label>
          <select id="followup-tipo" name="tipo" required class="select">
            <option value="">Selecciona un tipo</option>
            <?php foreach ($seguimientoTipos as $tipo): ?>
              <option value="<?= cump_ticket_detail_h($tipo) ?>"><?= cump_ticket_detail_h($tipo) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-field">
          <label for="followup-estado">Estado de la solicitud</label>
          <select id="followup-estado" name="estado_gestion" required class="select">
            <option value="">Selecciona un estado</option>
            <option value="En proceso">En proceso</option>
            <option value="Cerrado">Cerrado</option>
            <option value="Cancelado">Cancelado</option>
          </select>
        </div>
        <div class="form-field" data-followup-end-field hidden>
          <label for="followup-fecha-fin">Fecha de finalización</label>
          <input
            id="followup-fecha-fin"
            type="date"
            name="fecha_fin"
            disabled>
        </div>
        <div class="form-field">
          <label for="followup-canal">Canal</label>
          <select id="followup-canal" name="canal" class="select">
            <option value="">Selecciona un canal</option>
            <option value="Correo">Correo</option>
            <option value="Llamada">Llamada</option>
            <option value="Reunión">Reunión</option>
            <option value="Virtual">Virtual</option>
            <option value="Presencial">Presencial</option>
          </select>
        </div>
        <div class="form-field">
          <label for="followup-responsable">Responsable</label>
          <select id="followup-responsable" name="responsable_id" class="select">
            <option value="">Sin asignar</option>
            <?php foreach ($responsables as $resp): ?>
              <?php
                $respId = isset($resp['id']) ? (int)$resp['id'] : 0;
                $respNombre = isset($resp['nombre']) ? (string)$resp['nombre'] : '';
                if ($respId < 1) { continue; }
              ?>
              <option value="<?= $respId ?>" <?= $respId === $currentUserId ? 'selected' : '' ?>>
                <?= cump_ticket_detail_h($respNombre) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-field form-field--full">
          <label for="followup-observaciones">Observaciones</label>
          <textarea
            id="followup-observaciones"
            name="observaciones"
            rows="3"
            maxlength="500"
            placeholder="Información adicional o comentarios."></textarea>
        </div>
        <div class="form-field form-field--full">
          <label for="followup-archivo">Adjuntar archivo</label>
          <input
            id="followup-archivo"
            type="file"
            name="adjunto"
            accept=".pdf,.doc,.docx,.xls,.xlsx,.csv,.jpg,.jpeg,.png">
          <small class="form-hint">Formatos aceptados: PDF, Word, Excel, CSV, JPG, PNG · Máximo 8 MB</small>
        </div>
      </div>
    </div>
    <div class="ent-modal__footer">
      <button type="button" class="btn btn-outline" data-action="followup-close">Cancelar</button>
      <button type="submit" class="btn btn-primary">
        <span class="material-symbols-outlined" aria-hidden="true">save</span>
        Guardar seguimiento
      </button>
    </div>
  </form>
</dialog>
<script src="/js/cumplimiento-tickets.js" defer></script>