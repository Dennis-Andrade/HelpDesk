<?php
function sh_h($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
function sh_fecha(?string $value, string $format = 'd/m/Y H:i'): string
{
    if ($value === null || $value === '') {
        return 'Sin fecha';
    }
    $timestamp = strtotime($value);
    if ($timestamp === false) {
        return (string)$value;
    }
    return date($format, $timestamp);
}
function sh_fecha_legible(?string $value): string
{
    if ($value === null || $value === '') {
        return '';
    }
    $timestamp = strtotime($value);
    if ($timestamp === false) {
        return (string)$value;
    }
    $hoy = strtotime('today');
    $manana = strtotime('tomorrow');
    $ayer = strtotime('yesterday');
    $fechaDate = strtotime(date('Y-m-d', $timestamp));
    $dias = ['domingo', 'lunes', 'martes', 'miercoles', 'jueves', 'viernes', 'sabado'];
    $meses = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
    if ($fechaDate === $hoy) {
        return 'Hoy, ' . $dias[(int)date('w', $timestamp)] . ' ' . date('j', $timestamp) . ' de ' . $meses[(int)date('n', $timestamp) - 1];
    } elseif ($fechaDate === $manana) {
        return 'Manana, ' . $dias[(int)date('w', $timestamp)] . ' ' . date('j', $timestamp) . ' de ' . $meses[(int)date('n', $timestamp) - 1];
    } elseif ($fechaDate === $ayer) {
        return 'Ayer, ' . $dias[(int)date('w', $timestamp)] . ' ' . date('j', $timestamp) . ' de ' . $meses[(int)date('n', $timestamp) - 1];
    }
    $diaSemana = ucfirst($dias[(int)date('w', $timestamp)]);
    $dia = date('j', $timestamp);
    $mes = $meses[(int)date('n', $timestamp) - 1];
    $anio = date('Y', $timestamp);
    return $diaSemana . ' ' . $dia . ' de ' . $mes . ', ' . $anio;
}
function sh_fecha_color(string $fecha): string
{
    $hoy = date('Y-m-d');
    if ($fecha === $hoy) {
        return '#212A53';
    } elseif ($fecha > $hoy) {
        return '#16a34a'; 
    }
    return '#dc2626'; 
}
function sh_fecha_label(string $fecha): string
{
    $hoy = date('Y-m-d');
    if ($fecha === $hoy) {
        return 'Hoy';
    } elseif ($fecha > $hoy) {
        return 'Pendiente';
    }
    return 'Vencido';
}
function sh_estado_color(string $estadoGestion): string
{
    $estado = strtolower(trim($estadoGestion));
    if (in_array($estado, ['aprobada', 'cerrado'], true)) {
        return '#1e3a5f';
    }
    if (in_array($estado, ['rechazada', 'cancelado'], true)) {
        return '#dc2626';
    }
    return '#f97316';
}
function sh_estado_icon(string $estadoGestion): string
{
    $estado = strtolower(trim($estadoGestion));
    if (in_array($estado, ['aprobada', 'cerrado'], true)) {
        return 'check_circle';
    }
    if (in_array($estado, ['rechazada', 'cancelado'], true)) {
        return 'cancel';
    }
    return 'pending';
}
function sh_canal_icon(string $canal): string
{
    $icons = [
        'Correo' => 'mail',
        'Llamada' => 'call',
        'Reunion' => 'groups',
        'Virtual' => 'videocam',
        'Presencial' => 'person',
        'WhatsApp' => 'chat',
        'Otro' => 'more_horiz',
    ];
    return $icons[$canal] ?? 'event';
}
function sh_money($value): string
{
    if ($value === null || $value === '') {
        return '-';
    }
    return '$' . number_format((float)$value, 2, '.', ',');
}
$items = isset($items) && is_array($items) ? $items : [];
$filters = isset($filters) && is_array($filters) ? $filters : [];
$responsables = isset($responsables) && is_array($responsables) ? $responsables : [];
$tipos = isset($tipos) && is_array($tipos) ? $tipos : [];
$canales = isset($canales) && is_array($canales) ? $canales : [];
$servicios = isset($servicios) && is_array($servicios) ? $servicios : [];
$toast = isset($toast) && is_array($toast) ? $toast : null;
$fechaSeleccionada = isset($fechaSeleccionada) ? (string)$fechaSeleccionada : date('Y-m-d');
$fechaAnterior = isset($fechaAnterior) ? $fechaAnterior : null;
$fechaSiguiente = isset($fechaSiguiente) ? $fechaSiguiente : null;
$fechasDisponibles = isset($fechasDisponibles) && is_array($fechasDisponibles) ? $fechasDisponibles : [];
$q = isset($filters['q']) ? trim((string)$filters['q']) : '';
$tipoFiltro = isset($filters['tipo']) ? trim((string)$filters['tipo']) : '';
$canalFiltro = isset($filters['canal']) ? trim((string)$filters['canal']) : '';
$responsableFiltro = isset($filters['responsable']) ? trim((string)$filters['responsable']) : '';
$servicioFiltro = isset($filters['servicio']) ? trim((string)$filters['servicio']) : '';
$fechaColor = sh_fecha_color($fechaSeleccionada);
$fechaLabel = sh_fecha_label($fechaSeleccionada);
function buildHistorialUrl(array $params, array $currentFilters): string
{
    $query = array_merge($currentFilters, $params);
    unset($query['page'], $query['perPage']);
    $queryString = http_build_query($query, '', '&', PHP_QUERY_RFC3986);
    return '/comercial/gestion/historial-seguimientos' . ($queryString !== '' ? '?' . $queryString : '');
}
$mesesDisponibles = [];
foreach ($fechasDisponibles as $fecha) {
    $mesKey = date('Y-m', strtotime($fecha));
    $mesLabel = date('F Y', strtotime($fecha));
    $mesesEsp = [
        'January' => 'Enero', 'February' => 'Febrero', 'March' => 'Marzo',
        'April' => 'Abril', 'May' => 'Mayo', 'June' => 'Junio',
        'July' => 'Julio', 'August' => 'Agosto', 'September' => 'Septiembre',
        'October' => 'Octubre', 'November' => 'Noviembre', 'December' => 'Diciembre'
    ];
    $mesLabel = str_replace(array_keys($mesesEsp), array_values($mesesEsp), $mesLabel);
    if (!isset($mesesDisponibles[$mesKey])) {
        $mesesDisponibles[$mesKey] = [
            'label' => $mesLabel,
            'fechas' => [],
        ];
    }
    $mesesDisponibles[$mesKey]['fechas'][] = $fecha;
}
?>
<section class="ent-list" aria-labelledby="historial-title">
  <?php $crumbs = [['href'=>'/comercial/dashboard','label'=>'Comercial'], ['label'=>'Historial de Seguimientos']]; ?>
  <?php include __DIR__ . '/../../partials/breadcrumbs.php'; ?>
  <header class="ent-toolbar">
    <div class="ent-toolbar__lead">
      <h1 id="historial-title" class="ent-title">Historial de Seguimientos</h1>
      <p class="ent-toolbar__caption">
        Registro de gestiones comerciales por dia &middot;
        <?= count($items) ?> seguimiento<?= count($items) !== 1 ? 's' : '' ?> en esta fecha
      </p>
    </div>
    <div class="ent-toolbar__actions">
      <a class="btn btn-primary" href="/comercial/gestion/crear">
        <span class="material-symbols-outlined" aria-hidden="true">add_task</span>
        Nueva gestion
      </a>
    </div>
  </header>
  <?php if ($toast !== null): ?>
    <div id="ent-toast" class="ent-toast ent-toast--<?= sh_h($toast['variant'] ?? 'info') ?>" role="status" aria-live="polite">
      <?= sh_h($toast['message'] ?? '') ?>
    </div>
  <?php endif; ?>
  <div class="seguimiento-card seguimiento-card--filters">
    <form class="card ent-filters-card" method="get" action="/comercial/gestion/historial-seguimientos">
      <input type="hidden" name="fecha" value="<?= sh_h($fechaSeleccionada) ?>">
      <div class="ent-filters__row ent-filters__row--inline">
        <div class="ent-filters__search ent-filters__search--inline ent-search">
          <label for="historial-q">Busqueda</label>
          <div class="ent-search__field ent-search__field--inline">
            <input id="historial-q" type="search" name="q" value="<?= sh_h($q) ?>" minlength="3" placeholder="Descripcion, observaciones...">
            <div class="ent-search__actions">
              <button type="submit" class="btn btn-primary">
                <span class="material-symbols-outlined" aria-hidden="true">search</span>
                Buscar
              </button>
              <a class="btn btn-outline" href="/comercial/gestion/historial-seguimientos?fecha=<?= sh_h($fechaSeleccionada) ?>">
                <span class="material-symbols-outlined" aria-hidden="true">refresh</span>
                Limpiar
              </a>
            </div>
          </div>
        </div>
      </div>
      <div class="ent-filters__grid">
        <label>
          Tipo
          <select name="tipo">
            <option value="">Todos</option>
            <?php foreach ($tipos as $tipo): ?>
              <option value="<?= sh_h($tipo) ?>" <?= $tipoFiltro === $tipo ? 'selected' : '' ?>><?= sh_h($tipo) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <label>
          Canal
          <select name="canal">
            <option value="">Todos</option>
            <?php foreach ($canales as $canal): ?>
              <option value="<?= sh_h($canal) ?>" <?= $canalFiltro === $canal ? 'selected' : '' ?>><?= sh_h($canal) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <label>
          Responsable
          <select name="responsable">
            <option value="">Todos</option>
            <?php foreach ($responsables as $resp): ?>
              <?php $id = (string)($resp['id'] ?? ''); $nombre = (string)($resp['nombre'] ?? ''); ?>
              <option value="<?= sh_h($id) ?>" <?= $responsableFiltro === $id ? 'selected' : '' ?>><?= sh_h($nombre) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <label>
          Servicio
          <select name="servicio">
            <option value="">Todos</option>
            <?php foreach ($servicios as $srv): ?>
              <?php $id = (string)($srv['id_servicio'] ?? ''); $nombre = (string)($srv['nombre_servicio'] ?? ''); ?>
              <option value="<?= sh_h($id) ?>" <?= $servicioFiltro === $id ? 'selected' : '' ?>><?= sh_h($nombre) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
      </div>
    </form>
  </div>
  <br>
  <div class="historial-date-nav">
    <div class="historial-date-nav__controls">
      <div class="historial-date-nav__current">
        <span class="historial-date-nav__badge" style="background-color:<?= sh_h($fechaColor) ?>;"><?= sh_h($fechaLabel) ?></span>
        <span class="historial-date-nav__date"><?= sh_h(sh_fecha_legible($fechaSeleccionada)) ?></span>
      </div>
    </div>
    <div class="historial-date-nav__quick">
      <div class="historial-quick-picker">
        <button type="button" class="historial-quick-picker__toggle" data-toggle-picker>
          <span class="material-symbols-outlined">calendar_month</span>
          Ir a fecha
          <span class="material-symbols-outlined historial-quick-picker__chevron">expand_more</span>
        </button>
        <div class="historial-quick-picker__dropdown" data-picker-dropdown hidden>
          <div class="historial-quick-picker__search">
            <input type="date" id="quick-date-input" value="<?= sh_h($fechaSeleccionada) ?>">
            <button type="button" class="btn btn-primary btn-sm" data-goto-date>Ir</button>
          </div>
          <div class="historial-quick-picker__months">
            <?php foreach ($mesesDisponibles as $mesKey => $mesData): ?>
              <div class="historial-quick-picker__month">
                <div class="historial-quick-picker__month-label"><?= sh_h($mesData['label']) ?></div>
                <div class="historial-quick-picker__days">
                  <?php foreach ($mesData['fechas'] as $fecha): ?>
                    <?php
                      $esActual = $fecha === $fechaSeleccionada;
                      $dayColor = sh_fecha_color($fecha);
                    ?>
                    <a href="<?= sh_h(buildHistorialUrl(['fecha' => $fecha], $filters)) ?>"
                       class="historial-quick-picker__day<?= $esActual ? ' historial-quick-picker__day--active' : '' ?>"
                       style="border-color:<?= sh_h($dayColor) ?>;<?= $esActual ? 'background-color:' . sh_h($dayColor) . ';color:#fff;' : 'color:' . sh_h($dayColor) . ';' ?>"
                       title="<?= sh_h(sh_fecha($fecha, 'd/m/Y')) ?>">
                      <?= (int)date('j', strtotime($fecha)) ?>
                    </a>
                  <?php endforeach; ?>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
      </div>
    </div>
  </div>
  <?php if (!$items): ?>
    <div class="card historial-empty">
      <span class="material-symbols-outlined">event_busy</span>
      <p>No hay seguimientos registrados para esta fecha.</p>
      <p class="historial-empty__hint">Selecciona otra fecha o usa el navegador de fechas para encontrar seguimientos.</p>
    </div>
  <?php else: ?>
    <div class="historial-list">
      <?php foreach ($items as $item): ?>
        <?php
          $id = (int)($item['id'] ?? 0);
          $tipo = (string)($item['tipo'] ?? '');
          $canal = (string)($item['canal'] ?? '');
          $descripcion = (string)($item['descripcion'] ?? '');
          $observaciones = (string)($item['observaciones'] ?? '');
          $cooperativa = (string)($item['cooperativa'] ?? '');
          $responsable = (string)($item['responsable'] ?? '');
          $creador = (string)($item['creador_nombre'] ?? '');
          $fechaActividad = (string)($item['fecha_actividad'] ?? '');
          $createdAt = (string)($item['created_at'] ?? '');
          $ticketId = (int)($item['ticket_id'] ?? 0);
          $titulo = (string)($item['titulo'] ?? '');
          $estadoGestion = (string)($item['estado_gestion'] ?? '');
          $datosTicket = $item['datos_ticket'] ?? null;
          $ticketCodigo = is_array($datosTicket) ? (string)($datosTicket['codigo'] ?? '') : '';
          $ticketTitulo = is_array($datosTicket) ? (string)($datosTicket['titulo'] ?? '') : '';
          $ticketEstado = is_array($datosTicket) ? (string)($datosTicket['estado'] ?? '') : '';
          $ticketPrioridad = is_array($datosTicket) ? (string)($datosTicket['prioridad'] ?? '') : '';
          $ticketData = $item['ticket_data'] ?? null;
          $prospectoData = $item['prospecto_data'] ?? null;
          $serviciosOfertados = $item['servicios_ofertados'] ?? [];
          $valorPropuesta = $item['valor_propuesta'] ?? null;
          $precioVenta = $item['precio_venta'] ?? null;
          $totalPropuesta = $item['total_propuesta'] ?? null;
          $propuestaPeriodo = $item['propuesta_periodo'] ?? 'mensual';
          $estadoColor = sh_estado_color($estadoGestion);
          $estadoIcon = sh_estado_icon($estadoGestion);
          $canalIcon = sh_canal_icon($canal);
          $fechaColor = sh_fecha_color($fechaActividad);
          $ticketUrl = $ticketId > 0 ? '/comercial/gestion/ver?id=' . $ticketId : '';
          $datosContacto = $item['datos_contacto'] ?? null;
          $contactoNombre = is_array($datosContacto) ? (string)($datosContacto['nombre'] ?? '') : '';
          $contactoTelefono = is_array($datosContacto) ? (string)($datosContacto['telefono'] ?? '') : '';
          $contactoEmail = is_array($datosContacto) ? (string)($datosContacto['email'] ?? '') : '';
        ?>
        <article class="historial-card" style="border-left: 4px solid <?= sh_h($estadoColor) ?>;">
          <div class="historial-card__row">
            <div class="historial-card__icon" style="background-color:<?= sh_h($estadoColor) ?>;">
              <span class="material-symbols-outlined"><?= sh_h($estadoIcon) ?></span>
            </div>
            <h3 class="historial-card__title">
              <?= sh_h($titulo !== '' ? $titulo : ($cooperativa !== '' ? $cooperativa : 'Seguimiento #' . $id)) ?>
            </h3>
            <div class="historial-card__tags">
              <span class="historial-card__badge" style="background-color:<?= sh_h($estadoColor) ?>15;color:<?= sh_h($estadoColor) ?>;">
                <span class="material-symbols-outlined"><?= sh_h($estadoIcon) ?></span>
                <?= sh_h($estadoGestion !== '' ? $estadoGestion : $tipo) ?>
              </span>
              <?php if ($canal !== ''): ?>
                <span class="historial-card__badge historial-card__badge--neutral">
                  <span class="material-symbols-outlined"><?= sh_h($canalIcon) ?></span>
                  <?= sh_h($canal) ?>
                </span>
              <?php endif; ?>
              <?php if ($tipo !== '' && $estadoGestion !== ''): ?>
                <span class="historial-card__badge historial-card__badge--neutral"><?= sh_h($tipo) ?></span>
              <?php endif; ?>
              <?php if (!empty($serviciosOfertados)): ?>
                <?php foreach ($serviciosOfertados as $srv): ?>
                  <span class="historial-card__service-tag"><?= sh_h($srv['nombre']) ?></span>
                <?php endforeach; ?>
              <?php endif; ?>
            </div>
            <?php if (isset($totalPropuesta) && $totalPropuesta !== null): ?>
              <span class="historial-card__services-total"><?= sh_h(sh_money($totalPropuesta)) ?></span>
            <?php endif; ?>
            <div class="historial-card__date" style="border-color:<?= sh_h($fechaColor) ?>;color:<?= sh_h($fechaColor) ?>;">
              <span class="material-symbols-outlined">schedule</span>
              <?= sh_h(sh_fecha($createdAt, 'H:i')) ?>
            </div>
          </div>
          <div class="historial-card__footer">
            <div class="historial-card__meta">
              <?php if ($cooperativa !== ''): ?>
                <span class="historial-card__meta-entity">
                  <span class="material-symbols-outlined">domain</span>
                  <?= sh_h($cooperativa) ?>
                </span>
              <?php endif; ?>
              <?php if ($observaciones !== ''): ?>
                <span class="historial-card__separator"></span>
                <span class="historial-card__obs">
                  <span class="material-symbols-outlined">notes</span>
                  <?= sh_h($observaciones) ?>
                </span>
              <?php endif; ?>
            </div>
            <?php if ($ticketUrl !== ''): ?>
              <a href="<?= sh_h($ticketUrl) ?>" class="historial-card__link">
                Ver gestion completa
                <span class="material-symbols-outlined">arrow_forward</span>
              </a>
            <?php endif; ?>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
    <?php
      $hasPrev = $fechaAnterior !== null;
      $hasNext = $fechaSiguiente !== null;
      $pagPage = $hasPrev ? 2 : 1;
      $pagPages = ($hasPrev ? 1 : 0) + 1 + ($hasNext ? 1 : 0);
      ent_render_pagination([
        'page'       => $pagPage,
        'pages'      => $pagPages,
        'prev_url'   => $hasPrev ? buildHistorialUrl(['fecha' => $fechaAnterior], $filters) : '#',
        'next_url'   => $hasNext ? buildHistorialUrl(['fecha' => $fechaSiguiente], $filters) : '#',
        'aria_label' => 'Navegacion de dias',
        'class'      => 'pagination historial-pagination',
        'prev_label' => 'Anterior',
        'next_label' => 'Siguiente',
        'info_label' => sh_fecha($fechaSeleccionada, 'd/m/Y') . ' — ' . count($items) . ' seguimiento' . (count($items) !== 1 ? 's' : ''),
        'rel_prev'   => null,
        'rel_next'   => null,
      ]);
    ?>
  <?php endif; ?>
</section>
<script>
(function() {
  'use strict';
  var toggleBtn = document.querySelector('[data-toggle-picker]');
  var dropdown = document.querySelector('[data-picker-dropdown]');
  if (toggleBtn && dropdown) {
    toggleBtn.addEventListener('click', function(e) {
      e.stopPropagation();
      dropdown.hidden = !dropdown.hidden;
      toggleBtn.querySelector('.historial-quick-picker__chevron').style.transform =
        dropdown.hidden ? '' : 'rotate(180deg)';
    });
    document.addEventListener('click', function(e) {
      if (!dropdown.contains(e.target) && e.target !== toggleBtn) {
        dropdown.hidden = true;
        toggleBtn.querySelector('.historial-quick-picker__chevron').style.transform = '';
      }
    });
  }
  var gotoBtn = document.querySelector('[data-goto-date]');
  var dateInput = document.getElementById('quick-date-input');
  if (gotoBtn && dateInput) {
    gotoBtn.addEventListener('click', function() {
      var fecha = dateInput.value;
      if (fecha) {
        var url = new URL(window.location.href);
        url.searchParams.set('fecha', fecha);
        window.location.href = url.toString();
      }
    });
    dateInput.addEventListener('keypress', function(e) {
      if (e.key === 'Enter') {
        gotoBtn.click();
      }
    });
  }
})();
</script>
<style>
.historial-date-nav {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 1rem;
  padding: 1rem;
  background: #fff;
  border: 1px solid #e5e7eb;
  border-radius: 0.75rem;
  margin-bottom: 1rem;
  flex-wrap: wrap;
}
.historial-date-nav__controls {
  display: flex;
  align-items: center;
  gap: 1rem;
}
.historial-date-nav__current {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 0.25rem;
}
.historial-date-nav__badge {
  padding: 0.25rem 0.75rem;
  border-radius: 9999px;
  color: #fff;
  font-size: 0.75rem;
  font-weight: 600;
  text-transform: uppercase;
}
.historial-date-nav__date {
  font-size: 1.125rem;
  font-weight: 600;
  color: #1f2937;
}
.historial-quick-picker {
  position: relative;
}
.historial-quick-picker__toggle {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  padding: 0.5rem 1rem;
  background: #212A53;
  color: #fff;
  border: none;
  border-radius: 0.5rem;
  font-size: 0.875rem;
  font-weight: 500;
  cursor: pointer;
  transition: background 0.2s;
}
.historial-quick-picker__toggle:hover {
  background: #1A2040;
}
.historial-quick-picker__chevron {
  transition: transform 0.2s;
}
.historial-quick-picker__dropdown {
  position: absolute;
  top: calc(100% + 0.5rem);
  right: 0;
  width: 320px;
  max-height: 400px;
  overflow-y: auto;
  background: #fff;
  border: 1px solid #e5e7eb;
  border-radius: 0.75rem;
  box-shadow: 0 10px 25px rgba(0,0,0,0.15);
  z-index: 100;
}
.historial-quick-picker__search {
  display: flex;
  gap: 0.5rem;
  padding: 0.75rem;
  border-bottom: 1px solid #e5e7eb;
}
.historial-quick-picker__search input {
  flex: 1;
  padding: 0.5rem;
  border: 1px solid #d1d5db;
  border-radius: 0.375rem;
  font-size: 0.875rem;
}
.historial-quick-picker__months {
  padding: 0.5rem;
}
.historial-quick-picker__month {
  margin-bottom: 0.75rem;
}
.historial-quick-picker__month-label {
  font-size: 0.75rem;
  font-weight: 600;
  color: #6b7280;
  text-transform: uppercase;
  padding: 0.25rem 0.5rem;
  margin-bottom: 0.375rem;
}
.historial-quick-picker__days {
  display: flex;
  flex-wrap: wrap;
  gap: 0.25rem;
  padding: 0 0.5rem;
}
.historial-quick-picker__day {
  width: 2rem;
  height: 2rem;
  display: flex;
  align-items: center;
  justify-content: center;
  border: 2px solid;
  border-radius: 0.375rem;
  font-size: 0.75rem;
  font-weight: 600;
  text-decoration: none;
  transition: all 0.2s;
}
.historial-quick-picker__day:hover {
  transform: scale(1.1);
}
.historial-list {
  display: flex;
  flex-direction: column;
  gap: 1rem;
}
.historial-card {
  background: #fff;
  border: 1px solid #e5e7eb;
  border-radius: 0.75rem;
  padding: 1rem 1.25rem;
  display: flex;
  flex-direction: column;
  gap: 0.75rem;
}
.historial-card__row {
  display: flex;
  align-items: center;
  gap: 0.625rem;
}
.historial-card__icon {
  flex-shrink: 0;
  width: 2.25rem;
  height: 2.25rem;
  border-radius: 0.375rem;
  display: flex;
  align-items: center;
  justify-content: center;
  color: #fff;
}
.historial-card__icon .material-symbols-outlined {
  font-size: 1.125rem;
}
.historial-card__title {
  font-size: 1.5625rem;
  font-weight: 600;
  color: #1f2937;
  margin: 0;
  white-space: nowrap;
}
.historial-card__tags {
  display: flex;
  flex-wrap: wrap;
  gap: 0.375rem;
  flex: 1;
  align-items: center;
}
.historial-card__badge {
  display: inline-flex;
  align-items: center;
  gap: 0.25rem;
  padding: 0.25rem 0.625rem;
  border-radius: 9999px;
  font-size: 0.8125rem;
  font-weight: 600;
  white-space: nowrap;
}
.historial-card__badge .material-symbols-outlined {
  font-size: 0.9375rem;
}
.historial-card__badge--neutral {
  background: #f3f4f6;
  color: #4b5563;
}
.historial-card__service-tag {
  display: inline-flex;
  align-items: center;
  padding: 0.25rem 0.625rem 0.25rem 0.75rem;
  background: rgba(33, 42, 83, 0.06);
  color: #212A53;
  border-radius: 0.25rem;
  border-left: 2.5px solid #212A53;
  font-size: 0.8125rem;
  font-weight: 500;
  white-space: nowrap;
}
.historial-card__services-total {
  flex-shrink: 0;
  font-size: 0.9375rem;
  font-weight: 700;
  color: #212A53;
  white-space: nowrap;
}
.historial-card__date {
  flex-shrink: 0;
  display: flex;
  align-items: center;
  gap: 0.2rem;
  padding: 0.25rem 0.5rem;
  border: 2px solid;
  border-radius: 0.375rem;
  font-size: 0.8125rem;
  font-weight: 600;
  white-space: nowrap;
}
.historial-card__date .material-symbols-outlined {
  font-size: 0.9375rem;
}
.historial-card__footer {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding-top: 0.75rem;
  border-top: 1px solid #e5e7eb;
}
.historial-card__meta {
  display: flex;
  align-items: center;
  gap: 0.75rem;
  flex: 1;
  min-width: 0;
}
.historial-card__meta-entity {
  display: flex;
  align-items: center;
  gap: 0.25rem;
  font-size: 0.8125rem;
  color: #374151;
  font-weight: 500;
  flex-shrink: 0;
}
.historial-card__meta-entity .material-symbols-outlined {
  font-size: 1rem;
  color: #6b7280;
}
.historial-card__separator {
  width: 1px;
  height: 1.25rem;
  background: #d1d5db;
  flex-shrink: 0;
}
.historial-card__obs {
  display: flex;
  align-items: center;
  gap: 0.25rem;
  font-size: 0.8125rem;
  color: #92400e;
  font-style: italic;
  min-width: 0;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}
.historial-card__obs .material-symbols-outlined {
  font-size: 1rem;
  color: #b45309;
  flex-shrink: 0;
}
.historial-card__link {
  display: flex;
  align-items: center;
  gap: 0.25rem;
  color: #212A53;
  font-size: 0.875rem;
  font-weight: 500;
  text-decoration: none;
  flex-shrink: 0;
}
.historial-card__link:hover {
  text-decoration: underline;
}
.historial-pagination .disabled {
  opacity: 0.4;
  cursor: not-allowed;
  pointer-events: none;
}
.historial-empty {
  text-align: center;
  padding: 3rem 2rem;
}
.historial-empty .material-symbols-outlined {
  font-size: 4rem;
  color: #9ca3af;
}
.historial-empty p {
  margin: 1rem 0 0.5rem;
  color: #4b5563;
}
.historial-empty__hint {
  font-size: 0.875rem;
  color: #9ca3af;
}
@media (max-width: 768px) {
  .historial-date-nav {
    flex-direction: column;
    gap: 1rem;
  }
  .historial-date-nav__controls {
    width: 100%;
    justify-content: center;
  }
  .historial-quick-picker__dropdown {
    width: 100%;
    right: auto;
    left: 0;
  }
  .historial-card__row {
    flex-wrap: wrap;
  }
  .historial-card__title {
    white-space: normal;
    width: 100%;
  }
  .historial-card__tags {
    width: 100%;
  }
  .historial-card__footer {
    flex-direction: column;
    align-items: flex-start;
    gap: 0.5rem;
  }
  .historial-card__meta {
    flex-direction: column;
    gap: 0.5rem;
  }
  .historial-card__separator {
    width: 100%;
    height: 1px;
  }
  .historial-card__obs {
    white-space: normal;
  }
}
</style>