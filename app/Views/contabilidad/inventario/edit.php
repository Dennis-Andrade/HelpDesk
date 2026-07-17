<?php
$crumbs = $crumbs ?? [];
include __DIR__ . '/../../partials/breadcrumbs.php';
$estados = is_array($estados ?? null) ? $estados : ['Nuevo', 'Reparado', 'Dañado', 'Baja'];
$item = is_array($item ?? null) ? $item : [];
$id = isset($item['id']) ? (int)$item['id'] : 0;
$departamentos = ['Comercial', 'Contabilidad', 'Sistemas', 'Cumplimiento', 'Providencias', 'RRHH', 'Redes', 'Gerencia', 'Administración'];
function cinv_edit_h($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
?>
<link rel="stylesheet" href="/css/contabilidad.css">
<section class="card ent-container">
  <h1 class="ent-title">Editar acta de entrega</h1>
  <form method="post" action="/contabilidad/inventario/<?= cinv_edit_h((string)$id) ?>" class="form ent-form" enctype="multipart/form-data">
    <div class="form-grid">
      <div class="form-field">
        <label for="equipo-nombre">Nombre</label>
        <input id="equipo-nombre" type="text" name="nombre" maxlength="150" value="<?= cinv_edit_h($item['nombre'] ?? '') ?>" placeholder="Ej.: Laptop Lenovo ThinkPad">
      </div>
      <div class="form-field">
        <label for="equipo-estado">Estado</label>
        <select id="equipo-estado" name="estado" class="select">
          <?php foreach ($estados as $estado): ?>
            <?php $estadoLabel = (string)$estado; ?>
            <option value="<?= cinv_edit_h($estadoLabel) ?>" <?= strcasecmp($estadoLabel, (string)($item['estado'] ?? '')) === 0 ? 'selected' : '' ?>><?= cinv_edit_h($estadoLabel) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-field">
        <label for="equipo-fecha">Fecha de entrega</label>
        <input id="equipo-fecha" type="date" name="fecha_entrega" value="<?= cinv_edit_h((string)($item['fecha_entrega'] ?? date('Y-m-d'))) ?>">
      </div>
      <div class="form-field">
        <label for="equipo-responsable">Responsable</label>
        <input id="equipo-responsable" type="text" name="responsable" maxlength="120" value="<?= cinv_edit_h($item['responsable'] ?? '') ?>" placeholder="Nombre del colaborador">
      </div>
      <div class="form-field">
        <label for="equipo-departamento">Departamento</label>
        <select id="equipo-departamento" name="departamento" class="select">
          <option value="">Sin especificar</option>
          <?php foreach ($departamentos as $dep): ?>
            <option value="<?= cinv_edit_h($dep) ?>" <?= ($item['departamento'] ?? '') === $dep ? 'selected' : '' ?>><?= cinv_edit_h($dep) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-field">
        <label for="equipo-contacto">Contacto del responsable</label>
        <input id="equipo-contacto" type="text" name="responsable_contacto" maxlength="80" value="<?= cinv_edit_h($item['responsable_contacto'] ?? '') ?>" placeholder="Teléfono o correo">
      </div>
      <div class="form-field">
        <label for="equipo-serie">Serie</label>
        <input id="equipo-serie" type="text" name="serie" maxlength="120" value="<?= cinv_edit_h($item['serie'] ?? '') ?>" placeholder="Número de serie del fabricante">
      </div>
      <div class="form-field">
        <label for="equipo-marca">Marca</label>
        <input id="equipo-marca" type="text" name="marca" maxlength="60" value="<?= cinv_edit_h($item['marca'] ?? '') ?>" placeholder="Marca comercial">
      </div>
      <div class="form-field">
        <label for="equipo-modelo">Modelo</label>
        <input id="equipo-modelo" type="text" name="modelo" maxlength="60" value="<?= cinv_edit_h($item['modelo'] ?? '') ?>" placeholder="Modelo del equipo">
      </div>
      <div class="form-field form-field--full">
        <label for="equipo-descripcion">Descripción</label>
        <textarea id="equipo-descripcion" name="descripcion" rows="3" placeholder="Detalle del equipo, accesorios entregados, condiciones."><?= cinv_edit_h($item['descripcion'] ?? '') ?></textarea>
      </div>
      <div class="form-field form-field--full">
        <label for="equipo-comentarios">Comentarios</label>
        <textarea id="equipo-comentarios" name="comentarios" rows="3" placeholder="Observaciones internas, pendientes o recordatorios."><?= cinv_edit_h($item['comentarios'] ?? '') ?></textarea>
      </div>
      <div class="form-field form-field--full">
        <label for="equipo-documento">Archivo adjunto (PDF o imagen)</label>
        <input id="equipo-documento" type="file" name="documento" accept="application/pdf,image/*">
        <span class="form-hint">Adjunta el acta de entrega, reparación o evidencia del estado del equipo.</span>
      </div>
    </div>
    <div class="form-actions ent-actions">
      <button class="btn btn-primary" type="submit">
        <span class="material-symbols-outlined" aria-hidden="true">save</span>
        Guardar cambios
      </button>
      <a class="btn btn-cancel" href="/contabilidad/inventario">Cancelar</a>
    </div>
  </form>
</section>
