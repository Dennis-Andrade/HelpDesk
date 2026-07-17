<?php
function cpend_h($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
function cpend_hora_corta($value): string
{
    $value = trim((string)$value);
    if ($value === '') {
        return '';
    }
    $parts = explode(' ', $value);
    $time = trim((string)end($parts));
    if ($time === '') {
        return '';
    }
    $tPos = strpos($time, 'T');
    if ($tPos !== false) {
        $time = substr($time, $tPos + 1);
    }
    $dotPos = strpos($time, '.');
    if ($dotPos !== false) {
        $time = substr($time, 0, $dotPos);
    }
    $plusPos = strpos($time, '+');
    if ($plusPos !== false) {
        $time = substr($time, 0, $plusPos);
    }
    $zPos = strpos($time, 'Z');
    if ($zPos !== false) {
        $time = substr($time, 0, $zPos);
    }
    if (strlen($time) >= 5) {
        return substr($time, 0, 5);
    }
    return $time;
}
function cpend_fecha_formateada(string $fecha): string
{
    $meses = [
        '01' => 'enero', '02' => 'febrero', '03' => 'marzo', '04' => 'abril',
        '05' => 'mayo', '06' => 'junio', '07' => 'julio', '08' => 'agosto',
        '09' => 'septiembre', '10' => 'octubre', '11' => 'noviembre', '12' => 'diciembre',
    ];
    $partes = explode('-', $fecha);
    if (count($partes) !== 3) {
        return $fecha;
    }
    $dia = (int)$partes[2];
    $mes = $meses[$partes[1]] ?? $partes[1];
    $anio = $partes[0];
    return "$dia de $mes, $anio";
}
function cpend_mes_formateado(string $mes): string
{
    $meses = [
        '01' => 'Enero', '02' => 'Febrero', '03' => 'Marzo', '04' => 'Abril',
        '05' => 'Mayo', '06' => 'Junio', '07' => 'Julio', '08' => 'Agosto',
        '09' => 'Septiembre', '10' => 'Octubre', '11' => 'Noviembre', '12' => 'Diciembre',
    ];
    $partes = explode('-', $mes);
    if (count($partes) !== 2) {
        return $mes;
    }
    $nombreMes = $meses[$partes[1]] ?? $partes[1];
    return "$nombreMes {$partes[0]}";
}
$GLOBALS['cpend_tipos_map'] = [];
function cpend_init_tipos(array $tipos): void
{
    foreach ($tipos as $tipoItem) {
        if (is_array($tipoItem) && isset($tipoItem['nombre'])) {
            $nombre = (string)$tipoItem['nombre'];
            $GLOBALS['cpend_tipos_map'][$nombre] = [
                'color' => $tipoItem['color'] ?? '#6b7280',
                'icono' => $tipoItem['icono'] ?? 'event',
            ];
        }
    }
}
function cpend_tipo_color(string $tipo): string
{
    if (isset($GLOBALS['cpend_tipos_map'][$tipo])) {
        return $GLOBALS['cpend_tipos_map'][$tipo]['color'];
    }
    return '#6b7280';
}
function cpend_estado_color(string $estado): string
{
    $colores = [
        'pendiente' => '#f59e0b',
        'confirmado' => '#3b82f6',
        'en_progreso' => '#8b5cf6',
        'completado' => '#10b981',
        'cancelado' => '#ef4444',
        'pospuesto' => '#6b7280',
    ];
    return $colores[$estado] ?? '#6b7280';
}
function cpend_prioridad_color(string $prioridad): string
{
    $colores = [
        'baja' => '#6b7280',
        'normal' => '#3b82f6',
        'alta' => '#f59e0b',
        'urgente' => '#ef4444',
    ];
    return $colores[$prioridad] ?? '#6b7280';
}
function cpend_tipo_icon(string $tipo): string
{
    if (isset($GLOBALS['cpend_tipos_map'][$tipo])) {
        return $GLOBALS['cpend_tipos_map'][$tipo]['icono'];
    }
    return 'event';
}
$mesSeleccionado = isset($mesSeleccionado) ? (string)$mesSeleccionado : date('Y-m');
$fechaSeleccionada = isset($fechaSeleccionada) ? $fechaSeleccionada : null;
$mesAnterior = isset($mesAnterior) ? (string)$mesAnterior : date('Y-m', strtotime('-1 month'));
$mesSiguiente = isset($mesSiguiente) ? (string)$mesSiguiente : date('Y-m', strtotime('+1 month'));
$fechasConPendientes = isset($fechasConPendientes) && is_array($fechasConPendientes) ? $fechasConPendientes : [];
$pendientesDelDia = isset($pendientesDelDia) && is_array($pendientesDelDia) ? $pendientesDelDia : [];
$pendientesProximos = isset($pendientesProximos) && is_array($pendientesProximos) ? $pendientesProximos : [];
$conteoPorEstado = isset($conteoPorEstado) && is_array($conteoPorEstado) ? $conteoPorEstado : [];
$filters = isset($filters) && is_array($filters) ? $filters : [];
$tipos = isset($tipos) && is_array($tipos) ? $tipos : [];
$estados = isset($estados) && is_array($estados) ? $estados : [];
$toast = isset($toast) && is_array($toast) ? $toast : null;
cpend_init_tipos($tipos);
$tiposLabels = [];
foreach ($tipos as $tipoItem) {
    if (is_array($tipoItem) && isset($tipoItem['nombre'])) {
        $tiposLabels[$tipoItem['nombre']] = $tipoItem['nombre'];
    }
}
$hoy = date('Y-m-d');
$primerDia = $mesSeleccionado . '-01';
$diasEnMes = (int)date('t', strtotime($primerDia));
$diaSemanaInicio = (int)date('N', strtotime($primerDia));
$diasSemana = ['Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb', 'Dom'];
?>
<section class="pend-container" aria-labelledby="pendientes-title">
  <?php $crumbs = [['href'=>'/contabilidad/dashboard','label'=>'Contabilidad'], ['label'=>'Pendientes']]; ?>
  <?php include __DIR__ . '/../../partials/breadcrumbs.php'; ?>
  <header class="ent-toolbar">
    <div class="ent-toolbar__lead">
      <h1 id="pendientes-title" class="ent-title">Agenda de Pendientes</h1>
      <p class="ent-toolbar__caption">
        Reuniones, eventos y tareas del equipo de contabilidad
      </p>
    </div>
    <div class="ent-toolbar__actions">
      <a class="btn btn-outline" href="/contabilidad/pendientes/tipos" title="Gestionar tipos de pendientes">
        <span class="material-symbols-outlined" aria-hidden="true">settings</span>
        Tipos
      </a>
      <a class="btn btn-primary" href="/contabilidad/pendientes/crear<?= $fechaSeleccionada ? '?fecha=' . cpend_h($fechaSeleccionada) : '' ?>">
        <span class="material-symbols-outlined" aria-hidden="true">add</span>
        Nuevo Pendiente
      </a>
    </div>
  </header>
  <?php if ($toast !== null): ?>
    <div id="ent-toast" class="ent-toast ent-toast--<?= cpend_h($toast['variant'] ?? 'info') ?>" role="status" aria-live="polite">
      <?= cpend_h($toast['message'] ?? '') ?>
    </div>
  <?php endif; ?>
  <div class="pend-layout">
    <div class="pend-calendar-panel">
      <div class="pend-calendar-nav">
        <a href="?mes=<?= cpend_h($mesAnterior) ?>" class="pend-nav-btn" title="Mes anterior">
          <span class="material-symbols-outlined">chevron_left</span>
        </a>
        <h2 class="pend-calendar-title"><?= cpend_h(cpend_mes_formateado($mesSeleccionado)) ?></h2>
        <a href="?mes=<?= cpend_h($mesSiguiente) ?>" class="pend-nav-btn" title="Mes siguiente">
          <span class="material-symbols-outlined">chevron_right</span>
        </a>
        <a href="?mes=<?= date('Y-m') ?>" class="btn btn-sm btn-outline pend-today-btn">Hoy</a>
      </div>
      <div class="pend-calendar">
        <div class="pend-calendar-header">
          <?php foreach ($diasSemana as $dia): ?>
            <div class="pend-calendar-dow"><?= cpend_h($dia) ?></div>
          <?php endforeach; ?>
        </div>
        <div class="pend-calendar-grid">
          <?php
          for ($i = 1; $i < $diaSemanaInicio; $i++):
          ?>
            <div class="pend-calendar-cell pend-calendar-cell--empty"></div>
          <?php endfor; ?>
          <?php
          for ($dia = 1; $dia <= $diasEnMes; $dia++):
            $fechaDia = $mesSeleccionado . '-' . str_pad((string)$dia, 2, '0', STR_PAD_LEFT);
            $infoDia = $fechasConPendientes[$fechaDia] ?? null;
            $esHoy = $fechaDia === $hoy;
            $esSeleccionado = $fechaDia === $fechaSeleccionada;
            $tienePendientes = $infoDia !== null && ($infoDia['total'] ?? 0) > 0;
            $clasesCelda = ['pend-calendar-cell'];
            if ($esHoy) $clasesCelda[] = 'pend-calendar-cell--today';
            if ($esSeleccionado) $clasesCelda[] = 'pend-calendar-cell--selected';
            if ($tienePendientes) $clasesCelda[] = 'pend-calendar-cell--has-events';
            $colorIndicador = '#3b82f6';
            if ($infoDia) {
                if (($infoDia['activos'] ?? 0) > 0) {
                    $colorIndicador = '#f59e0b';
                }
                if (($infoDia['completados'] ?? 0) > 0 && ($infoDia['activos'] ?? 0) === 0) {
                    $colorIndicador = '#10b981';
                }
            }
          ?>
            <a href="?mes=<?= cpend_h($mesSeleccionado) ?>&fecha=<?= cpend_h($fechaDia) ?>"
               class="<?= cpend_h(implode(' ', $clasesCelda)) ?>">
              <span class="pend-calendar-day"><?= $dia ?></span>
              <?php if ($tienePendientes): ?>
                <div class="pend-calendar-dots">
                  <span class="pend-calendar-dot" style="background-color: <?= cpend_h($colorIndicador) ?>;"></span>
                  <?php if (($infoDia['total'] ?? 0) > 1): ?>
                    <span class="pend-calendar-count"><?= cpend_h((string)$infoDia['total']) ?></span>
                  <?php endif; ?>
                </div>
              <?php endif; ?>
            </a>
          <?php endfor; ?>
        </div>
      </div>
      <div class="pend-stats">
        <div class="pend-stats-title">Resumen general</div>
        <div class="pend-stats-grid">
          <?php
          $estadosShow = [
              'pendiente' => ['icon' => 'schedule', 'label' => 'Pendientes'],
              'confirmado' => ['icon' => 'check_circle', 'label' => 'Confirmados'],
              'completado' => ['icon' => 'task_alt', 'label' => 'Completados'],
              'cancelado' => ['icon' => 'cancel', 'label' => 'Cancelados'],
          ];
          foreach ($estadosShow as $estadoKey => $estadoInfo):
            $cantidad = $conteoPorEstado[$estadoKey] ?? 0;
            $color = cpend_estado_color($estadoKey);
          ?>
            <div class="pend-stat-item">
              <span class="material-symbols-outlined" style="color: <?= cpend_h($color) ?>;"><?= $estadoInfo['icon'] ?></span>
              <div class="pend-stat-info">
                <span class="pend-stat-value"><?= cpend_h((string)$cantidad) ?></span>
                <span class="pend-stat-label"><?= cpend_h($estadoInfo['label']) ?></span>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
    <div class="pend-detail-panel">
      <?php if ($fechaSeleccionada !== null): ?>
        <div class="pend-detail-header">
          <h3 class="pend-detail-title">
            <span class="material-symbols-outlined">event</span>
            <?= cpend_h(cpend_fecha_formateada($fechaSeleccionada)) ?>
          </h3>
        </div>
        <?php if (empty($pendientesDelDia)): ?>
          <div class="pend-empty">
            <span class="material-symbols-outlined">event_available</span>
            <p>No hay pendientes para este día</p>
            <a href="/contabilidad/pendientes/crear?fecha=<?= cpend_h($fechaSeleccionada) ?>" class="btn btn-outline">
              Crear pendiente
            </a>
          </div>
        <?php else: ?>
          <div class="pend-day-list">
            <?php foreach ($pendientesDelDia as $pend):
              $tipoColor = cpend_tipo_color($pend['tipo'] ?? '');
              $estadoColor = cpend_estado_color($pend['estado'] ?? '');
              $prioridadColor = cpend_prioridad_color($pend['prioridad'] ?? '');
              $tipoIcon = cpend_tipo_icon($pend['tipo'] ?? '');
              $tipoLabel = $tiposLabels[$pend['tipo'] ?? ''] ?? ($pend['tipo'] ?? 'Otro');
              $estadoLabel = $estados[$pend['estado'] ?? ''] ?? '';
            ?>
              <article class="pend-item" data-id="<?= cpend_h((string)($pend['id'] ?? 0)) ?>" style="border-left: 4px solid <?= cpend_h($tipoColor) ?>;">
                <div class="pend-item__icon" style="background-color: <?= cpend_h($tipoColor) ?>;">
                  <span class="material-symbols-outlined"><?= cpend_h($tipoIcon) ?></span>
                </div>
                <div class="pend-item__content">
                  <header class="pend-item__header">
                    <h4 class="pend-item__title"><?= cpend_h($pend['titulo'] ?? '') ?></h4>
                    <div class="pend-item__actions">
                      <a href="/contabilidad/pendientes/<?= cpend_h((string)($pend['id'] ?? 0)) ?>/editar"
                         class="pend-action-btn" title="Editar">
                        <span class="material-symbols-outlined">edit</span>
                      </a>
                    </div>
                  </header>
                  <?php if (!empty($pend['hora_inicio'])): ?>
                    <div class="pend-item__time">
                      <span class="material-symbols-outlined">schedule</span>
                      <?= cpend_h(cpend_hora_corta($pend['hora_inicio'])) ?>
                      <?php if (!empty($pend['hora_fin'])): ?>
                        - <?= cpend_h(cpend_hora_corta($pend['hora_fin'])) ?>
                      <?php endif; ?>
                    </div>
                  <?php endif; ?>
                  <?php if (!empty($pend['descripcion'])): ?>
                    <p class="pend-item__desc"><?= cpend_h($pend['descripcion']) ?></p>
                  <?php endif; ?>
                  <?php if (!empty($pend['ubicacion'])): ?>
                    <div class="pend-item__location">
                      <span class="material-symbols-outlined">location_on</span>
                      <?= cpend_h($pend['ubicacion']) ?>
                    </div>
                  <?php endif; ?>
                  <div class="pend-item__meta">
                    <span class="pend-badge" style="background-color: <?= cpend_h($tipoColor) ?>15; color: <?= cpend_h($tipoColor) ?>; border: 1px solid <?= cpend_h($tipoColor) ?>40;">
                      <?= cpend_h($tipoLabel) ?>
                    </span>
                    <span class="pend-badge" style="background-color: <?= cpend_h($estadoColor) ?>15; color: <?= cpend_h($estadoColor) ?>; border: 1px solid <?= cpend_h($estadoColor) ?>40;">
                      <?= cpend_h($estadoLabel) ?>
                    </span>
                    <?php if (($pend['prioridad'] ?? 'normal') !== 'normal'): ?>
                      <span class="pend-badge" style="background-color: <?= cpend_h($prioridadColor) ?>15; color: <?= cpend_h($prioridadColor) ?>; border: 1px solid <?= cpend_h($prioridadColor) ?>40;">
                        <?= cpend_h(ucfirst($pend['prioridad'] ?? '')) ?>
                      </span>
                    <?php endif; ?>
                  </div>
                  <?php if (!empty($pend['responsable_nombre'])): ?>
                    <div class="pend-item__responsible">
                      <span class="material-symbols-outlined">person</span>
                      <?= cpend_h($pend['responsable_nombre']) ?>
                    </div>
                  <?php endif; ?>
                </div>
                <div class="pend-item__quick-status">
                  <button type="button"
                          class="pend-status-btn <?= ($pend['estado'] ?? '') === 'completado' ? 'pend-status-btn--active' : '' ?>"
                          data-action="toggle-complete"
                          data-id="<?= cpend_h((string)($pend['id'] ?? 0)) ?>"
                          title="<?= ($pend['estado'] ?? '') === 'completado' ? 'Marcar como pendiente' : 'Marcar como completado' ?>">
                    <span class="material-symbols-outlined">
                      <?= ($pend['estado'] ?? '') === 'completado' ? 'task_alt' : 'radio_button_unchecked' ?>
                    </span>
                  </button>
                </div>
              </article>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      <?php else: ?>
        <div class="pend-detail-header">
          <h3 class="pend-detail-title">
            <span class="material-symbols-outlined">upcoming</span>
            Próximos 7 días
          </h3>
        </div>
        <?php if (empty($pendientesProximos)): ?>
          <div class="pend-empty">
            <span class="material-symbols-outlined">event_available</span>
            <p>No hay pendientes próximos</p>
            <a href="/contabilidad/pendientes/crear" class="btn btn-outline">
              Crear pendiente
            </a>
          </div>
        <?php else: ?>
          <div class="pend-upcoming-list">
            <?php
            $fechaActual = '';
            foreach ($pendientesProximos as $pend):
              $fechaPend = $pend['fecha_evento'] ?? '';
              $mostrarFecha = $fechaPend !== $fechaActual;
              if ($mostrarFecha) {
                  $fechaActual = $fechaPend;
              }
              $tipoColor = cpend_tipo_color($pend['tipo'] ?? '');
              $tipoIcon = cpend_tipo_icon($pend['tipo'] ?? '');
              $estadoColor = cpend_estado_color($pend['estado'] ?? '');
              $prioridadColor = cpend_prioridad_color($pend['prioridad'] ?? '');
              $tipoLabel = $tiposLabels[$pend['tipo'] ?? ''] ?? ($pend['tipo'] ?? '');
              $estadoLabel = $estados[$pend['estado'] ?? ''] ?? ucfirst($pend['estado'] ?? '');
              $esHoyPend = $fechaPend === $hoy;
            ?>
              <?php if ($mostrarFecha): ?>
                <div class="pend-upcoming-date <?= $esHoyPend ? 'pend-upcoming-date--today' : '' ?>">
                  <span class="material-symbols-outlined"><?= $esHoyPend ? 'today' : 'event' ?></span>
                  <?= $esHoyPend ? 'Hoy' : cpend_h(cpend_fecha_formateada($fechaPend)) ?>
                </div>
              <?php endif; ?>
              <div class="pend-upcoming-item" style="border-left: 3px solid <?= cpend_h($tipoColor) ?>;">
                <div class="pend-upcoming-row">
                  <div class="pend-upcoming-icon" style="background-color: <?= cpend_h($tipoColor) ?>;">
                    <span class="material-symbols-outlined"><?= cpend_h($tipoIcon) ?></span>
                  </div>
                  <h4 class="pend-upcoming-title"><?= cpend_h($pend['titulo'] ?? '') ?></h4>
                  <div class="pend-upcoming-badges">
                    <span class="pend-badge" style="background-color: <?= cpend_h($tipoColor) ?>15; color: <?= cpend_h($tipoColor) ?>; border: 1px solid <?= cpend_h($tipoColor) ?>40;">
                      <?= cpend_h($tipoLabel) ?>
                    </span>
                    <span class="pend-badge" style="background-color: <?= cpend_h($estadoColor) ?>15; color: <?= cpend_h($estadoColor) ?>; border: 1px solid <?= cpend_h($estadoColor) ?>40;">
                      <?= cpend_h($estadoLabel) ?>
                    </span>
                    <?php if (($pend['prioridad'] ?? 'normal') !== 'normal'): ?>
                      <span class="pend-badge" style="background-color: <?= cpend_h($prioridadColor) ?>15; color: <?= cpend_h($prioridadColor) ?>; border: 1px solid <?= cpend_h($prioridadColor) ?>40;">
                        <?= cpend_h(ucfirst($pend['prioridad'] ?? '')) ?>
                      </span>
                    <?php endif; ?>
                  </div>
                  <?php if (!empty($pend['hora_inicio'])): ?>
                    <span class="pend-upcoming-time">
                      <span class="material-symbols-outlined">schedule</span>
                      <?= cpend_h(cpend_hora_corta($pend['hora_inicio'])) ?>
                      <?php if (!empty($pend['hora_fin'])): ?>
                        - <?= cpend_h(cpend_hora_corta($pend['hora_fin'])) ?>
                      <?php endif; ?>
                    </span>
                  <?php endif; ?>
                </div>
                <?php if (!empty($pend['descripcion'])): ?>
                  <p class="pend-upcoming-desc"><?= cpend_h($pend['descripcion']) ?></p>
                <?php endif; ?>
                <?php if (!empty($pend['ubicacion'])): ?>
                  <div class="pend-upcoming-details">
                    <span class="pend-upcoming-detail">
                      <span class="material-symbols-outlined">location_on</span>
                      <?= cpend_h($pend['ubicacion']) ?>
                    </span>
                  </div>
                <?php endif; ?>
                <?php if (!empty($pend['notas'])): ?>
                  <div class="pend-upcoming-notes">
                    <span class="material-symbols-outlined">notes</span>
                    <?= cpend_h($pend['notas']) ?>
                  </div>
                <?php endif; ?>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      <?php endif; ?>
    </div>
  </div>
</section>
<style>
.pend-container {
  max-width: 1400px;
  margin: 0 auto;
}
.pend-layout {
  display: grid;
  grid-template-columns: 380px 1fr;
  gap: 1.5rem;
  margin-top: 1rem;
}
.pend-calendar-panel {
  background: #fff;
  border-radius: 1rem;
  border: 1px solid #e5e7eb;
  padding: 1.25rem;
  height: fit-content;
}
.pend-calendar-nav {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  margin-bottom: 1rem;
}
.pend-nav-btn {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 2rem;
  height: 2rem;
  border-radius: 50%;
  color: #6b7280;
  transition: all 0.2s;
}
.pend-nav-btn:hover {
  background: #f3f4f6;
  color: #1f2937;
}
.pend-calendar-title {
  flex: 1;
  font-size: 1.125rem;
  font-weight: 600;
  color: #1f2937;
  text-align: center;
  margin: 0;
}
.pend-today-btn {
  font-size: 0.75rem;
  padding: 0.25rem 0.75rem;
}
.pend-calendar {
  margin-bottom: 1rem;
}
.pend-calendar-header {
  display: grid;
  grid-template-columns: repeat(7, 1fr);
  gap: 2px;
  margin-bottom: 0.5rem;
}
.pend-calendar-dow {
  text-align: center;
  font-size: 0.75rem;
  font-weight: 600;
  color: #6b7280;
  padding: 0.5rem 0;
}
.pend-calendar-grid {
  display: grid;
  grid-template-columns: repeat(7, 1fr);
  gap: 2px;
}
.pend-calendar-cell {
  aspect-ratio: 1;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  border-radius: 0.5rem;
  font-size: 0.875rem;
  color: #374151;
  transition: all 0.2s;
  text-decoration: none;
  position: relative;
  padding: 0.25rem;
}
.pend-calendar-cell:hover {
  background: #f3f4f6;
}
.pend-calendar-cell--empty {
  pointer-events: none;
}
.pend-calendar-cell--today {
  background: #212A53;
  color: #fff;
}
.pend-calendar-cell--today:hover {
  background: #1A2040;
}
.pend-calendar-cell--selected {
  outline: 2px solid #212A53;
  outline-offset: 2px;
}
.pend-calendar-cell--has-events .pend-calendar-day {
  font-weight: 600;
}
.pend-calendar-day {
  line-height: 1;
}
.pend-calendar-dots {
  display: flex;
  align-items: center;
  gap: 2px;
  margin-top: 2px;
}
.pend-calendar-dot {
  width: 6px;
  height: 6px;
  border-radius: 50%;
}
.pend-calendar-count {
  font-size: 0.625rem;
  color: #6b7280;
}
.pend-calendar-cell--today .pend-calendar-dot {
  background: #fff !important;
}
.pend-calendar-cell--today .pend-calendar-count {
  color: rgba(255,255,255,0.8);
}
.pend-stats {
  border-top: 1px solid #e5e7eb;
  padding-top: 1rem;
}
.pend-stats-title {
  font-size: 0.75rem;
  font-weight: 600;
  color: #6b7280;
  text-transform: uppercase;
  margin-bottom: 0.75rem;
}
.pend-stats-grid {
  display: grid;
  grid-template-columns: repeat(2, 1fr);
  gap: 0.75rem;
}
.pend-stat-item {
  display: flex;
  align-items: center;
  gap: 0.5rem;
}
.pend-stat-item .material-symbols-outlined {
  font-size: 1.25rem;
}
.pend-stat-info {
  display: flex;
  flex-direction: column;
}
.pend-stat-value {
  font-size: 1rem;
  font-weight: 600;
  color: #1f2937;
  line-height: 1.2;
}
.pend-stat-label {
  font-size: 0.6875rem;
  color: #6b7280;
}
.pend-detail-panel {
  background: #fff;
  border-radius: 1rem;
  border: 1px solid #e5e7eb;
  padding: 1.25rem;
  min-height: 500px;
  transition: opacity 0.3s ease;
}
.pend-detail-panel--loading {
  opacity: 0.4;
  pointer-events: none;
}
.pend-detail-panel--fade-in {
  animation: cpendFadeIn 0.3s ease forwards;
}
@keyframes cpendFadeIn {
  from { opacity: 0; transform: translateY(8px); }
  to { opacity: 1; transform: translateY(0); }
}
.pend-detail-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 1rem;
  padding-bottom: 0.75rem;
  border-bottom: 1px solid #e5e7eb;
}
.pend-detail-title {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  font-size: 1rem;
  font-weight: 600;
  color: #1f2937;
  margin: 0;
}
.pend-detail-title .material-symbols-outlined {
  font-size: 1.25rem;
  color: #212A53;
}
.pend-empty {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  padding: 3rem 1rem;
  text-align: center;
}
.pend-empty .material-symbols-outlined {
  font-size: 3rem;
  color: #d1d5db;
  margin-bottom: 1rem;
}
.pend-empty p {
  color: #6b7280;
  margin-bottom: 1rem;
}
.pend-day-list {
  display: flex;
  flex-direction: column;
  gap: 0.75rem;
}
.pend-item {
  display: flex;
  gap: 0.75rem;
  padding: 1rem;
  background: #f9fafb;
  border-radius: 0.75rem;
  border: 1px solid #e5e7eb;
  transition: all 0.2s;
}
.pend-item:hover {
  border-color: #d1d5db;
  box-shadow: 0 2px 4px rgba(0,0,0,0.05);
}
.pend-item__icon {
  flex-shrink: 0;
  width: 2.5rem;
  height: 2.5rem;
  border-radius: 0.5rem;
  display: flex;
  align-items: center;
  justify-content: center;
  color: #fff;
}
.pend-item__icon .material-symbols-outlined {
  font-size: 1.25rem;
}
.pend-item__content {
  flex: 1;
  min-width: 0;
}
.pend-item__header {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 0.5rem;
  margin-bottom: 0.25rem;
}
.pend-item__title {
  font-size: 1.125rem;
  font-weight: 600;
  color: #1f2937;
  margin: 0;
}
.pend-item__actions {
  display: flex;
  gap: 0.25rem;
}
.pend-action-btn {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 1.75rem;
  height: 1.75rem;
  border-radius: 0.375rem;
  color: #6b7280;
  transition: all 0.2s;
}
.pend-action-btn:hover {
  background: #e5e7eb;
  color: #1f2937;
}
.pend-action-btn .material-symbols-outlined {
  font-size: 1rem;
}
.pend-item__time {
  display: flex;
  align-items: center;
  gap: 0.25rem;
  font-size: 0.8125rem;
  color: #6b7280;
  margin-bottom: 0.5rem;
}
.pend-item__time .material-symbols-outlined {
  font-size: 0.875rem;
}
.pend-item__desc {
  font-size: 0.8125rem;
  color: #4b5563;
  margin: 0 0 0.5rem 0;
  line-height: 1.4;
}
.pend-item__location,
.pend-item__responsible {
  display: flex;
  align-items: center;
  gap: 0.375rem;
  font-size: 0.75rem;
  color: #6b7280;
  margin-bottom: 0.375rem;
}
.pend-item__location .material-symbols-outlined,
.pend-item__responsible .material-symbols-outlined {
  font-size: 0.875rem;
}
.pend-item__meta {
  display: flex;
  flex-wrap: wrap;
  gap: 0.375rem;
  margin: 0.5rem 0;
}
.pend-badge {
  display: inline-flex;
  align-items: center;
  font-size: 0.6875rem;
  font-weight: 600;
  padding: 0.125rem 0.5rem;
  border-radius: 9999px;
}
.pend-item__quick-status {
  flex-shrink: 0;
  display: flex;
  align-items: flex-start;
}
.pend-status-btn {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 2rem;
  height: 2rem;
  border: none;
  background: transparent;
  border-radius: 50%;
  color: #9ca3af;
  cursor: pointer;
  transition: all 0.2s;
}
.pend-status-btn:hover {
  background: #f3f4f6;
  color: #10b981;
}
.pend-status-btn--active {
  color: #10b981;
}
.pend-status-btn--active:hover {
  color: #f59e0b;
}
.pend-status-btn .material-symbols-outlined {
  font-size: 1.5rem;
}
.pend-upcoming-list {
  display: flex;
  flex-direction: column;
  gap: 0.5rem;
}
.pend-upcoming-date {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  font-size: 0.8125rem;
  font-weight: 600;
  color: #6b7280;
  padding: 0.75rem 0 0.375rem 0;
  border-bottom: 1px solid #f3f4f6;
}
.pend-upcoming-date .material-symbols-outlined {
  font-size: 1rem;
}
.pend-upcoming-date--today {
  color: #212A53;
}
.pend-upcoming-item {
  display: flex;
  flex-direction: column;
  gap: 0.5rem;
  padding: 0.75rem;
  background: #f9fafb;
  border-radius: 0.5rem;
  border: 1px solid #e5e7eb;
  transition: border-color 0.2s;
}
.pend-upcoming-item:hover {
  border-color: #d1d5db;
}
.pend-upcoming-row {
  display: flex;
  align-items: center;
  gap: 0.5rem;
}
.pend-upcoming-icon {
  flex-shrink: 0;
  width: 2rem;
  height: 2rem;
  border-radius: 0.375rem;
  display: flex;
  align-items: center;
  justify-content: center;
  color: #fff;
}
.pend-upcoming-icon .material-symbols-outlined {
  font-size: 1rem;
}
.pend-upcoming-title {
  font-size: 0.875rem;
  font-weight: 600;
  color: #1f2937;
  margin: 0;
  flex: 1;
  min-width: 0;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}
