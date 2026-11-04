<?php
// /modules/punto_venta/index.php
// Se requiere el archivo de conexión y cabeceras
require_once '../../config/conexion.php';
require_once '../../includes/header.php';
require_once '../../includes/sidebar.php';
require_once '../../includes/navbar.php';
?>

<div class="row mb-4 align-items-center">
    <div class="col-md-6">
        <h3 class="fw-bold text-dark"><i class="fa-solid fa-cash-register text-dorado"></i> Terminal Punto de Venta (POS)</h3>
        <p class="text-muted mb-0">Busca productos, agrégalos al carrito y factura compras físicas al instante.</p>
    </div>
</div>

<!-- Estructura de Pantalla Dividida (Estilo POS Profesional) -->
<div class="row g-4">
    <!-- Columna Izquierda: Buscador de Productos -->
    <div class="col-lg-6">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-header bg-dark text-white py-3">
                <h6 class="mb-0 fw-bold"><i class="fa-solid fa-magnifying-glass me-2 text-dorado"></i> Búsqueda de Productos</h6>
            </div>
            <div class="card-body p-4 d-flex flex-column">
                <!-- Input de búsqueda en tiempo real -->
                <div class="mb-4">
                    <div class="input-group">
                        <span class="input-group-text bg-light border-end-0"><i class="fa-solid fa-search text-muted"></i></span>
                        <input type="text" class="form-control border-start-0 ps-0" id="inputBuscar" placeholder="Escriba el nombre o código del producto..." autocomplete="off">
                    </div>
                    <div class="form-text text-muted">La búsqueda se realiza en tiempo real a medida que escribe.</div>
                </div>

                <!-- Contenedor para mostrar resultados de búsqueda -->
                <div class="flex-grow-1 overflow-auto" style="max-height: 480px; min-height: 300px;" id="contenedorResultados">
                    <div class="text-center text-muted my-5">
                        <i class="fa-solid fa-box-open fa-3x mb-3 text-light"></i>
                        <p class="mb-0">Ingrese un término en el buscador para ver coincidencias.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Columna Derecha: Carrito y Totales -->
    <div class="col-lg-6">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-header bg-dark text-white py-3">
                <h6 class="mb-0 fw-bold"><i class="fa-solid fa-cart-shopping me-2 text-dorado"></i> Carrito de Compras</h6>
            </div>
            <div class="card-body p-4 d-flex flex-column">
                <!-- Tabla del Carrito -->
                <div class="flex-grow-1 overflow-auto mb-4" style="max-height: 280px; min-height: 200px;">
                    <table class="table table-striped table-hover align-middle" id="tablaCarrito">
                        <thead class="table-dark sticky-top">
                            <tr>
                                <th width="45%">Producto</th>
                                <th width="20%" class="text-end">P. Unitario</th>
                                <th width="18%" class="text-center">Cantidad</th>
                                <th width="17%" class="text-end">Subtotal</th>
                                <th width="5%"></th>
                            </tr>
                        </thead>
                        <tbody id="cuerpoCarrito">
                            <!-- Los productos agregados se renderizarán aquí -->
                            <tr>
                                <td colspan="5" class="text-center text-muted py-5">
                                    <i class="fa-solid fa-cart-arrow-down fa-2x mb-2 text-light"></i>
                                    <p class="mb-0">El carrito de compras está vacío.</p>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Sección de Cobro y Totales -->
                <div class="border-top pt-4 mt-auto">
                    <form id="formVenta">
                        <div class="row g-3 align-items-center mb-3">
                            <div class="col-sm-6">
                                <label for="metodo_pago" class="form-label fw-bold">Método de Pago</label>
                                <select class="form-select" id="metodo_pago" name="metodo_pago" onchange="cambiarMetodoPago(this.value)">
                                    <option value="Efectivo" selected>Efectivo</option>
                                    <option value="Nequi">Nequi</option>
                                    <option value="DaviPlata">DaviPlata</option>
                                </select>
                            </div>
                            <div class="col-sm-6">
                                <div class="bg-light p-3 rounded text-end border-left-dorado">
                                    <small class="text-muted d-block uppercase fw-bold" style="font-size: 0.75rem;">Gran Total</small>
                                    <h3 class="fw-bold text-dark mb-0" id="lblGranTotal">$0</h3>
                                </div>
                            </div>
                        </div>

                        <!-- Panel de Efectivo y Cambio (Solo visible para Efectivo) -->
                        <div class="row g-3 mb-4" id="seccionEfectivo">
                            <div class="col-6">
                                <label for="dinero_recibido" class="form-label fw-bold">Efectivo Recibido ($)</label>
                                <input type="number" class="form-control form-control-lg fw-bold text-end" id="dinero_recibido" name="dinero_recibido" min="0" placeholder="0.00" onkeyup="recalcularCambio()" onchange="recalcularCambio()">
                            </div>
                            <div class="col-6">
                                <label class="form-label fw-bold">Su Cambio</label>
                                <div class="form-control form-control-lg bg-light text-end fw-bold text-success border-0" id="lblCambio">$0</div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="observaciones" class="form-label fw-bold">Observaciones de la Venta (Opcional)</label>
                            <textarea class="form-control" id="observaciones" name="observaciones" rows="1" placeholder="Ej. Cliente frecuente, pago con billete de $50.000"></textarea>
                        </div>

                        <!-- Botón para Confirmar Venta -->
                        <button type="submit" class="btn bg-dorado text-white fw-bold w-100 py-3 shadow-sm btn-lg" id="btnFinalizar" disabled>
                            <i class="fa-solid fa-circle-check me-2"></i> Finalizar Venta
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once '../../includes/footer.php'; ?>

