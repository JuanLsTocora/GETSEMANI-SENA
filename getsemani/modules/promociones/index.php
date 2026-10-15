<?php
// /modules/promociones/index.php
require_once '../../config/conexion.php';
require_once '../../includes/header.php';
require_once '../../includes/sidebar.php';
require_once '../../includes/navbar.php';
?>

<div class="row mb-4 align-items-center">
    <div class="col-md-7">
        <h2 class="fw-bold mb-0 text-dark"><i class="fa-solid fa-photo-film text-dorado me-2"></i> Ofertas, Fotos y Videos del Negocio</h2>
        <p class="text-muted mb-0">Publica videos del local, imágenes de artículos en descuento y promociones especiales para la tienda web.</p>
    </div>
    <div class="col-md-5 text-md-end mt-3 mt-md-0">
        <button class="btn bg-dorado fw-bold text-white px-4 py-2" data-bs-toggle="modal" data-bs-target="#modalPromo" onclick="abrirModalCrear()">
            <i class="fa-solid fa-plus me-2"></i> Nueva Promoción / Video
        </button>
    </div>
</div>

<div class="card shadow-sm border-0">
    <div class="card-body p-4">
        <div class="table-responsive">
            <table class="table table-striped table-hover align-middle w-100" id="tablaPromociones">
                <thead class="table-dark">
                    <tr>
                        <th width="7%">Orden</th>
                        <th width="14%">Tipo y Formato</th>
                        <th width="18%">Vista Previa</th>
                        <th width="24%">Título y Descripción</th>
                        <th width="13%">Etiqueta / Oferta</th>
                        <th width="10%">Estado</th>
                        <th width="14%" class="text-center">Acciones</th>
                    </tr>
                </thead>
                <tbody id="cuerpoTablaPromos">
                    <!-- Se carga vía AJAX -->
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Crear / Editar Promoción o Video -->
<div class="modal fade" id="modalPromo" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title fw-bold" id="tituloModalPromo">Nueva Promoción / Video</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <form id="formPromo" enctype="multipart/form-data">
                <div class="modal-body p-4">
                    <input type="hidden" name="id" id="promo_id">
                    <input type="hidden" name="accion" value="guardar">

                    <div class="row">
                        <div class="col-md-8 mb-3">
                            <label class="form-label fw-bold">Título Principal</label>
                            <input type="text" class="form-control" name="titulo" id="promo_titulo" placeholder="Ej: Conoce Nuestra Tienda / 15% Descuento en Novenas" required>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label fw-bold">Etiqueta / Badge</label>
                            <input type="text" class="form-control" name="etiqueta" id="promo_etiqueta" placeholder="Ej: Video Principal / Oferta Especial" value="Oferta Especial" required>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label class="form-label fw-bold">Tipo de Contenido</label>
                            <select class="form-select" name="tipo" id="promo_tipo" onchange="cambiarTipoContenido(this.value)">
                                <option value="video">Video del Negocio / Producto</option>
                                <option value="imagen">Foto / Imagen de Artículo u Oferta</option>
                            </select>
                        </div>
                        <div class="col-md-5 mb-3">
                            <label class="form-label fw-bold">Disposición / Tamaño</label>
                            <select class="form-select" name="formato" id="promo_formato">
                                <option value="vertical">Vertical Largo (Principal / Estilo Reel)</option>
                                <option value="horizontal" selected>Horizontal (Al lado / Estándar)</option>
                            </select>
                            <small class="text-muted">Elige "Vertical Largo" para que aparezca grande al lado izquierdo.</small>
                        </div>
                        <div class="col-md-3 mb-3">
                            <label class="form-label fw-bold">Orden</label>
                            <input type="number" class="form-control" name="orden" id="promo_orden" value="1" min="1">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold">Subir Archivo (Foto o Video)</label>
                        <input type="file" class="form-control" name="archivo" id="promo_archivo">
                        <small class="text-muted" id="ayudaArchivo">Videos: MP4 o WEBM. Imágenes: JPG, PNG, WEBP.</small>
                    </div>

                    <div class="mb-3" id="campoUrlExterna">
                        <label class="form-label fw-bold">O Enlace de Video Externo <span class="text-muted fw-normal">(YouTube, Shorts, Reels, TikTok)</span></label>
                        <input type="url" class="form-control" name="url_externa" id="promo_url_externa" placeholder="https://www.youtube.com/watch?v=...">
                        <small class="text-muted">Si no subes un archivo local, puedes pegar un enlace aquí.</small>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold">Precio de Oferta (Opcional)</label>
                            <input type="number" step="100" class="form-control" name="precio_oferta" id="promo_precio_oferta" placeholder="Ej: 25000">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold">Precio Regular / Antes (Opcional)</label>
                            <input type="number" step="100" class="form-control" name="precio_regular" id="promo_precio_regular" placeholder="Ej: 30000">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold">Descripción / Detalles de la Oferta</label>
                        <textarea class="form-control" name="descripcion" id="promo_descripcion" rows="2" placeholder="Detalles de la promoción o video..."></textarea>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold">Estado</label>
                        <select class="form-select" name="activo" id="promo_activo">
                            <option value="1">Activo (Visible en la tienda web)</option>
                            <option value="0">Inactivo (Oculto temporalmente)</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn bg-dorado text-white fw-bold px-4">Guardar</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', cargarPromociones);

