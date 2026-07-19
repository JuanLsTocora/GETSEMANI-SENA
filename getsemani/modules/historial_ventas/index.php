<?php
// /modules/historial_ventas/index.php
// Se requiere el archivo de conexión y cabeceras
require_once '../../config/conexion.php';
require_once '../../includes/header.php';
require_once '../../includes/sidebar.php';
require_once '../../includes/navbar.php';
?>

<div class="row mb-4 align-items-center">
    <div class="col-md-6">
        <h3 class="fw-bold text-dark"><i class="fa-solid fa-receipt text-dorado"></i> Historial de Ventas</h3>
        <p class="text-muted mb-0">Consulte las transacciones facturadas en el sistema, vea su desglose y realice anulaciones de forma segura.</p>
    </div>
</div>

<!-- Tarjeta de Filtros por Fecha -->
<div class="card shadow-sm border-0 mb-4">
    <div class="card-body p-4">
        <form id="formFiltros">
            <div class="row g-3 align-items-end">
                <div class="col-md-4">
                    <label for="fecha_inicio" class="form-label fw-bold">Fecha Inicio</label>
                    <input type="date" class="form-control" id="fecha_inicio" name="fecha_inicio">
                </div>
                <div class="col-md-4">
                    <label for="fecha_fin" class="form-label fw-bold">Fecha Fin</label>
                    <input type="date" class="form-control" id="fecha_fin" name="fecha_fin">
                </div>
                <div class="col-md-4 text-md-end">
                    <button type="button" class="btn btn-secondary me-2 px-3" onclick="limpiarFiltros()">
                        <i class="fa-solid fa-arrow-rotate-left me-2"></i> Limpiar
                    </button>
                    <button type="submit" class="btn bg-dorado text-white fw-bold px-4">
                        <i class="fa-solid fa-magnifying-glass me-2"></i> Filtrar Ventas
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
            <table id="tablaVentas" class="table table-striped table-hover w-100 align-middle">
                <thead class="table-dark">
                    <tr>
                        <th width="15%">Folio / Venta</th>
                        <th width="20%">Fecha y Hora</th>
                        <th width="15%">Método Pago</th>
                        <th width="18%" class="text-end">Total Facturado</th>
                        <th width="12%" class="text-center">Estado</th>
                        <th width="20%" class="text-center">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <!-- Los datos se cargarán dinámicamente vía AJAX -->
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Ventana Modal de Detalle de Venta -->
<div class="modal fade" id="modalDetalleVenta" tabindex="-1" aria-labelledby="modalDetalleVentaLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title fw-bold" id="modalDetalleVentaLabel">Detalle de Venta</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <!-- Información de Cabecera en el Modal -->
                <div class="row mb-3 pb-3 border-bottom text-muted">
                    <div class="col-6">
                        <strong>Nro. de Factura:</strong> <span id="lblModalNumeroVenta" class="text-dark fw-bold"></span>
                    </div>
                    <div class="col-6 text-end">
                        <strong>Fecha:</strong> <span id="lblModalFecha" class="text-dark"></span>
                    </div>
                </div>

                <!-- Tabla de Artículos Comprados (MODIFICADA PARA INCLUIR ESPACIO DE IMAGEN) -->
                <div class="table-responsive">
                    <table class="table table-bordered table-hover align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>Imagen / Artículo</th>
                                <th width="15%" class="text-center">Cantidad</th>
                                <th width="22%" class="text-end">Precio Unitario</th>
                                <th width="23%" class="text-end">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody id="cuerpoDetalleVenta">
                            <!-- Inyección dinámica de filas -->
                        </tbody>
                        <tfoot>
                            <tr class="fw-bold bg-light">
                                <td colspan="3" class="text-end">Total Facturado:</td>
                                <td class="text-end text-dark" id="lblModalTotal" style="font-size: 1.1rem;">$0</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <!-- Observaciones del Modal -->
                <div id="contenedorModalObservaciones" class="mt-3 p-3 bg-light rounded d-none">
                    <small class="fw-bold d-block text-muted mb-1"><i class="fa-solid fa-comment-dots me-1"></i> Observaciones:</small>
                    <span id="lblModalObservaciones" class="text-dark small"></span>
                </div>
            </div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar Detalle</button>
            </div>
        </div>
    </div>