<!-- Script de lógica interactiva de la Terminal POS -->
<script>
let carrito = [];
let debounceTimer;

// Formateador de moneda colombiana
const formateadorCOP = new Intl.NumberFormat('es-CO', {
    style: 'currency',
    currency: 'COP',
    minimumFractionDigits: 0
});

$(document).ready(function() {
    // Escuchar la escritura en el campo del buscador con debounce para optimizar peticiones
    $('#inputBuscar').on('input', function() {
        clearTimeout(debounceTimer);
        const termino = $(this).val();

        if (termino.trim().length === 0) {
            limpiarResultados();
            return;
        }

        debounceTimer = setTimeout(function() {
            realizarBusqueda(termino);
        }, 250);
    });

    // Envío del formulario de Venta
    $('#formVenta').on('submit', function(e) {
        e.preventDefault();

        // Validar carrito vacío
        if (carrito.length === 0) {
            Swal.fire('Error', 'Debe agregar al menos un producto al carrito.', 'error');
            return;
        }

        const metodoPago = $('#metodo_pago').val();
        const dineroRecibido = parseFloat($('#dinero_recibido').val()) || 0;
        const total = obtenerTotalCarrito();

        // Validar efectivo recibido
        if (metodoPago === 'Efectivo' && dineroRecibido < total) {
            Swal.fire('Error', 'El dinero recibido es insuficiente.', 'error');
            return;
        }

        const cambio = dineroRecibido - total;

        // Mostrar confirmación
        Swal.fire({
            title: '¿Confirmar venta?',
            text: `Se registrará la venta por un total de ${formateadorCOP.format(total)}.`,
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#d4af37',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Sí, cobrar',
            cancelButtonText: 'Cancelar'
        }).then((result) => {
            if (result.isConfirmed) {
                enviarVentaBackend();
            }
        });
    });
});

// Buscar productos en el backend
function realizarBusqueda(termino) {
    $.ajax({
        url: 'procesar.php',
        type: 'GET',
        data: { accion: 'buscar_producto', termino: termino },
        dataType: 'json',
        success: function(respuesta) {
            if (respuesta.status === 'success') {
                renderizarResultados(respuesta.data);
            } else {
                Swal.fire('Error', respuesta.message, 'error');
            }
        },
        error: function() {
            console.error('Error al realizar búsqueda de productos.');
        }
    });
}