function cambiarTipoContenido(tipo) {
    const ayuda = document.getElementById('ayudaArchivo');
    if (tipo === 'video') {
        ayuda.textContent = 'Videos permitidos: MP4, WEBM. Tamaño recomendado menor a 50MB.';
    } else {
        ayuda.textContent = 'Imágenes permitidas: JPG, PNG, WEBP. Se mostrará con la etiqueta de oferta.';
    }
}

function cargarPromociones() {
    fetch('procesar.php?accion=listar')
    .then(r => r.json())
    .then(data => {
        const tbody = document.getElementById('cuerpoTablaPromos');
        tbody.innerHTML = '';
        if (!data.data || data.data.length === 0) {
            tbody.innerHTML = '<tr><td colspan="7" class="text-center py-4 text-muted">No hay promociones registradas. ¡Agrega la primera!</td></tr>';
            return;
        }

        data.data.forEach(item => {
            const tr = document.createElement('tr');
            
            let preview = '<span class="text-muted">Sin archivo</span>';
            if (item.tipo === 'video') {
                if (item.ruta_archivo) {
                    preview = `<video src="../../${item.ruta_archivo}" style="width: 100px; height: 60px; object-fit: cover; border-radius: 6px;" controls muted></video>`;
                } else if (item.url_externa) {
                    preview = `<a href="${item.url_externa}" target="_blank" class="btn btn-sm btn-outline-danger"><i class="fa-brands fa-youtube me-1"></i> Ver Video</a>`;
                }
            } else {
                if (item.ruta_archivo) {
                    preview = `<img src="../../${item.ruta_archivo}" style="width: 80px; height: 60px; object-fit: cover; border-radius: 6px;" alt="Promo">`;
                }
            }

            const tipoBadge = item.tipo === 'video' 
                ? '<span class="badge bg-danger"><i class="fa-solid fa-video me-1"></i> Video</span>'
                : '<span class="badge bg-primary"><i class="fa-solid fa-image me-1"></i> Imagen</span>';

            const formatoBadge = item.formato === 'vertical'
                ? '<span class="badge text-white ms-1" style="background-color: #6f42c1;"><i class="fa-solid fa-arrows-up-down me-1"></i> Vertical</span>'
                : '<span class="badge bg-secondary ms-1"><i class="fa-solid fa-arrows-left-right me-1"></i> Horizontal</span>';

            const estadoBadge = item.activo == 1
                ? '<span class="badge bg-success">Activo</span>'
                : '<span class="badge bg-secondary">Inactivo</span>';

            let precios = '';
            if (item.precio_oferta) {
                precios = `<br><small class="text-success fw-bold">$${Number(item.precio_oferta).toLocaleString('es-CO')}</small>`;
                if (item.precio_regular) {
                    precios += ` <small class="text-muted text-decoration-line-through">$${Number(item.precio_regular).toLocaleString('es-CO')}</small>`;
                }
            }

            tr.innerHTML = `
                <td class="fw-bold">${item.orden}</td>
                <td>${tipoBadge}<br>${formatoBadge}</td>
                <td>${preview}</td>
                <td>
                    <strong>${item.titulo}</strong>
                    <div class="small text-muted text-truncate" style="max-width: 250px;">${item.descripcion || ''}</div>
                </td>
                <td>
                    <span class="badge bg-warning text-dark">${item.etiqueta}</span>
                    ${precios}
                </td>
                <td>
                    <button class="btn btn-sm ${item.activo == 1 ? 'btn-outline-success' : 'btn-outline-secondary'}" onclick="alternarEstado(${item.id}, ${item.activo == 1 ? 0 : 1})">
                        ${estadoBadge}
                    </button>
                </td>
                <td class="text-center">
                    <button class="btn btn-sm btn-outline-primary me-1" onclick="editarPromo(${item.id})">
                        <i class="fa-solid fa-pen-to-square"></i>
                    </button>
                    <button class="btn btn-sm btn-outline-danger" onclick="eliminarPromo(${item.id})">
                        <i class="fa-solid fa-trash"></i>
                    </button>
                </td>
            `;
            tbody.appendChild(tr);
        });
    });
}

