<?php
function cpf_h($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
$item = isset($item) && is_array($item) ? $item : [];
$isEdit = isset($isEdit) && $isEdit === true;
$tipos = isset($tipos) && is_array($tipos) ? $tipos : [];
$prioridades = isset($prioridades) && is_array($prioridades) ? $prioridades : [];
$recordatorios = isset($recordatorios) && is_array($recordatorios) ? $recordatorios : [];
$toast = isset($toast) && is_array($toast) ? $toast : null;
$id = (int)($item['id'] ?? 0);
$titulo = (string)($item['titulo'] ?? '');
$descripcion = (string)($item['descripcion'] ?? '');
$tipo = (string)($item['tipo'] ?? 'reunion');
$fechaEvento = (string)($item['fecha_evento'] ?? date('Y-m-d'));
$fechaFin = (string)($item['fecha_fin'] ?? '');
$horaInicio = (string)($item['hora_inicio'] ?? '');
$horaFin = (string)($item['hora_fin'] ?? '');
$ubicacion = (string)($item['ubicacion'] ?? '');
$prioridad = (string)($item['prioridad'] ?? 'normal');
$recordatorioMinutos = $item['recordatorio_minutos'] ?? null;
$formAction = $isEdit ? "/contabilidad/pendientes/{$id}" : '/contabilidad/pendientes';
$pageTitle = $isEdit ? 'Editar Pendiente' : 'Nuevo Pendiente';
?>
<section class="pf-container" aria-labelledby="form-title">
  <?php $crumbs = [['href'=>'/contabilidad/dashboard','label'=>'Contabilidad'], ['href'=>'/contabilidad/pendientes','label'=>'Pendientes'], ['label'=> $pageTitle]]; ?>
  <?php include __DIR__ . '/../../partials/breadcrumbs.php'; ?>
  <header class="ent-toolbar">
    <div class="ent-toolbar__lead">
      <h1 id="form-title" class="ent-title"><?= cpf_h($pageTitle) ?></h1>
      <p class="ent-toolbar__caption">
        <?= $isEdit ? 'Modifica los datos del pendiente' : 'Registra una nueva reunión, evento o tarea' ?>
      </p>
    </div>
    <div class="ent-toolbar__actions">
      <a class="btn btn-outline" href="/contabilidad/pendientes">
        <span class="material-symbols-outlined" aria-hidden="true">arrow_back</span>
        Volver
      </a>
    </div>
  </header>
  <?php if ($toast !== null): ?>
    <div id="ent-toast" class="ent-toast ent-toast--<?= cpf_h($toast['variant'] ?? 'info') ?>" role="status" aria-live="polite">
      <?= cpf_h($toast['message'] ?? '') ?>
    </div>
  <?php endif; ?>
  <form method="post" action="<?= cpf_h($formAction) ?>" class="pf-form">
    <div class="pf-card">
      <h2 class="pf-card__title">Información básica</h2>
      <div class="pf-field">
        <label for="titulo" class="pf-label">Título <span class="pf-required">*</span></label>
        <input type="text" id="titulo" name="titulo" value="<?= cpf_h($titulo) ?>"
               class="pf-input" required maxlength="200"
               placeholder="Ej: Revisión de estados financieros">
      </div>
      <div class="pf-field">
        <label for="descripcion" class="pf-label">Descripción</label>
        <textarea id="descripcion" name="descripcion" class="pf-textarea" rows="3"
                  placeholder="Describe el propósito o detalles del evento"><?= cpf_h($descripcion) ?></textarea>
      </div>
      <div class="pf-row pf-row--2">
        <div class="pf-field">
          <label for="tipo" class="pf-label">Tipo</label>
          <div class="pf-select-with-action">
            <select id="tipo" name="tipo" class="pf-select">
              <?php foreach ($tipos as $tipoItem):
                $tipoNombre = is_array($tipoItem) ? ($tipoItem['nombre'] ?? '') : (string)$tipoItem;
                if ($tipoNombre === '') continue;
              ?>
                <option value="<?= cpf_h($tipoNombre) ?>" <?= $tipo === $tipoNombre ? 'selected' : '' ?>>
                  <?= cpf_h($tipoNombre) ?>
                </option>
              <?php endforeach; ?>
            </select>
            <a href="/contabilidad/pendientes/tipos" class="pf-manage-link" title="Gestionar tipos">
              <span class="material-symbols-outlined">settings</span>
            </a>
          </div>
        </div>
        <div class="pf-field">
          <label for="prioridad" class="pf-label">Prioridad</label>
          <select id="prioridad" name="prioridad" class="pf-select">
            <?php foreach ($prioridades as $prioKey => $prioLabel): ?>
              <option value="<?= cpf_h($prioKey) ?>" <?= $prioridad === $prioKey ? 'selected' : '' ?>>
                <?= cpf_h($prioLabel) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
    </div>
    <div class="pf-card">
      <h2 class="pf-card__title">Fecha y hora</h2>
      <div class="pf-row pf-row--4">
        <div class="pf-field">
          <label for="fecha_evento" class="pf-label">Fecha <span class="pf-required">*</span></label>
          <input type="date" id="fecha_evento" name="fecha_evento" value="<?= cpf_h($fechaEvento) ?>"
                 class="pf-input" required>
        </div>
        <div class="pf-field">
          <label for="hora_inicio" class="pf-label">Hora inicio</label>
          <input type="time" id="hora_inicio" name="hora_inicio" value="<?= cpf_h($horaInicio) ?>"
                 class="pf-input">
        </div>
        <div class="pf-field">
          <label for="fecha_fin" class="pf-label">Fecha finalización</label>
          <input type="date" id="fecha_fin" name="fecha_fin" value="<?= cpf_h($fechaFin) ?>"
                 class="pf-input">
        </div>
        <div class="pf-field">
          <label for="hora_fin" class="pf-label">Hora finalización</label>
          <input type="time" id="hora_fin" name="hora_fin" value="<?= cpf_h($horaFin) ?>"
                 class="pf-input">
        </div>
      </div>
      <div class="pf-row pf-row--2">
        <div class="pf-field">
          <label for="ubicacion" class="pf-label">Ubicación</label>
          <input type="text" id="ubicacion" name="ubicacion" value="<?= cpf_h($ubicacion) ?>"
                 class="pf-input" maxlength="200"
                 placeholder="Ej: Oficina central, Zoom, etc.">
        </div>
        <div class="pf-field">
          <label for="recordatorio_minutos" class="pf-label">Recordatorio</label>
          <select id="recordatorio_minutos" name="recordatorio_minutos" class="pf-select">
            <?php foreach ($recordatorios as $minutos => $label): ?>
              <option value="<?= cpf_h((string)$minutos) ?>"
                      <?= $recordatorioMinutos !== null && (int)$recordatorioMinutos === $minutos ? 'selected' : '' ?>>
                <?= cpf_h($label) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
    </div>
    <div class="pf-card pf-card--actions">
      <div class="pf-actions-row">
        <button type="submit" class="btn btn-primary pf-btn-submit">
          <span class="material-symbols-outlined">save</span>
          <?= $isEdit ? 'Guardar cambios' : 'Crear pendiente' ?>
        </button>
        <a href="/contabilidad/pendientes" class="btn btn-outline">
          Cancelar
        </a>
      </div>
      <?php if ($isEdit): ?>
        <hr class="pf-divider">
        <button type="button" class="btn btn-danger pf-btn-delete"
                onclick="if(confirm('¿Eliminar este pendiente?')) { document.getElementById('delete-form').submit(); }">
          <span class="material-symbols-outlined">delete</span>
          Eliminar
        </button>
      <?php endif; ?>
    </div>
  </form>
  <?php if ($isEdit): ?>
    <form id="delete-form" method="post" action="/contabilidad/pendientes/<?= cpf_h((string)$id) ?>/eliminar" style="display:none;"></form>
  <?php endif; ?>
</section>
<style>
.pf-container {
  max-width: 100%;
  margin: 0 auto;
}
.pf-form {
  margin-top: 1rem;
  display: flex;
  flex-direction: column;
  gap: 1rem;
}
.pf-card {
  background: #fff;
  border-radius: 0.75rem;
  border: 1px solid #e5e7eb;
  padding: 1.25rem;
}
.pf-card__title {
  font-size: 0.875rem;
  font-weight: 600;
  color: #374151;
  margin: 0 0 1rem 0;
  padding-bottom: 0.75rem;
  border-bottom: 1px solid #f3f4f6;
}
.pf-field {
  margin-bottom: 1rem;
}
.pf-field:last-child {
  margin-bottom: 0;
}
.pf-label {
  display: block;
  font-size: 0.8125rem;
  font-weight: 500;
  color: #374151;
  margin-bottom: 0.375rem;
}
.pf-required {
  color: #ef4444;
}
.pf-input,
.pf-select,
.pf-textarea {
  width: 100%;
  padding: 0.625rem 0.75rem;
  font-size: 0.875rem;
  border: 1px solid #d1d5db;
  border-radius: 0.5rem;
  background: #fff;
  color: #1f2937;
  transition: border-color 0.2s, box-shadow 0.2s;
}
.pf-input:focus,
.pf-select:focus,
.pf-textarea:focus {
  outline: none;
  border-color: #212A53;
  box-shadow: 0 0 0 3px rgba(33, 42, 83, 0.1);
}
.pf-textarea {
  resize: vertical;
  min-height: 80px;
}
.pf-select-with-action {
  display: flex;
  gap: 0.5rem;
  align-items: center;
}
.pf-select-with-action .pf-select {
  flex: 1;
}
.pf-manage-link {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 2.25rem;
  height: 2.25rem;
  border-radius: 0.375rem;
  color: #6b7280;
  background: #f3f4f6;
  transition: all 0.2s;
}
.pf-manage-link:hover {
  background: #e5e7eb;
  color: #1f2937;
}
.pf-manage-link .material-symbols-outlined {
  font-size: 1.125rem;
}
.pf-row {
  display: grid;
  gap: 1rem;
  margin-bottom: 1rem;
}
.pf-row .pf-field {
  margin-bottom: 0;
}
.pf-row--2 {
  grid-template-columns: 1fr 1fr;
}
.pf-row--4 {
  grid-template-columns: repeat(4, 1fr);
}
.pf-card--actions {
  display: flex;
  flex-direction: column;
  gap: 0.75rem;
}
.pf-actions-row {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 0.75rem;
}
.pf-btn-submit {
  width: 100%;
  justify-content: center;
}
.pf-divider {
  border: none;
  border-top: 1px solid #e5e7eb;
  margin: 0.5rem 0;
}
.pf-btn-delete {
  width: 100%;
  justify-content: center;
}
.btn-danger {
  background: #fef2f2;
  color: #dc2626;
  border: 1px solid #fecaca;
}
.btn-danger:hover {
  background: #fee2e2;
}
@media (max-width: 768px) {
  .pf-row--4 {
    grid-template-columns: 1fr 1fr;
  }
  .pf-row--2 {
    grid-template-columns: 1fr;
  }
}
@media (max-width: 480px) {
  .pf-row--4 {
    grid-template-columns: 1fr;
  }
}
</style>
<script>
document.addEventListener('DOMContentLoaded', function() {
  var toast = document.getElementById('ent-toast');
  if (toast) {
    setTimeout(function() {
      toast.style.opacity = '0';
      setTimeout(function() { toast.remove(); }, 300);
    }, 4000);
  }
});
</script>
