<?php
declare(strict_types=1);
function redes_form_h($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
$proyecto = $proyecto ?? null;
$entidades = $entidades ?? [];
$action = $action ?? '/redes/proyectos';
$method = $method ?? 'POST';
$toast = $toast ?? null;
$isEdit = $proyecto !== null;
$title = $isEdit ? 'Editar Proyecto' : 'Crear Proyecto';
?>
<?php include __DIR__ . '/../../partials/breadcrumbs.php'; ?>
<div style="margin-bottom: 1.5rem;">
    <h1 style="margin: 0; font-size: 1.75rem; color: #0f172a;"><?= redes_form_h($title) ?></h1>
</div>
<?php if ($toast !== null): ?>
    <div id="ent-toast" class="ent-toast ent-toast--<?= redes_form_h($toast['variant'] ?? 'info') ?>" role="status" aria-live="polite" style="margin-bottom: 1.5rem;">
        <?= redes_form_h($toast['message'] ?? '') ?>
    </div>
<?php endif; ?>
<div class="redes-proyecto-form">
    <form method="<?= redes_form_h($method) ?>" action="<?= redes_form_h($action) ?>">
        <?php if ($isEdit && isset($proyecto['id'])): ?>
            <input type="hidden" name="id" value="<?= (int)$proyecto['id'] ?>">
        <?php endif; ?>
        <div class="redes-proyecto-form__section">
            <h2 class="redes-proyecto-form__section-title">
                <span class="material-symbols-outlined">info</span>
                Información del Proyecto
            </h2>
            <div class="redes-proyecto-form__grid">
                <div class="redes-proyecto-form__field">
                    <label for="entidad_id">
                        Entidad <span class="required">*</span>
                    </label>
                    <select id="entidad_id" name="entidad_id" required>
                        <option value="">Selecciona una entidad</option>
                        <?php foreach ($entidades as $entidad): ?>
                            <option
                                value="<?= (int)($entidad['id'] ?? 0) ?>"
                                <?= ($proyecto['entidad_id'] ?? 0) === ($entidad['id'] ?? 0) ? 'selected' : '' ?>>
                                <?= redes_form_h($entidad['nombre'] ?? '') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="redes-proyecto-form__field">
                    <label for="tipo_proyecto">Tipo de Proyecto</label>
                    <select id="tipo_proyecto" name="tipo_proyecto">
                        <option value="Campaña" <?= ($proyecto['tipo_proyecto'] ?? 'Campaña') === 'Campaña' ? 'selected' : '' ?>>Campaña</option>
                        <option value="Contenido Orgánico" <?= ($proyecto['tipo_proyecto'] ?? '') === 'Contenido Orgánico' ? 'selected' : '' ?>>Contenido Orgánico</option>
                        <option value="Diseño Gráfico" <?= ($proyecto['tipo_proyecto'] ?? '') === 'Diseño Gráfico' ? 'selected' : '' ?>>Diseño Gráfico</option>
                        <option value="Video" <?= ($proyecto['tipo_proyecto'] ?? '') === 'Video' ? 'selected' : '' ?>>Video</option>
                        <option value="Estrategia" <?= ($proyecto['tipo_proyecto'] ?? '') === 'Estrategia' ? 'selected' : '' ?>>Estrategia</option>
                        <option value="Otro" <?= ($proyecto['tipo_proyecto'] ?? '') === 'Otro' ? 'selected' : '' ?>>Otro</option>
                    </select>
                </div>
            </div>
            <div class="redes-proyecto-form__grid">
                <div class="redes-proyecto-form__field redes-proyecto-form__field--full">
                    <label for="nombre">
                        Nombre del Proyecto <span class="required">*</span>
                    </label>
                    <input
                        type="text"
                        id="nombre"
                        name="nombre"
                        value="<?= redes_form_h($proyecto['nombre'] ?? '') ?>"
                        maxlength="200"
                        placeholder="Ej: Campaña Navidad 2026"
                        required>
                </div>
            </div>
            <div class="redes-proyecto-form__grid">
                <div class="redes-proyecto-form__field redes-proyecto-form__field--full">
                    <label for="descripcion">Descripción</label>
                    <textarea
                        id="descripcion"
                        name="descripcion"
                        placeholder="Describe los objetivos y alcance del proyecto..."
                        rows="4"
                        required><?= redes_form_h($proyecto['descripcion'] ?? '') ?></textarea>
                </div>
            </div>
        </div>
        <div class="redes-proyecto-form__section">
            <h2 class="redes-proyecto-form__section-title">
                <span class="material-symbols-outlined">schedule</span>
                Planificación
            </h2>
            <div class="redes-proyecto-form__grid">
                <div class="redes-proyecto-form__field">
                    <label for="plataforma">Plataforma</label>
                    <select id="plataforma" name="plataforma" required>
                        <?php $plataforma = $proyecto['plataforma'] ?? 'Otro'; ?>
                        <option value="Facebook" <?= $plataforma === 'Facebook' ? 'selected' : '' ?>>Facebook</option>
                        <option value="Instagram" <?= $plataforma === 'Instagram' ? 'selected' : '' ?>>Instagram</option>
                        <option value="X" <?= $plataforma === 'X' ? 'selected' : '' ?>>X</option>
                        <option value="TikTok" <?= $plataforma === 'TikTok' ? 'selected' : '' ?>>TikTok</option>
                        <option value="LinkedIn" <?= $plataforma === 'LinkedIn' ? 'selected' : '' ?>>LinkedIn</option>
                        <option value="Otro" <?= $plataforma === 'Otro' ? 'selected' : '' ?>>Otro</option>
                    </select>
                </div>
                <div class="redes-proyecto-form__field">
                    <label for="fecha_inicio">Fecha de apertura</label>
                    <input
                        type="date"
                        id="fecha_inicio"
                        name="fecha_inicio"
                        value="<?= redes_form_h($proyecto['fecha_inicio'] ?? '') ?>"
                        required>
                </div>
                <div class="redes-proyecto-form__field">
                    <label for="fecha_fin">Fecha de cierre</label>
                    <input
                        type="date"
                        id="fecha_fin"
                        name="fecha_fin"
                        value="<?= redes_form_h($proyecto['fecha_fin'] ?? '') ?>">
                </div>
            </div>
            <div class="redes-proyecto-form__grid redes-proyecto-form__grid--tercio">
                <div class="redes-proyecto-form__field">
                    <label for="estado">Estado</label>
                    <select id="estado" name="estado">
                        <option value="Planificación" <?= ($proyecto['estado'] ?? 'Planificación') === 'Planificación' ? 'selected' : '' ?>>Planificación</option>
                        <option value="En diseño" <?= ($proyecto['estado'] ?? '') === 'En diseño' ? 'selected' : '' ?>>En diseño</option>
                        <option value="Aprobación pendiente" <?= ($proyecto['estado'] ?? '') === 'Aprobación pendiente' ? 'selected' : '' ?>>Aprobación pendiente</option>
                        <option value="Aprobado" <?= ($proyecto['estado'] ?? '') === 'Aprobado' ? 'selected' : '' ?>>Aprobado</option>
                        <option value="En producción" <?= ($proyecto['estado'] ?? '') === 'En producción' ? 'selected' : '' ?>>En producción</option>
                        <option value="Listo para publicar" <?= ($proyecto['estado'] ?? '') === 'Listo para publicar' ? 'selected' : '' ?>>Listo para publicar</option>
                        <option value="Publicado" <?= ($proyecto['estado'] ?? '') === 'Publicado' ? 'selected' : '' ?>>Publicado</option>
                        <option value="Cancelado" <?= ($proyecto['estado'] ?? '') === 'Cancelado' ? 'selected' : '' ?>>Cancelado</option>
                    </select>
                </div>
                <div class="redes-proyecto-form__field">
                    <label for="prioridad">Prioridad</label>
                    <?php $prioridad = $proyecto['prioridad'] ?? 'Media'; ?>
                    <select id="prioridad" name="prioridad" required>
                        <option value="Urgente" <?= $prioridad === 'Urgente' ? 'selected' : '' ?>>Urgente</option>
                        <option value="Alta" <?= $prioridad === 'Alta' ? 'selected' : '' ?>>Alta</option>
                        <option value="Media" <?= $prioridad === 'Media' ? 'selected' : '' ?>>Media</option>
                        <option value="Baja" <?= $prioridad === 'Baja' ? 'selected' : '' ?>>Baja</option>
                    </select>
                </div>
                <div class="redes-proyecto-form__field">
                    <label for="fecha_publicacion">Fecha de publicación</label>
                    <input
                        type="date"
                        id="fecha_publicacion"
                        name="fecha_publicacion"
                        value="<?= redes_form_h($proyecto['fecha_publicacion'] ?? '') ?>">
                </div>
            </div>
            <div class="redes-proyecto-form__grid">
                <div class="redes-proyecto-form__field redes-proyecto-form__field--full">
                    <label for="observaciones">Observaciones</label>
                    <textarea
                        id="observaciones"
                        name="observaciones"
                        rows="3"><?= redes_form_h($proyecto['observaciones'] ?? '') ?></textarea>
                </div>
            </div>
        </div>
        <div class="redes-proyecto-form__actions">
            <button type="submit" class="btn btn-primary">
                <span class="material-symbols-outlined"><?= $isEdit ? 'save' : 'add' ?></span>
                <?= $isEdit ? 'Actualizar' : 'Crear' ?> Proyecto
            </button>
            <a href="/redes/proyectos" class="btn btn-secondary">
                <span class="material-symbols-outlined">close</span>
                Cancelar
            </a>
        </div>
    </form>
</div>