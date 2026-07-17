<?php
declare(strict_types=1);
if (!function_exists('rrhh_crear_h')) {
    function rrhh_crear_h($value): string
    {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }
}
$departamentos = isset($departamentos) && is_array($departamentos) ? $departamentos : [];
$roles = isset($roles) && is_array($roles) ? $roles : [];
$toast = isset($toast) && is_array($toast) ? $toast : null;
$formData = isset($formData) && is_array($formData) ? $formData : [];
function rrhh_crear_val($formData, $key, $default = '') {
    return isset($formData[$key]) ? htmlspecialchars((string)$formData[$key], ENT_QUOTES, 'UTF-8') : $default;
}
?>
<section class="ent-container" aria-labelledby="empleado-crear-title">
  <header class="ent-toolbar">
    <div class="ent-toolbar__lead">
      <h1 id="empleado-crear-title" class="ent-title">Nuevo Empleado</h1>
      <p class="ent-toolbar__caption">Ingresa la información completa del empleado.</p>
    </div>
  </header>
  <?php if ($toast !== null): ?>
    <div id="ent-toast" class="ent-toast ent-toast--<?= rrhh_crear_h($toast['variant'] ?? 'info') ?>" role="status" aria-live="polite">
      <?= rrhh_crear_h($toast['message'] ?? '') ?>
    </div>
  <?php endif; ?>
  <?php include __DIR__ . '/../../partials/breadcrumbs.php'; ?>
  <form method="post" action="/rrhh/empleados" enctype="multipart/form-data" style="margin-top: 1.5rem;">
    <div class="empleado-form-section empleado-form-section--personal">
      <h3>Información Personal</h3>
      <div class="empleados-modal__form-grid">
        <label>Tipo de Empleado
          <select name="tipo_empleado" required>
            <option value="">Selecciona</option>
            <option value="interno" <?= rrhh_crear_val($formData, 'tipo_empleado') === 'interno' ? 'selected' : '' ?>>Interno</option>
            <option value="outsourcing" <?= rrhh_crear_val($formData, 'tipo_empleado') === 'outsourcing' ? 'selected' : '' ?>>Outsourcing</option>
          </select>
        </label>
        <label>Nombre Completo
          <input type="text" name="nombre_completo" value="<?= rrhh_crear_val($formData, 'nombre_completo') ?>" required>
        </label>
        <label>Identificación
          <input type="text" name="identificacion" value="<?= rrhh_crear_val($formData, 'identificacion') ?>" pattern="[0-9]{10,13}" title="Ingresa entre 10 y 13 dígitos numéricos" required>
        </label>
        <label>Nacionalidad
          <input type="text" name="nacionalidad" value="<?= rrhh_crear_val($formData, 'nacionalidad') ?>" required>
        </label>
        <label>Fecha de Nacimiento
          <input type="date" name="fecha_nacimiento" value="<?= rrhh_crear_val($formData, 'fecha_nacimiento') ?>" required>
        </label>
        <label>Celular
          <input type="tel" name="celular" value="<?= rrhh_crear_val($formData, 'celular') ?>" pattern="[0-9]{10}" title="Ingresa 10 dígitos numéricos">
        </label>
        <label>Correo Personal
          <input type="email" name="correo_personal" value="<?= rrhh_crear_val($formData, 'correo_personal') ?>">
        </label>
        <label style="grid-column: span 2;">Dirección
          <textarea name="direccion" rows="2"><?= rrhh_crear_val($formData, 'direccion') ?></textarea>
        </label>
      </div>
    </div>
    <div class="empleado-form-section empleado-form-section--laboral">
      <h3>Información Laboral</h3>
      <div class="empleados-modal__form-grid">
        <label>Cargo
          <input type="text" name="cargo" value="<?= rrhh_crear_val($formData, 'cargo') ?>" required>
        </label>
        <label>Departamento
          <select name="departamento_id">
            <option value="">Sin asignar</option>
            <?php foreach ($departamentos as $dept): ?>
              <option value="<?= rrhh_crear_h((string)($dept['id'] ?? '')) ?>" <?= rrhh_crear_val($formData, 'departamento_id') == ($dept['id'] ?? '') ? 'selected' : '' ?>><?= rrhh_crear_h($dept['nombre'] ?? '') ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <label>Correo Empresarial
          <input type="email" name="correo_empresarial" value="<?= rrhh_crear_val($formData, 'correo_empresarial') ?>">
        </label>
        <label>Teléfono Empresa
          <input type="tel" name="telefono_empresa" value="<?= rrhh_crear_val($formData, 'telefono_empresa') ?>" pattern="[0-9]{10}" title="Ingresa 10 dígitos numéricos">
        </label>
        <label>Fecha de Inicio
          <input type="date" name="fecha_inicio" value="<?= rrhh_crear_val($formData, 'fecha_inicio') ?>" id="fecha-inicio-laboral" required>
        </label>
        <label>Fecha de Finalización
          <input type="date" name="fecha_fin" value="<?= rrhh_crear_val($formData, 'fecha_fin') ?>" id="fecha-fin-laboral">
        </label>
        <label>Salario Base
          <input type="number" name="salario_base" value="<?= rrhh_crear_val($formData, 'salario_base') ?>" step="0.01" min="0" required placeholder="0.00">
        </label>
      </div>
    </div>
    <div class="empleado-form-section empleado-form-section--iess">
      <h3>Información IESS</h3>
      <div class="empleados-modal__form-grid">
        <div class="empleados-switch-container">
          <label class="empleados-switch-label">Afiliado al IESS</label>
          <div class="empleados-switch-wrapper">
            <label class="empleados-switch">
              <input type="checkbox" name="afiliado_iess" value="1" id="switch-afiliado-iess" <?= rrhh_crear_val($formData, 'afiliado_iess') === '1' ? 'checked' : '' ?>>
              <span class="empleados-switch-slider"></span>
            </label>
          </div>
        </div>
        <label>Fecha Afiliación IESS
          <input type="date" name="fecha_afiliacion_iess" value="<?= rrhh_crear_val($formData, 'fecha_afiliacion_iess') ?>" id="fecha-afiliacion-iess" <?= rrhh_crear_val($formData, 'afiliado_iess') === '1' ? '' : 'disabled' ?>>
        </label>
        <label>Fecha Desvinculación IESS
          <input type="date" name="fecha_desvinculacion_iess" value="<?= rrhh_crear_val($formData, 'fecha_desvinculacion_iess') ?>" id="fecha-desvinculacion-iess" <?= rrhh_crear_val($formData, 'afiliado_iess') === '1' ? '' : 'disabled' ?>>
        </label>
      </div>
    </div>
    <div class="empleado-form-section empleado-form-section--contrato">
      <h3>Contrato</h3>
      <div class="empleados-modal__form-grid">
        <label style="grid-column: span 2;">Archivo del Contrato (PDF, JPG, PNG - Max 10MB)
          <input type="file" name="contrato" accept=".pdf,.jpg,.jpeg,.png">
        </label>
      </div>
    </div>
    <div class="empleado-form-section empleado-form-section--usuario <?= rrhh_crear_val($formData, 'crear_usuario') === '1' ? 'expanded' : '' ?>" id="usuario-section">
      <div class="usuario-section-header <?= rrhh_crear_val($formData, 'crear_usuario') === '1' ? 'expanded' : '' ?>" id="usuario-header" onclick="toggleUsuarioSection()">
        <h3>Crear Usuario del Sistema</h3>
        <div class="usuario-toggle-icon">
          <span class="material-symbols-outlined">expand_more</span>
        </div>
      </div>
      <input type="hidden" name="crear_usuario" id="crear-usuario-input" value="<?= rrhh_crear_val($formData, 'crear_usuario', '0') ?>">
      <div class="usuario-fields-container <?= rrhh_crear_val($formData, 'crear_usuario') === '1' ? 'expanded' : '' ?>" id="usuario-fields">
        <div class="empleados-modal__form-grid">
        <label>Nombre de Usuario
          <input type="text" name="usuario_username" id="usuario_username" value="<?= rrhh_crear_val($formData, 'usuario_username') ?>" placeholder="ej: jperez">
        </label>
        <label>Contraseña
          <input type="password" name="usuario_password" id="usuario_password" minlength="6" placeholder="Mínimo 6 caracteres">
        </label>
        <label>Correo Electrónico
          <input type="email" name="usuario_email" id="usuario_email" value="<?= rrhh_crear_val($formData, 'usuario_email') ?>" placeholder="usuario@empresa.com">
        </label>
        <label>Rol del Sistema
          <select name="usuario_rol" id="usuario_rol">
            <option value="">Selecciona un rol</option>
            <?php foreach ($roles as $rol): ?>
              <?php if (strtolower($rol['nombre'] ?? '') !== 'superusuario' && strtolower($rol['nombre'] ?? '') !== 'super usuario'): ?>
                <option value="<?= rrhh_crear_h((string)($rol['id'] ?? '')) ?>" <?= rrhh_crear_val($formData, 'usuario_rol') == ($rol['id'] ?? '') ? 'selected' : '' ?>><?= rrhh_crear_h($rol['nombre'] ?? '') ?></option>
              <?php endif; ?>
            <?php endforeach; ?>
          </select>
        </label>
        <div class="empleado-info-box">
          <p>
            <strong>Información:</strong> Al crear el usuario, el empleado podrá acceder al sistema con las credenciales proporcionadas. El correo empresarial ingresado en la parte superior se usará como contacto principal.
          </p>
        </div>
        </div>
      </div>
    </div>
    <div style="display: flex; gap: 1rem; justify-content: flex-end; padding-top: 2rem; margin-top: 2rem;">
      <a href="/rrhh/empleados" class="btn btn-outline">Cancelar</a>
      <button type="submit" class="btn btn-primary">
        <span class="material-symbols-outlined" aria-hidden="true">save</span>
        Guardar empleado
      </button>
    </div>
  </form>
