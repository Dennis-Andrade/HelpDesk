(function () {
  var root = document.querySelector('.su-page');
  if (!root) return;
  var csrf = root.getAttribute('data-csrf') || '';
  var roles = [];
  try {
    roles = JSON.parse(root.getAttribute('data-roles') || '[]');
  } catch (err) {
    roles = [];
  }
  var state = {
    page: 1,
    perPage: 10,
    q: '',
    rol: '',
    estado: '',
    total: 0
  };
  var cache = {};
  var tableBody = document.querySelector('#su-users-table tbody');
  var pagination = document.getElementById('su-pagination');
  var indicator = pagination ? pagination.querySelector('.su-page-indicator') : null;
  var pageInput = document.getElementById('su-filter-page');
  var perPageSelect = document.getElementById('su-filter-perpage');
  var toast = document.getElementById('su-toast');
  var modal = document.getElementById('su-user-modal');
  var form = document.getElementById('su-user-form');
  var errorsBox = document.getElementById('su-form-errors');
  var modalTitle = document.getElementById('su-modal-title');
  var passwordField = document.getElementById('su-field-password');
  var idField = document.getElementById('su-user-id');
  function qs(selector) {
    return document.querySelector(selector);
  }
  function request(url, options) {
    options = options || {};
    options.headers = options.headers || {};
    options.headers['Accept'] = 'application/json';
    return fetch(url, options).then(function (res) {
      return res.json().then(function (body) {
        return { ok: res.ok, body: body };
      }).catch(function () {
        return { ok: res.ok, body: { status: 'error', errors: { general: 'Respuesta no válida' } } };
      });
    });
  }
  function buildQuery() {
    var params = new URLSearchParams();
    params.set('page', state.page);
    params.set('perPage', state.perPage);
    if (state.q) params.set('q', state.q);
    if (state.rol) params.set('rol', state.rol);
    if (state.estado) params.set('estado', state.estado);
    return params.toString();
  }
  function renderTable(payload) {
    if (!tableBody) return;
    cacheClear();
    tableBody.innerHTML = '';
    var items = payload.items || [];
    state.total = payload.total || 0;
    state.page = payload.page || 1;
    state.perPage = payload.perPage || state.perPage;
    if (!items.length) {
      var tr = document.createElement('tr');
      var td = document.createElement('td');
      td.colSpan = 7;
      td.textContent = 'No se encontraron usuarios';
      td.style.textAlign = 'center';
      tr.appendChild(td);
      tableBody.appendChild(tr);
    } else {
      items.forEach(function (item) {
        cache[item.id] = item;
        var tr = document.createElement('tr');
        tr.setAttribute('data-id', item.id);
        tr.innerHTML = [
          '<td><strong>' + escapeHtml(item.username) + '</strong><br><small>' + escapeHtml(item.email) + '</small></td>',
          '<td>' + escapeHtml(item.nombre) + '</td>',
          '<td>' + escapeHtml(item.rol) + '</td>',
          '<td>' + (item.departamento ? escapeHtml(item.departamento) : '—') + '</td>',
          '<td>' + buildChip(item.activo) + '</td>',
          '<td>' + (item.fecha_creacion || '—') + '</td>',
        '<td class="su-actions">' +
            '<button type="button" class="su-action-btn su-action-btn--edit" data-action="edit" aria-label="Editar usuario">' +
              '<span class="material-symbols-outlined" aria-hidden="true">edit</span>' +
            '</button>' +
            '<button type="button" class="su-action-btn su-action-btn--delete" data-action="delete" aria-label="Desactivar usuario">' +
              '<span class="material-symbols-outlined" aria-hidden="true">block</span>' +
            '</button>' +
          '</td>'
        ].join('');
        tableBody.appendChild(tr);
      });
    }
    updatePagination();
  }
  function buildChip(isActive) {
    var classes = ['su-chip'];
    if (!isActive) classes.push('is-inactive');
    return '<span class="' + classes.join(' ') + '">' + (isActive ? 'Activo' : 'Inactivo') + '</span>';
  }
  function cacheClear() {
    Object.keys(cache).forEach(function (key) {
      delete cache[key];
    });
  }
  function updatePagination() {
    if (!indicator || !pagination) return;
    var pages = Math.max(1, Math.ceil(state.total / state.perPage));
    indicator.textContent = 'Página ' + state.page + ' de ' + pages;
    var prev = pagination.querySelector('button[data-dir="prev"]');
    var next = pagination.querySelector('button[data-dir="next"]');
    if (prev) prev.disabled = state.page <= 1;
    if (next) next.disabled = state.page >= pages;
    if (pageInput) {
      pageInput.value = String(state.page);
      pageInput.max = String(pages);
    }
  }
  function loadUsuarios() {
    var url = '/superusuario/usuarios/listado?' + buildQuery();
    return request(url).then(function (res) {
      if (!res.ok || !res.body || res.body.status !== 'ok') {
        throw new Error('No se pudo cargar la lista');
      }
      renderTable(res.body.data || {});
    }).catch(function (err) {
      showToast(err.message || 'No se pudo cargar la lista', true);
    });
  }
  function loadResumen() {
    return request('/superusuario/usuarios/resumen').then(function (res) {
      if (!res.ok || !res.body || res.body.status !== 'ok') {
        throw new Error('No se pudo cargar el resumen');
      }
      renderResumen(res.body.data || {});
    }).catch(function (err) {
      showToast(err.message || 'No se pudo cargar el resumen', true);
    });
  }
  function renderResumen(data) {
    var total = data.cards ? Number(data.cards.total || 0) : 0;
    var activos = data.cards ? Number(data.cards.activos || 0) : 0;
    var activosPct = total > 0 ? Math.round((activos / total) * 100) : 0;
    var cards = document.querySelectorAll('#su-cards [data-field]');
    cards.forEach(function (node) {
      var key = node.getAttribute('data-field');
      if (!key) return;
      if (key === 'activos_pct') {
        node.textContent = activosPct + '%';
        return;
      }
      if (data.cards && typeof data.cards[key] !== 'undefined') {
        node.textContent = data.cards[key];
      }
    });
    var list = document.getElementById('su-role-list');
    if (!list) return;
    list.innerHTML = '';
    var items = data.roles || [];
    if (!items.length) {
      var li = document.createElement('li');
      li.textContent = 'Sin datos disponibles';
      list.appendChild(li);
      return;
    }
    items.forEach(function (item) {
      var li = document.createElement('li');
      li.className = 'su-role-item';
      li.innerHTML = '<strong>' + escapeHtml(item.rol || '') + '</strong><span>' + (item.total || 0) + ' usuarios</span>';
      list.appendChild(li);
    });
  }
  function loadRecientes() {
    return request('/superusuario/usuarios/recientes').then(function (res) {
      if (!res.ok || !res.body || res.body.status !== 'ok') {
        throw new Error('No se pudo cargar la actividad');
      }
      renderRecientes(res.body.data || []);
    }).catch(function (err) {
      showToast(err.message || 'No se pudo cargar la actividad', true);
    });
  }
  function renderRecientes(items) {
    var tbody = document.querySelector('#su-recent-table tbody');
    if (!tbody) return;
    tbody.innerHTML = '';
    if (!items.length) {
      var tr = document.createElement('tr');
      var td = document.createElement('td');
      td.colSpan = 4;
      td.textContent = 'Sin movimientos registrados';
      td.style.textAlign = 'center';
      tr.appendChild(td);
      tbody.appendChild(tr);
      return;
    }
    items.forEach(function (item) {
      var tr = document.createElement('tr');
      tr.innerHTML = [
        '<td>' + escapeHtml(item.username || '') + '</td>',
        '<td>' + escapeHtml(item.rol || '') + '</td>',
        '<td>' + buildChip(item.activo !== false) + '</td>',
        '<td>' + (item.fecha_creacion || '—') + '</td>'
      ].join('');
      tbody.appendChild(tr);
    });
  }
  function escapeHtml(value) {
    if (value === null || typeof value === 'undefined') return '';
    return String(value)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#039;');
  }

  function openModal(user) {
    if (!modal || !form) return;
    form.reset();
    errorsBox.textContent = '';
    if (user) {
      modalTitle.textContent = 'Editar usuario';
      idField.value = user.id;
      qs('#su-field-username').value = user.username || '';
      qs('#su-field-email').value = user.email || '';
      qs('#su-field-nombre').value = user.nombre || '';
      qs('#su-field-rol').value = user.rol_id || '';
      qs('#su-field-depto').value = user.departamento || '';
      qs('#su-field-activo').value = user.activo ? '1' : '0';
      passwordField.value = '';
      passwordField.required = false;
      modal.dataset.mode = 'edit';
    } else {
      modalTitle.textContent = 'Nuevo usuario';
      idField.value = '';
      passwordField.value = '';
      passwordField.required = true;
      modal.dataset.mode = 'create';
    }
    modal.classList.add('is-active');
  }

  function closeModal() {
    if (modal) {
      modal.classList.remove('is-active');
    }
  }

  function showToast(message, isError) {
    if (!toast) return;
    toast.textContent = message;
    toast.style.background = isError ? '#b91c1c' : '#0f172a';
    toast.classList.add('is-visible');
    setTimeout(function () {
      toast.classList.remove('is-visible');
    }, 3200);
  }

  function serializeForm() {
    var payload = {
      username: qs('#su-field-username').value.trim(),
      email: qs('#su-field-email').value.trim(),
      nombre: qs('#su-field-nombre').value.trim(),
      id_rol: qs('#su-field-rol').value,
      departamento: qs('#su-field-depto').value.trim(),
      activo: qs('#su-field-activo').value,
      password: passwordField.value
    };
    return payload;
  }

  function submitForm(event) {
    event.preventDefault();
    if (!form) return;
    var mode = modal ? modal.dataset.mode : 'create';
    var payload = serializeForm();
    var id = idField.value;
    var url = mode === 'edit' ? '/superusuario/usuarios/' + encodeURIComponent(id) : '/superusuario/usuarios';

    var options = {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': csrf
      },
      body: JSON.stringify(payload)
    };

    request(url, options).then(function (res) {
      if (!res.ok || !res.body || res.body.status !== 'ok') {
        showErrors(res.body && res.body.errors ? res.body.errors : { general: 'No se pudo guardar' });
        return;
      }
      closeModal();
      showToast('Usuario guardado correctamente');
      loadUsuarios();
      loadResumen();
      loadRecientes();
    }).catch(function () {
      showErrors({ general: 'No se pudo guardar' });
    });
  }

  function showErrors(errors) {
    if (!errorsBox) return;
    var parts = [];
    Object.keys(errors || {}).forEach(function (key) {
      parts.push(errors[key]);
    });
    errorsBox.textContent = parts.join(' · ');
  }

  function handleTableClick(event) {
    var target = event.target;
    if (!target.closest) return;
    var action = target.getAttribute('data-action');
    if (!action) return;
    var row = target.closest('tr');
    if (!row) return;
    var id = row.getAttribute('data-id');
    if (!id) return;
    var user = cache[id];
    if (action === 'edit') {
      openModal(user);
    } else if (action === 'delete') {
      confirmDelete(id);
    }
  }

  function confirmDelete(id) {
    if (!window.confirm('¿Seguro que deseas desactivar este usuario?')) {
      return;
    }
    var options = {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': csrf
      },
      body: JSON.stringify({ _csrf: csrf })
    };
    request('/superusuario/usuarios/' + encodeURIComponent(id) + '/eliminar', options).then(function (res) {
      if (!res.ok || !res.body || res.body.status !== 'ok') {
        showToast('No se pudo desactivar', true);
        return;
      }
      showToast('Usuario desactivado');
      loadUsuarios();
      loadResumen();
    }).catch(function () {
      showToast('No se pudo desactivar', true);
    });
  }

  function bindFilters() {
    var search = document.getElementById('su-filter-search');
    var role = document.getElementById('su-filter-role');
    var status = document.getElementById('su-filter-status');
    var timer = null;

    if (search) {
      search.addEventListener('input', function (e) {
        var value = e.target.value.trim();
        window.clearTimeout(timer);
        timer = window.setTimeout(function () {
          state.q = value;
          state.page = 1;
          loadUsuarios();
        }, 350);
      });
    }

    if (role) {
      role.addEventListener('change', function (e) {
        state.rol = e.target.value;
        state.page = 1;
        loadUsuarios();
      });
    }

    if (status) {
      status.addEventListener('change', function (e) {
        state.estado = e.target.value;
        state.page = 1;
        loadUsuarios();
      });
    }

    if (perPageSelect) {
      perPageSelect.addEventListener('change', function (e) {
        var value = parseInt(e.target.value, 10);
        if (!isNaN(value)) {
          state.perPage = value;
          state.page = 1;
          loadUsuarios();
        }
      });
    }

    if (pageInput) {
      pageInput.addEventListener('change', function (e) {
        var value = parseInt(e.target.value, 10);
        if (!isNaN(value) && value > 0) {
          state.page = value;
          loadUsuarios();
        }
      });
    }
  }

  function bindPagination() {
    if (!pagination) return;
    pagination.addEventListener('click', function (event) {
      var btn = event.target.closest('button[data-dir]');
      if (!btn) return;
      var dir = btn.getAttribute('data-dir');
      var pages = Math.max(1, Math.ceil(state.total / state.perPage));
      if (dir === 'prev' && state.page > 1) {
        state.page -= 1;
        loadUsuarios();
      } else if (dir === 'next' && state.page < pages) {
        state.page += 1;
        loadUsuarios();
      }
    });
  }

  function bindButtons() {
    var btnNew = document.getElementById('su-btn-new');
    if (btnNew) btnNew.addEventListener('click', function () { openModal(null); });

    var btnCancel = document.getElementById('su-btn-cancel');
    if (btnCancel) btnCancel.addEventListener('click', closeModal);

    var btnClose = document.getElementById('su-modal-close');
    if (btnClose) btnClose.addEventListener('click', closeModal);

    var btnRefresh = document.getElementById('su-btn-refresh');
    if (btnRefresh) btnRefresh.addEventListener('click', function () {
      Promise.all([loadUsuarios(), loadResumen(), loadRecientes()]).then(function () {
        showToast('Datos actualizados');
      });
    });

    var btnClear = document.getElementById('su-btn-clear');
    if (btnClear) btnClear.addEventListener('click', function () {
      var search = document.getElementById('su-filter-search');
      var role = document.getElementById('su-filter-role');
      var status = document.getElementById('su-filter-status');
      var perPage = document.getElementById('su-filter-perpage');
      var pageField = document.getElementById('su-filter-page');
      if (search) search.value = '';
      if (role) role.value = '';
      if (status) status.value = '';
      if (perPage) perPage.value = '10';
      if (pageField) pageField.value = '1';
      state.q = '';
      state.rol = '';
      state.estado = '';
      state.perPage = 10;
      state.page = 1;
      loadUsuarios();
      showToast('Filtros limpiados');
    });

    if (modal) {
      modal.addEventListener('click', function (event) {
        if (event.target === modal) {
          closeModal();
        }
      });
    }
  }


  if (form) {
    form.addEventListener('submit', submitForm);
  }

  if (tableBody) {
    tableBody.addEventListener('click', handleTableClick);
  }

  bindFilters();
  bindPagination();
  bindButtons();

  loadUsuarios();
  loadResumen();
  loadRecientes();
})();
