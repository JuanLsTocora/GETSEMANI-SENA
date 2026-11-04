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
                        <th width="14%">Folio / Venta</th>
                        <th width="16%">Fecha y Hora</th>
                        <th width="12%">Método Pago</th>
                        <th width="15%" class="text-end">Total Facturado</th>
                        <th width="10%" class="text-center">Venta</th>
                        <th width="15%" class="text-center">Estado Pago</th>
                        <th width="18%" class="text-center">Acciones</th>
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
            <div class="modal-footer bg-light d-flex justify-content-between">
                <button type="button" class="btn btn-success" id="btnImprimirModalDetalle" onclick="imprimirTicketActual()">
                    <i class="fa-solid fa-print me-1"></i> Imprimir Ticket
                </button>
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar Detalle</button>
            </div>
        </div>
    </div>
</div>


<!-- Ventana Modal de Gestionar Pago / Comprobante -->
<div class="modal fade" id="modalGestionPago" tabindex="-1" aria-labelledby="modalGestionPagoLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title fw-bold" id="modalGestionPagoLabel"><i class="fa-solid fa-receipt text-dorado me-2"></i> Gestión y Verificación de Pago</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <input type="hidden" id="pagoIdVenta" value="">
                <input type="hidden" id="pagoNumeroVenta" value="">

                <div class="row g-3 mb-4 pb-3 border-bottom">
                    <div class="col-md-4">
                        <small class="text-muted d-block fw-semibold">Número de Pedido</small>
                        <span id="pagoLblNumero" class="fw-bold fs-6 text-dark"></span>
                    </div>
                    <div class="col-md-4">
                        <small class="text-muted d-block fw-semibold">Total a Cobrar</small>
                        <span id="pagoLblTotal" class="fw-bold fs-6 text-success"></span>
                    </div>
                    <div class="col-md-4">
                        <small class="text-muted d-block fw-semibold">Método Seleccionado</small>
                        <span id="pagoLblMetodo" class="badge bg-light text-dark border fs-6"></span>
                    </div>
                </div>

                <div class="row g-3 mb-4">
                    <div class="col-md-6">
                        <small class="text-muted d-block fw-semibold">Estado Actual del Pago</small>
                        <div id="pagoBadgeEstado" class="mt-1"></div>
                    </div>
                    <div class="col-md-6">
                        <small class="text-muted d-block fw-semibold">Datos del Cliente</small>
                        <div id="pagoDatosCliente" class="small text-muted mt-1"></div>
                    </div>
                </div>

                <!-- Zona de Comprobante -->
                <div class="card border mb-3 bg-light">
                    <div class="card-body">
                        <h6 class="fw-bold text-dark mb-3"><i class="fa-solid fa-image text-dorado me-2"></i> Comprobante Adjunto por el Cliente</h6>
                        <div id="contenedorComprobante" class="text-center py-3">
                            <!-- Inyección dinámica -->
                        </div>
                    </div>
                </div>

                <!-- Campo de notas / motivo -->
                <div class="mb-3">
                    <label for="txtNotasPago" class="form-label fw-bold small text-muted">Notas de Verificación / Observación (Opcional):</label>
                    <input type="text" class="form-control" id="txtNotasPago" placeholder="Ej: Verificado en App Nequi / Comprobante aprobado">
                </div>
            </div>
            <div class="modal-footer bg-light d-flex justify-content-between">
                <div>
                    <button type="button" class="btn btn-outline-danger" id="btnRechazarPago" onclick="accionRechazarPago()">
                        <i class="fa-solid fa-circle-xmark me-1"></i> Rechazar Comprobante
                    </button>
                </div>
                <div>
                    <button type="button" class="btn btn-secondary me-2" data-bs-dismiss="modal">Cerrar</button>
                    <button type="button" class="btn btn-success fw-bold px-4" id="btnConfirmarPago" onclick="accionConfirmarPago()">
                        <i class="fa-solid fa-circle-check me-1"></i> Confirmar Pago
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>
<?php require_once '../../includes/footer.php'; ?>

