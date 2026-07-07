<?php
// /modules/dashboard/index.php

// 1. Incluir dependencias visuales y de conexión
require_once '../../includes/header.php';
require_once '../../includes/sidebar.php';
require_once '../../includes/navbar.php';
require_once '../../config/conexion.php';

// --- EXTRACCIÓN DE DATOS (PDO) ---

// A. Ventas del día
$stmt_dia = $pdo->query("SELECT SUM(total) as total_dia FROM ventas WHERE DATE(created_at) = CURDATE() AND estado = 'Activo'");
$ventas_dia = $stmt_dia->fetch()['total_dia'] ?? 0;

// B. Ventas del mes
$stmt_mes = $pdo->query("SELECT SUM(total) as total_mes FROM ventas WHERE MONTH(created_at) = MONTH(CURDATE()) AND YEAR(created_at) = YEAR(CURDATE()) AND estado = 'Activo'");
$ventas_mes = $stmt_mes->fetch()['total_mes'] ?? 0;

// C. Total de Productos en catálogo
$stmt_prod = $pdo->query("SELECT COUNT(id) as total_productos FROM productos WHERE estado = 'Activo'");
$total_productos = $stmt_prod->fetch()['total_productos'] ?? 0;

// D. Productos con stock bajo
$stmt_stock = $pdo->query("SELECT COUNT(id) as stock_bajo FROM productos WHERE stock_actual <= stock_minimo AND estado = 'Activo'");
$stock_bajo = $stmt_stock->fetch()['stock_bajo'] ?? 0;

// E. Datos para Chart.js (Ventas de los últimos 7 días)
$dias_grafica = [];
$totales_grafica = [];

for ($i = 6; $i >= 0; $i--) {
    $fecha_obj = new DateTime("-$i days");
    $fecha_str = $fecha_obj->format('Y-m-d');
    $fecha_label = $fecha_obj->format('d/m');
    
    $stmt_grafica = $pdo->prepare("SELECT SUM(total) as total FROM ventas WHERE DATE(created_at) = :fecha AND estado = 'Activo'");
    $stmt_grafica->execute([':fecha' => $fecha_str]);
    $resultado = $stmt_grafica->fetch();
    
    $dias_grafica[] = $fecha_label;
    $totales_grafica[] = $resultado['total'] ?? 0;
}
?>

<div class="row mb-4">
    <div class="col-12">
        <h3 class="fw-bold text-dark"><i class="fa-solid fa-chart-pie text-dorado"></i> Resumen General</h3>
        <p class="text-muted">Métricas principales de inventario y ventas físicas.</p>
    </div>
</div>

<!-- Tarjetas Estadísticas -->
<div class="row g-4 mb-4">
    
    <!-- Ventas Hoy -->
    <div class="col-xl-3 col-md-6">
        <div class="card card-kpi h-100 py-2">
            <div class="card-body">
                <div class="row align-items-center">
                    <div class="col">
                        <div class="text-xs fw-bold text-success text-uppercase mb-1">Ventas del Día</div>
                        <div class="h5 mb-0 fw-bold text-dark">$<?php echo number_format($ventas_dia, 2); ?></div>
                    </div>
                    <div class="col-auto">
                        <i class="fa-solid fa-calendar-day fa-2x text-muted opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Ventas Mes -->
    <div class="col-xl-3 col-md-6">
        <div class="card card-kpi h-100 py-2">
            <div class="card-body">
                <div class="row align-items-center">
                    <div class="col">
                        <div class="text-xs fw-bold text-primary text-uppercase mb-1">Ventas del Mes</div>
                        <div class="h5 mb-0 fw-bold text-dark">$<?php echo number_format($ventas_mes, 2); ?></div>
                    </div>
                    <div class="col-auto">
                        <i class="fa-solid fa-calendar-alt fa-2x text-muted opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Total Productos -->
    <div class="col-xl-3 col-md-6">
        <div class="card card-kpi h-100 py-2">
            <div class="card-body">
                <div class="row align-items-center">
                    <div class="col">
                        <div class="text-xs fw-bold text-info text-uppercase mb-1">Productos Registrados</div>
                        <div class="h5 mb-0 fw-bold text-dark"><?php echo $total_productos; ?></div>
                    </div>
                    <div class="col-auto">
                        <i class="fa-solid fa-box fa-2x text-muted opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Stock Crítico -->
    <div class="col-xl-3 col-md-6">
        <div class="card card-kpi h-100 py-2" style="border-left-color: #dc3545;">
            <div class="card-body">
                <div class="row align-items-center">
                    <div class="col">
                        <div class="text-xs fw-bold text-danger text-uppercase mb-1">Stock Bajo</div>
                        <div class="h5 mb-0 fw-bold text-dark"><?php echo $stock_bajo; ?></div>
                    </div>
                    <div class="col-auto">
                        <i class="fa-solid fa-triangle-exclamation fa-2x text-danger opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Gráfica de Chart.js -->
<div class="row">
    <div class="col-xl-8 col-lg-7">
        <div class="card shadow-sm mb-4 border-0">
            <div class="card-header py-3 bg-white border-bottom-0">
                <h6 class="m-0 fw-bold text-dark">Dinámica de Ingresos (Últimos 7 días)</h6>
            </div>
            <div class="card-body">
                <!-- Contenedor del Canvas para la gráfica -->
                <div style="height: 300px; width: 100%;">
                    <canvas id="graficaVentas"></canvas>
                </div>
            </div>
        </div>
    </div>
</div>

<?php 
// 2. Incluir los scripts de cierre
require_once '../../includes/footer.php'; 
?>

<!-- Script de Inicialización de Chart.js -->
<script>
document.addEventListener("DOMContentLoaded", function() {
    
    // Inyectar datos calculados en PHP hacia JavaScript[cite: 4]
    const etiquetasFechas = <?php echo json_encode($dias_grafica); ?>;
    const datosIngresos = <?php echo json_encode($totales_grafica); ?>;

    const ctx = document.getElementById('graficaVentas').getContext('2d');
    
    new Chart(ctx, {
        type: 'line',
        data: {
            labels: etiquetasFechas,
            datasets: [{
                label: 'Ingresos COP',
                data: datosIngresos,
                backgroundColor: 'rgba(212, 175, 55, 0.2)', // Dorado transparente
                borderColor: '#d4af37', // Dorado sólido
                borderWidth: 2,
                pointBackgroundColor: '#212529', // Negro
                pointBorderColor: '#fff',
                fill: true,
                tension: 0.3 // Efecto curva
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        callback: function(value) {
                            return '$' + value;
                        }
                    }
                }
            }
        }
    });
});
</script>