</div>

<?php require_once '../../includes/footer.php'; ?>

<!-- Script de interacción de Historial de Ventas -->
<script>
let tablaVentas;

// Formateador de pesos colombianos (COP)
const formateadorCOP = new Intl.NumberFormat('es-CO', {
    style: 'currency',
    currency: 'COP',
    minimumFractionDigits: 0
});

$(document).ready(function() {
    // Inicializar DataTables con filtros de fecha
    tablaVentas = $('#tablaVentas').DataTable({
        "ajax": {
            "url": "procesar.php?accion=listar_ventas",
            "dataSrc": "data",
            "data": function(d) {
                d.fecha_inicio = $('#fecha_inicio').val();
                d.fecha_fin = $('#fecha_fin').val();
            }
        },
        "columns": [
            { 
                "data": "numero_venta",
                "className": "fw-bold text-dark"
            },
            { 
                "data": "created_at",
                "render": function(data) {
                    const fecha = new Date(data);
                    return fecha.toLocaleString('es-CO', { year: 'numeric', month: '2-digit', day: '2-digit', hour: '2-digit', minute: '2-digit', second: '2-digit' });
                }
            },
            { "data": "metodo_pago" },
            { 
                "data": "total",
                "className": "text-end fw-bold",
                "render": function(data) {
                    return formateadorCOP.format(data);
                }
            },
            { 
                "data": "estado",
                "className": "text-center",
                "render": function(data) {
                    if (data === 'Activo') {
                        return `<span class="badge bg-success px-3 py-2 w-75"><i class="fa-solid fa-circle-check me-1"></i> Activo</span>`;
                    } else {
                        return `<span class="badge bg-danger px-3 py-2 w-75"><i class="fa-solid fa-ban me-1"></i> Anulado</span>`;
                    }
                }
            },
            { 
                "data": null,
                "className": "text-center",
                "orderable": false,
                "render": function(data, type, row) {
                    const botonAnular = row.estado === 'Anulado'
                        ? `<button class="btn btn-sm btn-outline-secondary rounded" disabled title="Venta ya anulada"><i class="fa-solid fa-ban"></i></button>`
                        : `<button class="btn btn-sm btn-outline-danger rounded" onclick="confirmarAnulacion(${row.id}, '${row.numero_venta}')" title="Anular Venta"><i class="fa-solid fa-ban"></i></button>`;

                    return `
                        <div class="btn-group" role="group">
                            <button class="btn btn-sm btn-outline-dark me-1 rounded" onclick="verDetalleVenta(${row.id}, '${row.numero_venta}', '${row.created_at}', ${row.total}, '${row.observaciones || ''}')" title="Ver Detalle">
                                <i class="fa-solid fa-eye"></i>
                            </button>
                            ${botonAnular}
                        </div>
                    `;
                }
            }
        ],
        "language": {
            "url": "https://cdn.datatables.net/plug-ins/1.13.6/i18n/es-ES.json"
        },
        "order": [[0, "desc"]] // Listar ventas más recientes primero
    });

    // Envío del formulario de filtros
    $('#formFiltros').on('submit', function(e) {
        e.preventDefault();
        tablaVentas.ajax.reload();
    });
});

// Limpiar filtros del buscador
function limpiarFiltros() {
    $('#formFiltros')[0].reset();
    tablaVentas.ajax.reload();
}

