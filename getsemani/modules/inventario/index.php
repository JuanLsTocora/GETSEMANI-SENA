<?php
// /modules/inventario/index.php
// Se requiere la conexión a la base de datos para cargar los productos en los selects
require_once '../../config/conexion.php';
require_once '../../includes/header.php';
require_once '../../includes/sidebar.php';
require_once '../../includes/navbar.php';

// Obtener la lista de productos activos para los selects del formulario
try {
    $sentenciaProductos = $pdo->query("SELECT id, nombre, codigo, stock_actual FROM productos WHERE estado = 'Activo' ORDER BY nombre ASC");
    $productos = $sentenciaProductos->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $productos = [];
}
?>

<div class="row mb-4 align-items-center">
    <div class="col-md-6">
        <h3 class="fw-bold text-dark"><i class="fa-solid fa-boxes-stacked text-dorado"></i> Control de Inventario</h3>
        <p class="text-muted mb-0">Registra entradas, salidas, auditorías de stock y consulta el historial completo de movimientos.</p>
    </div>
    <div class="col-md-6 text-md-end mt-3 mt-md-0">
        <div class="btn-group shadow-sm" role="group">
            <button class="btn btn-success fw-bold px-3" onclick="prepararMovimiento('Entrada')" data-bs-toggle="modal" data-bs-target="#modalMovimiento">
                <i class="fa-solid fa-circle-plus me-2"></i> Entrada
            </button>
            <button class="btn btn-danger fw-bold px-3" onclick="prepararMovimiento('Salida')" data-bs-toggle="modal" data-bs-target="#modalMovimiento">
                <i class="fa-solid fa-circle-minus me-2"></i> Salida
            </button>
            <button class="btn btn-info text-white fw-bold px-3" onclick="prepararMovimiento('Ajuste')" data-bs-toggle="modal" data-bs-target="#modalMovimiento">
                <i class="fa-solid fa-sliders me-2"></i> Ajuste
            </button>
        </div>
    </div>
</div>

