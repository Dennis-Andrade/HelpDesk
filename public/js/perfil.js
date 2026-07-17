(function() {
  'use strict';
  const modal = document.getElementById('modal-editar-perfil');
  const form = document.getElementById('form-editar-perfil');
  const btnEditar = document.getElementById('btn-editar-perfil');
  const btnCerrar = document.getElementById('btn-cerrar-modal');
  const btnCancelar = document.getElementById('btn-cancelar');
  const passwordToggles = document.querySelectorAll('.perfil-password-toggle');
  function openModal() {
    modal.hidden = false;
    document.body.style.overflow = 'hidden';
  }
  function closeModal() {
    modal.hidden = true;
    document.body.style.overflow = '';
  }
  if (btnEditar) {
    btnEditar.addEventListener('click', openModal);
  }
  if (btnCerrar) {
    btnCerrar.addEventListener('click', closeModal);
  }
  if (btnCancelar) {
    btnCancelar.addEventListener('click', closeModal);
  }
  if (modal) {
    modal.addEventListener('click', function(e) {
      if (e.target === modal) {
        closeModal();
      }
    });
  }
  document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape' && modal && !modal.hidden) {
      closeModal();
    }
  });
  passwordToggles.forEach(function(toggle) {
    toggle.addEventListener('click', function() {
      const targetId = toggle.getAttribute('data-target');
      const input = document.getElementById(targetId);
      const icon = toggle.querySelector('.material-symbols-outlined');
      if (input && icon) {
        if (input.type === 'password') {
          input.type = 'text';
          icon.textContent = 'visibility';
        } else {
          input.type = 'password';
          icon.textContent = 'visibility_off';
        }
      }
    });
  });
  if (form) {
    form.addEventListener('submit', function(e) {
      e.preventDefault();
      const submitBtn = form.querySelector('button[type="submit"]');
      const originalText = submitBtn.innerHTML;
      submitBtn.disabled = true;
      submitBtn.innerHTML = '<span class="material-symbols-outlined">hourglass_empty</span> Guardando...';
      const formData = new FormData(form);
      fetch('/perfil', {
        method: 'POST',
        body: formData
      })
      .then(function(response) {
        return response.json();
      })
      .then(function(data) {
        if (data.ok) {
          showToast('success', data.message || 'Perfil actualizado correctamente');
          closeModal();
          setTimeout(function() {
            window.location.reload();
          }, 1000);
        } else {
          const errors = data.errors || ['Error al actualizar el perfil'];
          showToast('error', errors.join(', '));
        }
      })
      .catch(function(error) {
        showToast('error', 'Error de conexion. Por favor, intenta de nuevo.');
      })
      .finally(function() {
        submitBtn.disabled = false;
        submitBtn.innerHTML = originalText;
      });
    });
  }
  function showToast(variant, message) {
    const existingToast = document.querySelector('.perfil-toast');
    if (existingToast) {
      existingToast.remove();
    }
    const toast = document.createElement('div');
    toast.className = 'perfil-toast perfil-toast--' + variant;
    toast.innerHTML = '<span class="material-symbols-outlined">' +
      (variant === 'success' ? 'check_circle' : 'error') +
      '</span><span>' + message + '</span>';
    document.body.appendChild(toast);
    setTimeout(function() {
      toast.classList.add('perfil-toast--visible');
    }, 10);
    setTimeout(function() {
      toast.classList.remove('perfil-toast--visible');
      setTimeout(function() {
        toast.remove();
      }, 300);
    }, 4000);
  }
  const toastStyles = document.createElement('style');
  toastStyles.textContent = `

    .perfil-toast {

      position: fixed;

      bottom: 2rem;

      right: 2rem;

      display: flex;

      align-items: center;

      gap: 0.75rem;

      padding: 1rem 1.5rem;

      border-radius: 0.75rem;

      font-size: 0.9375rem;

      font-weight: 500;

      box-shadow: 0 8px 24px rgba(15, 23, 42, 0.15);

      z-index: 9999;

      transform: translateY(100%);

      opacity: 0;

      transition: all 0.3s ease;

    }

    .perfil-toast--visible {

      transform: translateY(0);

      opacity: 1;

    }

    .perfil-toast--success {

      background: #10b981;

      color: #ffffff;

    }

    .perfil-toast--error {

      background: #ef4444;

      color: #ffffff;

    }

    .perfil-toast .material-symbols-outlined {

      font-size: 20px;

    }

  `;
  document.head.appendChild(toastStyles);
})();
