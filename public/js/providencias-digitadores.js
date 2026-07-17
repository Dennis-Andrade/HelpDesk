(function() {
    'use strict';
    var selectAllCheckbox = document.getElementById('select-all-checkbox');
    var selectMonthCheckboxes = document.querySelectorAll('.select-month-checkbox');
    var archivoCheckboxes = document.querySelectorAll('.archivo-checkbox');
    var btnMarcarCompletado = document.getElementById('btn-marcar-completado');
    var btnMarcarProceso = document.getElementById('btn-marcar-proceso');
    var btnMarcarIncompleto = document.getElementById('btn-marcar-incompleto');
    function getSelectedIds() {
        var selected = [];
        archivoCheckboxes.forEach(function(checkbox) {
            if (checkbox.checked) {
                selected.push(parseInt(checkbox.value, 10));
            }
        });
        return selected;
    }
    if (selectAllCheckbox) {
        selectAllCheckbox.addEventListener('change', function() {
            var isChecked = this.checked;
            archivoCheckboxes.forEach(function(checkbox) {
                checkbox.checked = isChecked;
            });
            updateMonthCheckboxes();
        });
    }
    selectMonthCheckboxes.forEach(function(monthCheckbox) {
        monthCheckbox.addEventListener('change', function() {
            var mes = this.getAttribute('data-mes');
            var isChecked = this.checked;
            archivoCheckboxes.forEach(function(checkbox) {
                if (checkbox.getAttribute('data-mes') === mes) {
                    checkbox.checked = isChecked;
                }
            });
            updateSelectAllCheckbox();
        });
    });
    archivoCheckboxes.forEach(function(checkbox) {
        checkbox.addEventListener('change', function() {
            updateMonthCheckboxes();
            updateSelectAllCheckbox();
        });
    });
    function updateMonthCheckboxes() {
        selectMonthCheckboxes.forEach(function(monthCheckbox) {
            var mes = monthCheckbox.getAttribute('data-mes');
            var checkboxesDelMes = Array.from(archivoCheckboxes).filter(function(cb) {
                return cb.getAttribute('data-mes') === mes;
            });
            var todosChecked = checkboxesDelMes.length > 0 && checkboxesDelMes.every(function(cb) {
                return cb.checked;
            });
            monthCheckbox.checked = todosChecked;
        });
    }
    function updateSelectAllCheckbox() {
        if (selectAllCheckbox) {
            var todosChecked = archivoCheckboxes.length > 0 &&
                Array.from(archivoCheckboxes).every(function(cb) {
                    return cb.checked;
                });
            selectAllCheckbox.checked = todosChecked;
        }
    }
    function actualizarEstadoMasivo(nuevoEstado) {
        var selectedIds = getSelectedIds();
        if (selectedIds.length === 0) {
            alert('Por favor seleccione al menos un archivo');
            return;
        }
        if (!confirm('¿Está seguro de marcar ' + selectedIds.length + ' archivo(s) como "' + nuevoEstado + '"?')) {
            return;
        }
        var formData = new FormData();
        selectedIds.forEach(function(id) {
            formData.append('ids[]', id);
        });
        formData.append('estado', nuevoEstado);
        fetch('/providencias/digitadores/actualizar-estado', {
            method: 'POST',
            body: formData,
            credentials: 'same-origin'
        })
        .then(function(response) {
            if (!response.ok) {
                throw new Error('Error en la solicitud');
            }
            return response.json();
        })
        .then(function(data) {
            if (data.status === 'success') {
                alert('Estados actualizados correctamente');
                window.location.reload();
            } else {
                alert('Error: ' + (data.message || 'Error desconocido'));
            }
        })
        .catch(function(error) {
            alert('Error al actualizar estados: ' + error.message);
        });
    }
    if (btnMarcarCompletado) {
        btnMarcarCompletado.addEventListener('click', function() {
            actualizarEstadoMasivo('Completado');
        });
    }
    if (btnMarcarProceso) {
        btnMarcarProceso.addEventListener('click', function() {
            actualizarEstadoMasivo('En proceso');
        });
    }
    if (btnMarcarIncompleto) {
        btnMarcarIncompleto.addEventListener('click', function() {
            actualizarEstadoMasivo('Incompleto');
        });
    }
    var btnVerDetalles = document.querySelectorAll('.btn-icon');
    btnVerDetalles.forEach(function(btn) {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            var row = this.closest('tr');
            var archivoId = row.getAttribute('data-archivo-id');
            if (!archivoId) {
                alert('No se pudo obtener el ID del archivo');
                return;
            }
            verDetallesArchivo(parseInt(archivoId, 10));
        });
    });
    function verDetallesArchivo(id) {
        fetch('/providencias/digitadores/' + id, {
            method: 'GET',
            credentials: 'same-origin',
            headers: {
                'Accept': 'application/json'
            }
        })
        .then(function(response) {
            if (!response.ok) {
                throw new Error('Error al obtener detalles del archivo');
            }
            return response.json();
        })
        .then(function(data) {
            if (data.status === 'success' && data.data) {
                mostrarModalDetalles(data.data);
            } else {
                alert('Error: ' + (data.message || 'No se pudieron obtener los detalles'));
            }
        })
        .catch(function(error) {
            alert('Error al cargar detalles: ' + error.message);
        });
    }
    function mostrarModalDetalles(archivo) {
        var fechaRevision = archivo.fecha_revision && archivo.fecha_revision !== '' ? escaparHtml(archivo.fecha_revision) : 'N/A';
        var descripcion = archivo.descripcion && archivo.descripcion !== '' ? escaparHtml(archivo.descripcion) : 'Sin descripción';
        var observaciones = archivo.observaciones && archivo.observaciones !== '' ? escaparHtml(archivo.observaciones) : 'Sin observaciones';
        var modalHTML = '<div class="modal-overlay" id="modal-detalles">' +
            '<div class="modal-container">' +
            '<div class="modal-header">' +
            '<h3>Detalles del Archivo Digitador</h3>' +
            '<button class="modal-close" onclick="cerrarModalDetalles()">&times;</button>' +
            '</div>' +
            '<div class="modal-body">' +
            '<div class="detalle-grid">' +
            '<div class="detalle-item"><strong>Nombre del archivo:</strong> ' + escaparHtml(archivo.nombre_archivo || '') + '</div>' +
            '<div class="detalle-item"><strong>Asunto:</strong> ' + escaparHtml(archivo.asunto || '') + '</div>' +
            '<div class="detalle-item"><strong>Digitador:</strong> ' + escaparHtml(archivo.digitador || '') + '</div>' +
            '<div class="detalle-item"><strong>Tipo de archivo:</strong> ' + escaparHtml(archivo.tipo_archivo || '') + '</div>' +
            '<div class="detalle-item"><strong>Estado:</strong> <span class="badge badge-estado">' + escaparHtml(archivo.estado || 'Registrado') + '</span></div>' +
            '<div class="detalle-item"><strong>Fecha de registro:</strong> ' + escaparHtml(archivo.fecha_registro || '') + '</div>' +
            '<div class="detalle-item"><strong>Fecha de revisión:</strong> ' + fechaRevision + '</div>' +
            '<div class="detalle-item detalle-full"><strong>Descripción:</strong> ' + descripcion + '</div>' +
            '<div class="detalle-item detalle-full"><strong>Observaciones:</strong> ' + observaciones + '</div>' +
            '</div>' +
            '</div>' +
            '<div class="modal-footer">' +
            '<button class="btn btn-secondary" onclick="cerrarModalDetalles()">Cerrar</button>' +
            '</div>' +
            '</div>' +
            '</div>';
        var modalDiv = document.createElement('div');
        modalDiv.innerHTML = modalHTML;
        document.body.appendChild(modalDiv.firstChild);
    }
    function escaparHtml(text) {
        var map = {
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'
        };
        return String(text).replace(/[&<>"']/g, function(m) { return map[m]; });
    }

    window.cerrarModalDetalles = function() {
        var modal = document.getElementById('modal-detalles');
        if (modal) {
            modal.remove();
        }
    };

    updateMonthCheckboxes();
    updateSelectAllCheckbox();
})();
