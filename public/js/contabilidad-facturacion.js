(function () {
  'use strict';
  function fetchCantones(url, provinciaId) {
    if (!provinciaId) {
      return Promise.resolve([]);
    }
    var endpoint = url + (url.indexOf('?') === -1 ? '?' : '&') + 'provincia_id=' + encodeURIComponent(provinciaId);
    return fetch(endpoint, { headers: { 'Accept': 'application/json' } })
      .then(function (response) {
        if (!response.ok) {
          throw new Error('Solicitud inválida');
        }
        return response.json();
      })
      .catch(function () {
        return [];
      });
  }
  function syncSelectToText(select, textInput) {
    if (!select || !textInput) {
      return;
    }
    var selected = select.options[select.selectedIndex];
    if (selected && selected.value !== '') {
      textInput.value = selected.textContent || '';
    }
  }
  function setupCarousels() {
    var carousels = document.querySelectorAll('[data-facturacion-carousel]');
    if (!carousels.length) {
      return;
    }
    Array.prototype.forEach.call(carousels, function (carousel) {
      var track = carousel.querySelector('[data-carousel-track]');
      var slides = track ? track.querySelectorAll('[data-carousel-slide]') : [];
      var prevBtn = carousel.querySelector('[data-carousel-prev]');
      var nextBtn = carousel.querySelector('[data-carousel-next]');
      var dots = carousel.parentElement ? carousel.parentElement.querySelectorAll('[data-carousel-dot]') : [];
      var index = 0;
      function update() {
        Array.prototype.forEach.call(slides, function (slide, idx) {
          if (idx === index) {
            slide.classList.add('is-active');
            slide.removeAttribute('aria-hidden');
          } else {
            slide.classList.remove('is-active');
            slide.setAttribute('aria-hidden', 'true');
          }
        });
        Array.prototype.forEach.call(dots, function (dot, idx) {
          if (idx === index) {
            dot.classList.add('is-active');
          } else {
            dot.classList.remove('is-active');
          }
        });
        if (prevBtn) {
          prevBtn.disabled = slides.length <= 1;
        }
        if (nextBtn) {
          nextBtn.disabled = slides.length <= 1;
        }
      }
      if (prevBtn) {
        prevBtn.addEventListener('click', function () {
          if (!slides.length) {
            return;
          }
          index = index - 1;
          if (index < 0) {
            index = slides.length - 1;
          }
          update();
        });
      }
      if (nextBtn) {
        nextBtn.addEventListener('click', function () {
          if (!slides.length) {
            return;
          }
          index = (index + 1) % slides.length;
          update();
        });
      }
      Array.prototype.forEach.call(dots, function (dot) {
        dot.addEventListener('click', function () {
          var idx = parseInt(dot.getAttribute('data-index'), 10);
          if (!isNaN(idx)) {
            index = idx;
            update();
          }
        });
      });
      update();
    });
  }
  function setupFilterPanel() {
    var form = document.querySelector('[data-facturacion-filters]');
    if (!form) {
      return;
    }
    var toggle = form.querySelector('[data-toggle-filters]');
    var advanced = form.querySelector('[data-advanced-filters]');
    var labelOpen = toggle ? toggle.querySelector('[data-label-open]') : null;
    var labelClose = toggle ? toggle.querySelector('[data-label-close]') : null;
    if (toggle && advanced) {
      toggle.addEventListener('click', function () {
        var isHidden = advanced.hasAttribute('hidden');
        if (isHidden) {
          advanced.removeAttribute('hidden');
        } else {
          advanced.setAttribute('hidden', 'hidden');
        }
        toggle.setAttribute('aria-expanded', isHidden ? 'true' : 'false');
        if (labelOpen) {
          if (isHidden) {
            labelOpen.setAttribute('hidden', 'hidden');
          } else {
            labelOpen.removeAttribute('hidden');
          }
        }
        if (labelClose) {
          if (isHidden) {
            labelClose.removeAttribute('hidden');
          } else {
            labelClose.setAttribute('hidden', 'hidden');
          }
        }
      });
    }
    var provinciaSelect = form.querySelector('#facturacion-provincia');
    var cantonSelect = form.querySelector('#facturacion-canton');
    if (provinciaSelect && cantonSelect) {
      provinciaSelect.addEventListener('change', function () {
        var url = provinciaSelect.dataset.cantonesUrl;
        if (!url) {
          return;
        }
        cantonSelect.innerHTML = '<option value="">Todos</option>';
        fetchCantones(url, provinciaSelect.value).then(function (cantones) {
          if (!Array.isArray(cantones)) {
            return;
          }
          cantones.forEach(function (canton) {
            if (!canton || canton.id === undefined) { return; }
            var option = document.createElement('option');
            option.value = String(canton.id);
            option.textContent = canton.nombre || ('Cantón ' + canton.id);
            cantonSelect.appendChild(option);
          });
        });
      });
    }
  }
  function setupDetalleModal() {
    var overlay = document.querySelector('[data-facturacion-modal]');
    if (!overlay) {
      return;
    }
    var body = overlay.querySelector('[data-facturacion-modal-body]');
    var title = overlay.querySelector('[data-facturacion-modal-title]');
    var closeBtn = overlay.querySelector('[data-facturacion-modal-close]');
    function closeModal() {
      overlay.setAttribute('hidden', 'hidden');
      overlay.classList.remove('is-active');
      document.body.classList.remove('modal-open');
      if (body) {
        body.innerHTML = '';
      }
    }
    if (closeBtn) {
      closeBtn.addEventListener('click', closeModal);
    }
    overlay.addEventListener('click', function (event) {
      if (event.target === overlay) {
        closeModal();
      }
    });
    document.querySelectorAll('[data-facturacion-open]').forEach(function (button) {
      button.addEventListener('click', function () {
        var card = button.closest('.facturacion-card');
        if (!card || !body) {
          return;
        }
        var detail = card.querySelector('[data-facturacion-detalle]');
        if (!detail) {
          return;
        }
        var label = button.getAttribute('data-facturacion-title');
        if (title) {
          title.textContent = label && label.trim() !== '' ? label : 'Detalle de facturación';
        }
        body.innerHTML = detail.innerHTML;
        overlay.removeAttribute('hidden');
        overlay.classList.add('is-active');
        document.body.classList.add('modal-open');
      });
    });
  }
  document.addEventListener('DOMContentLoaded', function () {
    var form = document.querySelector('[data-facturacion-form]');
    if (form) {
      var provinciaSelect = form.querySelector('#fact-provincia');
      var cantonSelect = form.querySelector('#fact-canton');
      var provinciaTexto = form.querySelector('#fact-provincia-texto');
      var cantonTexto = form.querySelector('#fact-canton-texto');
      if (provinciaSelect) {
        syncSelectToText(provinciaSelect, provinciaTexto);
        provinciaSelect.addEventListener('change', function () {
          syncSelectToText(provinciaSelect, provinciaTexto);
          var url = provinciaSelect.dataset.cantonesUrl;
          if (!url || !cantonSelect) {
            return;
          }
          cantonSelect.innerHTML = '<option value="">Seleccione</option>';
          fetchCantones(url, provinciaSelect.value).then(function (cantones) {
            if (!Array.isArray(cantones)) {
              return;
            }
            cantones.forEach(function (canton) {
              if (!canton || canton.id === undefined) { return; }
              var option = document.createElement('option');
              option.value = String(canton.id);
              option.textContent = canton.nombre || ('Cantón ' + canton.id);
              cantonSelect.appendChild(option);
            });
            if (cantonTexto) {
              cantonTexto.value = '';
            }
          });
        });
      }
      if (cantonSelect) {
        syncSelectToText(cantonSelect, cantonTexto);
        cantonSelect.addEventListener('change', function () {
          syncSelectToText(cantonSelect, cantonTexto);
        });
      }
    }
    setupCarousels();
    setupDetalleModal();
    setupFilterPanel();
  });
})();
