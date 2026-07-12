<?php
/**
 * MÓDULO 7: INVENTARIO - VISTA PRINCIPAL (index.php)
 * Sistema POS GETSEMANÍ
 */

// 1. Conexión a la Base de Datos
require_once '../../config/conexion.php';

// Helper universal para obtener la variable de conexión sin importar su nombre en conexion.php
function getConexionPOS() {
    if (isset($GLOBALS['conexion'])) return $GLOBALS['conexion'];
    if (isset($GLOBALS['pdo'])) return $GLOBALS['pdo'];
    if (isset($GLOBALS['conn'])) return $GLOBALS['conn'];
    if (isset($GLOBALS['db'])) return $GLOBALS['db'];
    if (class_exists('Conexion') && method_exists('Conexion', 'conectar')) {
        return Conexion::conectar();
    }
    return null;
}
$db = getConexionPOS();

// 2. INTEGRACIÓN DE LA BARRA LATERAL / CABECERA GETSEMANÍ
require_once '../../includes/header.php';
require_once '../../includes/sidebar.php';
require_once '../../includes/navbar.php';
// Buscamos automáticamente el archivo que carga tu barra lateral y estilos generales
if (file_exists('../../includes/header.php')) {
    require_once '../../includes/header.php';
} elseif (file_exists('../includes/header.php')) {
    require_once '../includes/header.php';
} elseif (file_exists('../../vistas/modulos/header.php')) {
    require_once '../../vistas/modulos/header.php';
} elseif (file_exists('header.php')) {
    require_once 'header.php';
}
// NOTA: Si en tu módulo de "Productos" usas una línea diferente para cargar el menú lateral, colócala aquí arriba.
?>

<!-- Estilos complementarios para tablas y alertas si no están en tu header -->
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">

