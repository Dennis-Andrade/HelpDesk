(function () {
  'use strict';
  var toast = document.getElementById('ent-toast');
  var editModal = document.getElementById('modal-editar-empleado');
  var editBtns = document.querySelectorAll('[data-action="edit-empleado"]');
  var closeBtns = editModal ? editModal.querySelectorAll('[data-action="close-edit-modal"]') : [];
  var editForm = document.getElementById('form-editar-empleado');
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
  function openEditModal() {
    if (!editModal) { return; }
    editModal.removeAttribute('hidden');
  }
  function closeEditModal() {
    if (!editModal) { return; }
    editModal.setAttribute('hidden', '');
  }
  function setFieldValue(id, value) {
    var field = document.getElementById(id);
    if (!field) { return; }
    if (field.type === 'checkbox') {
      field.checked = value === true || value === 1 || value === '1' || value === 't';
    } else if (field.tagName === 'SELECT') {
      field.value = value || '';
    } else {
      field.value = value || '';
    }
  }
  function populateEditForm(empleado) {
    if (!editForm || !empleado) { return; }
    setFieldValue('edit-id', empleado.id);
    setFieldValue('edit-tipo-empleado', empleado.tipo_empleado);
    setFieldValue('edit-nombre-completo', empleado.nombre_completo);
    setFieldValue('edit-identificacion', empleado.identificacion);
    setFieldValue('edit-nacionalidad', empleado.nacionalidad);
    setFieldValue('edit-fecha-nacimiento', empleado.fecha_nacimiento);
    setFieldValue('edit-celular', empleado.celular);
    setFieldValue('edit-correo-personal', empleado.correo_personal);
    setFieldValue('edit-direccion', empleado.direccion);
    setFieldValue('edit-cargo', empleado.cargo);
    setFieldValue('edit-departamento', empleado.departamento_id);
    setFieldValue('edit-correo-empresarial', empleado.correo_empresarial);
    setFieldValue('edit-telefono-empresa', empleado.telefono_empresa);
    setFieldValue('edit-fecha-inicio', empleado.fecha_inicio);
    setFieldValue('edit-fecha-fin', empleado.fecha_fin);
    setFieldValue('edit-salario-base', empleado.salario_base);
    setFieldValue('edit-activo', empleado.activo);
    setFieldValue('edit-afiliado-iess', empleado.afiliado_iess);
    setFieldValue('edit-fecha-afiliacion-iess', empleado.fecha_afiliacion_iess);
    setFieldValue('edit-fecha-desvinculacion-iess', empleado.fecha_desvinculacion_iess);
  }
  if (toast) {
    autoDismissToast();
  }
  closeBtns.forEach(function (btn) {
    btn.addEventListener('click', closeEditModal);
  });
  if (editModal) {
    editModal.addEventListener('click', function (e) {
      if (e.target === editModal) {
        closeEditModal();
      }
    });
  }
  editBtns.forEach(function (btn) {
    btn.addEventListener('click', function () {
      var id = btn.getAttribute('data-id');
      if (!id) { return; }
      fetch('/rrhh/empleados/show?id=' + encodeURIComponent(id), {
        method: 'GET',
        headers: { 'Accept': 'application/json' }
      })
      .then(function (res) {
        if (!res.ok) {
          throw new Error('Error al cargar empleado');
        }
        return res.json();
      })
      .then(function (data) {
        if (data.empleado) {
          populateEditForm(data.empleado);
          openEditModal();
        } else {
          alert('Error al cargar el empleado');
        }
      })
      .catch(function (err) {
        alert('Error al cargar el empleado: ' + err.message);
      });
    });
  });
})();