// Renderizar la lista de productos encontrados
function renderizarResultados(productos) {
    const contenedor = $('#contenedorResultados');
    contenedor.empty();

    if (productos.length === 0) {
        contenedor.html(`
            <div class="text-center text-muted my-5">
                <i class="fa-solid fa-triangle-exclamation fa-3x mb-3 text-warning"></i>
                <p class="mb-0">No se encontraron productos activos con ese término.</p>
            </div>
        `);
        return;
    }

    let html = '<div class="list-group list-group-flush">';
    productos.forEach(producto => {
        const stock = parseInt(producto.stock_actual);
        const precio = parseFloat(producto.precio_venta);
        const imagenUrl = producto.imagen ? `../../${producto.imagen}` : null;
        
        let botonAgregar = '';
        let badgeStock = '';

        if (stock <= 0) {
            badgeStock = `<span class="badge bg-danger">Agotado</span>`;
            botonAgregar = `<button class="btn btn-secondary btn-sm" disabled><i class="fa-solid fa-ban"></i></button>`;
        } else {
            badgeStock = stock <= parseInt(producto.stock_minimo) 
                ? `<span class="badge bg-warning text-dark">Stock Bajo: ${stock}</span>` 
                : `<span class="badge bg-success">Stock: ${stock}</span>`;
            
            // Pasamos los datos del producto al botón como atributo JSON
            const prodData = JSON.stringify(producto).replace(/"/g, '&quot;');
            botonAgregar = `<button class="btn bg-dorado text-white btn-sm px-3 hover-scale" onclick="agregarAlCarrito(${prodData})"><i class="fa-solid fa-plus"></i></button>`;
        }

        const miniaturaHtml = imagenUrl 
            ? `<img src="${imagenUrl}" class="rounded me-3" style="width: 50px; height: 50px; object-fit: cover;">`
            : `<div class="bg-light rounded me-3 d-flex align-items-center justify-content-center" style="width: 50px; height: 50px; color: #b5b5b5;"><i class="fa-solid fa-box fa-lg"></i></div>`;

        html += `
            <div class="list-group-item d-flex align-items-center justify-content-between py-3 border-bottom">
                <div class="d-flex align-items-center">
                    ${miniaturaHtml}
                    <div>
                        <h6 class="mb-0 fw-bold text-dark">${producto.nombre}</h6>
                        <small class="text-muted d-block">Código: ${producto.codigo} | ${formateadorCOP.format(precio)}</small>
                        <div class="mt-1">${badgeStock}</div>
                    </div>
                </div>
                <div>
                    ${botonAgregar}
                </div>
            </div>
        `;
    });
    html += '</div>';
    contenedor.html(html);
}

// Limpiar panel de búsqueda
function limpiarResultados() {
    $('#contenedorResultados').html(`
        <div class="text-center text-muted my-5">
            <i class="fa-solid fa-box-open fa-3x mb-3 text-light"></i>
            <p class="mb-0">Ingrese un término en el buscador para ver coincidencias.</p>
        </div>
    `);
}

// Agregar producto al carrito
function agregarAlCarrito(producto) {
    const productoExistente = carrito.find(item => item.id === producto.id);
    const stockActual = parseInt(producto.stock_actual);

    if (productoExistente) {
        if (productoExistente.cantidad >= stockActual) {
            Swal.fire({
                icon: 'warning',
                title: 'Límite de Stock',
                text: `No hay más stock disponible de este producto (${stockActual} unidades en total).`
            });
            return;
        }
        productoExistente.cantidad += 1;
    } else {
        carrito.push({
            id: producto.id,
            nombre: producto.nombre,
            precio: parseFloat(producto.precio_venta),
            cantidad: 1,
            stock: stockActual
        });
    }

    renderizarCarrito();
}

// Dibujar tabla del carrito
function renderizarCarrito() {
    const cuerpo = $('#cuerpoCarrito');
    cuerpo.empty();

    if (carrito.length === 0) {
        cuerpo.html(`
            <tr>
                <td colspan="5" class="text-center text-muted py-5">
                    <i class="fa-solid fa-cart-arrow-down fa-2x mb-2 text-light"></i>
                    <p class="mb-0">El carrito de compras está vacío.</p>
                </td>
            </tr>
        `);
        $('#lblGranTotal').text('$0');
        $('#btnFinalizar').prop('disabled', true);
        recalcularCambio();
        return;
    }

    carrito.forEach((item, index) => {
        const subtotal = item.precio * item.cantidad;
        cuerpo.append(`
            <tr>
                <td class="text-dark fw-bold">
                    ${item.nombre}
                    <div style="font-size: 0.75rem; font-weight: normal;" class="text-muted">Stock máx: ${item.stock}</div>
                </td>
                <td class="text-end text-muted">${formateadorCOP.format(item.precio)}</td>
                <td class="text-center">
                    <div class="input-group input-group-sm justify-content-center m-auto" style="max-width: 100px;">
                        <button class="btn btn-outline-secondary" type="button" onclick="cambiarCantidad(${item.id}, -1)">-</button>
                        <input type="text" class="form-control text-center bg-white" value="${item.cantidad}" readonly style="max-width: 40px;">
                        <button class="btn btn-outline-secondary" type="button" onclick="cambiarCantidad(${item.id}, 1)">+</button>
                    </div>
                </td>
                <td class="text-end fw-bold text-dark">${formateadorCOP.format(subtotal)}</td>
                <td class="text-center">
                    <button class="btn btn-sm btn-link text-danger p-0" onclick="quitarDelCarrito(${item.id})" title="Quitar">
                        <i class="fa-solid fa-trash-can"></i>
                    </button>
                </td>
            </tr>
        `);
    });

    const total = obtenerTotalCarrito();
    $('#lblGranTotal').text(formateadorCOP.format(total));
    
    // Activa el botón de finalizar según reglas
    validarBotonFinalizar();
}

// Modificar cantidad del producto en el carrito
function cambiarCantidad(id, valor) {
    const item = carrito.find(item => item.id === id);
    if (!item) return;

    const nuevaCantidad = item.cantidad + valor;

    if (nuevaCantidad <= 0) {
        quitarDelCarrito(id);
        return;
    }

    if (nuevaCantidad > item.stock) {
        Swal.fire({
            icon: 'warning',
            title: 'Límite de Stock',
            text: `Solo hay ${item.stock} unidades de este producto en inventario.`
        });
        return;
    }

    item.cantidad = nuevaCantidad;
    renderizarCarrito();
}

// Quitar producto del carrito
function quitarDelCarrito(id) {
    carrito = carrito.filter(item => item.id !== id);
    renderizarCarrito();
}

// Calcular total numérico
function obtenerTotalCarrito() {
    return carrito.reduce((sum, item) => sum + (item.precio * item.cantidad), 0);
}

// Mostrar/Ocultar campos de cambio según el método de pago
function cambiarMetodoPago(metodo) {
    if (metodo === 'Efectivo') {
        $('#seccionEfectivo').slideDown();
        $('#dinero_recibido').val('').prop('required', true);
        $('#lblCambio').text('$0').removeClass('text-danger').addClass('text-success');
    } else {
        $('#seccionEfectivo').slideUp();
        $('#dinero_recibido').val('').prop('required', false);
    }
    validarBotonFinalizar();
}

// Calcular cambio recibido en tiempo real
function recalcularCambio() {
    const metodoPago = $('#metodo_pago').val();
    const dineroRecibido = parseFloat($('#dinero_recibido').val()) || 0;
    const total = obtenerTotalCarrito();

    if (metodoPago !== 'Efectivo') {
        $('#lblCambio').text('$0').removeClass('text-danger text-success');
        return;
    }

    if (dineroRecibido >= total) {
        const cambio = dineroRecibido - total;
        $('#lblCambio').text(formateadorCOP.format(cambio)).removeClass('text-danger').addClass('text-success');
    } else {
        $('#lblCambio').text('Incompleto').removeClass('text-success').addClass('text-danger');
    }

    validarBotonFinalizar();
}

// Controlar habilitación del botón
function validarBotonFinalizar() {
    const total = obtenerTotalCarrito();
    const metodoPago = $('#metodo_pago').val();
    const dineroRecibido = parseFloat($('#dinero_recibido').val()) || 0;

    if (carrito.length === 0) {
        $('#btnFinalizar').prop('disabled', true);
        return;
    }

    if (metodoPago === 'Efectivo') {
        if (dineroRecibido >= total) {
            $('#btnFinalizar').prop('disabled', false);
        } else {
            $('#btnFinalizar').prop('disabled', true);
        }
    } else {
        $('#btnFinalizar').prop('disabled', false);
    }
}

// Realizar el cobro y enviar datos a procesar.php
function enviarVentaBackend() {
    const datosVenta = {
        accion: 'registrar_venta',
        carrito: JSON.stringify(carrito),
        metodo_pago: $('#metodo_pago').val(),
        dinero_recibido: parseFloat($('#dinero_recibido').val()) || 0,
        cambio: (parseFloat($('#dinero_recibido').val()) || 0) - obtenerTotalCarrito(),
        observaciones: $('#observaciones').val()
    };

    $.ajax({
        url: 'procesar.php',
        type: 'POST',
        data: datosVenta,
        dataType: 'json',
        success: function(respuesta) {
            if (respuesta.status === 'success') {
                const totalFormateado = formateadorCOP.format(obtenerTotalCarrito());
                const cambioFormateado = formateadorCOP.format(datosVenta.cambio >= 0 ? datosVenta.cambio : 0);

                const idVentaRegistrada = respuesta.data ? respuesta.data.id_venta : 0;

                Swal.fire({
                    icon: 'success',
                    title: '¡Venta Registrada Exitosamente!',
                    html: `
                        <div class="text-start p-2 bg-light rounded border">
                            <p class="mb-1"><strong>Número Venta:</strong> <span class="badge bg-dark">${respuesta.data.numero_venta}</span></p>
                            <p class="mb-1"><strong>Total Cobrado:</strong> <span class="text-success fw-bold">${totalFormateado}</span></p>
                            <p class="mb-0"><strong>Cambio a Entregar:</strong> <span class="text-primary fw-bold">${cambioFormateado}</span></p>
                        </div>
                        <p class="mt-3 mb-0 text-muted small">¿Desea imprimir el comprobante térmico (80 mm)?</p>
                    `,
                    showCancelButton: true,
                    confirmButtonColor: '#198754',
                    cancelButtonColor: '#6c757d',
                    confirmButtonText: '<i class="fa-solid fa-print me-2"></i> Imprimir Ticket',
                    cancelButtonText: '<i class="fa-solid fa-circle-check me-2"></i> Nueva Venta'
                }).then((result) => {
                    if (result.isConfirmed) {
                        const urlTicket = `ticket.php?id=${idVentaRegistrada}&autoprint=1`;
                        window.open(urlTicket, '_blank', 'width=420,height=650,top=100,left=200,scrollbars=yes,status=no,toolbar=no');
                    }
                });

                // Limpiar terminal
                carrito = [];
                renderizarCarrito();
                $('#observaciones').val('');
                $('#dinero_recibido').val('');
                $('#lblCambio').text('$0');
                $('#inputBuscar').val('');
                limpiarResultados();
            } else {
                Swal.fire({
                    icon: 'error',
                    title: 'Error de Cobro',
                    text: respuesta.message
                });
            }
        },
        error: function() {
            Swal.fire('Error', 'Ocurrió un error inesperado en el servidor durante la facturación.', 'error');
        }
    });
}
</script>
