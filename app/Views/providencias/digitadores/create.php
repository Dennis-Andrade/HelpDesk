<?php
$crumbs = $crumbs ?? array();
$toast = $toast ?? null;
include __DIR__ . '/../../partials/breadcrumbs.php';
if (!function_exists('dig_h')) {
    function dig_h($value): string {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }
}
?>
<div class="digitadores-create-container">
    <?php if ($toast !== null): ?>
        <div id="ent-toast" class="ent-toast ent-toast--<?= dig_h($toast['variant'] ?? 'info') ?>" role="status" aria-live="polite">
            <?= dig_h($toast['message'] ?? '') ?>
        </div>
    <?php endif; ?>
    <section class="card digitadores-create-header">
        <h1>Nuevo Archivo Digitador</h1>
        <p class="subtitle">Registrar metadata de archivo (no se almacena físicamente)</p>
    </section>
    <section class="card digitadores-create-form">
        <form method="POST" action="/providencias/digitadores" enctype="multipart/form-data" id="form-digitador">
            <div class="form-row">
                <div class="form-group">
                    <label for="archivo" class="required">Seleccionar Archivo</label>
                    <input type="file" name="archivo" id="archivo" class="form-control"
                        accept=".pdf,.xlsx,.xls,.doc,.docx,.csv"
                        required>
                    <small class="form-hint">Seleccione el archivo (PDF, Excel o Word). Solo se guardará el nombre.</small>
                    <input type="hidden" name="nombre_archivo" id="nombre_archivo">
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label for="asunto" class="required">Asunto</label>
                    <input type="text" name="asunto" id="asunto" class="form-control"
                        maxlength="255" required
                        placeholder="Ingrese el asunto del archivo">
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label for="digitador" class="required">Digitador/a</label>
                    <input type="text" name="digitador" id="digitador" class="form-control"
                        maxlength="150" required
                        placeholder="Nombre del digitador/a">
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label for="descripcion">Descripción (Opcional)</label>
                    <textarea name="descripcion" id="descripcion" class="form-control"
                        rows="4"
                        placeholder="Descripción adicional del archivo..."></textarea>
                </div>
            </div>
            <div class="form-row form-row--2-cols">
                <div class="form-group">
                    <label for="fecha_registro" class="required">Fecha de Registro</label>
                    <input type="date" name="fecha_registro" id="fecha_registro" class="form-control"
                        value="<?= date('Y-m-d') ?>" required>
                </div>
                <div class="form-group">
                    <label for="fecha_revision">Fecha de Revisión (Opcional)</label>
                    <input type="date" name="fecha_revision" id="fecha_revision" class="form-control">
                </div>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn-primary">
                    <span class="material-symbols-outlined">save</span>
                    Guardar
                </button>
                <a href="/providencias/digitadores" class="btn btn-secondary">
                    <span class="material-symbols-outlined">cancel</span>
                    Cancelar
                </a>
            </div>
        </form>
    </section>
</div>
<script>
(function() {
    var archivoInput = document.getElementById('archivo');
    var nombreArchivoInput = document.getElementById('nombre_archivo');
    if (archivoInput && nombreArchivoInput) {
        archivoInput.addEventListener('change', function() {
            if (this.files && this.files.length > 0) {
                nombreArchivoInput.value = this.files[0].name;
            }
        });
    }
    var form = document.getElementById('form-digitador');
    if (form) {
        form.addEventListener('submit', function(e) {
            if (!nombreArchivoInput.value) {
                e.preventDefault();
                alert('Por favor seleccione un archivo');
                return false;
            }
        });
    }
})();
</script>