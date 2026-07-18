<?php
// /modules/dashboard/index.php
// Página de inicio y resumen estadístico del sistema POS GETSEMANÍ

// 1. Incluir dependencias visuales y de conexión
require_once '../../config/conexion.php';
require_once '../../includes/header.php';
require_once '../../includes/sidebar.php';
require_once '../../includes/navbar.php';

// ============================================================
// BLOQUE DE CONSULTAS PHP (PDO) - EXTRACCIÓN DE DATOS
// ============================================================

// --- KPI 1: Total de ventas facturadas hoy (solo estado 'Activo') ---
$sentenciaTotalDia = $pdo->query("
    SELECT COALESCE(SUM(total), 0) AS total_dia, COUNT(id) AS total_transacciones
    FROM ventas
    WHERE DATE(created_at) = CURDATE() AND estado = 'Activo'
");
$resultadoDia     = $sentenciaTotalDia->fetch(PDO::FETCH_ASSOC);
$totalVentasDia   = floatval($resultadoDia['total_dia']);
$totalTransacciones = intval($resultadoDia['total_transacciones']);

// --- KPI 2: Total ventas del mes en curso ---
$sentenciaTotalMes = $pdo->query("
    SELECT COALESCE(SUM(total), 0) AS total_mes
    FROM ventas
    WHERE MONTH(created_at) = MONTH(CURDATE())
      AND YEAR(created_at) = YEAR(CURDATE())
      AND estado = 'Activo'
");
$totalVentasMes = floatval($sentenciaTotalMes->fetchColumn());

// --- KPI 3: Productos en alerta de stock (stock_actual <= stock_minimo) ---
$sentenciaAlertaStock = $pdo->query("
    SELECT COUNT(id) AS total_alerta
    FROM productos
    WHERE stock_actual <= stock_minimo AND estado = 'Activo'
");
$totalProductosAlerta = intval($sentenciaAlertaStock->fetchColumn());

// --- KPI 4: Total de productos activos en catálogo ---
$sentenciaProductos = $pdo->query("
    SELECT COUNT(id) AS total_productos FROM productos WHERE estado = 'Activo'
");
$totalProductos = intval($sentenciaProductos->fetchColumn());

// --- GRÁFICO 1: Ventas de los últimos 7 días (para Chart.js) ---
$etiquetasFechas = [];
$datosIngresos   = [];

$sentenciaGrafico7Dias = $pdo->prepare("
    SELECT COALESCE(SUM(total), 0) AS total_dia
    FROM ventas
    WHERE DATE(created_at) = :fecha AND estado = 'Activo'
");

for ($i = 6; $i >= 0; $i--) {
    $fechaObj    = new DateTime("-{$i} days");
    $fechaStr    = $fechaObj->format('Y-m-d');
    $etiqueta    = $fechaObj->format('d/m');

    $sentenciaGrafico7Dias->execute([':fecha' => $fechaStr]);
    $totalDelDia = floatval($sentenciaGrafico7Dias->fetchColumn());

    $etiquetasFechas[] = $etiqueta;
    $datosIngresos[]   = $totalDelDia;
}

// --- GRÁFICO 2: Top 5 productos más vendidos (INNER JOIN con ventas estado 'Activo') ---
$sentenciaTopProductos = $pdo->query("
    SELECT p.nombre AS nombre_producto, SUM(vd.cantidad) AS total_vendido
    FROM ventas_detalle vd
    INNER JOIN productos p ON vd.id_producto = p.id
    INNER JOIN ventas v ON vd.id_venta = v.id
    WHERE v.estado = 'Activo'
    GROUP BY vd.id_producto, p.nombre
    ORDER BY total_vendido DESC
    LIMIT 5
");
$topProductos = $sentenciaTopProductos->fetchAll(PDO::FETCH_ASSOC);

$nombresTopProductos  = array_column($topProductos, 'nombre_producto');
$cantidadesTopProductos = array_map('intval', array_column($topProductos, 'total_vendido'));

// --- TABLA: Lista detallada de productos en alerta de stock ---
$sentenciaListaAlerta = $pdo->query("
    SELECT p.nombre AS nombre_producto, c.nombre AS nombre_categoria, 
           p.stock_actual, p.stock_minimo
    FROM productos p
    LEFT JOIN categorias c ON p.id_categoria = c.id
    WHERE p.stock_actual <= p.stock_minimo AND p.estado = 'Activo'
    ORDER BY p.stock_actual ASC
    LIMIT 15
");
$listaAlertaStock = $sentenciaListaAlerta->fetchAll(PDO::FETCH_ASSOC);

?>

<!-- ============================================================
     INTERFAZ DEL DASHBOARD
     ============================================================ -->

<!-- Encabezado de Página -->
<div class="row mb-4 align-items-center">
    <div class="col">
        <h3 class="fw-bold text-dark mb-0">
            <i class="fa-solid fa-chart-pie text-dorado me-2"></i> Dashboard - Resumen General
        </h3>
        <p class="text-muted mb-0">
            <?php echo date('l, d \d\e F \d\e Y', strtotime('today')); ?> — Métricas en tiempo real del sistema POS GETSEMANÍ.
        </p>
    </div>
</div>

<!-- ============================================================
     FILA DE KPIs (Tarjetas de Indicadores)
     ============================================================ -->
<div class="row g-4 mb-4">

    <!-- KPI: Ventas del Día -->
    <div class="col-xl-3 col-md-6">
        <div class="card card-kpi border-0 shadow-sm h-100">
            <div class="card-body p-4">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-uppercase fw-bold text-success mb-1" style="font-size: 0.78rem; letter-spacing: 0.05em;">
                            Ventas del Día
                        </div>
                        <div class="h4 fw-bold text-dark mb-0">
                            $<?php echo number_format($totalVentasDia, 0, ',', '.'); ?>
                        </div>
                        <small class="text-muted"><?php echo $totalTransacciones; ?> transacción(es) hoy</small>
                    </div>
                    <div class="rounded-circle bg-success bg-opacity-10 d-flex align-items-center justify-content-center" style="width: 56px; height: 56px;">
                        <i class="fa-solid fa-calendar-day fa-lg text-success"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- KPI: Ventas del Mes -->
    <div class="col-xl-3 col-md-6">
        <div class="card card-kpi border-0 shadow-sm h-100" style="border-left-color: #0d6efd !important;">
            <div class="card-body p-4">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-uppercase fw-bold text-primary mb-1" style="font-size: 0.78rem; letter-spacing: 0.05em;">
                            Ventas del Mes
                        </div>
                        <div class="h4 fw-bold text-dark mb-0">
                            $<?php echo number_format($totalVentasMes, 0, ',', '.'); ?>
                        </div>
                        <small class="text-muted"><?php echo date('F Y'); ?></small>
                    </div>
                    <div class="rounded-circle bg-primary bg-opacity-10 d-flex align-items-center justify-content-center" style="width: 56px; height: 56px;">
                        <i class="fa-solid fa-sack-dollar fa-lg text-primary"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- KPI: Total de Productos -->
    <div class="col-xl-3 col-md-6">
        <div class="card card-kpi border-0 shadow-sm h-100" style="border-left-color: #0dcaf0 !important;">
            <div class="card-body p-4">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-uppercase fw-bold text-info mb-1" style="font-size: 0.78rem; letter-spacing: 0.05em;">
                            Productos Activos
                        </div>
                        <div class="h4 fw-bold text-dark mb-0">
                            <?php echo $totalProductos; ?>
                        </div>
                        <small class="text-muted">En catálogo del sistema</small>
                    </div>
                    <div class="rounded-circle bg-info bg-opacity-10 d-flex align-items-center justify-content-center" style="width: 56px; height: 56px;">
                        <i class="fa-solid fa-box fa-lg text-info"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- KPI: Alertas de Stock -->
    <div class="col-xl-3 col-md-6">
        <div class="card card-kpi border-0 shadow-sm h-100" style="border-left-color: #dc3545 !important;">
            <div class="card-body p-4">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-uppercase fw-bold text-danger mb-1" style="font-size: 0.78rem; letter-spacing: 0.05em;">
                            Productos en Alerta
                        </div>
                        <div class="h4 fw-bold text-dark mb-0">
                            <?php echo $totalProductosAlerta; ?>
                        </div>
                        <small class="text-muted">Por debajo del stock mínimo</small>
                    </div>
                    <div class="rounded-circle bg-danger bg-opacity-10 d-flex align-items-center justify-content-center" style="width: 56px; height: 56px;">
                        <i class="fa-solid fa-triangle-exclamation fa-lg text-danger"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

</div>
<!-- FIN FILA KPIs -->

<!-- ============================================================
     FILA DE GRÁFICOS ESTADÍSTICOS (Chart.js)
     ============================================================ -->
<div class="row g-4 mb-4">

    <!-- Columna Izquierda: Gráfico de Línea - Ventas Últimos 7 Días -->
    <div class="col-xl-7">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white border-bottom py-3">
                <div class="d-flex align-items-center">
                    <i class="fa-solid fa-chart-line text-dorado me-2"></i>
                    <h6 class="fw-bold text-dark mb-0">Dinámica de Ingresos — Últimos 7 Días</h6>
                </div>
            </div>
            <div class="card-body p-4">
                <?php if (array_sum($datosIngresos) > 0): ?>
                    <div style="height: 290px; position: relative;">
                        <canvas id="graficaVentas7Dias"></canvas>
                    </div>
                <?php else: ?>
                    <div class="text-center text-muted py-5 my-4">
                        <i class="fa-solid fa-chart-line fa-3x mb-3 text-light"></i>
                        <p class="mb-0 fw-bold">Sin datos de ventas en los últimos 7 días.</p>
                        <small>Realice ventas desde el módulo POS para ver la tendencia aquí.</small>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Columna Derecha: Gráfico de Torta - Top 5 Productos Más Vendidos -->
    <div class="col-xl-5">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white border-bottom py-3">
                <div class="d-flex align-items-center">
                    <i class="fa-solid fa-chart-pie text-dorado me-2"></i>
                    <h6 class="fw-bold text-dark mb-0">Top 5 — Productos Más Vendidos</h6>
                </div>
            </div>
            <div class="card-body p-4">
                <?php if (!empty($topProductos)): ?>
                    <div style="height: 290px; position: relative;">
                        <canvas id="graficaTopProductos"></canvas>
                    </div>
                <?php else: ?>
                    <div class="text-center text-muted py-5 my-4">
                        <i class="fa-solid fa-chart-pie fa-3x mb-3 text-light"></i>
                        <p class="mb-0 fw-bold">Sin transacciones para mostrar el ranking.</p>
                        <small>El Top 5 se calculará automáticamente con las ventas registradas.</small>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

</div>
<!-- FIN FILA GRÁFICOS -->

<!-- ============================================================
     TABLA DE ALERTAS DE STOCK
     ============================================================ -->
<div class="row">
    <div class="col-12">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white border-bottom py-3">
                <div class="d-flex align-items-center justify-content-between">
                    <div class="d-flex align-items-center">
                        <i class="fa-solid fa-triangle-exclamation text-danger me-2"></i>
                        <h6 class="fw-bold text-dark mb-0">Alertas de Inventario — Productos por Reponer</h6>
                    </div>
                    <?php if ($totalProductosAlerta > 0): ?>
                        <span class="badge bg-danger rounded-pill"><?php echo $totalProductosAlerta; ?> producto(s)</span>
                    <?php endif; ?>
                </div>
            </div>
            <div class="card-body p-0">
                <?php if (!empty($listaAlertaStock)): ?>
                    <div class="table-responsive">
                        <table class="table table-hover mb-0 align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-4" width="40%">Producto</th>
                                    <th width="30%">Categoría</th>
                                    <th width="15%" class="text-center">Stock Mínimo</th>
                                    <th width="15%" class="text-center">Stock Actual</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($listaAlertaStock as $productoAlerta): ?>
                                    <?php
                                        $stockActual  = intval($productoAlerta['stock_actual']);
                                        $stockMinimo  = intval($productoAlerta['stock_minimo']);
                                        $esAgotado    = ($stockActual <= 0);
                                        $claseFila    = $esAgotado ? 'table-danger' : '';
                                    ?>
                                    <tr class="<?php echo $claseFila; ?>">
                                        <td class="ps-4">
                                            <div class="d-flex align-items-center">
                                                <div class="rounded-circle me-3 d-flex align-items-center justify-content-center"
                                                     style="width: 36px; height: 36px; background: <?php echo $esAgotado ? '#f8d7da' : '#fff3cd'; ?>;">
                                                    <i class="fa-solid fa-box" style="color: <?php echo $esAgotado ? '#dc3545' : '#d4af37'; ?>;"></i>
                                                </div>
                                                <span class="fw-bold text-dark"><?php echo htmlspecialchars($productoAlerta['nombre_producto']); ?></span>
                                            </div>
                                        </td>
                                        <td class="text-muted"><?php echo htmlspecialchars($productoAlerta['nombre_categoria'] ?? 'Sin categoría'); ?></td>
                                        <td class="text-center">
                                            <span class="badge bg-secondary"><?php echo $stockMinimo; ?> uds.</span>
                                        </td>
                                        <td class="text-center">
                                            <?php if ($esAgotado): ?>
                                                <span class="badge bg-danger fw-bold px-3">AGOTADO</span>
                                            <?php else: ?>
                                                <span class="fw-bold text-danger" style="font-size: 1.1rem;"><?php echo $stockActual; ?></span>
                                                <small class="text-muted d-block" style="font-size: 0.7rem;">uds.</small>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="text-center text-muted py-5">
                        <i class="fa-solid fa-circle-check fa-3x mb-3 text-success"></i>
                        <p class="fw-bold mb-0 text-success">¡Inventario Saludable!</p>
                        <small class="text-muted">Todos los productos tienen stock por encima del mínimo requerido.</small>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once '../../includes/footer.php'; ?>

<!-- ============================================================
     SCRIPTS DE CHART.JS (después del footer que ya carga el CDN)
     ============================================================ -->
<script>
document.addEventListener("DOMContentLoaded", function() {

    // Paleta de colores para los gráficos
    const coloresTorta = [
        'rgba(212, 175, 55, 0.85)',
        'rgba(33, 37, 41, 0.80)',
        'rgba(13, 110, 253, 0.75)',
        'rgba(220, 53, 69, 0.75)',
        'rgba(13, 202, 240, 0.75)'
    ];
    const bordesTorta = ['#d4af37', '#212529', '#0d6efd', '#dc3545', '#0dcaf0'];

    // -------------------------------------------------------
    // GRÁFICO 1: Línea — Ventas de los últimos 7 días
    // -------------------------------------------------------
    const canvasVentas = document.getElementById('graficaVentas7Dias');
    if (canvasVentas) {
        const etiquetasFechas = <?php echo json_encode($etiquetasFechas); ?>;
        const datosIngresos   = <?php echo json_encode($datosIngresos); ?>;

        new Chart(canvasVentas.getContext('2d'), {
            type: 'line',
            data: {
                labels: etiquetasFechas,
                datasets: [{
                    label: 'Ingresos (COP)',
                    data: datosIngresos,
                    backgroundColor: 'rgba(212, 175, 55, 0.15)',
                    borderColor: '#d4af37',
                    borderWidth: 2.5,
                    pointBackgroundColor: '#212529',
                    pointBorderColor: '#d4af37',
                    pointRadius: 5,
                    pointHoverRadius: 7,
                    fill: true,
                    tension: 0.4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                return ' $' + new Intl.NumberFormat('es-CO').format(context.raw);
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: { color: 'rgba(0,0,0,0.04)' },
                        ticks: {
                            callback: function(value) {
                                return '$' + new Intl.NumberFormat('es-CO').format(value);
                            }
                        }
                    },
                    x: { grid: { display: false } }
                }
            }
        });
    }

    // -------------------------------------------------------
    // GRÁFICO 2: Torta — Top 5 Productos Más Vendidos
    // -------------------------------------------------------
    const canvasTop = document.getElementById('graficaTopProductos');
    if (canvasTop) {
        const nombresProductos    = <?php echo json_encode($nombresTopProductos); ?>;
        const cantidadesProductos = <?php echo json_encode($cantidadesTopProductos); ?>;

        new Chart(canvasTop.getContext('2d'), {
            type: 'doughnut',
            data: {
                labels: nombresProductos,
                datasets: [{
                    data: cantidadesProductos,
                    backgroundColor: coloresTorta,
                    borderColor: bordesTorta,
                    borderWidth: 2,
                    hoverOffset: 10
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '55%',
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            padding: 14,
                            font: { size: 12 },
                            boxWidth: 14
                        }
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                return ' ' + context.label + ': ' + context.raw + ' uds.';
                            }
                        }
                    }
                }
            }
        });
    }

});
</script>