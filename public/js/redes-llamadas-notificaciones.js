(function() {
  'use strict';
  var POLL_INTERVAL = 60000;
  var notificacionesMostradas = new Set();
  function verificarNotificaciones() {
    fetch('/redes/llamadas/notificaciones')
      .then(function(response) {
        if (!response.ok) {
          throw new Error('Error al obtener notificaciones');
        }
        return response.json();
      })
      .then(function(data) {
        if (!data.ok || !Array.isArray(data.notificaciones)) {
          return;
        }
        data.notificaciones.forEach(function(notif) {
          var id = notif.id;
          if (notificacionesMostradas.has(id)) {
            return;
          }
          notificacionesMostradas.add(id);
          mostrarNotificacion(notif);
        });
      })
      .catch(function(error) {
        console.error('Error verificando notificaciones:', error);
      });
  }
  function mostrarNotificacion(notif) {
    var entidad = notif.entidad_nombre || 'Sin nombre';
    var contacto = notif.contacto_nombre || 'Sin contacto';
    var celular = notif.contacto_celular || '';
    var fechaReprog = notif.fecha_reprogramacion || '';
    var fechaFormateada = '';
    if (fechaReprog) {
      try {
        var fecha = new Date(fechaReprog);
        fechaFormateada = fecha.toLocaleString('es-EC', {
          day: '2-digit',
          month: '2-digit',
          year: 'numeric',
          hour: '2-digit',
          minute: '2-digit'
        });
      } catch (e) {
        fechaFormateada = fechaReprog;
      }
    }
    var mensaje = 'Reprogramar llamada: ' + entidad + ' - ' + contacto;
    if (celular) {
      mensaje += ' (' + celular + ')';
    }
    if (fechaFormateada) {
      mensaje += ' - Programada: ' + fechaFormateada;
    }
    if ('Notification' in window && Notification.permission === 'granted') {
      new Notification('Llamada para reprogramar', {
        body: mensaje,
        icon: '/img/logo.png',
        tag: 'llamada-' + notif.id
      });
    }
    mostrarToast(mensaje);
  }
  function mostrarToast(mensaje) {
    var existingToast = document.getElementById('notif-toast-redes-llamadas');
    if (existingToast && existingToast.parentNode) {
      existingToast.parentNode.removeChild(existingToast);
    }
    var toast = document.createElement('div');
    toast.id = 'notif-toast-redes-llamadas';
    toast.className = 'ent-toast ent-toast--warning';
    toast.style.position = 'fixed';
    toast.style.top = '20px';
    toast.style.right = '20px';
    toast.style.zIndex = '9999';
    toast.style.minWidth = '300px';
    toast.style.maxWidth = '500px';
    toast.textContent = mensaje;
    document.body.appendChild(toast);
    setTimeout(function() {
      toast.style.transition = 'opacity 0.35s ease';
      toast.style.opacity = '0';
      setTimeout(function() {
        if (toast && toast.parentNode) {
          toast.parentNode.removeChild(toast);
        }
      }, 420);
    }, 10000);
  }
  function solicitarPermisoNotificaciones() {
    if ('Notification' in window && Notification.permission === 'default') {
      Notification.requestPermission();
    }
  }
  function init() {
    if (window.location.pathname.indexOf('/redes') !== 0) {
      return;
    }
    solicitarPermisoNotificaciones();
    verificarNotificaciones();
    setInterval(verificarNotificaciones, POLL_INTERVAL);
  }
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})();
