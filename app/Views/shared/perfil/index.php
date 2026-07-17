<?php
$usuario = $usuario ?? [];
$empleado = $empleado ?? null;
$nombre = htmlspecialchars((string)($usuario['nombre'] ?? ''), ENT_QUOTES, 'UTF-8');
$email = htmlspecialchars((string)($usuario['email'] ?? ''), ENT_QUOTES, 'UTF-8');
$username = htmlspecialchars((string)($usuario['username'] ?? ''), ENT_QUOTES, 'UTF-8');
$rol = htmlspecialchars((string)($usuario['rol'] ?? ''), ENT_QUOTES, 'UTF-8');
$departamento = htmlspecialchars((string)($usuario['departamento'] ?? ''), ENT_QUOTES, 'UTF-8');
$fechaCreacion = htmlspecialchars((string)($usuario['fecha_creacion'] ?? ''), ENT_QUOTES, 'UTF-8');
$identificacion = '';
$celular = '';
$direccion = '';
$correoPersonal = '';
$correoEmpresarial = '';
$cargo = '';
$departamentoNombre = '';
$fechaInicio = '';
if ($empleado !== null) {
    $identificacion = htmlspecialchars((string)($empleado['identificacion'] ?? ''), ENT_QUOTES, 'UTF-8');
    $celular = htmlspecialchars((string)($empleado['celular'] ?? ''), ENT_QUOTES, 'UTF-8');
    $direccion = htmlspecialchars((string)($empleado['direccion'] ?? ''), ENT_QUOTES, 'UTF-8');
    $correoPersonal = htmlspecialchars((string)($empleado['correo_personal'] ?? ''), ENT_QUOTES, 'UTF-8');
    $correoEmpresarial = htmlspecialchars((string)($empleado['correo_empresarial'] ?? ''), ENT_QUOTES, 'UTF-8');
    $cargo = htmlspecialchars((string)($empleado['cargo'] ?? ''), ENT_QUOTES, 'UTF-8');
    $departamentoNombre = htmlspecialchars((string)($empleado['departamento_nombre'] ?? ''), ENT_QUOTES, 'UTF-8');
    $fechaInicio = htmlspecialchars((string)($empleado['fecha_inicio'] ?? ''), ENT_QUOTES, 'UTF-8');
}
?>
<div class="perfil-container">
    <div class="perfil-header">
        <div class="perfil-avatar">
            <span class="material-symbols-outlined">account_circle</span>
        </div>
        <div class="perfil-header-info">
            <h1 class="perfil-nombre"><?= $nombre ?></h1>
            <p class="perfil-cargo"><?= $cargo ?: $rol ?></p>
            <?php if ($departamentoNombre): ?>
                <p class="perfil-departamento"><?= $departamentoNombre ?></p>
            <?php endif; ?>
        </div>
        <button type="button" class="perfil-edit-btn" id="btn-editar-perfil">
            <span class="material-symbols-outlined">edit</span>
            Editar Perfil
        </button>
    </div>
    <div class="perfil-content">
        <div class="perfil-section">
            <h2 class="perfil-section-title">
                <span class="material-symbols-outlined">person</span>
                Informacion de Usuario
            </h2>
            <div class="perfil-info-grid">
                <div class="perfil-info-item">
                    <span class="perfil-info-label">Usuario</span>
                    <span class="perfil-info-value"><?= $username ?></span>
                </div>
                <div class="perfil-info-item">
                    <span class="perfil-info-label">Correo Electronico</span>
                    <span class="perfil-info-value"><?= $email ?></span>
                </div>
                <div class="perfil-info-item">
                    <span class="perfil-info-label">Rol</span>
                    <span class="perfil-info-value"><?= $rol ?></span>
                </div>
                <div class="perfil-info-item">
                    <span class="perfil-info-label">Fecha de Registro</span>
                    <span class="perfil-info-value"><?= $fechaCreacion ?></span>
                </div>
            </div>
        </div>
        <?php if ($empleado !== null): ?>
        <div class="perfil-section">
            <h2 class="perfil-section-title">
                <span class="material-symbols-outlined">badge</span>
                Informacion Personal
            </h2>
            <div class="perfil-info-grid">
                <div class="perfil-info-item">
                    <span class="perfil-info-label">Identificacion</span>
                    <span class="perfil-info-value"><?= $identificacion ?: '-' ?></span>
                </div>
                <div class="perfil-info-item">
                    <span class="perfil-info-label">Celular</span>
                    <span class="perfil-info-value"><?= $celular ?: '-' ?></span>
                </div>
                <div class="perfil-info-item">
                    <span class="perfil-info-label">Direccion</span>
                    <span class="perfil-info-value"><?= $direccion ?: '-' ?></span>
                </div>
                <div class="perfil-info-item">
                    <span class="perfil-info-label">Correo Personal</span>
                    <span class="perfil-info-value"><?= $correoPersonal ?: '-' ?></span>
                </div>
            </div>
        </div>
        <div class="perfil-section">
            <h2 class="perfil-section-title">
                <span class="material-symbols-outlined">work</span>
                Informacion Laboral
            </h2>
            <div class="perfil-info-grid">
                <div class="perfil-info-item">
                    <span class="perfil-info-label">Cargo</span>
                    <span class="perfil-info-value"><?= $cargo ?: '-' ?></span>
                </div>
                <div class="perfil-info-item">
                    <span class="perfil-info-label">Departamento</span>
                    <span class="perfil-info-value"><?= $departamentoNombre ?: '-' ?></span>
                </div>
                <div class="perfil-info-item">
                    <span class="perfil-info-label">Correo Empresarial</span>
                    <span class="perfil-info-value"><?= $correoEmpresarial ?: '-' ?></span>
                </div>
                <div class="perfil-info-item">
                    <span class="perfil-info-label">Fecha de Inicio</span>
                    <span class="perfil-info-value"><?= $fechaInicio ?: '-' ?></span>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>