function abrirModalCrear() {
    document.getElementById('formPromo').reset();
    document.getElementById('promo_id').value = '';
    document.getElementById('promo_formato').value = 'horizontal';
    document.getElementById('tituloModalPromo').textContent = 'Nueva Promoción / Video';
}

function editarPromo(id) {
    fetch('procesar.php?accion=obtener&id=' + id)
    .then(r => r.json())
    .then(res => {
        if (res.status === 'success') {
            const d = res.data;
            document.getElementById('promo_id').value = d.id;
            document.getElementById('promo_titulo').value = d.titulo;
            document.getElementById('promo_etiqueta').value = d.etiqueta || 'Oferta Especial';
            document.getElementById('promo_tipo').value = d.tipo;
            document.getElementById('promo_formato').value = d.formato || 'horizontal';
            document.getElementById('promo_orden').value = d.orden;
            document.getElementById('promo_url_externa').value = d.url_externa || '';
            document.getElementById('promo_precio_oferta').value = d.precio_oferta || '';
            document.getElementById('promo_precio_regular').value = d.precio_regular || '';
            document.getElementById('promo_descripcion').value = d.descripcion || '';
            document.getElementById('promo_activo').value = d.activo;
            document.getElementById('tituloModalPromo').textContent = 'Editar Promoción / Video';
            cambiarTipoContenido(d.tipo);

            const modal = new bootstrap.Modal(document.getElementById('modalPromo'));
            modal.show();
        }
    });
}

document.getElementById('formPromo').addEventListener('submit', function(e) {
    e.preventDefault();
    const fd = new FormData(this);

    Swal.fire({
        title: 'Guardando...',
        text: 'Subiendo archivo y procesando datos',
        allowOutsideClick: false,
        didOpen: () => { Swal.showLoading(); }
    });

    fetch('procesar.php', { method: 'POST', body: fd })
    .then(r => r.json())
    .then(res => {
        if (res.status === 'success') {
            bootstrap.Modal.getInstance(document.getElementById('modalPromo')).hide();
            Swal.fire({ icon: 'success', title: '¡Éxito!', text: res.mensaje, timer: 1500, showConfirmButton: false });
            cargarPromociones();
        } else {
            Swal.fire({ icon: 'error', title: 'Error', text: res.mensaje, confirmButtonColor: '#4a0e17' });
        }
    })
    .catch(err => {
        Swal.fire({ icon: 'error', title: 'Error de Red', text: err.message, confirmButtonColor: '#4a0e17' });
    });
});

function alternarEstado(id, nuevoEstado) {
    const fd = new FormData();
    fd.append('accion', 'cambiar_estado');
    fd.append('id', id);
    fd.append('estado', nuevoEstado);

    fetch('procesar.php', { method: 'POST', body: fd })
    .then(r => r.json())
    .then(res => {
        if (res.status === 'success') {
            cargarPromociones();
        }
    });
}

function eliminarPromo(id) {
    Swal.fire({
        title: '¿Eliminar elemento?',
        text: 'Se eliminará la promoción o video de la tienda web',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#3085d6',
        confirmButtonText: 'Sí, eliminar',
        cancelButtonText: 'Cancelar'
    }).then(result => {
        if (result.isConfirmed) {
            const fd = new FormData();
            fd.append('accion', 'eliminar');
            fd.append('id', id);

            fetch('procesar.php', { method: 'POST', body: fd })
            .then(r => r.json())
            .then(res => {
                if (res.status === 'success') {
                    Swal.fire({ icon: 'success', title: 'Eliminado', timer: 1500, showConfirmButton: false });
                    cargarPromociones();
                }
            });
        }
    });
}
</script>

<?php require_once '../../includes/footer.php'; ?>