<?php
// /modules/banners/index.php
require_once '../../config/conexion.php';
require_once '../../includes/header.php';
require_once '../../includes/sidebar.php';
require_once '../../includes/navbar.php';
?>

<div class="row mb-4 align-items-center">
    <div class="col-md-6">
        <h2 class="fw-bold mb-0 text-dark"><i class="fa-solid fa-images text-dorado me-2"></i> Gestión de Banners</h2>
        <p class="text-muted mb-0">Administra las imagenes y textos del carrusel principal de la tienda web.</p>
    </div>
    <div class="col-md-6 text-md-end mt-3 mt-md-0">
        <button class="btn bg-dorado fw-bold text-white px-4" data-bs-toggle="modal" data-bs-target="#modalBanner" onclick="prepararFormulario('crear')">
            <i class="fa-solid fa-plus me-2"></i> Nuevo Banner
        </button>
    </div>
</div>

<!-- Tabla de datos -->
<div class="card shadow-sm border-0">
    <div class="card-body p-4">
        <div class="table-responsive">
            <table id="tablaBanners" class="table table-striped table-hover w-100 align-middle">
                <thead class="table-dark">
                    <tr>
                        <th width="10%">Orden</th>
                        <th width="20%">Imagen</th>
                        <th width="25%">Título</th>
                        <th width="30%">Descripción</th>
                        <th width="10%">Estado</th>
                        <th width="15%" class="text-center">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <!-- Cargado vía AJAX -->
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Crear/Editar Banner -->
<div class="modal fade" id="modalBanner" tabindex="-1" aria-labelledby="modalBannerLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title fw-bold" id="modalBannerLabel"><span id="txtTituloModal">Nuevo</span> Banner</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="formBanner" enctype="multipart/form-data">
                <div class="modal-body p-4">
                    <input type="hidden" id="id_banner" name="id">
                    <input type="hidden" id="accion_form" name="accion" value="guardar">

                    <div class="row">
                        <div class="col-md-8 mb-3">
                            <label for="titulo" class="form-label fw-bold">Título Principal <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="titulo" name="titulo" required placeholder="Ej. Fe, Devoción y Espiritualidad">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label for="orden" class="form-label fw-bold">Orden de Aparición</label>
                            <input type="number" class="form-control" id="orden" name="orden" value="1" min="0">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="descripcion" class="form-label fw-bold">Texto Descriptivo</label>
                        <textarea class="form-control" id="descripcion" name="descripcion" rows="3" placeholder="Descripción breve que acompaña al título en el banner..."></textarea>
                    </div>

                    <div class="mb-3">
                        <label for="activo" class="form-label fw-bold">Estado</label>
                        <select class="form-select" id="activo" name="activo">
                            <option value="1">Activo (Visible en tienda)</option>
                            <option value="0">Inactivo (Oculto)</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="imagen" class="form-label fw-bold">Imagen del Banner <span id="reqImagen" class="text-danger">*</span></label>
                        <input type="file" class="form-control" id="imagen" name="imagen" accept="image/*">
                        <small class="text-muted">Recomendado: Imágenes de alta resolución (1920x1080 aprox).</small>
                    </div>

                    <!-- Vista previa de imagen -->
                    <div id="contenedorVistaPrevia" class="text-center mt-2 d-none">
                        <p class="mb-1 text-muted small fw-bold">Vista previa:</p>
                        <img id="vistaPreviaImagen" src="" class="img-fluid rounded border shadow-sm" style="max-height: 180px; width: 100%; object-fit: cover;">
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn bg-dorado text-white fw-bold">Guardar Banner</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once '../../includes/footer.php'; ?>

<script>
let tablaBanners;

