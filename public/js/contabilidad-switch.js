(function () {
  'use strict';

  var feedbackTimer = null;

  function getRoot() {
    return document.querySelector('[data-switch-root]');
  }

  function getRows(root) {
    return Array.prototype.slice.call(root.querySelectorAll('[data-switch-row]'));
  }

  function normalize(value) {
    return String(value || '').toLowerCase().trim();
  }

  function showFeedback(root, message, variant) {
    var box = root.querySelector('[data-switch-feedback]');
    if (!box) {
      return;
    }
    if (feedbackTimer) {
      window.clearTimeout(feedbackTimer);
      feedbackTimer = null;
    }
    box.classList.remove('is-hiding');
    box.textContent = message || '';
    box.className = 'switch-feedback switch-feedback--' + (variant || 'info');
    if (!message) {
      box.setAttribute('hidden', 'hidden');
      return;
    }
    box.removeAttribute('hidden');
    feedbackTimer = window.setTimeout(function () {
      box.classList.add('is-hiding');
      window.setTimeout(function () {
        box.setAttribute('hidden', 'hidden');
        box.classList.remove('is-hiding');
      }, 250);
    }, 5000);
  }

  function updateVisibleCount(root) {
    var rows = getRows(root);
    var visible = rows.filter(function (row) {
      return !row.hasAttribute('hidden');
    }).length;
    var counter = root.querySelector('[data-switch-visible-count]');
    if (counter) {
      counter.textContent = String(visible);
    }
  }

  function updateSummary(root) {
    var rows = getRows(root);
    var active = rows.filter(function (row) {
      return row.getAttribute('data-switch-access') === '1';
    }).length;
    var total = rows.length;
    var totalNode = root.querySelector('[data-switch-summary-total]');
    var activeNode = root.querySelector('[data-switch-summary-active]');
    var inactiveNode = root.querySelector('[data-switch-summary-inactive]');
    if (totalNode) {
      totalNode.textContent = String(total);
    }
    if (activeNode) {
      activeNode.textContent = String(active);
    }
    if (inactiveNode) {
      inactiveNode.textContent = String(Math.max(0, total - active));
    }
  }

  function updateRowState(row, channel, checked) {
    row.setAttribute('data-switch-' + channel, checked ? '1' : '0');
    var pjActive = row.getAttribute('data-switch-pj') === '1';
    row.setAttribute('data-switch-access', pjActive ? '1' : '0');

    var badge = row.querySelector('[data-switch-badge]');
    if (badge) {
      if (pjActive) {
        badge.textContent = 'PJ activo';
        badge.className = 'switch-badge switch-badge--active';
      } else {
        badge.textContent = 'PJ inactivo';
        badge.className = 'switch-badge switch-badge--inactive';
      }
    }
    var state = row.querySelector('[data-switch-state="' + channel + '"]');
    if (state) {
      state.textContent = checked ? 'Habilitado' : 'Bloqueado';
    }
    var wrapper = row.querySelector('[data-switch-toggle="' + channel + '"]');
    if (wrapper) {
      if (checked) {
        wrapper.classList.add('is-active');
      } else {
        wrapper.classList.remove('is-active');
      }
    }
  }

  function applySearch(root) {
    var input = root.querySelector('[data-switch-search]');
    if (!input) {
      return;
    }
    var term = normalize(input.value);
    getRows(root).forEach(function (row) {
      var haystack = normalize(row.getAttribute('data-search'));
      if (term === '' || haystack.indexOf(term) !== -1) {
        row.removeAttribute('hidden');
      } else {
        row.setAttribute('hidden', 'hidden');
      }
    });
    updateVisibleCount(root);
  }

  function serialize(data) {
    var params = new URLSearchParams();
    Object.keys(data).forEach(function (key) {
      params.append(key, data[key]);
    });
    return params.toString();
  }

  function bindSearch(root) {
    var input = root.querySelector('[data-switch-search]');
    var clear = root.querySelector('[data-switch-clear]');
    var apply = root.querySelector('[data-switch-apply]');
    if (input) {
      input.addEventListener('input', function () {
        applySearch(root);
      });
    }
    if (apply) {
      apply.addEventListener('click', function () {
        applySearch(root);
      });
    }
    if (clear) {
      clear.addEventListener('click', function () {
        if (input) {
          input.value = '';
        }
        applySearch(root);
      });
    }
    applySearch(root);
  }

  function bindToggles(root) {
    var endpoint = root.getAttribute('data-update-url') || '';
    var csrf = root.getAttribute('data-csrf') || '';
    if (!endpoint) {
      return;
    }

    getRows(root).forEach(function (row) {
      var inputs = Array.prototype.slice.call(row.querySelectorAll('[data-switch-input]'));
      if (!inputs.length) {
        return;
      }

      inputs.forEach(function (input) {
        input.addEventListener('change', function () {
          var empresa = input.getAttribute('data-empresa') || '';
          var canal = input.getAttribute('data-canal') || '';
          var previous = input.getAttribute('data-current') === '1';
          var current = input.checked;

          input.disabled = true;
          row.classList.add('is-loading');
          showFeedback(root, 'Actualizando acceso ' + canal.toUpperCase() + ' para ' + empresa + '...', 'info');

          fetch(endpoint, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
              'Accept': 'application/json',
              'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8'
            },
            body: serialize({
              _csrf: csrf,
              empresa: empresa,
              acceso: current ? '1' : '0'
            })
          }).then(function (response) {
            return response.json().catch(function () {
              return { ok: false, message: 'Respuesta inválida del servidor.' };
            }).then(function (body) {
              return {
                status: response.status,
                ok: response.ok,
                body: body
              };
            });
          }).then(function (result) {
            var body = result.body || {};
            if (!result.ok || !body.ok) {
              input.checked = previous;
              updateRowState(row, canal, previous);
              showFeedback(root, body.message || 'No se pudo actualizar el acceso.', 'error');
              return;
            }

            input.setAttribute('data-current', current ? '1' : '0');
            updateRowState(row, canal, current);
            updateSummary(root);
            showFeedback(root, body.message || 'Acceso actualizado correctamente.', 'success');
          }).catch(function () {
            input.checked = previous;
            updateRowState(row, canal, previous);
            showFeedback(root, 'No se pudo establecer comunicación con el servidor.', 'error');
          }).finally(function () {
            input.disabled = false;
            row.classList.remove('is-loading');
          });
        });
      });
    });
  }

  document.addEventListener('DOMContentLoaded', function () {
    var root = getRoot();
    if (!root) {
      return;
    }
    var feedback = root.querySelector('[data-switch-feedback]');
    updateSummary(root);
    bindSearch(root);
    bindToggles(root);
    if (feedback && !feedback.hasAttribute('hidden')) {
      showFeedback(root, feedback.textContent || '', 'info');
    }
  });
})();