<!-- Tarjeta de Filtros Avanzados -->
<div class="card shadow-sm border-0 mb-4">
    <div class="card-header bg-dark text-white py-3">
        <h6 class="mb-0 fw-bold"><i class="fa-solid fa-filter me-2 text-dorado"></i> Filtros de Búsqueda Histórica</h6>
    </div>
    <div class="card-body p-4">
        <form id="formFiltros">
            <div class="row g-3">
                <div class="col-md-3">
                    <label for="filtro_fecha_inicio" class="form-label fw-bold">Fecha Desde</label>
                    <input type="date" class="form-control" id="filtro_fecha_inicio" name="fecha_inicio">
                </div>
                <div class="col-md-3">
                    <label for="filtro_fecha_fin" class="form-label fw-bold">Fecha Hasta</label>
                    <input type="date" class="form-control" id="filtro_fecha_fin" name="fecha_fin">
                </div>
                <div class="col-md-3">
                    <label for="filtro_producto" class="form-label fw-bold">Producto</label>
                    <select class="form-select" id="filtro_producto" name="id_producto">
                        <option value="">Todos los productos...</option>
                        <?php foreach ($productos as $producto): ?>
                            <option value="<?php echo htmlspecialchars($producto['id']); ?>">
                                <?php echo htmlspecialchars($producto['nombre']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label for="filtro_movimiento" class="form-label fw-bold">Tipo Movimiento</label>
                    <select class="form-select" id="filtro_movimiento" name="tipo_movimiento">
                        <option value="">Todos los movimientos...</option>
                        <option value="Entrada">Entradas</option>
                        <option value="Salida">Salidas</option>
                        <option value="Ajuste">Ajustes</option>
                    </select>
                </div>
                <div class="col-12 text-end mt-3">
                    <button type="button" class="btn btn-secondary me-2" onclick="limpiarFiltros()">
                        <i class="fa-solid fa-arrow-rotate-left me-2"></i> Limpiar
                    </button>
                    <button type="submit" class="btn bg-dorado text-white fw-bold px-4">
                        <i class="fa-solid fa-magnifying-glass me-2"></i> Filtrar Historial
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Tabla de datos principal -->
<div class="card shadow-sm border-0">
    <div class="card-body p-4">
        <div class="table-responsive">
            <table id="tablaMovimientos" class="table table-striped table-hover w-100 align-middle">
                <thead class="table-dark">
                    <tr>
                        <th width="15%">Fecha y Hora</th>
                        <th width="20%">Producto</th>
                        <th width="12%" class="text-center">Movimiento</th>
                        <th width="10%" class="text-center">Cantidad</th>
                        <th width="10%" class="text-center">Ant. Stock</th>
                        <th width="10%" class="text-center">Nvo. Stock</th>
                        <th width="23%">Motivo / Observaciones</th>
                    </tr>
                </thead>
                <tbody>
                    <!-- Los datos se cargarán dinámicamente vía AJAX -->
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Ventana Modal Unificada de Movimiento de Inventario -->
<div class="modal fade" id="modalMovimiento" tabindex="-1" aria-labelledby="modalMovimientoLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header text-white" id="cabeceraModal">
                <h5 class="modal-title fw-bold" id="modalMovimientoLabel"><span id="txtTituloModal">Registrar</span></h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="formMovimiento">
                <div class="modal-body p-4">
                    <!-- Campo oculto para indicar el tipo de movimiento (Entrada / Salida / Ajuste) -->
                    <input type="hidden" id="tipo_movimiento" name="tipo_movimiento" value="">
                    <input type="hidden" id="accion_form" name="accion" value="registrar">

                    <div class="mb-3">
                        <label for="id_producto" class="form-label fw-bold">Seleccionar Producto <span class="text-danger">*</span></label>
                        <select class="form-select" id="id_producto" name="id_producto" required onchange="cargarStockActual(this.value)">
                            <option value="" selected disabled>Seleccione un producto...</option>
                            <?php foreach ($productos as $producto): ?>
                                <option value="<?php echo htmlspecialchars($producto['id']); ?>">
                                    <?php echo htmlspecialchars($producto['nombre']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Indicador visual del stock actual del producto en sistema -->
                    <div id="contenedorInfoStock" class="alert alert-secondary d-none py-2 px-3 mb-3">
                        <small class="fw-bold"><i class="fa-solid fa-cubes me-1"></i> Stock actual en sistema: <span id="lblStockActual" class="badge bg-dark ms-1">0</span> unidades.</small>
                    </div>

                    <div class="mb-3">
                        <label for="cantidad" class="form-label fw-bold" id="lblCantidad">Cantidad <span class="text-danger">*</span></label>
                        <input type="number" class="form-control" id="cantidad" name="cantidad" min="0" required placeholder="Ingrese un número entero">
                        <div class="form-text text-muted" id="txtAyudaCantidad">Indique la cantidad del movimiento.</div>
                    </div>

                    <div class="mb-3">
                        <label for="motivo" class="form-label fw-bold">Motivo del Movimiento <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="motivo" name="motivo" required placeholder="Ej. Compra de mercancía, Inventario físico">
                    </div>

                    <div class="mb-3">
                        <label for="observaciones" class="form-label fw-bold">Observaciones (Opcional)</label>
                        <textarea class="form-control" id="observaciones" name="observaciones" rows="2" placeholder="Detalles específicos adicionales..."></textarea>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn text-white fw-bold" id="btnEnviarForm">Confirmar Registro</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once '../../includes/footer.php'; ?>

<!-- Script de interacción del Módulo de Inventario -->
<script>
let tablaMovimientos;

$(document).ready(function() {
    // Inicializar DataTables con carga AJAX
    tablaMovimientos = $('#tablaMovimientos').DataTable({
        "ajax": {
            "url": "procesar.php?accion=listar",
            "dataSrc": "data",
            // Función para pasar filtros de búsqueda en la petición AJAX
            "data": function(d) {
                d.fecha_inicio = $('#filtro_fecha_inicio').val();
                d.fecha_fin = $('#filtro_fecha_fin').val();
                d.id_producto = $('#filtro_producto').val();
                d.tipo_movimiento = $('#filtro_movimiento').val();
            }
        },
        "columns": [
            { 
                "data": "created_at",
                "render": function(data) {
                    // Formatear fecha y hora de creación legible
                    const fecha = new Date(data);
                    return fecha.toLocaleString('es-CO', { year: 'numeric', month: '2-digit', day: '2-digit', hour: '2-digit', minute: '2-digit', second: '2-digit' });
                }
            },
            { "data": "nombre_producto" },
            { 
                "data": "tipo_movimiento",
                "className": "text-center",
                "render": function(data) {
                    // Diseñar badges de color según el tipo de movimiento
                    if (data === 'Entrada') {
                        return `<span class="badge bg-success px-3 py-2 w-75"><i class="fa-solid fa-circle-chevron-up me-1"></i> Entrada</span>`;
                    } else if (data === 'Salida') {
                        return `<span class="badge bg-danger px-3 py-2 w-75"><i class="fa-solid fa-circle-chevron-down me-1"></i> Salida</span>`;
                    } else if (data === 'Ajuste') {
                        return `<span class="badge bg-info text-white px-3 py-2 w-75"><i class="fa-solid fa-sliders me-1"></i> Ajuste</span>`;
                    }
                    return data;
                }
            },
            { 
                "data": "cantidad",
                "className": "text-center",
                "render": function(data) {
                    return `<strong class="text-dark">${data}</strong>`;
                }
            },
            { 
                "data": "stock_anterior",
                "className": "text-center"
            },
            { 
                "data": "stock_nuevo",
                "className": "text-center",
                "render": function(data) {
                    return `<span class="fw-bold">${data}</span>`;
                }
            },
            { 
                "data": null,
                "render": function(data, type, row) {
                    const motivoHtml = `<div><strong>${row.motivo}</strong></div>`;
                    const observacionesHtml = row.observaciones ? `<small class="text-muted">${row.observaciones}</small>` : `<small class="text-muted-italic text-muted"><i>Sin observaciones</i></small>`;
                    return motivoHtml + observacionesHtml;
                }
            }
        ],
        "language": {
            "url": "https://cdn.datatables.net/plug-ins/1.13.6/i18n/es-ES.json"
        },
        "order": [[0, "desc"]] // Ordenar por fecha decreciente por defecto
    });

    // Envío del formulario de filtros
    $('#formFiltros').on('submit', function(e) {
        e.preventDefault();
        tablaMovimientos.ajax.reload();
    });

    // Envío del formulario de registro de movimiento
    $('#formMovimiento').on('submit', function(e) {
        e.preventDefault();

        $.ajax({
            url: 'procesar.php',
            type: 'POST',
            data: $(this).serialize(),
            dataType: 'json',
            success: function(respuesta) {
                if (respuesta.status === 'success') {
                    $('#modalMovimiento').modal('hide');
                    // Recargar tabla de movimientos
                    tablaMovimientos.ajax.reload();
                    // Refrescar página para recargar stock inicial en los formularios
                    setTimeout(function() {
                        location.reload();
                    }, 1200);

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
                Swal.fire('Error', 'Ocurrió un error inesperado al procesar la solicitud.', 'error');
            }
        });
    });
});

// Limpiar filtros del formulario de búsqueda y refrescar tabla
function limpiarFiltros() {
    $('#formFiltros')[0].reset();
    tablaMovimientos.ajax.reload();
}

// Configura la modal dinámicamente según el tipo de movimiento elegido
function prepararMovimiento(tipo) {
    $('#formMovimiento')[0].reset();
    $('#tipo_movimiento').val(tipo);
    $('#contenedorInfoStock').addClass('d-none');

    // Cambiar estilos y títulos según el tipo de movimiento para dar feedback claro al usuario
    if (tipo === 'Entrada') {
        $('#cabeceraModal').removeClass('bg-danger bg-info').addClass('bg-success');
        $('#btnEnviarForm').removeClass('btn-danger btn-info').addClass('btn-success');
        $('#txtTituloModal').text('Registrar Entrada de Stock');
        $('#lblCantidad').html('Cantidad a Ingresar <span class="text-danger">*</span>');
        $('#txtAyudaCantidad').text('Indique cuántas unidades de este producto ingresarán al almacén.');
        $('#cantidad').attr('min', '1').val('');
    } else if (tipo === 'Salida') {
        $('#cabeceraModal').removeClass('bg-success bg-info').addClass('bg-danger');
        $('#btnEnviarForm').removeClass('btn-success btn-info').addClass('btn-danger');
        $('#txtTituloModal').text('Registrar Salida de Stock');
        $('#lblCantidad').html('Cantidad a Retirar <span class="text-danger">*</span>');
        $('#txtAyudaCantidad').text('Indique cuántas unidades de este producto se retirarán del almacén.');
        $('#cantidad').attr('min', '1').val('');
    } else if (tipo === 'Ajuste') {
        $('#cabeceraModal').removeClass('bg-success bg-danger').addClass('bg-info');
        $('#btnEnviarForm').removeClass('bg-success bg-danger').addClass('btn-info');
        $('#txtTituloModal').text('Ajuste de Stock (Auditoría)');
        $('#lblCantidad').html('Stock Real en Estantería (Nuevo Stock) <span class="text-danger">*</span>');
        $('#txtAyudaCantidad').text('Indique la cantidad exacta del stock físico contado en estantería.');
        $('#cantidad').attr('min', '0').val('');
    }
}

// Consulta el stock en tiempo real del producto seleccionado
function cargarStockActual(idProducto) {
    if (!idProducto) {
        $('#contenedorInfoStock').addClass('d-none');
        return;
    }

    $.ajax({
        url: 'procesar.php',
        type: 'GET',
        data: { accion: 'obtener_stock', id: idProducto },
        dataType: 'json',
        success: function(respuesta) {
            if (respuesta.status === 'success') {
                $('#lblStockActual').text(respuesta.data.stock_actual);
                $('#contenedorInfoStock').removeClass('d-none');
            } else {
                $('#contenedorInfoStock').addClass('d-none');
            }
        },
        error: function() {
            $('#contenedorInfoStock').addClass('d-none');
        }
    });
}
</script>