$(document).ready(function() {
    tablaBanners = $('#tablaBanners').DataTable({
        "ajax": {
            "url": "procesar.php?accion=listar",
            "dataSrc": "data"
        },
        "columns": [
            { "data": "orden" },
            { 
                "data": "ruta_imagen",
                "render": function(data) {
                    if (data) {
                        return '<img src="../../' + data + '" class="rounded shadow-sm" style="width: 100px; height: 50px; object-fit: cover;">';
                    }
                    return '<span class="text-muted">Sin imagen</span>';
                }
            },
            { "data": "titulo" },
            { 
                "data": "descripcion", 
                "render": function(data) {
                    if(!data) return '<i class="text-muted">Sin descripción</i>';
                    return data.length > 60 ? data.substring(0, 60) + '...' : data;
                }
            },
            {
                "data": "activo",
                "render": function(data) {
                    return parseInt(data) === 1 
                        ? '<span class="badge bg-success">Activo</span>' 
                        : '<span class="badge bg-secondary">Inactivo</span>';
                }
            },
            { 
                "data": null,
                "className": "text-center",
                "orderable": false,
                "render": function(data, type, row) {
                    return `
                        <div class="btn-group" role="group">
                            <button class="btn btn-sm btn-outline-dark me-1 rounded" onclick="cargarBanner(${row.id})" title="Editar">
                                <i class="fa-solid fa-pen-to-square"></i>
                            </button>
                            <button class="btn btn-sm btn-outline-danger rounded" onclick="eliminarBanner(${row.id})" title="Eliminar">
                                <i class="fa-solid fa-trash"></i>
                            </button>
                        </div>
                    `;
                }
            }
        ],
        "language": {
            "url": "https://cdn.datatables.net/plug-ins/1.13.6/i18n/es-ES.json"
        },
        "order": [[0, "asc"]]
    });

    // Vista previa de imagen al seleccionar
    $('#imagen').on('change', function() {
        const file = this.files[0];
        if (file) {
            const reader = new FileReader();
            reader.onload = function(e) {
                $('#vistaPreviaImagen').attr('src', e.target.result);
                $('#contenedorVistaPrevia').removeClass('d-none');
            };
            reader.readAsDataURL(file);
        } else {
            limpiarVistaPrevia();
        }
    });

    // Envío del formulario
    $('#formBanner').on('submit', function(e) {
        e.preventDefault();
        let formData = new FormData(this);

        $.ajax({
            url: 'procesar.php',
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            dataType: 'json',
            success: function(resp) {
                if (resp.status === 'success') {
                    $('#modalBanner').modal('hide');
                    tablaBanners.ajax.reload();
                    Swal.fire({
                        icon: 'success',
                        title: '¡Operación Exitosa!',
                        text: resp.message,
                        confirmButtonColor: '#d4af37'
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: resp.message
                    });
                }
            },
            error: function() {
                Swal.fire('Error', 'No se pudo procesar la solicitud en el servidor.', 'error');
            }
        });
    });
});

function limpiarVistaPrevia() {
    $('#vistaPreviaImagen').attr('src', '');
    $('#contenedorVistaPrevia').addClass('d-none');
}

function prepararFormulario(tipo) {
    $('#formBanner')[0].reset();
    limpiarVistaPrevia();
    if (tipo === 'crear') {
        $('#txtTituloModal').text('Nuevo');
        $('#accion_form').val('guardar');
        $('#id_banner').val('');
        $('#imagen').prop('required', true);
        $('#reqImagen').show();
    } else {
        $('#txtTituloModal').text('Editar');
        $('#accion_form').val('editar');
        $('#imagen').prop('required', false);
        $('#reqImagen').hide();
    }
}

function cargarBanner(id) {
    prepararFormulario('editar');
    $.ajax({
        url: 'procesar.php',
        type: 'GET',
        data: { accion: 'obtener', id: id },
        dataType: 'json',
        success: function(resp) {
            if (resp.status === 'success') {
                const b = resp.data;
                $('#id_banner').val(b.id);
                $('#titulo').val(b.titulo);
                $('#descripcion').val(b.descripcion);
                $('#orden').val(b.orden);
                $('#activo').val(b.activo);

                if (b.ruta_imagen) {
                    $('#vistaPreviaImagen').attr('src', '../../' + b.ruta_imagen);
                    $('#contenedorVistaPrevia').removeClass('d-none');
                }
                $('#modalBanner').modal('show');
            } else {
                Swal.fire('Error', resp.message, 'error');
            }
        }
    });
}

function eliminarBanner(id) {
    Swal.fire({
        title: '¿Estás seguro?',
        text: "El banner será eliminado permanentemente del carrusel.",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#dc3545',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'Sí, eliminar',
        cancelButtonText: 'Cancelar'
    }).then((result) => {
        if (result.isConfirmed) {
            $.ajax({
                url: 'procesar.php',
                type: 'POST',
                data: { accion: 'eliminar', id: id },
                dataType: 'json',
                success: function(resp) {
                    if (resp.status === 'success') {
                        tablaBanners.ajax.reload();
                        Swal.fire({
                            icon: 'success',
                            title: 'Eliminado',
                            text: resp.message,
                            confirmButtonColor: '#d4af37'
                        });
                    } else {
                        Swal.fire('Error', resp.message, 'error');
                    }
                }
            });
        }
    });
}
</script>
