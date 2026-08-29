<?php
// /modules/productos/index.php
// Se requiere la conexión a la base de datos para cargar las categorías en el select
require_once '../../config/conexion.php';
require_once '../../includes/header.php';
require_once '../../includes/sidebar.php';
require_once '../../includes/navbar.php';

// Obtener la lista de categorías activas para el formulario
try {
    $sentenciaCategorias = $pdo->query("SELECT id, nombre FROM categorias WHERE estado = 'Activo' ORDER BY nombre ASC");
    $categorias = $sentenciaCategorias->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $categorias = [];
}
?>

<div class="row mb-4 align-items-center">
    <div class="col-md-6">
        <h3 class="fw-bold text-dark"><i class="fa-solid fa-box text-dorado"></i> Gestión de Productos</h3>
        <p class="text-muted mb-0">Administra los artículos religiosos, precios, stock e imagenes de tu inventario.</p>
    </div>
    <div class="col-md-6 text-md-end mt-3 mt-md-0">
        <button class="btn bg-dorado fw-bold text-white px-4 shadow-sm btn-nuevo-producto" data-bs-toggle="modal" data-bs-target="#modalProducto" onclick="prepararFormulario('crear')">
            <i class="fa-solid fa-plus me-2"></i> Nuevo Producto
        </button>
    </div>
</div>

