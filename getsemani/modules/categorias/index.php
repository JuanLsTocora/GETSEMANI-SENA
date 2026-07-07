<?php
// /modules/categorias/index.php
require_once '../../includes/header.php';
require_once '../../includes/sidebar.php';
require_once '../../includes/navbar.php';
?>

<div class="row mb-4 align-items-center">
    <div class="col-md-6">
        <h3 class="fw-bold text-dark"><i class="fa-solid fa-tags text-dorado"></i> Gestión de Categorías</h3>
        <p class="text-muted mb-0">Organiza los productos de tu inventario.</p>
    </div>
    <div class="col-md-6 text-md-end mt-3 mt-md-0">
        <button class="btn bg-dorado fw-bold text-white px-4" data-bs-toggle="modal" data-bs-target="#modalCategoria" onclick="prepararFormulario('crear')">
            <i class="fa-solid fa-plus me-2"></i> Nueva Categoría
        </button>
    </div>
</div>

<!-- Tabla de datos -->
<div class="card shadow-sm border-0">
    <div class="card-body p-4">
        <div class="table-responsive">
            <table id="tablaCategorias" class="table table-striped table-hover w-100 align-middle">
                <thead class="table-dark">
                    <tr>
                        <th width="10%">ID</th>
                        <th width="30%">Nombre</th>
                        <th width="45%">Descripción</th>
                        <th width="15%" class="text-center">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <!-- Los datos se cargarán dinámicamente vía AJAX -->
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Ventana Modal Única (Crear y Editar) -->
<div class="modal fade" id="modalCategoria" tabindex="-1" aria-labelledby="modalCategoriaLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title fw-bold" id="modalCategoriaLabel"><span id="txtTituloModal">Nueva</span> Categoría</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-toggle="modal" data-bs-target="#modalCategoria" aria-label="Close"></button>
            </div>
            <form id="formCategoria">
                <div class="modal-body p-4">
                    <!-- Campos ocultos para control -->
                    <input type="hidden" id="id_categoria" name="id">
                    <input type="hidden" id="accion_form" name="accion" value="guardar">

                    <div class="mb-3">
                        <label for="nombre" class="form-label fw-bold">Nombre de la Categoría <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="nombre" name="nombre" required placeholder="Ej. Velones Espirituales">
                    </div>
                    <div class="mb-3">
                        <label for="descripcion" class="form-label fw-bold">Descripción (Opcional)</label>
                        <textarea class="form-control" id="descripcion" name="descripcion" rows="3" placeholder="Breve detalle de los ítems de esta categoría..."></textarea>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn bg-dorado text-white fw-bold">Guardar Cambios</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once '../../includes/footer.php'; ?>

<!-- Script de interacción AJAX y DataTables -->
<script>
let tabla;

$(document).ready(function() {
    // Inicializar DataTables con traducción al español
    tabla = $('#tablaCategorias').DataTable({
        "ajax": {
            "url": "procesar.php?accion=listar",
            "dataSrc": "data"
        },
        "columns": [
            { "data": "id" },
            { "data": "nombre" },
            { "data": "descripcion", "defaultContent": "<i>Sin descripción</i>" },
            { 
                "data": null,
                "className": "text-center",
                "orderable": false,
                "render": function(data, type, row) {
                    return `
                        <div class="btn-group" role="group">
                            <button class="btn btn-sm btn-outline-dark me-1 rounded" onclick="cargarCategoria(${row.id})" title="Editar">
                                <i class="fa-solid fa-pen-to-square"></i>
                            </button>
                            <button class="btn btn-sm btn-outline-danger rounded" onclick="eliminarCategoria(${row.id})" title="Eliminar">
                                <i class="fa-solid fa-trash"></i>
                            </button>
                        </div>
                    `;
                }
            }
        ],
        "language": {
            "url": "https://cdn.datatables.net/plug-ins/1.13.6/i18n/es-ES.json"
        }
    });

    // Enviar formulario (Guardar o Editar) sin recargar la página
    $('#formCategoria').on('submit', function(e) {
        e.preventDefault();
        
        $.ajax({
            url: 'procesar.php',
            type: 'POST',
            data: $(this).serialize(),
            dataType: 'json',
            success: function(response) {
                if(response.status === 'success') {
                    $('#modalCategoria').modal('hide');
                    tabla.ajax.reload();
                    Swal.fire({
                        icon: 'success',
                        title: '¡Hecho!',
                        text: response.message,
                        confirmButtonColor: '#d4af37'
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: response.message
                    });
                }
            }
        });
    });
});

// Configurar el modal según se vaya a crear o editar
function prepararFormulario(tipo) {
    $('#formCategoria')[0].reset();
    if(tipo === 'crear') {
        $('#txtTituloModal').text('Nueva');
        $('#accion_form').val('guardar');
        $('#id_categoria').val('');
    } else {
        $('#txtTituloModal').text('Editar');
        $('#accion_form').val('editar');
    }
}

// Cargar datos en el modal para editar
function cargarCategoria(id) {
    prepararFormulario('editar');
    $.ajax({
        url: 'procesar.php',
        type: 'GET',
        data: { accion: 'obtener', id: id },
        dataType: 'json',
        success: function(response) {
            if(response.status === 'success') {
                $('#id_categoria').val(response.data.id);
                $('#nombre').val(response.data.nombre);
                $('#descripcion').val(response.data.descripcion);
                $('#modalCategoria').modal('show');
            } else {
                Swal.fire('Error', response.message, 'error');
            }
        }
    });
}

// Eliminar categoría con confirmación de SweetAlert2
function eliminarCategoria(id) {
    Swal.fire({
        title: '¿Estás seguro?',
        text: "La categoría se ocultará del sistema y afectará a sus productos.",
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
                success: function(response) {
                    if(response.status === 'success') {
                        tabla.ajax.reload();
                        Swal.fire({
                            icon: 'success',
                            title: 'Eliminado',
                            text: response.message,
                            confirmButtonColor: '#d4af37'
                        });
                    } else {
                        Swal.fire('Error', response.message, 'error');
                    }
                }
            });
        }
    });
}
</script>