<!-- Script de interacción de Historial de Ventas -->
<script>
let tablaVentas;
let idVentaActualModal = null;

function imprimirTicketVenta(idVenta) {
    const url = `../punto_venta/ticket.php?id=${idVenta}&autoprint=1`;
    window.open(url, '_blank', 'width=420,height=650,top=100,left=200,scrollbars=yes,status=no,toolbar=no');
}

function imprimirTicketActual() {
    if (idVentaActualModal) {
        imprimirTicketVenta(idVentaActualModal);
    }
}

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
                        return `<span class="badge bg-success px-2 py-1"><i class="fa-solid fa-circle-check me-1"></i> Activo</span>`;
                    } else {
                        return `<span class="badge bg-danger px-2 py-1"><i class="fa-solid fa-ban me-1"></i> Anulado</span>`;
                    }
                }
            },
            { 
                "data": "estado_pago",
                "className": "text-center",
                "render": function(data, type, row) {
                    const st = data || 'Pendiente';
                    if (st === 'Pagado') {
                        return `<span class="badge bg-success px-2 py-1"><i class="fa-solid fa-circle-check me-1"></i> Pagado</span>`;
                    } else if (st === 'Comprobante_Enviado') {
                        return `<span class="badge bg-info text-dark px-2 py-1 fw-bold" style="cursor: pointer;" onclick="abrirModalPago(${row.id})" title="Clic para revisar comprobante"><i class="fa-solid fa-file-invoice-dollar me-1"></i> Comprobante Adjunto</span>`;
                    } else if (st === 'Rechazado') {
                        return `<span class="badge bg-danger px-2 py-1"><i class="fa-solid fa-circle-xmark me-1"></i> Rechazado</span>`;
                    } else {
                        if (row.numero_venta && row.numero_venta.startsWith('WEB-')) {
                            return `<span class="badge bg-warning text-dark px-2 py-1"><i class="fa-solid fa-clock me-1"></i> Por Pagar</span>`;
                        }
                        return `<span class="badge bg-secondary px-2 py-1"><i class="fa-solid fa-check me-1"></i> POS</span>`;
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

                    let botonPago = '';
                    if (row.numero_venta && row.numero_venta.startsWith('WEB-')) {
                        const esComprobante = (row.estado_pago === 'Comprobante_Enviado');
                        const esPagado = (row.estado_pago === 'Pagado');
                        const claseBtn = esPagado ? 'btn-outline-success' : (esComprobante ? 'btn-primary' : 'btn-outline-warning');
                        const tituloBtn = esPagado ? 'Ver Pago Confirmado' : (esComprobante ? 'Revisar Comprobante' : 'Gestionar Pago');
                        botonPago = `<button class="btn btn-sm ${claseBtn} me-1 rounded" onclick="abrirModalPago(${row.id})" title="${tituloBtn}"><i class="fa-solid fa-money-bill-transfer"></i></button>`;
                    }

                    return `
                        <div class="btn-group" role="group">
                            <button class="btn btn-sm btn-outline-dark me-1 rounded" onclick="verDetalleVenta(${row.id}, '${row.numero_venta}', '${row.created_at}', ${row.total}, '${row.observaciones || ''}')" title="Ver Detalle">
                                <i class="fa-solid fa-eye"></i>
                            </button>
                            <button class="btn btn-sm btn-outline-success me-1 rounded" onclick="imprimirTicketVenta(${row.id})" title="Imprimir Ticket Térmico">
                                <i class="fa-solid fa-print"></i>
                            </button>
                            ${botonPago}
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
    idVentaActualModal = idVenta;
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

// =================== GESTIÓN DE PAGOS WEB ===================
let ventaActualPago = null;

function abrirModalPago(idVenta) {
    const filas = tablaVentas.rows().data().toArray();
    const venta = filas.find(v => v.id == idVenta);
    if (!venta) return;

    ventaActualPago = venta;
    $('#pagoIdVenta').val(venta.id);
    $('#pagoNumeroVenta').val(venta.numero_venta);
    $('#pagoLblNumero').text(venta.numero_venta);
    $('#pagoLblTotal').text(formateadorCOP.format(venta.total));
    $('#pagoLblMetodo').text(venta.metodo_pago || 'No especificado');
    $('#txtNotasPago').val(venta.notas_pago || '');

    // Badge estado
    let badgeHtml = '';
    const st = venta.estado_pago || 'Pendiente';
    if (st === 'Pagado') {
        badgeHtml = `<span class="badge bg-success fs-6"><i class="fa-solid fa-circle-check me-1"></i> Pagado (Confirmado)</span>`;
    } else if (st === 'Comprobante_Enviado') {
        badgeHtml = `<span class="badge bg-info text-dark fs-6"><i class="fa-solid fa-file-invoice-dollar me-1"></i> Comprobante Adjunto (Por Verificar)</span>`;
    } else if (st === 'Rechazado') {
        badgeHtml = `<span class="badge bg-danger fs-6"><i class="fa-solid fa-circle-xmark me-1"></i> Rechazado</span>`;
    } else {
        badgeHtml = `<span class="badge bg-warning text-dark fs-6"><i class="fa-solid fa-clock me-1"></i> Pendiente de Pago</span>`;
    }
    $('#pagoBadgeEstado').html(badgeHtml);

    // Parse cliente info
    let clienteTexto = 'No hay datos de cliente disponibles.';
    if (venta.observaciones) {
        clienteTexto = venta.observaciones.replace(/ \| /g, '<br>');
    }
    $('#pagoDatosCliente').html(clienteTexto);

    // Comprobante
    const contComp = $('#contenedorComprobante');
    if (venta.comprobante_pago) {
        const urlComp = `../../${venta.comprobante_pago}`;
        const esPdf = venta.comprobante_pago.toLowerCase().endsWith('.pdf');
        if (esPdf) {
            contComp.html(`
                <div class="p-3">
                    <i class="fa-solid fa-file-pdf fa-3x text-danger mb-2"></i>
                    <p class="mb-2 fw-bold text-dark">Comprobante en formato PDF</p>
                    <a href="${urlComp}" target="_blank" class="btn btn-primary btn-sm">
                        <i class="fa-solid fa-arrow-up-right-from-square me-1"></i> Abrir PDF en pestaña nueva
                    </a>
                </div>
            `);
        } else {
            contComp.html(`
                <a href="${urlComp}" target="_blank" title="Clic para ampliar en pestaña nueva">
                    <img src="${urlComp}" alt="Comprobante de Pago" class="img-fluid rounded border shadow-sm" style="max-height: 380px; object-fit: contain;">
                </a>
                <div class="mt-2">
                    <a href="${urlComp}" target="_blank" class="btn btn-outline-dark btn-sm">
                        <i class="fa-solid fa-magnifying-glass-plus me-1"></i> Ver tamaño completo
                    </a>
                </div>
            `);
        }
    } else {
        contComp.html(`
            <div class="text-muted py-3">
                <i class="fa-regular fa-clock fa-2x mb-2 text-warning d-block"></i>
                <span>El cliente no ha subido comprobante para este pedido todavía.</span>
            </div>
        `);
    }

    // Adaptar botón de rechazo según si hay comprobante o no
    const tieneComprobante = !!venta.comprobante_pago;
    if (tieneComprobante) {
        $('#btnRechazarPago').html('<i class="fa-solid fa-circle-xmark me-1"></i> Rechazar Comprobante');
    } else {
        $('#btnRechazarPago').html('<i class="fa-solid fa-circle-xmark me-1"></i> Rechazar Pedido');
    }

    // Botones según estado
    if (st === 'Pagado') {
        $('#btnConfirmarPago').prop('disabled', true).html('<i class="fa-solid fa-check me-1"></i> Ya Aprobado');
        $('#btnRechazarPago').prop('disabled', false);
    } else if (st === 'Rechazado') {
        $('#btnRechazarPago').prop('disabled', true).html('<i class="fa-solid fa-ban me-1"></i> Ya Rechazado');
        $('#btnConfirmarPago').prop('disabled', false).html('<i class="fa-solid fa-circle-check me-1"></i> Confirmar Pago');
    } else {
        $('#btnConfirmarPago').prop('disabled', false).html('<i class="fa-solid fa-circle-check me-1"></i> Confirmar Pago');
        $('#btnRechazarPago').prop('disabled', false);
    }

    $('#modalGestionPago').modal('show');
}

function accionConfirmarPago() {
    if (!ventaActualPago) return;

    Swal.fire({
        title: `¿Confirmar pago del pedido ${ventaActualPago.numero_venta}?`,
        text: "Se marcará el pedido como PAGADO y se notificará automáticamente al cliente por correo electrónico.",
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#198754',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'Sí, confirmar y notificar',
        cancelButtonText: 'Cancelar'
    }).then(res => {
        if (!res.isConfirmed) return;

        Swal.fire({
            title: 'Confirmando pago...',
            text: 'Actualizando estado y enviando notificación',
            allowOutsideClick: false,
            didOpen: () => { Swal.showLoading(); }
        });

        const notas = $('#txtNotasPago').val();

        $.ajax({
            url: 'procesar.php',
            type: 'POST',
            data: {
                accion: 'confirmar_pago',
                id_venta: ventaActualPago.id,
                notas_pago: notas
            },
            dataType: 'json',
            success: function(resp) {
                if (resp.status === 'success') {
                    $('#modalGestionPago').modal('hide');
                    tablaVentas.ajax.reload();
                    Swal.fire({
                        icon: 'success',
                        title: '¡Pago Confirmado!',
                        text: resp.message,
                        confirmButtonColor: '#198754'
                    });
                } else {
                    Swal.fire('Error', resp.message || 'No se pudo confirmar el pago.', 'error');
                }
            },
            error: function(xhr) {
                Swal.fire('Error', 'Error de comunicación con el servidor al confirmar el pago.', 'error');
            }
        });
    });
}

function accionRechazarPago() {
    if (!ventaActualPago) return;

    const tieneComprobante = !!ventaActualPago.comprobante_pago;
    const notaPrevia = $('#txtNotasPago').val().trim();
    const titulo = tieneComprobante 
        ? `¿Rechazar comprobante del pedido ${ventaActualPago.numero_venta}?`
        : `¿Rechazar el pedido ${ventaActualPago.numero_venta}?`;
    const placeholder = tieneComprobante
        ? 'Ej: El valor transferido no coincide / Comprobante ilegible'
        : 'Ej: Cliente no realizó la transferencia / Pedido cancelado';

    Swal.fire({
        title: titulo,
        input: 'text',
        inputValue: notaPrevia,
        inputLabel: 'Motivo del rechazo / cancelación:',
        inputPlaceholder: placeholder,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#dc3545',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'Sí, rechazar',
        cancelButtonText: 'Cancelar'
    }).then(res => {
        if (!res.isConfirmed) return;

        const motivo = (res.value && res.value.trim().length > 0) ? res.value.trim() : (notaPrevia || 'Comprobante no válido o pago no recibido');

        $.ajax({
            url: 'procesar.php',
            type: 'POST',
            data: {
                accion: 'rechazar_pago',
                id_venta: ventaActualPago.id,
                motivo: motivo
            },
            dataType: 'json',
            success: function(resp) {
                if (resp.status === 'success') {
                    $('#modalGestionPago').modal('hide');
                    tablaVentas.ajax.reload();
                    Swal.fire({
                        icon: 'info',
                        title: 'Comprobante Rechazado',
                        text: resp.message,
                        confirmButtonColor: '#dc3545'
                    });
                } else {
                    Swal.fire('Error', resp.message || 'No se pudo rechazar.', 'error');
                }
            },
            error: function() {
                Swal.fire('Error', 'Error de comunicación con el servidor.', 'error');
            }
        });
    });
}
</script>