<div class="perfil-modal" id="modal-editar-perfil" hidden>
    <div class="perfil-modal__content">
        <div class="perfil-modal__header">
            <h2>Editar Perfil</h2>
            <button type="button" class="perfil-modal__close" id="btn-cerrar-modal">
                <span class="material-symbols-outlined">close</span>
            </button>
        </div>
        <form id="form-editar-perfil" class="perfil-modal__form">
            <div class="perfil-modal__section">
                <h3>Datos Basicos</h3>
                <div class="perfil-modal__grid">
                    <label>
                        <span>Nombre Completo <span class="required">*</span></span>
                        <input type="text" name="nombre_completo" value="<?= $nombre ?>" required>
                    </label>
                    <label>
                        <span>Correo Electronico <span class="required">*</span></span>
                        <input type="email" name="email" value="<?= $email ?>" required>
                    </label>
                </div>
            </div>
            <?php if ($empleado !== null): ?>
            <div class="perfil-modal__section">
                <h3>Informacion de Contacto</h3>
                <div class="perfil-modal__grid">
                    <label>
                        <span>Identificacion</span>
                        <input type="text" name="identificacion" value="<?= $identificacion ?>">
                    </label>
                    <label>
                        <span>Celular</span>
                        <input type="text" name="celular" value="<?= $celular ?>">
                    </label>
                    <label class="perfil-modal__full-width">
                        <span>Direccion</span>
                        <input type="text" name="direccion" value="<?= $direccion ?>">
                    </label>
                    <label>
                        <span>Correo Personal</span>
                        <input type="email" name="correo_personal" value="<?= $correoPersonal ?>">
                    </label>
                    <label>
                        <span>Correo Empresarial</span>
                        <input type="email" name="correo_empresarial" value="<?= $correoEmpresarial ?>">
                    </label>
                </div>
            </div>
            <?php endif; ?>
            <div class="perfil-modal__section">
                <h3>Cambiar Contrasena</h3>
                <p class="perfil-modal__hint">Deja estos campos vacios si no deseas cambiar tu contrasena.</p>
                <div class="perfil-modal__grid">
                    <label>
                        <span>Nueva Contrasena</span>
                        <div class="perfil-password-wrapper">
                            <input type="password" name="password" id="input-password" autocomplete="new-password">
                            <button type="button" class="perfil-password-toggle" data-target="input-password">
                                <span class="material-symbols-outlined">visibility_off</span>
                            </button>
                        </div>
                    </label>
                    <label>
                        <span>Confirmar Contrasena</span>
                        <div class="perfil-password-wrapper">
                            <input type="password" name="password_confirm" id="input-password-confirm" autocomplete="new-password">
                            <button type="button" class="perfil-password-toggle" data-target="input-password-confirm">
                                <span class="material-symbols-outlined">visibility_off</span>
                            </button>
                        </div>
                    </label>
                </div>
            </div>
            <div class="perfil-modal__actions">
                <button type="button" class="perfil-modal__btn perfil-modal__btn--secondary" id="btn-cancelar">
                    Cancelar
                </button>
                <button type="submit" class="perfil-modal__btn perfil-modal__btn--primary">
                    <span class="material-symbols-outlined">save</span>
                    Guardar Cambios
                </button>
            </div>
        </form>
    </div>
</div>