</section>
<script>
(function () {
  'use strict';
  var toast = document.getElementById('ent-toast');
  function autoDismissToast() {
    if (!toast) { return; }
    if (!toast.textContent || toast.textContent.trim() === '') { return; }
    setTimeout(function () {
      toast.style.transition = 'opacity .35s ease';
      toast.style.opacity = '0';
      setTimeout(function () {
        if (toast && toast.parentNode) {
          toast.parentNode.removeChild(toast);
        }
      }, 420);
    }, 5200);
  }
  if (toast) {
    autoDismissToast();
  }
})();
function toggleUsuarioSection() {
  var section = document.getElementById('usuario-section');
  var header = document.getElementById('usuario-header');
  var fields = document.getElementById('usuario-fields');
  var input = document.getElementById('crear-usuario-input');
  var requiredInputs = fields.querySelectorAll('input, select');
  var isExpanded = header.classList.contains('expanded');
  if (isExpanded) {
    header.classList.remove('expanded');
    section.classList.remove('expanded');
    fields.classList.remove('expanded');
    input.value = '0';
    requiredInputs.forEach(function(field) {
      field.removeAttribute('required');
    });
  } else {
    header.classList.add('expanded');
    section.classList.add('expanded');
    fields.classList.add('expanded');
    input.value = '1';
    requiredInputs.forEach(function(field) {
      if (field.id !== '') {
        field.setAttribute('required', 'required');
      }
    });
  }
}
document.addEventListener('DOMContentLoaded', function() {
  var fields = document.getElementById('usuario-fields');
  if (fields) {
    fields.addEventListener('click', function(e) {
      e.stopPropagation();
    });
  }
  var fechaInicioLaboral = document.getElementById('fecha-inicio-laboral');
  var fechaFinLaboral = document.getElementById('fecha-fin-laboral');
  function validarFechasLaborales() {
    if (fechaInicioLaboral.value && fechaFinLaboral.value) {
      var inicio = new Date(fechaInicioLaboral.value);
      var fin = new Date(fechaFinLaboral.value);
      if (fin < inicio) {
        fechaFinLaboral.style.borderColor = '#dc2626';
        fechaFinLaboral.style.borderWidth = '2px';
        fechaFinLaboral.setCustomValidity('La fecha de finalización no puede ser anterior a la fecha de inicio');
      } else {
        fechaFinLaboral.style.borderColor = '';
        fechaFinLaboral.style.borderWidth = '';
        fechaFinLaboral.setCustomValidity('');
      }
    } else {
      fechaFinLaboral.style.borderColor = '';
      fechaFinLaboral.style.borderWidth = '';
      fechaFinLaboral.setCustomValidity('');
    }
  }
  if (fechaInicioLaboral && fechaFinLaboral) {
    fechaInicioLaboral.addEventListener('change', validarFechasLaborales);
    fechaFinLaboral.addEventListener('change', validarFechasLaborales);
  }
  var switchIess = document.getElementById('switch-afiliado-iess');
  var fechaAfiliacionIess = document.getElementById('fecha-afiliacion-iess');
  var fechaDesvinculacionIess = document.getElementById('fecha-desvinculacion-iess');
  function toggleIessFields() {
    if (switchIess.checked) {
      fechaAfiliacionIess.disabled = false;
      fechaDesvinculacionIess.disabled = false;
    } else {
      fechaAfiliacionIess.disabled = true;
      fechaDesvinculacionIess.disabled = true;
      fechaAfiliacionIess.value = '';
      fechaDesvinculacionIess.value = '';
      fechaDesvinculacionIess.style.borderColor = '';
      fechaDesvinculacionIess.style.borderWidth = '';
      fechaDesvinculacionIess.setCustomValidity('');
    }
  }
  function validarFechasIess() {
    if (fechaAfiliacionIess.value && fechaDesvinculacionIess.value) {
      var afiliacion = new Date(fechaAfiliacionIess.value);
      var desvinculacion = new Date(fechaDesvinculacionIess.value);
      if (desvinculacion < afiliacion) {
        fechaDesvinculacionIess.style.borderColor = '#dc2626';
        fechaDesvinculacionIess.style.borderWidth = '2px';
        fechaDesvinculacionIess.setCustomValidity('La fecha de desvinculación no puede ser anterior a la fecha de afiliación');
      } else {
        fechaDesvinculacionIess.style.borderColor = '';
        fechaDesvinculacionIess.style.borderWidth = '';
        fechaDesvinculacionIess.setCustomValidity('');
      }
    } else {
      fechaDesvinculacionIess.style.borderColor = '';
      fechaDesvinculacionIess.style.borderWidth = '';
      fechaDesvinculacionIess.setCustomValidity('');
    }
  }
  if (switchIess && fechaAfiliacionIess && fechaDesvinculacionIess) {
    switchIess.addEventListener('change', toggleIessFields);
    fechaAfiliacionIess.addEventListener('change', validarFechasIess);
    fechaDesvinculacionIess.addEventListener('change', validarFechasIess);
  }
});
</script>