<!-- Tabla de datos principal -->
<div class="card shadow-sm border-0">
    <div class="card-body p-4">
        <div class="table-responsive">
            <table id="tablaProductos" class="table table-striped table-hover w-100 align-middle">
                <thead class="table-dark">
                    <tr>
                        <th width="10%">Imagen</th>
                        <th width="30%">Nombre</th>
                        <th width="15%">Categoría</th>
                        <th width="12%" class="text-end">Costo</th>
                        <th width="12%" class="text-end">Precio Venta</th>
                        <th width="10%" class="text-center">Stock</th>
                        <th width="11%" class="text-center">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <!-- Los datos se cargarán dinámicamente vía AJAX -->
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Ventana Modal de Producto (Crear / Editar) -->
<div class="modal fade" id="modalProducto" tabindex="-1" aria-labelledby="modalProductoLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title fw-bold" id="modalProductoLabel"><span id="txtTituloModal">Nuevo</span> Producto</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <!-- Formulario con enctype para admitir la carga de imagenes -->
            <form id="formProducto" enctype="multipart/form-data">
                <div class="modal-body p-4">
                    <!-- Campos ocultos de control -->
                    <input type="hidden" id="id_producto" name="id">
                    <input type="hidden" id="accion_form" name="accion" value="guardar">

                    <div class="row">
                        <!-- Columna Izquierda: Datos Básicos -->
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="nombre" class="form-label fw-bold">Nombre del Producto <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="nombre" name="nombre" required placeholder="Ej. Velón de la Divina Misericordia">
                            </div>
                            <div class="mb-3">
                                <label for="id_categoria" class="form-label fw-bold">Categoría <span class="text-danger">*</span></label>
                                <select class="form-select" id="id_categoria" name="id_categoria" required>
                                    <option value="" selected disabled>Seleccione una categoría...</option>
                                    <?php foreach ($categorias as $categoria): ?>
                                        <option value="<?php echo htmlspecialchars($categoria['id']); ?>">
                                            <?php echo htmlspecialchars($categoria['nombre']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label for="descripcion" class="form-label fw-bold">Descripción (Opcional)</label>
                                <textarea class="form-control" id="descripcion" name="descripcion" rows="3" placeholder="Detalles o especificaciones del producto..."></textarea>
                            </div>
                        </div>

                        <!-- Columna Derecha: Precios, Stock e Imagen -->
                        <div class="col-md-6">
                            <div class="row">
                                <div class="col-6 mb-3">
                                    <label for="costo" class="form-label fw-bold">Costo ($) <span class="text-danger">*</span></label>
                                    <input type="number" class="form-control" id="costo" name="costo" step="0.01" min="0.01" required placeholder="0.00">
                                </div>
                                <div class="col-6 mb-3">
                                    <label for="precio_venta" class="form-label fw-bold">Precio Venta ($) <span class="text-danger">*</span></label>
                                    <input type="number" class="form-control" id="precio_venta" name="precio_venta" step="0.01" min="0.01" required placeholder="0.00">
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-6 mb-3">
                                    <label for="stock_actual" class="form-label fw-bold">Stock Inicial <span class="text-danger">*</span></label>
                                    <input type="number" class="form-control" id="stock_actual" name="stock_actual" min="0" required placeholder="0">
                                </div>
                                <div class="col-6 mb-3">
                                    <label for="stock_minimo" class="form-label fw-bold">Stock Mínimo <span class="text-danger">*</span></label>
                                    <input type="number" class="form-control" id="stock_minimo" name="stock_minimo" min="1" value="5" required placeholder="5">
                                </div>
                            </div>
                            <div class="mb-3">
                                <label for="imagen" class="form-label fw-bold">Imagen del Producto (Opcional)</label>
                                <input type="file" class="form-control" id="imagen" name="imagen" accept="image/*">
                                <div class="form-text">Formatos permitidos: JPG, PNG, WEBP, GIF. Máximo 2MB.</div>
                            </div>
                            <!-- Área de vista previa para la imagen seleccionada -->
                            <div class="mb-3 text-center">
                                <div id="contenedorVistaPrevia" class="d-none border rounded p-2 bg-light">
                                    <small class="text-muted d-block mb-1">Vista Previa:</small>
                                    <img id="vistaPreviaImagen" src="" class="img-fluid rounded" style="max-height: 160px; object-fit: contain;">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn bg-dorado text-white fw-bold">Guardar Producto</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once '../../includes/footer.php'; ?>

<!-- Script de interacción del Módulo de Productos -->
<script>
let tablaProductos;

// Formateador de moneda en pesos colombianos (COP)
const formateadorMoneda = new Intl.NumberFormat('es-CO', {
    style: 'currency',
    currency: 'COP',
    minimumFractionDigits: 0
});

$(document).ready(function() {
    // Inicializar DataTables con carga AJAX
    tablaProductos = $('#tablaProductos').DataTable({
        "ajax": {
            "url": "procesar.php?accion=listar",
            "dataSrc": "data"
        },
        "columns": [
            { 
                "data": "imagen",
                "orderable": false,
                "className": "text-center",
                "render": function(data, type, row) {
                    if (data) {
                        return `<img src="../../${data}" class="img-thumbnail rounded" style="width: 45px; height: 45px; object-fit: cover;" alt="${row.nombre}">`;
                    } else {
                        // Icono por defecto en caso de no tener imagen
                        return `<div class="bg-light border rounded d-flex align-items-center justify-content-center m-auto" style="width: 45px; height: 45px; color: #b5b5b5;"><i class="fa-solid fa-box fa-lg"></i></div>`;
                    }
                }
            },
            { "data": "nombre" },
            { "data": "nombre_categoria" },
            { 
                "data": "costo",
                "className": "text-end",
                "render": function(data) {
                    return formateadorMoneda.format(data);
                }
            },
            { 
                "data": "precio_venta",
                "className": "text-end",
                "render": function(data) {
                    return formateadorMoneda.format(data);
                }
            },
            { 
                "data": "stock_actual",
                "className": "text-center",
                "render": function(data, type, row) {
                    const stock = parseInt(data);
                    const minimo = parseInt(row.stock_minimo);
                    
                    if (stock <= minimo) {
                        // Stock crítico / por debajo del mínimo
                        return `<span class="badge bg-danger px-3 py-2" title="Stock por debajo del mínimo de ${minimo}">${stock}</span>`;
                    } else if (stock <= minimo + 5) {
                        // Stock bajo pero no crítico
                        return `<span class="badge bg-warning text-dark px-3 py-2" title="Stock cercano al mínimo de ${minimo}">${stock}</span>`;
                    } else {
                        // Stock saludable
                        return `<span class="badge bg-success px-3 py-2">${stock}</span>`;
                    }
                }
            },
            { 
                "data": null,
                "className": "text-center",
                "orderable": false,
                "render": function(data, type, row) {
                    return `
                        <div class="btn-group" role="group">
                            <button class="btn btn-sm btn-outline-dark me-1 rounded" onclick="cargarProducto(${row.id})" title="Editar">
                                <i class="fa-solid fa-pen-to-square"></i>
                            </button>
                            <button class="btn btn-sm btn-outline-danger rounded" onclick="eliminarProducto(${row.id})" title="Eliminar">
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
        "order": [[1, "asc"]] // Ordenar por código por defecto
    });

    // Controlar cambio en la selección del archivo de imagen para mostrar vista previa
    $('#imagen').on('change', function() {
        const archivo = this.files[0];
        if (archivo) {
            const lector = new FileReader();
            lector.onload = function(e) {
                $('#vistaPreviaImagen').attr('src', e.target.result);
                $('#contenedorVistaPrevia').removeClass('d-none');
            }
            lector.readAsDataURL(archivo);
        } else {
            limpiarVistaPrevia();
        }
    });

    // Envío asíncrono del formulario usando FormData (requerido para subir archivos)
    $('#formProducto').on('submit', function(evento) {
        evento.preventDefault();
        
        // Crear un objeto FormData con los datos del formulario e imagen
        let datosFormulario = new FormData(this);

        $.ajax({
            url: 'procesar.php',
            type: 'POST',
            data: datosFormulario,
            processData: false, // Evitar que jQuery procese los datos
            contentType: false, // Evitar que jQuery establezca el tipo de contenido
            dataType: 'json',
            success: function(respuesta) {
                if (respuesta.status === 'success') {
                    $('#modalProducto').modal('hide');
                    tablaProductos.ajax.reload();
                    Swal.fire({
                        icon: 'success',
                        title: '¡Operación Exitosa!',
                        text: respuesta.message,
                        confirmButtonColor: '#d4af37'
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: respuesta.message
                    });
                }
            },
            error: function() {
                Swal.fire({
                    icon: 'error',
                    title: 'Error de Servidor',
                    text: 'Ocurrió un error inesperado al procesar la solicitud.'
                });
            }
        });
    });
});

// Limpia el visor de la vista previa de la imagen
function limpiarVistaPrevia() {
    $('#vistaPreviaImagen').attr('src', '');
    $('#contenedorVistaPrevia').addClass('d-none');
}

// Configurar el formulario antes de abrir el modal
function prepararFormulario(tipo) {
    $('#formProducto')[0].reset();
    limpiarVistaPrevia();
    
    // Habilitar campos que puedan estar bloqueados en edición
    $('#stock_actual').prop('readonly', false);
    
    if (tipo === 'crear') {
        $('#txtTituloModal').text('Nuevo');
        $('#accion_form').val('guardar');
        $('#id_producto').val('');
    } else {
        $('#txtTituloModal').text('Editar');
        $('#accion_form').val('editar');
    }
}

// Cargar datos de un producto específico para su edición
function cargarProducto(id) {
    prepararFormulario('editar');
    
    // El stock inicial se bloquea en edición para evitar alteraciones directas
    // (las modificaciones deben ser mediante el módulo de Inventario)
    $('#stock_actual').prop('readonly', true);

    $.ajax({
        url: 'procesar.php',
        type: 'GET',
        data: { accion: 'obtener', id: id },
        dataType: 'json',
        success: function(respuesta) {
            if (respuesta.status === 'success') {
                const producto = respuesta.data;
                $('#id_producto').val(producto.id);
                $('#nombre').val(producto.nombre);
                $('#id_categoria').val(producto.id_categoria);
                $('#descripcion').val(producto.descripcion);
                $('#costo').val(producto.costo);
                $('#precio_venta').val(producto.precio_venta);
                $('#stock_actual').val(producto.stock_actual);
                $('#stock_minimo').val(producto.stock_minimo);

                // Cargar imagen de vista previa si el producto tiene una
                if (producto.imagen) {
                    $('#vistaPreviaImagen').attr('src', '../../' + producto.imagen);
                    $('#contenedorVistaPrevia').removeClass('d-none');
                }

                $('#modalProducto').modal('show');
            } else {
                Swal.fire('Error', respuesta.message, 'error');
            }
        },
        error: function() {
            Swal.fire('Error', 'No se pudieron recuperar los detalles del producto.', 'error');
        }
    });
}

// Inactivar producto con confirmación del usuario usando SweetAlert2
function eliminarProducto(id) {
    Swal.fire({
        title: '¿Está seguro de eliminar este producto?',
        text: "El producto se ocultará del inventario y del punto de venta.",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#dc3545',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'Sí, eliminar',
        cancelButtonText: 'Cancelar'
    }).then((resultado) => {
        if (resultado.isConfirmed) {
            $.ajax({
                url: 'procesar.php',
                type: 'POST',
                data: { accion: 'eliminar', id: id },
                dataType: 'json',
                success: function(respuesta) {
                    if (respuesta.status === 'success') {
                        tablaProductos.ajax.reload();
                        Swal.fire({
                            icon: 'success',
                            title: 'Eliminado',
                            text: respuesta.message,
                            confirmButtonColor: '#d4af37'
                        });
                    } else {
                        Swal.fire('Error', respuesta.message, 'error');
                    }
                },
                error: function() {
                    Swal.fire('Error', 'No se pudo completar la eliminación del producto.', 'error');
                }
            });
        }
    });
}
</script>
