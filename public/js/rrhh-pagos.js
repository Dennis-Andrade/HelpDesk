(function () {
  'use strict';
  var toast = document.getElementById('ent-toast');
  var modal = document.querySelector('[data-pago-modal]');
  var openBtn = document.querySelector('[data-action="open-pago-modal"]');
  var closeBtns = modal ? modal.querySelectorAll('[data-action="close-pago-modal"]') : [];
  var editModal = document.getElementById('modal-editar-pago');
  var editBtns = document.querySelectorAll('[data-action="edit-pago"]');
  var editCloseBtns = editModal ? editModal.querySelectorAll('[data-action="close-edit-pago-modal"]') : [];
  var editForm = document.getElementById('form-editar-pago');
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
    if (field.tagName === 'SELECT') {
      field.value = value || '';
    } else {
      field.value = value || '';
    }
  }
  function populateEditForm(pago) {
    if (!editForm || !pago) { return; }
    setFieldValue('edit-pago-id', pago.id);
    setFieldValue('edit-pago-empleado', pago.empleado_id);
    setFieldValue('edit-pago-tipo', pago.tipo_transaccion);
    setFieldValue('edit-pago-monto', pago.monto);
    setFieldValue('edit-pago-periodo', pago.periodo);
    setFieldValue('edit-pago-fecha', pago.fecha_transaccion);
    setFieldValue('edit-pago-metodo', pago.metodo_pago);
    setFieldValue('edit-pago-descripcion', pago.descripcion);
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
      fetch('/rrhh/pagos/show?id=' + encodeURIComponent(id), {
        method: 'GET',
        headers: { 'Accept': 'application/json' }
      })
      .then(function (res) {
        if (!res.ok) {
          throw new Error('Error al cargar pago');
        }
        return res.json();
      })
      .then(function (data) {
        if (data.pago) {
          populateEditForm(data.pago);
          openEditModal();
        } else {
          alert('Error al cargar el pago');
        }
      })
      .catch(function (err) {
        alert('Error al cargar el pago: ' + err.message);
      });
    });
  });
})();