// Cargar y mostrar modal con el detalle (MODIFICADO PARA RENDERIZAR IMÁGENES)
function verDetalleVenta(idVenta, numeroVenta, fecha, total, observaciones) {
    $('#lblModalNumeroVenta').text(numeroVenta);
    
    const fechaObj = new Date(fecha);
    $('#lblModalFecha').text(fechaObj.toLocaleString('es-CO'));
    
    $('#lblModalTotal').text(formateadorCOP.format(total));

    // Cargar observaciones
    if (observaciones && observaciones.trim().length > 0) {
        $('#lblModalObservaciones').text(observaciones);
        $('#contenedorModalObservaciones').removeClass('d-none');
    } else {
        $('#lblModalObservaciones').text('');
        $('#contenedorModalObservaciones').addClass('d-none');
    }

    const cuerpo = $('#cuerpoDetalleVenta');
    cuerpo.html('<tr><td colspan="4" class="text-center py-4"><div class="spinner-border text-dark" role="status"><span class="visually-hidden">Cargando...</span></div></td></tr>');

    // Petición AJAX para obtener el detalle de la venta
    $.ajax({
        url: 'procesar.php',
        type: 'GET',
        data: { accion: 'ver_detalle', id_venta: idVenta },
        dataType: 'json',
        success: function(respuesta) {
            if (respuesta.status === 'success') {
                cuerpo.empty();
                if (respuesta.data.length === 0) {
                    cuerpo.html('<tr><td colspan="4" class="text-center text-muted">No se encontraron artículos en esta venta.</td></tr>');
                    return;
                }
                
                respuesta.data.forEach(item => {
                    // Determinar la ruta de la imagen o usar un placeholder si no existe
                    const rutaImagen = item.imagen ? `../../${item.imagen}` : '../../assets/img/no-image.png';

                    cuerpo.append(`
                        <tr>
                            <td>
                                <div class="d-flex align-items-center">
                                    <div class="me-3" style="width: 50px; height: 50px; flex-shrink: 0;">
                                        <img src="${rutaImagen}" 
                                             alt="${item.nombre_producto}" 
                                             class="img-thumbnail rounded shadow-sm" 
                                             style="width: 100%; height: 100%; object-fit: cover;"
                                             onerror="this.src='../../assets/img/no-image.png';">
                                    </div>
                                    <div>
                                        <span class="text-dark fw-bold d-block">${item.nombre_producto}</span>
                                        <span style="font-size: 0.75rem;" class="text-muted">Código: ${item.codigo_producto}</span>
                                    </div>
                                </div>
                            </td>
                            <td class="text-center align-middle">${item.cantidad}</td>
                            <td class="text-end align-middle">${formateadorCOP.format(item.precio_unitario)}</td>
                            <td class="text-end fw-bold text-dark align-middle">${formateadorCOP.format(item.subtotal)}</td>
                        </tr>
                    `);
                });
                $('#modalDetalleVenta').modal('show');
            } else {
                Swal.fire('Error', respuesta.message, 'error');
            }
        },
        error: function() {
            Swal.fire('Error', 'No se pudo cargar el desglose de artículos.', 'error');
        }
    });
}

// Alerta Swal de confirmación de anulación
function confirmarAnulacion(idVenta, numeroVenta) {
    Swal.fire({
        title: `¿Anular la venta ${numeroVenta}?`,
        text: "Esta acción devolverá las unidades de los productos al stock del inventario y marcará la factura como anulada de forma definitiva.",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#dc3545',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'Sí, anular venta',
        cancelButtonText: 'Cancelar'
    }).then((result) => {
        if (result.isConfirmed) {
            ejecutarAnulacionBackend(idVenta);
        }
    });
}

// Enviar petición de anulación al backend procesar.php
function ejecutarAnulacionBackend(idVenta) {
    $.ajax({
        url: 'procesar.php',
        type: 'POST',
        data: { accion: 'anular_venta', id_venta: idVenta },
        dataType: 'json',
        success: function(respuesta) {
            if (respuesta.status === 'success') {
                tablaVentas.ajax.reload();
                Swal.fire({
                    icon: 'success',
                    title: '¡Venta Anulada!',
                    text: respuesta.message,
                    confirmButtonColor: '#d4af37'
                });
            } else {
                Swal.fire({
                    icon: 'error',
                    title: 'Error al Anular',
                    text: respuesta.message
                });
            }
        },
        error: function() {
            Swal.fire('Error', 'Ocurrió un error inesperado al procesar la anulación en el servidor.', 'error');
        }
    });
}
</script>