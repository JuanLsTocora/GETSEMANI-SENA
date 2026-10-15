<?php
// /modules/productos/index.php
require_once '../../config/conexion.php';
require_once '../../includes/header.php';
require_once '../../includes/sidebar.php';
require_once '../../includes/navbar.php';

// Consultar categoras activas para el select del formulario
$sentenciaCategorias = $pdo->query("SELECT id, nombre FROM categorias WHERE estado = 'Activo' ORDER BY nombre ASC");
$categorias = $sentenciaCategorias->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="row mb-4 align-items-center">
    <div class="col-md-6">
        <h2 class="fw-bold mb-0 text-dark"><i class="fa-solid fa-box text-dorado me-2"></i> Gestión de Productos</h2>
        <p class="text-muted mb-0">Administra el catálogo de productos, precios, fotos y materiales.</p>
    </div>
    <div class="col-md-6 text-md-end mt-3 mt-md-0">
        <button class="btn bg-dorado fw-bold text-white px-4 shadow-sm" data-bs-toggle="modal" data-bs-target="#modalProducto" onclick="prepararFormulario('crear')">
            <i class="fa-solid fa-plus me-2"></i> Nuevo Producto
        </button>
    </div>
</div>

<!-- Tarjeta con la tabla de productos -->
<div class="card shadow-sm border-0">
    <div class="card-body p-4">
        <!-- Barra de filtros rápidos -->
        <div class="row g-2 mb-3 align-items-center">
            <div class="col-md-5 col-lg-4">
                <div class="input-group shadow-sm">
                    <span class="input-group-text bg-white text-dark fw-bold border-end-0">
                        <i class="fa-solid fa-layer-group text-dorado me-2"></i> Categoría:
                    </span>
                    <select id="filtroCategoria" class="form-select border-start-0" style="cursor: pointer;">
                        <option value="">-- Todas las Categorías --</option>
                        <?php foreach ($categorias as $cat): ?>
                            <option value="<?php echo htmlspecialchars($cat['nombre']); ?>"><?php echo htmlspecialchars($cat['nombre']); ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button class="btn btn-outline-secondary" type="button" id="btnLimpiarFiltroCat" title="Mostrar todas las categorías">
                        <i class="fa-solid fa-rotate-left"></i>
                    </button>
                </div>
            </div>
            <div class="col-md-7 col-lg-8 text-md-end text-muted small">
                <span id="txtInfoFiltro"></span>
            </div>
        </div>

        <div class="table-responsive">
            <table id="tablaProductos" class="table table-striped table-hover w-100 align-middle">
                <thead class="table-dark">
                    <tr>
                        <th width="8%">Imagen</th>
                        <th width="10%">Código</th>
                        <th width="22%">Nombre del Producto</th>
                        <th width="14%">Categoría</th>
                        <th width="12%">Material</th>
                        <th width="12%">Precio Venta</th>
                        <th width="8%">Stock</th>
                        <th width="14%" class="text-center">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <!-- Datos cargados dinámicamente vía AJAX DataTables -->
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal para Crear y Editar Producto -->
<div class="modal fade" id="modalProducto" tabindex="-1" aria-labelledby="modalProductoLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title fw-bold" id="modalProductoLabel"><span id="txtTituloModal">Nuevo</span> Producto</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="formProducto" enctype="multipart/form-data">
                <div class="modal-body p-4">
                    <input type="hidden" id="id_producto" name="id">
                    <input type="hidden" id="accion_form" name="accion" value="guardar">

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="codigo" class="form-label fw-bold">Código Interno <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="codigo" name="codigo" required placeholder="Ej. ART-001">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="codigo_barras" class="form-label fw-bold">Código de Barras</label>
                            <input type="text" class="form-control" id="codigo_barras" name="codigo_barras" placeholder="Ej. 770123456789">
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-8 mb-3">
                            <label for="nombre" class="form-label fw-bold">Nombre del Producto <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="nombre" name="nombre" required placeholder="Ej. Imagen Virgen Milagrosa 30cm">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label for="id_categoria" class="form-label fw-bold">Categoría <span class="text-danger">*</span></label>
                            <select class="form-select" id="id_categoria" name="id_categoria" required>
                                <option value="" selected disabled>Seleccionar...</option>
                                <?php foreach ($categorias as $cat): ?>
                                    <option value="<?php echo $cat['id']; ?>"><?php echo htmlspecialchars($cat['nombre']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label for="material" class="form-label fw-bold">Material <span class="text-muted fw-normal">(Opcional)</span></label>
                            <input type="text" class="form-control" id="material" name="material" list="listaMateriales" placeholder="Ej. Resina, Zamak, Cera, Madera...">
                            <datalist id="listaMateriales">
                                <option value="Resina">
                                <option value="Zamak">
                                <option value="Madera">
                                <option value="Cera">
                                <option value="Metal">
                                <option value="Vidrio">
                                <option value="Cerámica">
                                <option value="Yeso">
                                <option value="Tela">
                                <option value="Plata">
                                <option value="General">
                            </datalist>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label for="costo" class="form-label fw-bold">Precio Costo ($) <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" min="0" class="form-control" id="costo" name="costo" required placeholder="0.00">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label for="precio_venta" class="form-label fw-bold">Precio Venta ($) <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" min="0" class="form-control" id="precio_venta" name="precio_venta" required placeholder="0.00">
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="stock_actual" class="form-label fw-bold">Stock Inicial / Actual <span class="text-danger">*</span></label>
                            <input type="number" min="0" class="form-control" id="stock_actual" name="stock_actual" required value="0">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="stock_minimo" class="form-label fw-bold">Stock Mínimo</label>
                            <input type="number" min="1" class="form-control" id="stock_minimo" name="stock_minimo" value="5">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="descripcion" class="form-label fw-bold">Descripción del Producto</label>
                        <textarea class="form-control" id="descripcion" name="descripcion" rows="2" placeholder="Detalles, dimensiones, acabado del producto..."></textarea>
                    </div>

                    <!-- Foto Principal -->
                    <div class="mb-3">
                        <label for="imagen" class="form-label fw-bold">Foto Principal</label>
                        <input type="file" class="form-control" id="imagen" name="imagen" accept="image/*">
                        <small class="text-muted">Foto de portada visible en el catálogo.</small>
                    </div>

                    <div id="contenedorVistaPrevia" class="text-center mb-3 d-none">
                        <p class="mb-1 text-muted small fw-bold">Vista previa de foto principal:</p>
                        <img id="vistaPreviaImagen" src="" class="img-fluid rounded border shadow-sm" style="max-height: 120px; object-fit: contain;">
                    </div>

                    <!-- Fotos Adicionales de Galería -->
                    <div class="mb-3">
                        <label for="imagenes_galeria" class="form-label fw-bold">Fotos Adicionales (Galería)</label>
                        <input type="file" class="form-control" id="imagenes_galeria" name="imagenes_galeria[]" multiple accept="image/*">
                        <small class="text-muted">Puedes seleccionar varias fotos a la vez para mostrarlas en la galería web.</small>
                    </div>

                    <!-- Galería actual (en modo edición) -->
                    <div id="contenedorGaleriaActual" class="mb-3 d-none">
                        <p class="mb-2 text-muted small fw-bold">Fotos de galería actuales:</p>
                        <div id="listaGaleriaActual" class="d-flex flex-wrap gap-2"></div>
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

<script>
let tablaProductos;

$(document).ready(function() {
    tablaProductos = $('#tablaProductos').DataTable({
        "ajax": {
            "url": "procesar.php?accion=listar",
            "dataSrc": "data"
        },
        "columns": [
            { 
                "data": "imagen",
                "render": function(data) {
                    if (data) {
                        return '<img src="../../' + data + '" class="rounded shadow-sm" style="width: 50px; height: 50px; object-fit: contain; background: #fdfbf7; padding: 2px;">';
                    }
                    return '<span class="badge bg-light text-muted border">Sin foto</span>';
                }
            },
            { "data": "codigo" },
            { "data": "nombre" },
            { "data": "categoria" },
            { 
                "data": "material",
                "render": function(data) {
                    return data ? '<span class="badge bg-light text-dark border">' + data + '</span>' : '<span class="text-muted small">-</span>';
                }
            },
            { 
                "data": "precio_venta",
                "render": function(data) {
                    return '<b>$ ' + parseFloat(data).toLocaleString('es-CO', { minimumFractionDigits: 0, maximumFractionDigits: 2 }) + '</b>';
                }
            },
            { 
                "data": "stock_actual",
                "render": function(data, type, row) {
                    if (parseInt(data) <= parseInt(row.stock_minimo)) {
                        return '<span class="badge bg-danger fs-6">' + data + '</span>';
                    }
                    return '<span class="badge bg-success fs-6">' + data + '</span>';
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
        "order": [[1, "asc"]]
    });

    // Filtro interactivo por Categoría
    $('#filtroCategoria').on('change', function() {
        const cat = $(this).val();
        if (cat) {
            // Columna 3 es 'categoria'
            tablaProductos.column(3).search('^' + $.fn.dataTable.util.escapeRegex(cat) + '$', true, false).draw();
            $('#txtInfoFiltro').html('<i class="fa-solid fa-filter me-1 text-dorado"></i> Filtrando categoría: <strong class="text-dark">' + $('<div>').text(cat).html() + '</strong>');
        } else {
            tablaProductos.column(3).search('').draw();
            $('#txtInfoFiltro').html('');
        }
    });

    $('#btnLimpiarFiltroCat').on('click', function() {
        $('#filtroCategoria').val('').trigger('change');
    });

    // Vista previa de imagen principal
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
    $('#formProducto').on('submit', function(e) {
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
                    $('#modalProducto').modal('hide');
                    tablaProductos.ajax.reload();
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
    $('#contenedorGaleriaActual').addClass('d-none');
    $('#listaGaleriaActual').empty();
}

function prepararFormulario(tipo) {
    $('#formProducto')[0].reset();
    limpiarVistaPrevia();
    if (tipo === 'crear') {
        $('#txtTituloModal').text('Nuevo');
        $('#accion_form').val('guardar');
        $('#id_producto').val('');
        $('#codigo').prop('readonly', false);
        $('#codigo_barras').prop('readonly', false);
    } else {
        $('#txtTituloModal').text('Editar');
        $('#accion_form').val('editar');
        $('#codigo').prop('readonly', true);
        $('#codigo_barras').prop('readonly', true);
    }
}

function cargarProducto(id) {
    prepararFormulario('editar');
    $.ajax({
        url: 'procesar.php',
        type: 'GET',
        data: { accion: 'obtener', id: id },
        dataType: 'json',
        success: function(resp) {
            if (resp.status === 'success') {
                const p = resp.data;
                $('#id_producto').val(p.id);
                $('#codigo').val(p.codigo);
                $('#codigo_barras').val(p.codigo_barras);
                $('#nombre').val(p.nombre);
                $('#id_categoria').val(p.id_categoria);
                $('#material').val(p.material || 'General');
                $('#costo').val(p.costo);
                $('#precio_venta').val(p.precio_venta);
                $('#stock_actual').val(p.stock_actual);
                $('#stock_minimo').val(p.stock_minimo);
                $('#descripcion').val(p.descripcion);

                if (p.imagen) {
                    $('#vistaPreviaImagen').attr('src', '../../' + p.imagen);
                    $('#contenedorVistaPrevia').removeClass('d-none');
                }

                // Renderizar fotos de galería
                if (p.imagenes_galeria && p.imagenes_galeria.length > 0) {
                    let htmlGal = '';
                    p.imagenes_galeria.forEach(img => {
                        htmlGal += `
                            <div class="position-relative d-inline-block border rounded p-1" id="gal-img-${img.id}">
                                <img src="../../${img.ruta_imagen}" style="width: 70px; height: 70px; object-fit: contain; background: #fdfbf7; padding: 2px;" class="rounded">
                                <button type="button" class="btn btn-danger btn-sm position-absolute top-0 end-0 p-0 rounded-circle" style="width: 20px; height: 20px; font-size: 10px; line-height: 1;" onclick="eliminarFotoGaleria(${img.id})" title="Eliminar foto">
                                    &times;
                                </button>
                            </div>
                        `;
                    });
                    $('#listaGaleriaActual').html(htmlGal);
                    $('#contenedorGaleriaActual').removeClass('d-none');
                }

                $('#modalProducto').modal('show');
            } else {
                Swal.fire('Error', resp.message, 'error');
            }
        }
    });
}

function eliminarFotoGaleria(idImagen) {
    Swal.fire({
        title: '¿Eliminar foto?',
        text: 'Esta foto adicional se removerá de la galería.',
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
                data: { accion: 'eliminar_imagen_galeria', id_imagen: idImagen },
                dataType: 'json',
                success: function(res) {
                    if (res.status === 'success') {
                        $('#gal-img-' + idImagen).remove();
                        if ($('#listaGaleriaActual').children().length === 0) {
                            $('#contenedorGaleriaActual').addClass('d-none');
                        }
                    } else {
                        Swal.fire('Error', res.message, 'error');
                    }
                }
            });
        }
    });
}

function eliminarProducto(id) {
    Swal.fire({
        title: '¿Está seguro de eliminar este producto?',
        text: "El producto se marcará como Inactivo y no estará visible en la tienda ni en el inventario.",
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
                        tablaProductos.ajax.reload();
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
