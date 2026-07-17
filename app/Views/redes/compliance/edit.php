<?php
function h($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
$crumbs = $crumbs ?? [];
include __DIR__ . '/../../partials/breadcrumbs.php';
$tipos = $tipos ?? [];
$action = $action ?? '/redes/compliance';
$toast = $toast ?? null;
$item = $item ?? [];
?>
<div class="page-header">
    <h1 class="ent-title">Editar monitoreo PEPs</h1>
</div>
<?php if ($toast !== null): ?>
    <div id="ent-toast" class="ent-toast ent-toast--<?= h($toast['variant'] ?? 'info') ?>" role="status" aria-live="polite">
        <?= h($toast['message'] ?? '') ?>
    </div>
<?php endif; ?>
<div class="card">
    <form method="POST" action="<?= h($action) ?>" enctype="multipart/form-data" class="form">
        <div class="form__row">
            <div class="form__group">
                <label for="tipo_registro" class="form__label">Tipo de Registro *</label>
                <select id="tipo_registro" name="tipo_registro" class="form__input" required>
                    <option value="">Seleccione...</option>
                    <?php foreach ($tipos as $tipo): ?>
                        <option value="<?= h($tipo) ?>" <?= ($item['tipo_registro'] ?? '') === $tipo ? 'selected' : '' ?>><?= h($tipo) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form__group">
                <label for="fecha_registro" class="form__label">Fecha de registro</label>
                <input
                    type="date"
                    id="fecha_registro"
                    name="fecha_registro"
                    class="form__input"
                    value="<?= h($item['fecha_registro'] ?? date('Y-m-d')) ?>"
                >
            </div>
        </div>
        <div class="form__row">
            <div class="form__group">
                <label for="cantidad_peps" class="form__label">Cantidad PEPs</label>
                <input
                    type="number"
                    id="cantidad_peps"
                    name="cantidad_peps"
                    class="form__input"
                    min="0"
                    value="<?= h((string)($item['cantidad_peps'] ?? 0)) ?>"
                >
            </div>
            <div class="form__group">
                <label for="cantidad_empresas_fantasma" class="form__label">Empresas fantasma</label>
                <input
                    type="number"
                    id="cantidad_empresas_fantasma"
                    name="cantidad_empresas_fantasma"
                    class="form__input"
                    min="0"
                    value="<?= h((string)($item['cantidad_empresas_fantasma'] ?? 0)) ?>"
                >
            </div>
            <div class="form__group">
                <label for="cantidad_homonimos" class="form__label">Homónimos</label>
                <input
                    type="number"
                    id="cantidad_homonimos"
                    name="cantidad_homonimos"
                    class="form__input"
                    min="0"
                    value="<?= h((string)($item['cantidad_homonimos'] ?? 0)) ?>"
                >
            </div>
        </div>
        <div class="form__group">
            <label for="observaciones" class="form__label">Observaciones</label>
            <textarea
                id="observaciones"
                name="observaciones"
                class="form__input"
                rows="3"
            ><?= h($item['observaciones'] ?? '') ?></textarea>
        </div>
        <div class="form__group">
            <label for="archivo_excel" class="form__label">Archivo Excel (Opcional)</label>
            <input type="hidden" name="MAX_FILE_SIZE" value="52428800">
            <input
                type="file"
                id="archivo_excel"
                name="archivo_excel"
                class="form__input"
                accept=".xlsx,.xls"
            >
            <?php if (!empty($item['archivo_path'])): ?>
                <div class="compliance-file-current">
                    <a class="compliance-file" href="/redes/compliance/archivo/<?= (int)($item['id'] ?? 0) ?>">
                        <span class="material-symbols-outlined">table_view</span>
                        Archivo actual
                    </a>
                </div>
            <?php endif; ?>
        </div>
        <div class="form__actions">
            <button type="submit" class="btn btn--primary">Guardar cambios</button>
            <a href="/redes/compliance" class="btn btn--secondary">Cancelar</a>
        </div>
    </form>
</div>