<style>
    .badge-entrada { background-color: #198754 !important; color: white; }
    .badge-salida { background-color: #dc3545 !important; color: white; }
    .badge-ajuste { background-color: #fd7e14 !important; color: white; }
</style>

<div class="container-fluid py-4 px-3">
    
    <!-- Encabezado y Botones de Acción -->
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
        <div>
            <h2 class="fw-bold mb-0 text-dark"><i class="fa-solid fa-boxes-stacked text-primary me-2"></i> Gestión de Inventario</h2>
            <p class="text-muted mb-0">Control y auditoría del flujo físico de mercancías</p>
        </div>
        <div class="d-flex gap-2">
            <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#modalMovimiento" onclick="abrirModal('Entrada')">
                <i class="fa-solid fa-circle-plus me-1"></i> Entrada de Stock
            </button>
            <button class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#modalMovimiento" onclick="abrirModal('Salida')">
                <i class="fa-solid fa-circle-minus me-1"></i> Salida de Stock
            </button>
            <button class="btn btn-warning text-dark fw-semibold" data-bs-toggle="modal" data-bs-target="#modalMovimiento" onclick="abrirModal('Ajuste')">
                <i class="fa-solid fa-sliders me-1"></i> Ajuste Manual
            </button>
        </div>
    </div>

    <!-- Filtros de Historial -->
    <div class="card shadow-sm mb-4 border-0">
        <div class="card-header bg-dark text-white d-flex justify-content-between align-items-center py-3">
            <h6 class="mb-0 fw-semibold"><i class="fa-solid fa-filter me-2"></i> Filtros de Historial</h6>
            <button type="button" class="btn btn-sm btn-outline-light" onclick="limpiarFiltros()"><i class="fa-solid fa-rotate-left me-1"></i> Limpiar</button>
        </div>
        <div class="card-body bg-light">
            <div class="row g-3">
                <div class="col-md-3">
                    <label class="form-label fw-semibold text-secondary">Tipo de Movimiento</label>
                    <select id="filtro_tipo" class="form-select" onchange="recargarTabla()">
                        <option value="">Todos los movimientos</option>
                        <option value="Entrada">Entradas</option>
                        <option value="Salida">Salidas</option>
                        <option value="Ajuste">Ajustes</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-semibold text-secondary">Producto</label>
                    <select id="filtro_producto" class="form-select" onchange="recargarTabla()">
                        <option value="">Todos los productos</option>
                        <?php
                        if ($db) {
                            try {
                                $stmt = $db->query("SELECT id, nombre, stock_actual FROM productos ORDER BY nombre ASC");
                                while ($prod = $stmt->fetch(PDO::FETCH_ASSOC)) {
                                    echo '<option value="' . $prod['id'] . '">' . htmlspecialchars($prod['nombre']) . ' (Stock: ' . $prod['stock_actual'] . ')</option>';
                                }
                            } catch (Exception $e) {
                                echo '<option value="">Error SQL: Tabla no encontrada</option>';
                            }
                        } else {
                            echo '<option value="">Error: Conexión no detectada</option>';
                        }
                        ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-semibold text-secondary">Fecha Desde</label>
                    <input type="date" id="filtro_desde" class="form-control" onchange="recargarTabla()">
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-semibold text-secondary">Fecha Hasta</label>
                    <input type="date" id="filtro_hasta" class="form-control" onchange="recargarTabla()">
                </div>
            </div>
        </div>
    </div>

    <!-- Tabla Historial de Movimientos -->
    <div class="card shadow-sm border-0">
        <div class="card-header bg-dark text-white py-3">
            <h6 class="mb-0 fw-semibold"><i class="fa-solid fa-clock-rotate-left me-2"></i> Historial de Movimientos</h6>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table id="tablaInventario" class="table table-hover table-striped align-middle w-100">
                    <thead class="table-dark">
                        <tr>
                            <th>Fecha y Hora</th>
                            <th>Producto</th>
                            <th>Tipo</th>
                            <th>Cant.</th>
                            <th>Stock Ant.</th>
                            <th>Stock Nuevo</th>
                            <th>Motivo / Justificación</th>
                            <th>Observaciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <!-- Carga dinámica vía AJAX -->
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</div>

<!-- MODAL REGISTRO DE MOVIMIENTOS -->
<div class="modal fade" id="modalMovimiento" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header" id="modalHeader">
                <h5 class="modal-title fw-bold" id="modalTitle"><i class="fa-solid fa-exchange-alt me-2"></i> Registrar Movimiento</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <form id="formMovimiento">
                <div class="modal-body p-4">
                    <input type="hidden" name="accion" value="registrar">
                    <input type="hidden" name="tipo_movimiento" id="tipo_movimiento_input">

                    <!-- Selección de Producto -->
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Producto <span class="text-danger">*</span></label>
                        <select name="producto_id" id="modal_producto_id" class="form-select" required onchange="consultarStockActual()">
                            <option value="">-- Seleccione un producto --</option>
                            <?php
                            if ($db) {
                                try {
                                    $stmt = $db->query("SELECT id, nombre, stock_actual FROM productos ORDER BY nombre ASC");
                                    while ($prod = $stmt->fetch(PDO::FETCH_ASSOC)) {
                                        echo '<option value="' . $prod['id'] . '" data-stock="' . $prod['stock_actual'] . '">' . htmlspecialchars($prod['nombre']) . '</option>';
                                    }
                                } catch (Exception $e) {}
                            }
                            ?>
                        </select>
                    </div>

                    <!-- Indicador de Stock Actual -->
                    <div class="alert alert-info py-2 d-flex justify-content-between align-items-center mb-3 border-info" id="alertStock">
                        <span><i class="fa-solid fa-info-circle me-1"></i> Stock Actual:</span>
                        <strong class="fs-5" id="lblStockActual">--</strong>
                    </div>

                    <!-- Cantidad -->
                    <div class="mb-3">
                        <label class="form-label fw-semibold" id="lblCantidad">Cantidad <span class="text-danger">*</span></label>
                        <input type="number" name="cantidad" id="modal_cantidad" class="form-control" min="0" step="1" required placeholder="Ingrese la cantidad">
                        <div class="form-text text-muted" id="ayudaCantidad"></div>
                    </div>

                    <!-- Motivo -->
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Motivo <span class="text-danger">*</span></label>
                        <select name="motivo" id="modal_motivo" class="form-select" required></select>
                    </div>

                    <!-- Observaciones -->
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Observaciones / Indicaciones</label>
                        <textarea name="observaciones" id="modal_observaciones" class="form-control" rows="2" placeholder="Detalles adicionales, número de factura, auditoría, etc."></textarea>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><i class="fa-solid fa-xmark me-1"></i> Cancelar</button>
                    <button type="submit" class="btn btn-primary" id="btnGuardar"><i class="fa-solid fa-floppy-disk me-1"></i> Guardar Movimiento</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php
// 3. INTEGRACIÓN DEL PIE DE PÁGINA (Carga librerías JS locales de tu POS)
if (file_exists('../../includes/footer.php')) {
    require_once '../../includes/footer.php';
} elseif (file_exists('../includes/footer.php')) {
    require_once '../includes/footer.php';
} elseif (file_exists('../../vistas/modulos/footer.php')) {
    require_once '../../vistas/modulos/footer.php';
} elseif (file_exists('footer.php')) {
    require_once 'footer.php';
}
?>

<!-- Cargamos DataTables y SweetAlert solo si tu footer no los incluyó previamente -->
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
let tablaInventario;

// Usamos window.onload o document.ready garantizando que jQuery ya esté cargado por tu plantilla
document.addEventListener("DOMContentLoaded", function() {
    if (typeof $ === 'undefined') {
        console.error("ERROR: jQuery no está cargado. Asegúrate de que el footer.php de tu proyecto lo incluya.");
        return;
    }

    // Inicializar DataTable
    tablaInventario = $('#tablaInventario').DataTable({
        "ajax": {
            "url": "procesar.php",
            "type": "POST",
            "data": function(d) {
                d.accion = "listar";
                d.filtro_tipo = $('#filtro_tipo').val();
                d.filtro_producto = $('#filtro_producto').val();
                d.filtro_desde = $('#filtro_desde').val();
                d.filtro_hasta = $('#filtro_hasta').val();
            }
        },
        "columns": [
            { "data": "fecha_hora" },
            { "data": "producto_nombre" },
            { "data": "tipo_movimiento" },
            { "data": "cantidad" },
            { "data": "stock_anterior" },
            { "data": "stock_nuevo" },
            { "data": "motivo" },
            { "data": "observaciones" }
        ],
        "order": [[ 0, "desc" ]],
        "language": {
            "url": "//cdn.datatables.net/plug-ins/1.13.6/i18n/es-ES.json"
        }
    });

    // Envío del formulario vía AJAX
    $('#formMovimiento').on('submit', function(e) {
        e.preventDefault();
        
        let cantidad = parseInt($('#modal_cantidad').val(), 10);
        let stockActual = parseInt($('#lblStockActual').text(), 10) || 0;
        let tipo = $('#tipo_movimiento_input').val();

        if (tipo === 'Salida' && cantidad > stockActual) {
            Swal.fire('Atención', 'No puedes retirar una cantidad mayor al stock disponible en inventario.', 'warning');
            return;
        }

        $('#btnGuardar').prop('disabled', true).html('<i class="fa-solid fa-spinner fa-spin me-1"></i> Procesando...');

        $.ajax({
            url: 'procesar.php',
            type: 'POST',
            data: $(this).serialize(),
            dataType: 'json',
            success: function(response) {
                if (response.status === 'success') {
                    $('#modalMovimiento').modal('hide');
                    Swal.fire({
                        title: '¡Éxito!',
                        text: response.message,
                        icon: 'success',
                        timer: 2000,
                        showConfirmButton: false
                    });
                    tablaInventario.ajax.reload();
                    recargarSelectProductos();
                } else {
                    Swal.fire('Error', response.message, 'error');
                }
            },
            error: function(xhr) {
                console.log(xhr.responseText);
                Swal.fire('Error', 'Ocurrió un error en la comunicación con el servidor. Revisa la consola.', 'error');
            },
            complete: function() {
                $('#btnGuardar').prop('disabled', false).html('<i class="fa-solid fa-floppy-disk me-1"></i> Guardar Movimiento');
            }
        });
    });
});

function recargarTabla() {
    if (tablaInventario) tablaInventario.ajax.reload();
}

function limpiarFiltros() {
    $('#filtro_tipo, #filtro_producto, #filtro_desde, #filtro_hasta').val('');
    recargarTabla();
}

function abrirModal(tipo) {
    $('#formMovimiento')[0].reset();
    $('#tipo_movimiento_input').val(tipo);
    $('#lblStockActual').text('--');
    
    let header = $('#modalHeader');
    let title = $('#modalTitle');
    let selectMotivo = $('#modal_motivo');
    let lblCantidad = $('#lblCantidad');
    let ayudaCantidad = $('#ayudaCantidad');
    
    selectMotivo.empty();

    if (tipo === 'Entrada') {
        header.removeClass('bg-danger bg-warning text-dark').addClass('bg-success text-white');
        title.html('<i class="fa-solid fa-circle-plus me-2"></i> Registrar Entrada de Stock');
        lblCantidad.html('Cantidad a Ingresar <span class="text-danger">*</span>');
        ayudaCantidad.text('Esta cantidad se sumará al stock actual.');
        selectMotivo.append('<option value="Compra a Proveedor">Compra a Proveedor</option>');
        selectMotivo.append('<option value="Devolución de Cliente">Devolución de Cliente</option>');
        selectMotivo.append('<option value="Ajuste a Favor / Hallazgo">Ajuste a Favor / Hallazgo</option>');
        selectMotivo.append('<option value="Otro">Otro</option>');
    } else if (tipo === 'Salida') {
        header.removeClass('bg-success bg-warning text-dark').addClass('bg-danger text-white');
        title.html('<i class="fa-solid fa-circle-minus me-2"></i> Registrar Salida de Stock');
        lblCantidad.html('Cantidad a Retirar <span class="text-danger">*</span>');
        ayudaCantidad.text('Esta cantidad se restará del stock actual.');
        selectMotivo.append('<option value="Consumo Interno">Consumo Interno</option>');
        selectMotivo.append('<option value="Merma o Daño">Merma o Daño</option>');
        selectMotivo.append('<option value="Vencimiento">Vencimiento</option>');
        selectMotivo.append('<option value="Pérdida / Robo">Pérdida / Robo</option>');
        selectMotivo.append('<option value="Otro">Otro</option>');
    } else if (tipo === 'Ajuste') {
        header.removeClass('bg-success bg-danger text-white').addClass('bg-warning text-dark');
        title.html('<i class="fa-solid fa-sliders me-2"></i> Ajuste Manual de Auditoría');
        lblCantidad.html('Nuevo Stock Exacto <span class="text-danger">*</span>');
        ayudaCantidad.text('Ingrese el conteo real y exacto del producto. El sistema calculará la diferencia.');
        selectMotivo.append('<option value="Inventario Físico / Auditoría">Inventario Físico / Auditoría</option>');
        selectMotivo.append('<option value="Corrección de Error de Tipeo">Corrección de Error de Tipeo</option>');
        selectMotivo.append('<option value="Otro">Otro</option>');
    }
}

function consultarStockActual() {
    let select = $('#modal_producto_id');
    let id = select.val();
    if (!id) {
        $('#lblStockActual').text('--');
        return;
    }

    $.post('procesar.php', { accion: 'obtener_stock', producto_id: id }, function(res) {
        if (res.status === 'success') {
            $('#lblStockActual').text(res.stock);
            select.find('option:selected').attr('data-stock', res.stock);
        } else {
            $('#lblStockActual').text('0');
        }
    }, 'json');
}

function recargarSelectProductos() {
    $.post('procesar.php', { accion: 'listar_productos_mini' }, function(res) {
        if (res.status === 'success') {
            let selectModal = $('#modal_producto_id');
            let selectFiltro = $('#filtro_producto');
            let actualModal = selectModal.val();
            let actualFiltro = selectFiltro.val();
            
            selectModal.empty().append('<option value="">-- Seleccione un producto --</option>');
            selectFiltro.empty().append('<option value="">Todos los productos</option>');

            res.data.forEach(function(p) {
                selectModal.append(`<option value="${p.id}" data-stock="${p.stock_actual}">${p.nombre}</option>`);
                selectFiltro.append(`<option value="${p.id}">${p.nombre} (Stock: ${p.stock_actual})</option>`);
            });

            selectModal.val(actualModal);
            selectFiltro.val(actualFiltro);
        }
    }, 'json');
}
</script>