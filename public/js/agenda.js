(function () {
  'use strict';
  var modal = document.getElementById('agenda-contact-modal');
  var modalCloseButtons = document.querySelectorAll('[data-agenda-close]');
  var editButtons = document.querySelectorAll('[data-agenda-edit]');
  var exportMenu = document.querySelector('[data-role="agenda-export-menu"]');
  var exportToggle = exportMenu ? exportMenu.querySelector('[data-action="agenda-export-toggle"]') : null;
  var exportPanel = exportMenu ? exportMenu.querySelector('[data-export-panel]') : null;
  function setValue(id, value) {
    var el = document.getElementById(id);
    if (!el) { return; }
    el.value = value || '';
  }
  function setText(id, value) {
    var el = document.getElementById(id);
    if (!el) { return; }
    el.textContent = value || '';
  }
  function openModal(data) {
    if (!modal) { return; }
    setValue('agenda-entidad-id', data.entidadId);
    setValue('agenda-tipo-entidad', data.tipoEntidad);
    setValue('agenda-rol', data.rol);
    setValue('agenda-entidad-nombre', data.entidad);
    setValue('agenda-rol-label', data.rolLabel);
    setValue('agenda-nombre', data.nombre);
    setValue('agenda-telefono', data.telefono);
    setValue('agenda-correo', data.correo);
    setValue('agenda-cargo', data.cargo);
    setValue('agenda-whatsapp', data.whatsapp);
    setValue('agenda-notas', data.notas);
    setText('agenda-contact-entidad', data.entidad);
    setText('agenda-contact-rol', data.rolLabel);
    if (typeof modal.showModal === 'function') {
      modal.showModal();
    } else {
      modal.setAttribute('open', 'open');
    }
  }
  function closeModal() {
    if (!modal) { return; }
    if (typeof modal.close === 'function') {
      modal.close();
    } else {
      modal.removeAttribute('open');
    }
  }
  if (editButtons.length) {
    editButtons.forEach(function (btn) {
      btn.addEventListener('click', function () {
        openModal({
          entidad: btn.getAttribute('data-contact-entidad') || '',
          entidadId: btn.getAttribute('data-contact-entidad-id') || '',
          tipoEntidad: btn.getAttribute('data-contact-tipo') || '',
          rol: btn.getAttribute('data-contact-rol') || '',
          rolLabel: btn.getAttribute('data-contact-rol-label') || '',
          nombre: btn.getAttribute('data-contact-nombre') || '',
          telefono: btn.getAttribute('data-contact-telefono') || '',
          correo: btn.getAttribute('data-contact-correo') || '',
          cargo: btn.getAttribute('data-contact-cargo') || '',
          whatsapp: btn.getAttribute('data-contact-whatsapp') || '',
          notas: btn.getAttribute('data-contact-notas') || ''
        });
      });
    });
  }
  if (modalCloseButtons.length) {
    modalCloseButtons.forEach(function (btn) {
      btn.addEventListener('click', function () {
        closeModal();
      });
    });
  }
  if (modal) {
    modal.addEventListener('click', function (event) {
      if (event.target === modal) {
        closeModal();
      }
    });
  }
  document.addEventListener('keydown', function (event) {
    if (event.key === 'Escape') {
      closeModal();
    }
  });
  if (exportToggle && exportPanel) {
    exportToggle.addEventListener('click', function (e) {
      e.stopPropagation();
      var isOpen = exportToggle.getAttribute('aria-expanded') === 'true';
      exportToggle.setAttribute('aria-expanded', isOpen ? 'false' : 'true');
      if (isOpen) {
        exportPanel.setAttribute('hidden', '');
      } else {
        exportPanel.removeAttribute('hidden');
      }
    });
    document.addEventListener('click', function (e) {
      if (exportMenu && !exportMenu.contains(e.target)) {
        exportToggle.setAttribute('aria-expanded', 'false');
        exportPanel.setAttribute('hidden', '');
      }
    });
  }
  var toasts = document.querySelectorAll('.agenda-page__toast');
  if (toasts.length) {
    toasts.forEach(function (toast) {
      setTimeout(function () {
        toast.classList.add('agenda-toast-hide');
        setTimeout(function () {
          if (toast && toast.parentNode) {
            toast.parentNode.removeChild(toast);
          }
        }, 400);
      }, 9000);
    });
  }
  if (modal && modal.hasAttribute('open')) {
    if (typeof modal.showModal === 'function' && !modal.open) {
      modal.showModal();
    }
  }
  var carousels = document.querySelectorAll('[data-contact-carousel]');
  if (carousels.length) {
    carousels.forEach(function (carousel) {
      var slides = carousel.querySelectorAll('[data-contact-slide]');
      var prev = carousel.querySelector('[data-carousel-prev]');
      var next = carousel.querySelector('[data-carousel-next]');
      var dots = carousel.querySelectorAll('[data-carousel-dot]');
      if (!slides.length) { return; }
      var index = 0;
      slides.forEach(function (slide, idx) {
        if (slide.hasAttribute('data-default')) {
          index = idx;
        }
      });
      function render(active) {
        if (active < 0) { active = slides.length - 1; }
        if (active >= slides.length) { active = 0; }
        slides.forEach(function (slide, idx) {
          if (idx === active) {
            slide.classList.add('is-active');
          } else {
            slide.classList.remove('is-active');
          }
        });
        if (dots.length) {
          dots.forEach(function (dot, idx) {
            if (idx === active) {
              dot.classList.add('is-active');
            } else {
              dot.classList.remove('is-active');
            }
          });
        }
        index = active;
      }
      if (prev) {
        prev.addEventListener('click', function () {
          render(index - 1);
        });
      }
      if (next) {
        next.addEventListener('click', function () {
          render(index + 1);
        });
      }
      if (dots.length) {
        dots.forEach(function (dot) {
          dot.addEventListener('click', function () {
            var idx = parseInt(dot.getAttribute('data-carousel-index') || '0', 10);
            render(idx);
          });
        });
      }
      render(index);
    });
  }
})();
