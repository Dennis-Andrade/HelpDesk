<?php
$downloadUrl = isset($downloadUrl) ? (string)$downloadUrl : '/comercial/gestion';
$listUrl = isset($listUrl) ? (string)$listUrl : '/comercial/gestion';
?>
<section class="contrato-modal" data-contrato-prompt data-stage="loading">
  <div class="contrato-modal__card">
    <div class="contrato-modal__loading">
      <div class="contrato-modal__spinner" aria-hidden="true"></div>
      <h1 class="contrato-modal__title">Guardando prospecto</h1>
      <p class="contrato-modal__subtitle">Estamos preparando el registro.</p>
    </div>
    <div class="contrato-modal__ready">
      <h1 class="contrato-modal__title">Contrato del prospecto</h1>
      <p class="contrato-modal__subtitle">Descarga el contrato ahora o despues desde el listado.</p>
    </div>
    <div class="contrato-modal__actions">
      <a class="btn btn-contrato" href="<?= htmlspecialchars($downloadUrl, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener">
        <span class="material-symbols-outlined" aria-hidden="true">description</span>
        Contrato
      </a>
      <a class="btn btn-outline" href="<?= htmlspecialchars($listUrl, ENT_QUOTES, 'UTF-8') ?>">Ahora no</a>
    </div>
  </div>
</section>