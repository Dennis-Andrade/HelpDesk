<?php
function pt_h($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
$tipos = isset($tipos) && is_array($tipos) ? $tipos : [];
$iconos = isset($iconos) && is_array($iconos) ? $iconos : [];
$toast = isset($toast) && is_array($toast) ? $toast : null;
?>
<section class="pt-container" aria-labelledby="tipos-title">
  <?php $crumbs = [['href'=>'/comercial/dashboard','label'=>'Comercial'], ['href'=>'/comercial/pendientes','label'=>'Pendientes'], ['label'=>'Tipos']]; ?>
  <?php include __DIR__ . '/../../partials/breadcrumbs.php'; ?>
  <header class="ent-toolbar">
    <div class="ent-toolbar__lead">
      <h1 id="tipos-title" class="ent-title">Tipos de Pendientes</h1>
      <p class="ent-toolbar__caption">
        Gestiona los tipos de eventos, reuniones y tareas
      </p>
    </div>
    <div class="ent-toolbar__actions">
      <a class="btn btn-outline" href="/comercial/pendientes">
        <span class="material-symbols-outlined" aria-hidden="true">arrow_back</span>
        Volver
      </a>
      <button type="button" class="btn btn-primary" data-action="open-modal" data-modal="tipo-modal">
        <span class="material-symbols-outlined">add</span>
        Nuevo Tipo
      </button>
    </div>
  </header>
  <?php if ($toast !== null): ?>
    <div id="ent-toast" class="ent-toast ent-toast--<?= pt_h($toast['variant'] ?? 'info') ?>" role="status" aria-live="polite">
      <?= pt_h($toast['message'] ?? '') ?>
    </div>
  <?php endif; ?>
  <div class="pt-grid">
    <?php if (empty($tipos)): ?>
      <div class="pt-empty">
        <span class="material-symbols-outlined">category</span>
        <p>No hay tipos registrados</p>
        <button type="button" class="btn btn-primary" data-action="open-modal" data-modal="tipo-modal">
          Crear primer tipo
        </button>
      </div>
    <?php else: ?>
      <?php foreach ($tipos as $tipo): ?>
        <article class="pt-card" data-tipo-id="<?= pt_h((string)($tipo['id'] ?? 0)) ?>">
          <div class="pt-card__icon" style="background-color: <?= pt_h($tipo['color'] ?? '#6b7280') ?>;">
            <span class="material-symbols-outlined"><?= pt_h($tipo['icono'] ?? 'event') ?></span>
          </div>
          <div class="pt-card__content">
            <h3 class="pt-card__name"><?= pt_h($tipo['nombre'] ?? '') ?></h3>
            <div class="pt-card__meta">
              <span class="pt-card__color-preview" style="background-color: <?= pt_h($tipo['color'] ?? '#6b7280') ?>;"></span>
              <span><?= pt_h($tipo['color'] ?? '#6b7280') ?></span>
            </div>
          </div>
          <div class="pt-card__actions">
            <button type="button" class="pt-action-btn" title="Editar"
                    data-action="edit-tipo"
                    data-id="<?= pt_h((string)($tipo['id'] ?? 0)) ?>"
                    data-nombre="<?= pt_h($tipo['nombre'] ?? '') ?>"
                    data-color="<?= pt_h($tipo['color'] ?? '#6b7280') ?>"
                    data-icono="<?= pt_h($tipo['icono'] ?? 'event') ?>">
              <span class="material-symbols-outlined">edit</span>
            </button>
            <button type="button" class="pt-action-btn pt-action-btn--danger" title="Eliminar"
                    data-action="delete-tipo"
                    data-id="<?= pt_h((string)($tipo['id'] ?? 0)) ?>"
                    data-nombre="<?= pt_h($tipo['nombre'] ?? '') ?>">
              <span class="material-symbols-outlined">delete</span>
            </button>
          </div>
        </article>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>
</section>
<div class="pt-modal-overlay" id="tipo-modal" hidden>
  <div class="pt-modal">
    <header class="pt-modal__header">
      <h2 class="pt-modal__title" id="modal-title">Nuevo Tipo</h2>
      <button type="button" class="pt-modal__close" data-action="close-modal">
        <span class="material-symbols-outlined">close</span>
      </button>
    </header>
    <form id="tipo-form" class="pt-modal__body">
      <input type="hidden" id="tipo-id" value="">
      <div class="pt-field">
        <label for="tipo-nombre" class="pt-label">Nombre <span class="pt-required">*</span></label>
        <input type="text" id="tipo-nombre" name="nombre" class="pt-input" required maxlength="100"
               placeholder="Ej: Videoconferencia">
      </div>
      <div class="pt-field">
        <label for="tipo-color" class="pt-label">Color</label>
        <div class="pt-color-picker">
          <input type="color" id="tipo-color" name="color" value="#3b82f6" class="pt-color-input">
          <span class="pt-color-value" id="color-value">#3b82f6</span>
        </div>
        <div class="pt-color-presets">
          <button type="button" class="pt-color-preset" data-color="#3b82f6" style="background:#3b82f6;"></button>
          <button type="button" class="pt-color-preset" data-color="#8b5cf6" style="background:#8b5cf6;"></button>
          <button type="button" class="pt-color-preset" data-color="#10b981" style="background:#10b981;"></button>
          <button type="button" class="pt-color-preset" data-color="#f59e0b" style="background:#f59e0b;"></button>
          <button type="button" class="pt-color-preset" data-color="#06b6d4" style="background:#06b6d4;"></button>
          <button type="button" class="pt-color-preset" data-color="#ec4899" style="background:#ec4899;"></button>
          <button type="button" class="pt-color-preset" data-color="#ef4444" style="background:#ef4444;"></button>
          <button type="button" class="pt-color-preset" data-color="#84cc16" style="background:#84cc16;"></button>
          <button type="button" class="pt-color-preset" data-color="#6b7280" style="background:#6b7280;"></button>
        </div>
      </div>
      <div class="pt-field">
        <label class="pt-label">Icono</label>
        <div class="pt-icon-grid">
          <?php foreach ($iconos as $iconKey => $iconLabel): ?>
            <button type="button" class="pt-icon-option" data-icono="<?= pt_h($iconKey) ?>" title="<?= pt_h($iconLabel) ?>">
              <span class="material-symbols-outlined"><?= pt_h($iconKey) ?></span>
            </button>
          <?php endforeach; ?>
        </div>
        <input type="hidden" id="tipo-icono" name="icono" value="event">
      </div>
      <div class="pt-field pt-preview">
        <label class="pt-label">Vista previa</label>
        <div class="pt-preview-card">
          <div class="pt-preview-icon" id="preview-icon" style="background-color: #3b82f6;">
            <span class="material-symbols-outlined" id="preview-icon-symbol">event</span>
          </div>
          <span class="pt-preview-name" id="preview-name">Nuevo tipo</span>
        </div>
      </div>
    </form>
    <footer class="pt-modal__footer">
      <button type="button" class="btn btn-outline" data-action="close-modal">Cancelar</button>
      <button type="button" class="btn btn-primary" id="btn-save-tipo">
        <span class="material-symbols-outlined">save</span>
        Guardar
      </button>
    </footer>
  </div>
</div>
<style>
.pt-container {
  max-width: 1000px;
  margin: 0 auto;
}
.pt-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
  gap: 1rem;
  margin-top: 1.5rem;
}
.pt-empty {
  grid-column: 1 / -1;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  padding: 4rem 2rem;
  background: #fff;
  border-radius: 1rem;
  border: 1px solid #e5e7eb;
  text-align: center;
}
.pt-empty .material-symbols-outlined {
  font-size: 3rem;
  color: #d1d5db;
  margin-bottom: 1rem;
}
.pt-empty p {
  color: #6b7280;
  margin-bottom: 1rem;
}
.pt-card {
  display: flex;
  align-items: center;
  gap: 1rem;
  padding: 1rem;
  background: #fff;
  border-radius: 0.75rem;
  border: 1px solid #e5e7eb;
  transition: all 0.2s;
}
.pt-card:hover {
  border-color: #d1d5db;
  box-shadow: 0 2px 4px rgba(0,0,0,0.05);
}
.pt-card__icon {
  flex-shrink: 0;
  width: 3rem;
  height: 3rem;
  border-radius: 0.5rem;
  display: flex;
  align-items: center;
  justify-content: center;
  color: #fff;
}
.pt-card__icon .material-symbols-outlined {
  font-size: 1.5rem;
}
.pt-card__content {
  flex: 1;
  min-width: 0;
}
.pt-card__name {
  font-size: 1rem;
  font-weight: 600;
  color: #1f2937;
  margin: 0 0 0.25rem 0;
}
.pt-card__meta {
  display: flex;
  align-items: center;
  gap: 0.375rem;
  font-size: 0.75rem;
  color: #6b7280;
}
.pt-card__color-preview {
  width: 12px;
  height: 12px;
  border-radius: 2px;
}
.pt-card__actions {
  display: flex;
  gap: 0.25rem;
}
.pt-action-btn {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 2rem;
  height: 2rem;
  border: none;
  background: transparent;
  border-radius: 0.375rem;
  color: #6b7280;
  cursor: pointer;
  transition: all 0.2s;
}
.pt-action-btn:hover {
  background: #f3f4f6;
  color: #1f2937;
}
.pt-action-btn--danger:hover {
  background: #fef2f2;
  color: #dc2626;
}
.pt-action-btn .material-symbols-outlined {
  font-size: 1.125rem;
}
.pt-modal-overlay {
  position: fixed;
  inset: 0;
  background: rgba(0,0,0,0.5);
  display: flex;
  align-items: center;
  justify-content: center;
  z-index: 1000;
  padding: 1rem;
}
.pt-modal-overlay[hidden] {
  display: none;
}
.pt-modal {
  background: #fff;
  border-radius: 1rem;
  width: 100%;
  max-width: 480px;
  max-height: 90vh;
  overflow: hidden;
  display: flex;
  flex-direction: column;
  box-shadow: 0 20px 25px -5px rgba(0,0,0,0.1), 0 10px 10px -5px rgba(0,0,0,0.04);
}
.pt-modal__header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 1rem 1.25rem;
  border-bottom: 1px solid #e5e7eb;
}
.pt-modal__title {
  font-size: 1.125rem;
  font-weight: 600;
  color: #1f2937;
  margin: 0;
}
.pt-modal__close {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 2rem;
  height: 2rem;
  border: none;
  background: transparent;
  border-radius: 0.375rem;
  color: #6b7280;
  cursor: pointer;
  transition: all 0.2s;
}
.pt-modal__close:hover {
  background: #f3f4f6;
  color: #1f2937;
}
.pt-modal__body {
  padding: 1.25rem;
  overflow-y: auto;
}
.pt-modal__footer {
  display: flex;
  justify-content: flex-end;
  gap: 0.75rem;
  padding: 1rem 1.25rem;
  border-top: 1px solid #e5e7eb;
  background: #f9fafb;
}
.pt-field {
  margin-bottom: 1.25rem;
}
.pt-field:last-child {
  margin-bottom: 0;
}
.pt-label {
  display: block;
  font-size: 0.8125rem;
  font-weight: 500;
  color: #374151;
  margin-bottom: 0.375rem;
}
.pt-required {
  color: #ef4444;
}
.pt-input {
  width: 100%;
  padding: 0.625rem 0.75rem;
  font-size: 0.875rem;
  border: 1px solid #d1d5db;
  border-radius: 0.5rem;
  background: #fff;
  color: #1f2937;
  transition: border-color 0.2s, box-shadow 0.2s;
}
.pt-input:focus {
  outline: none;
  border-color: #212A53;
  box-shadow: 0 0 0 3px rgba(33, 42, 83, 0.1);
}
.pt-color-picker {
  display: flex;
  align-items: center;
  gap: 0.75rem;
}
.pt-color-input {
  width: 48px;
  height: 36px;
  padding: 2px;
  border: 1px solid #d1d5db;
  border-radius: 0.375rem;
  cursor: pointer;
}
.pt-color-value {
  font-size: 0.875rem;
  color: #6b7280;
  font-family: monospace;
}
.pt-color-presets {
  display: flex;
  gap: 0.5rem;
  margin-top: 0.5rem;
}
.pt-color-preset {
  width: 24px;
  height: 24px;
  border: 2px solid transparent;
  border-radius: 0.25rem;
  cursor: pointer;
  transition: all 0.2s;
}
.pt-color-preset:hover {
  transform: scale(1.1);
}
.pt-color-preset.active {
  border-color: #1f2937;
}
.pt-icon-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(40px, 1fr));
  gap: 0.5rem;
  max-height: 200px;
  overflow-y: auto;
  padding: 0.5rem;
  background: #f9fafb;
  border-radius: 0.5rem;
  border: 1px solid #e5e7eb;
}
.pt-icon-option {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 40px;
  height: 40px;
  border: 2px solid transparent;
  background: #fff;
  border-radius: 0.375rem;
  color: #6b7280;
  cursor: pointer;
  transition: all 0.2s;
}
.pt-icon-option:hover {
  border-color: #d1d5db;
  color: #1f2937;
}
.pt-icon-option.active {
  border-color: #212A53;
  color: #212A53;
  background: rgba(33, 42, 83, 0.06);
}
.pt-icon-option .material-symbols-outlined {
  font-size: 1.25rem;
}
.pt-preview {
  margin-top: 1rem;
  padding-top: 1rem;
  border-top: 1px solid #e5e7eb;
}
.pt-preview-card {
  display: flex;
  align-items: center;
  gap: 0.75rem;
  padding: 0.75rem 1rem;
  background: #f9fafb;
  border-radius: 0.5rem;
  border: 1px solid #e5e7eb;
}
.pt-preview-icon {
  width: 2.5rem;
  height: 2.5rem;
  border-radius: 0.375rem;
  display: flex;
  align-items: center;
  justify-content: center;
  color: #fff;
}
.pt-preview-icon .material-symbols-outlined {
  font-size: 1.25rem;
}
.pt-preview-name {
  font-size: 0.9375rem;
  font-weight: 500;
  color: #1f2937;
}
</style>
<script>
document.addEventListener('DOMContentLoaded', function() {
  var modal = document.getElementById('tipo-modal');
  var modalTitle = document.getElementById('modal-title');
  var form = document.getElementById('tipo-form');
  var tipoIdInput = document.getElementById('tipo-id');
  var nombreInput = document.getElementById('tipo-nombre');
  var colorInput = document.getElementById('tipo-color');
  var colorValue = document.getElementById('color-value');
  var iconoInput = document.getElementById('tipo-icono');
  var previewIcon = document.getElementById('preview-icon');
  var previewIconSymbol = document.getElementById('preview-icon-symbol');
  var previewName = document.getElementById('preview-name');
  document.querySelectorAll('[data-action="open-modal"]').forEach(function(btn) {
    btn.addEventListener('click', function() {
      resetForm();
      modalTitle.textContent = 'Nuevo Tipo';
      modal.hidden = false;
    });
  });
  document.querySelectorAll('[data-action="close-modal"]').forEach(function(btn) {
    btn.addEventListener('click', function() {
      modal.hidden = true;
    });
  });
  modal.addEventListener('click', function(e) {
    if (e.target === modal) {
      modal.hidden = true;
    }
  });
  document.querySelectorAll('[data-action="edit-tipo"]').forEach(function(btn) {
    btn.addEventListener('click', function() {
      var id = this.getAttribute('data-id');
      var nombre = this.getAttribute('data-nombre');
      var color = this.getAttribute('data-color');
      var icono = this.getAttribute('data-icono');
      tipoIdInput.value = id;
      nombreInput.value = nombre;
      colorInput.value = color;
      colorValue.textContent = color;
      iconoInput.value = icono;
      updatePreview();
      updateIconSelection(icono);
      updateColorSelection(color);
      modalTitle.textContent = 'Editar Tipo';
      modal.hidden = false;
    });
  });
  document.querySelectorAll('[data-action="delete-tipo"]').forEach(function(btn) {
    btn.addEventListener('click', function() {
      var id = this.getAttribute('data-id');
      var nombre = this.getAttribute('data-nombre');
      if (confirm('¿Eliminar el tipo "' + nombre + '"?')) {
        fetch('/comercial/pendientes/tipos/' + id + '/eliminar', {
          method: 'POST',
          headers: { 'Content-Type': 'application/x-www-form-urlencoded' }
        })
        .then(function(r) { return r.json(); })
        .then(function(data) {
          if (data.ok) {
            location.reload();
          } else {
            alert(data.errors ? data.errors.join(', ') : 'Error al eliminar');
          }
        })
        .catch(function() {
          alert('Error de conexión');
        });
      }
    });
  });
  document.getElementById('btn-save-tipo').addEventListener('click', function() {
    var id = tipoIdInput.value;
    var nombre = nombreInput.value.trim();
    var color = colorInput.value;
    var icono = iconoInput.value;
    if (!nombre) {
      alert('El nombre es obligatorio');
      nombreInput.focus();
      return;
    }
    var url = id ? '/comercial/pendientes/tipos/' + id : '/comercial/pendientes/tipos';
    var body = 'nombre=' + encodeURIComponent(nombre) + '&color=' + encodeURIComponent(color) + '&icono=' + encodeURIComponent(icono);
    fetch(url, {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: body
    })
    .then(function(r) { return r.json(); })
    .then(function(data) {
      if (data.ok) {
        location.reload();
      } else {
        alert(data.errors ? data.errors.join(', ') : 'Error al guardar');
      }
    })
    .catch(function() {
      alert('Error de conexión');
    });
  });
  colorInput.addEventListener('input', function() {
    colorValue.textContent = this.value;
    updatePreview();
    updateColorSelection(this.value);
  });
  document.querySelectorAll('.pt-color-preset').forEach(function(btn) {
    btn.addEventListener('click', function() {
      var color = this.getAttribute('data-color');
      colorInput.value = color;
      colorValue.textContent = color;
      updatePreview();
      updateColorSelection(color);
    });
  });
  document.querySelectorAll('.pt-icon-option').forEach(function(btn) {
    btn.addEventListener('click', function() {
      var icono = this.getAttribute('data-icono');
      iconoInput.value = icono;
      updateIconSelection(icono);
      updatePreview();
    });
  });
  nombreInput.addEventListener('input', function() {
    updatePreview();
  });
  function updatePreview() {
    var nombre = nombreInput.value.trim() || 'Nuevo tipo';
    var color = colorInput.value;
    var icono = iconoInput.value;
    previewName.textContent = nombre;
    previewIcon.style.backgroundColor = color;
    previewIconSymbol.textContent = icono;
  }
  function updateIconSelection(icono) {
    document.querySelectorAll('.pt-icon-option').forEach(function(btn) {
      btn.classList.toggle('active', btn.getAttribute('data-icono') === icono);
    });
  }
  function updateColorSelection(color) {
    document.querySelectorAll('.pt-color-preset').forEach(function(btn) {
      btn.classList.toggle('active', btn.getAttribute('data-color') === color);
    });
  }
  function resetForm() {
    tipoIdInput.value = '';
    nombreInput.value = '';
    colorInput.value = '#3b82f6';
    colorValue.textContent = '#3b82f6';
    iconoInput.value = 'event';
    updatePreview();
    updateIconSelection('event');
    updateColorSelection('#3b82f6');
  }
  var toast = document.getElementById('ent-toast');
  if (toast) {
    setTimeout(function() {
      toast.style.opacity = '0';
      setTimeout(function() { toast.remove(); }, 300);
    }, 4000);
  }
});
</script>