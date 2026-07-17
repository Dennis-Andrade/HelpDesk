<?php
$rolesJson = htmlspecialchars(json_encode($roles, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');
?>
<?php include __DIR__ . '/../../partials/breadcrumbs.php'; ?>
<section class="su-page" data-csrf="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>" data-roles='<?= $rolesJson ?>'>
  <header class="su-hero card">
    <div class="su-hero__content">
      <span class="material-symbols-outlined su-hero__icon" aria-hidden="true">admin_panel_settings</span>
      <div>
        <h1>Centro de Superusuarios</h1>
        <p class="su-subtitle">Administra credenciales y monitorea la actividad de todos los módulos.</p>
      </div>
    </div>
  </header>
  <section class="card su-filters">
    <div class="su-filters__header">
      <h2>Filtros</h2>
      <p>Encuentra usuarios por rol, estado o palabras clave.</p>
    </div>
    <div class="su-filters__search">
      <label class="su-field" for="su-filter-search">
        Búsqueda
        <div class="su-input-wrap">
          <span class="material-symbols-outlined" aria-hidden="true">search</span>
          <input type="search" class="su-input" id="su-filter-search" placeholder="Usuario, nombre o correo">
        </div>
      </label>
    </div>
    <div class="su-filters__fields">
      <label class="su-field" for="su-filter-perpage">
        Registros
        <div class="su-input-wrap su-input-wrap--select">
          <span class="material-symbols-outlined" aria-hidden="true">format_list_bulleted</span>
          <select class="su-input" id="su-filter-perpage">
            <option value="10">10 por página</option>
            <option value="20">20 por página</option>
            <option value="30">30 por página</option>
            <option value="50">50 por página</option>
          </select>
        </div>
      </label>
      <label class="su-field" for="su-filter-page">
        Página
        <div class="su-input-wrap">
          <span class="material-symbols-outlined" aria-hidden="true">layers</span>
          <input type="number" class="su-input" id="su-filter-page" min="1" value="1">
        </div>
      </label>
      <label class="su-field" for="su-filter-role">
        Rol
        <div class="su-input-wrap su-input-wrap--select">
          <span class="material-symbols-outlined" aria-hidden="true">badge</span>
          <select class="su-input" id="su-filter-role">
            <option value="">Todos los roles</option>
            <?php foreach ($roles as $role): ?>
              <option value="<?= (int)$role['id'] ?>"><?= htmlspecialchars($role['nombre'], ENT_QUOTES, 'UTF-8') ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </label>
      <label class="su-field" for="su-filter-status">
        Estado
        <div class="su-input-wrap su-input-wrap--select">
          <span class="material-symbols-outlined" aria-hidden="true">toggle_on</span>
          <select class="su-input" id="su-filter-status">
            <option value="">Todos</option>
            <option value="activos">Activos</option>
            <option value="inactivos">Inactivos</option>
          </select>
        </div>
      </label>
    </div>
    <div class="su-filters__actions">
      <button type="button" class="btn btn-primary" id="su-btn-new">
        <span class="material-symbols-outlined" aria-hidden="true">person_add</span>
        Nuevo usuario
      </button>
      <button type="button" class="btn su-quick__btn su-btn-refresh" id="su-btn-refresh">
        <span class="material-symbols-outlined" aria-hidden="true">sync</span>
        Actualizar datos
      </button>
      <button type="button" class="btn su-quick__btn su-quick__btn--outline" id="su-btn-clear">
        <span class="material-symbols-outlined" aria-hidden="true">filter_alt_off</span>
        Limpiar filtros
      </button>
    </div>
  </section>
  <article class="card su-table-card">
    <div class="su-table-header">
      <div>
        <h2>Usuarios registrados</h2>
        <p>Lista centralizada de cuentas y permisos.</p>
      </div>
    </div>
    <div class="su-table-wrap">
      <table class="su-table" id="su-users-table">
        <thead>
          <tr>
            <th>Usuario</th>
            <th>Nombre</th>
            <th>Rol</th>
            <th>Departamento</th>
            <th>Estado</th>
            <th>Creado</th>
            <th>Acciones</th>
          </tr>
        </thead>
        <tbody>
        </tbody>
      </table>
    </div>
    <div class="su-pagination" id="su-pagination">
      <button type="button" data-dir="prev" class="btn su-page-btn">Anterior</button>
      <span class="su-page-indicator" data-page="1">Página 1</span>
      <button type="button" data-dir="next" class="btn su-page-btn">Siguiente</button>
    </div>
  </article>
  <section class="su-panels">
    <article class="card su-panel">
      <div class="su-panel__header su-panel__header--inline">
        <span class="material-symbols-outlined" aria-hidden="true">insights</span>
        <div>
          <h2>Usuarios por rol</h2>
          <p>Monitorea la distribución de privilegios.</p>
        </div>
      </div>
      <ul class="su-role-list" id="su-role-list"></ul>
    </article>
    <article class="card su-panel">
      <div class="su-panel__header su-panel__header--inline">
        <span class="material-symbols-outlined" aria-hidden="true">history</span>
        <div>
          <h2>Actividad reciente</h2>
          <p>Últimos accesos o altas.</p>
        </div>
      </div>
      <div class="su-table-wrap">
        <table class="su-table su-table--compact" id="su-recent-table">
          <thead>
            <tr>
              <th>Usuario</th>
              <th>Rol</th>
              <th>Estado</th>
              <th>Creado</th>
            </tr>
          </thead>
          <tbody>
          </tbody>
        </table>
      </div>
    </article>
  </section>
</section>
<div class="su-modal" id="su-user-modal" aria-hidden="true">
  <div class="su-modal__card">
    <div class="su-modal__header">
      <h3 id="su-modal-title">Nuevo usuario</h3>
      <button type="button" class="su-modal__close" id="su-modal-close" aria-label="Cerrar">×</button>
    </div>
    <form id="su-user-form" autocomplete="off">
      <?php csrf_field(); ?>
      <input type="hidden" name="id" id="su-user-id">
      <div class="su-form-grid">
        <label>
          Usuario
          <input type="text" name="username" id="su-field-username" required minlength="4" maxlength="32">
        </label>
        <label>
          Correo
          <input type="email" name="email" id="su-field-email" required>
        </label>
        <label class="su-form-wide">
          Nombre completo
          <input type="text" name="nombre" id="su-field-nombre" required minlength="3">
        </label>
        <label>
          Rol
          <select name="id_rol" id="su-field-rol" required>
            <option value="">Seleccione</option>
            <?php foreach ($roles as $role): ?>
              <option value="<?= (int)$role['id'] ?>"><?= htmlspecialchars($role['nombre'], ENT_QUOTES, 'UTF-8') ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <label>
          Departamento
          <input type="text" name="departamento" id="su-field-depto" maxlength="20">
        </label>
        <label>
          Estado
          <select name="activo" id="su-field-activo">
            <option value="1">Activo</option>
            <option value="0">Inactivo</option>
          </select>
        </label>
        <label class="su-form-wide">
          Contraseña
          <input type="password" name="password" id="su-field-password" minlength="8" placeholder="••••••••">
          <small>Al editar, deja vacío para mantenerla.</small>
        </label>
      </div>
      <div class="su-modal__footer">
        <button type="button" class="btn" id="su-btn-cancel">Cancelar</button>
        <button type="submit" class="btn btn-primary" id="su-btn-save">Guardar</button>
      </div>
      <div class="su-form-errors" id="su-form-errors" role="alert"></div>
    </form>
  </div>
</div>
<div class="su-toast" id="su-toast" role="status" aria-live="polite"></div>