.pend-upcoming-badges {
  display: flex;
  flex-wrap: wrap;
  gap: 0.25rem;
  flex-shrink: 0;
}
.pend-upcoming-time {
  display: flex;
  align-items: center;
  gap: 0.2rem;
  font-size: 0.75rem;
  font-weight: 500;
  color: #6b7280;
  flex-shrink: 0;
  white-space: nowrap;
}
.pend-upcoming-time .material-symbols-outlined {
  font-size: 0.875rem;
}
.pend-upcoming-desc {
  font-size: 0.8125rem;
  color: #4b5563;
  margin: 0;
  line-height: 1.4;
  padding-left: 2.5rem;
}
.pend-upcoming-details {
  display: flex;
  flex-wrap: wrap;
  gap: 0.75rem;
  padding-left: 2.5rem;
}
.pend-upcoming-detail {
  display: flex;
  align-items: center;
  gap: 0.2rem;
  font-size: 0.75rem;
  color: #6b7280;
}
.pend-upcoming-detail .material-symbols-outlined {
  font-size: 0.875rem;
}
.pend-upcoming-notes {
  display: flex;
  align-items: flex-start;
  gap: 0.25rem;
  font-size: 0.75rem;
  color: #92400e;
  font-style: italic;
  padding-left: 2.5rem;
}
.pend-upcoming-notes .material-symbols-outlined {
  font-size: 0.875rem;
  color: #b45309;
  flex-shrink: 0;
}
@media (max-width: 900px) {
  .pend-layout {
    grid-template-columns: 1fr;
  }
  .pend-calendar-panel {
    order: 1;
  }
  .pend-detail-panel {
    order: 2;
    min-height: auto;
  }
}
@media (max-width: 480px) {
  .pend-calendar-cell {
    font-size: 0.75rem;
  }
  .pend-item {
    flex-wrap: wrap;
  }
  .pend-item__quick-status {
    width: 100%;
    justify-content: flex-end;
    margin-top: 0.5rem;
    padding-top: 0.5rem;
    border-top: 1px solid #e5e7eb;
  }
}
</style>
<script>
document.addEventListener('DOMContentLoaded', function() {
  function initToggleComplete() {
    document.querySelectorAll('[data-action="toggle-complete"]').forEach(function(btn) {
      btn.addEventListener('click', function() {
        var id = this.getAttribute('data-id');
        var isCompleted = this.classList.contains('pend-status-btn--active');
        var newEstado = isCompleted ? 'pendiente' : 'completado';
        var icon = this.querySelector('.material-symbols-outlined');
        fetch('/contabilidad/pendientes/' + id + '/estado', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
          },
          body: 'estado=' + encodeURIComponent(newEstado)
        })
        .then(function(response) { return response.json(); })
        .then(function(data) {
          if (data.ok) {
            if (newEstado === 'completado') {
              btn.classList.add('pend-status-btn--active');
              icon.textContent = 'task_alt';
            } else {
              btn.classList.remove('pend-status-btn--active');
              icon.textContent = 'radio_button_unchecked';
            }
          }
        })
        .catch(function(err) {
          console.error('Error:', err);
        });
      });
    });
  }
  function loadDateContent(url, pushState) {
    var detailPanel = document.querySelector('.pend-detail-panel');
    if (!detailPanel) return;
    detailPanel.classList.add('pend-detail-panel--loading');
    fetch(url, {
      headers: { 'X-Requested-With': 'XMLHttpRequest' }
    })
    .then(function(response) { return response.text(); })
    .then(function(html) {
      var parser = new DOMParser();
      var doc = parser.parseFromString(html, 'text/html');
      var newDetail = doc.querySelector('.pend-detail-panel');
      var newCalendar = doc.querySelector('.pend-calendar-grid');
      if (newDetail) {
        detailPanel.classList.remove('pend-detail-panel--loading');
        detailPanel.innerHTML = newDetail.innerHTML;
        detailPanel.classList.add('pend-detail-panel--fade-in');
        setTimeout(function() {
          detailPanel.classList.remove('pend-detail-panel--fade-in');
        }, 350);
        initToggleComplete();
      }
      if (newCalendar) {
        var currentGrid = document.querySelector('.pend-calendar-grid');
        if (currentGrid) {
          currentGrid.innerHTML = newCalendar.innerHTML;
          initCalendarLinks();
        }
      }
      var newCalendarTitle = doc.querySelector('.pend-calendar-title');
      var currentCalendarTitle = document.querySelector('.pend-calendar-title');
      if (newCalendarTitle && currentCalendarTitle) {
        currentCalendarTitle.textContent = newCalendarTitle.textContent;
      }
      var newNavBtns = doc.querySelectorAll('.pend-nav-btn');
      var currentNavBtns = document.querySelectorAll('.pend-nav-btn');
      if (newNavBtns.length === currentNavBtns.length) {
        for (var i = 0; i < newNavBtns.length; i++) {
          currentNavBtns[i].setAttribute('href', newNavBtns[i].getAttribute('href'));
        }
        initNavLinks();
      }
      var newStats = doc.querySelector('.pend-stats');
      var currentStats = document.querySelector('.pend-stats');
      if (newStats && currentStats) {
        currentStats.innerHTML = newStats.innerHTML;
      }
      if (pushState) {
        history.pushState(null, '', url);
      }
    })
    .catch(function(err) {
      console.error('Error:', err);
      detailPanel.classList.remove('pend-detail-panel--loading');
      window.location.href = url;
    });
  }
  function initCalendarLinks() {
    document.querySelectorAll('.pend-calendar-cell:not(.pend-calendar-cell--empty)').forEach(function(cell) {
      cell.addEventListener('click', function(e) {
        e.preventDefault();
        var href = this.getAttribute('href');
        if (href) {
          document.querySelectorAll('.pend-calendar-cell--selected').forEach(function(c) {
            c.classList.remove('pend-calendar-cell--selected');
          });
          this.classList.add('pend-calendar-cell--selected');
          loadDateContent(href, true);
        }
      });
    });
  }
  function initNavLinks() {
    document.querySelectorAll('.pend-nav-btn').forEach(function(btn) {
      btn.addEventListener('click', function(e) {
        e.preventDefault();
        var href = this.getAttribute('href');
        if (href) {
          loadDateContent(href, true);
        }
      });
    });
    var todayBtn = document.querySelector('.pend-today-btn');
    if (todayBtn) {
      todayBtn.addEventListener('click', function(e) {
        e.preventDefault();
        var href = this.getAttribute('href');
        if (href) {
          loadDateContent(href, true);
        }
      });
    }
  }
  window.addEventListener('popstate', function() {
    loadDateContent(window.location.href, false);
  });
  initCalendarLinks();
  initNavLinks();
  initToggleComplete();
  var toast = document.getElementById('ent-toast');
  if (toast) {
    setTimeout(function() {
      toast.style.opacity = '0';
      setTimeout(function() { toast.remove(); }, 300);
    }, 4000);
  }
});
</script>
