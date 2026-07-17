(function () {
  'use strict';
  var toast = document.getElementById('ent-toast');
  var modal = document.querySelector('[data-capacitacion-modal]');
  var openBtn = document.querySelector('[data-action="open-capacitacion-modal"]');
  var closeBtns = modal ? modal.querySelectorAll('[data-action="close-capacitacion-modal"]') : [];
  var editModal = document.getElementById('modal-editar-capacitacion');
  var editBtns = document.querySelectorAll('[data-action="edit-capacitacion"]');
  var editCloseBtns = editModal ? editModal.querySelectorAll('[data-action="close-edit-capacitacion-modal"]') : [];
  var editForm = document.getElementById('form-editar-capacitacion');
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
  function openModal() {
    if (!modal) { return; }
    modal.removeAttribute('hidden');
  }
  function closeModal() {
    if (!modal) { return; }
    modal.setAttribute('hidden', '');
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
  function populateEditForm(capacitacion) {
    if (!editForm || !capacitacion) { return; }
    setFieldValue('edit-cap-id', capacitacion.id);
    setFieldValue('edit-cap-empleado', capacitacion.empleado_id);
    setFieldValue('edit-cap-fecha', capacitacion.fecha_registro);
    setFieldValue('edit-cap-asunto', capacitacion.asunto);
    setFieldValue('edit-cap-institucion', capacitacion.institucion);
    setFieldValue('edit-cap-duracion', capacitacion.duracion_horas);
    setFieldValue('edit-cap-descripcion', capacitacion.descripcion);
    setFieldValue('edit-certificado-checkbox', capacitacion.certificado_obtenido);
    var editArchivoContainer = document.getElementById('edit-certificado-archivo-container');
    if (editArchivoContainer) {
      if (capacitacion.certificado_obtenido) {
        editArchivoContainer.classList.add('visible');
      } else {
        editArchivoContainer.classList.remove('visible');
      }
    }
  }
  if (toast) {
    autoDismissToast();
  }
  if (openBtn) {
    openBtn.addEventListener('click', openModal);
  }
  closeBtns.forEach(function (btn) {
    btn.addEventListener('click', closeModal);
  });
  if (modal) {
    modal.addEventListener('click', function (e) {
      if (e.target === modal) {
        closeModal();
      }
    });
  }
  editCloseBtns.forEach(function (btn) {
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
      fetch('/rrhh/capacitaciones/show?id=' + encodeURIComponent(id), {
        method: 'GET',
        headers: { 'Accept': 'application/json' }
      })
      .then(function (res) {
        if (!res.ok) {
          throw new Error('Error al cargar capacitación');
        }
        return res.json();
      })
      .then(function (data) {
        if (data.capacitacion) {
          populateEditForm(data.capacitacion);
          openEditModal();
        } else {
          alert('Error al cargar la capacitación');
        }
      })
      .catch(function (err) {
        alert('Error al cargar la capacitación: ' + err.message);
      });
    });
  });
  var certificadoCheckbox = document.getElementById('certificado-checkbox');
  var archivoContainer = document.getElementById('certificado-archivo-container');
  if (certificadoCheckbox && archivoContainer) {
    certificadoCheckbox.addEventListener('change', function () {
      if (this.checked) {
        archivoContainer.classList.add('visible');
      } else {
        archivoContainer.classList.remove('visible');
      }
    });
  }
  var editCertificadoCheckbox = document.getElementById('edit-certificado-checkbox');
  var editArchivoContainer = document.getElementById('edit-certificado-archivo-container');
  if (editCertificadoCheckbox && editArchivoContainer) {
    editCertificadoCheckbox.addEventListener('change', function () {
      if (this.checked) {
        editArchivoContainer.classList.add('visible');
      } else {
        editArchivoContainer.classList.remove('visible');
      }
    });
  }
})();
