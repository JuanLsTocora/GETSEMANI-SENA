<?php
// /modules/reportes/index.php
// Módulo de Reportes y Estadísticas — POS GETSEMANÍ
// Dashboard visual completo con gráficas Chart.js y tarjetas KPI

require_once '../../config/conexion.php';
require_once '../../includes/header.php';
require_once '../../includes/sidebar.php';
require_once '../../includes/navbar.php';
?>

<!-- Estilos adicionales para el módulo de reportes -->
<style>
    /* Tarjetas KPI con efecto hover premium */
    .kpi-reportes {
        border-left: 4px solid var(--dorado);
        border-radius: 12px;
        transition: all 0.3s ease;
        overflow: hidden;
        position: relative;
    }
    .kpi-reportes::before {
        content: '';
        position: absolute;
        top: 0;
        right: 0;
        width: 100px;
        height: 100%;
        background: linear-gradient(135deg, transparent 0%, rgba(212, 175, 55, 0.03) 100%);
        pointer-events: none;
    }
    .kpi-reportes:hover {
        transform: translateY(-4px);
        box-shadow: 0 8px 25px rgba(0,0,0,0.1) !important;
    }
    .kpi-reportes .kpi-icono {
        width: 56px;
        height: 56px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        transition: all 0.3s ease;
    }
    .kpi-reportes:hover .kpi-icono {
        transform: scale(1.1);
    }

    /* Cards de gráficas */
    .chart-card {
        border-radius: 12px;
        overflow: hidden;
        transition: all 0.3s ease;
    }
    .chart-card:hover {
        box-shadow: 0 8px 25px rgba(0,0,0,0.08) !important;
    }
    .chart-card .card-header {
        background: linear-gradient(135deg, #ffffff 0%, #fafafa 100%);
        border-bottom: 1px solid rgba(212, 175, 55, 0.2);
    }

    /* Contenedor de gráfica fijo */
    .chart-container {
        position: relative;
        height: 320px;
        width: 100%;
    }
    .chart-container-sm {
        position: relative;
        height: 280px;
        width: 100%;
    }

    /* Animación de carga (skeleton) */
    .loading-placeholder {
        background: linear-gradient(90deg, #f0f0f0 25%, #e0e0e0 50%, #f0f0f0 75%);
        background-size: 200% 100%;
        animation: shimmer 1.5s infinite;
        border-radius: 8px;
        height: 100%;
        min-height: 200px;
    }
    @keyframes shimmer {
        0% { background-position: 200% 0; }
        100% { background-position: -200% 0; }
    }

    /* Badge de estado */
    .badge-periodo {
        font-size: 0.7rem;
        padding: 4px 10px;
        border-radius: 20px;
    }
</style>

<!-- ============================================================
     ENCABEZADO DE PÁGINA
     ============================================================ -->
<div class="row mb-4 align-items-center">
    <div class="col">
        <h3 class="fw-bold text-dark mb-1">
            <i class="fa-solid fa-chart-pie text-dorado me-2"></i> Reportes y Estadísticas
        </h3>
        <p class="text-muted mb-0">
            <i class="fa-solid fa-calendar-day me-1"></i>
            <?php echo date('l, d \d\e F \d\e Y', strtotime('today')); ?> — 
            Análisis completo del rendimiento de tu negocio.
        </p>
    </div>
    <div class="col-auto">
        <button class="btn btn-dark btn-sm" onclick="location.reload();">
            <i class="fa-solid fa-rotate me-1"></i> Actualizar Datos
        </button>
    </div>
</div>

<!-- ============================================================
     FILA DE KPIs (4 Tarjetas principales)
     ============================================================ -->
<div class="row g-4 mb-4">

    <!-- KPI: Ventas del Día -->
    <div class="col-xl-3 col-md-6">
        <div class="card kpi-reportes border-0 shadow-sm h-100">
            <div class="card-body p-4">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-uppercase fw-bold text-success mb-1" style="font-size: 0.75rem; letter-spacing: 0.05em;">
                            Ventas de Hoy
                        </div>
                        <div class="h4 fw-bold text-dark mb-1" id="kpi-ventas-hoy">
                            <div class="loading-placeholder" style="width: 120px; height: 28px; min-height: 28px;"></div>
                        </div>
                        <small class="text-muted" id="kpi-trans-hoy">Cargando...</small>
                    </div>
                    <div class="kpi-icono bg-success bg-opacity-10">
                        <i class="fa-solid fa-calendar-day fa-lg text-success"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- KPI: Ventas del Mes -->
    <div class="col-xl-3 col-md-6">
        <div class="card kpi-reportes border-0 shadow-sm h-100" style="border-left-color: #0d6efd !important;">
            <div class="card-body p-4">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-uppercase fw-bold text-primary mb-1" style="font-size: 0.75rem; letter-spacing: 0.05em;">
                            Ventas del Mes
                        </div>
                        <div class="h4 fw-bold text-dark mb-1" id="kpi-ventas-mes">
                            <div class="loading-placeholder" style="width: 120px; height: 28px; min-height: 28px;"></div>
                        </div>
                        <small class="text-muted" id="kpi-trans-mes">Cargando...</small>
                    </div>
                    <div class="kpi-icono bg-primary bg-opacity-10">
                        <i class="fa-solid fa-sack-dollar fa-lg text-primary"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- KPI: Ganancia del Mes -->
    <div class="col-xl-3 col-md-6">
        <div class="card kpi-reportes border-0 shadow-sm h-100" style="border-left-color: #198754 !important;">
            <div class="card-body p-4">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-uppercase fw-bold text-success mb-1" style="font-size: 0.75rem; letter-spacing: 0.05em;">
                            Ganancia Neta del Mes
                        </div>
                        <div class="h4 fw-bold text-dark mb-1" id="kpi-ganancia-mes">
                            <div class="loading-placeholder" style="width: 120px; height: 28px; min-height: 28px;"></div>
                        </div>
                        <small class="text-muted">Utilidad limpia</small>
                    </div>
                    <div class="kpi-icono bg-success bg-opacity-10">
                        <i class="fa-solid fa-hand-holding-dollar fa-lg text-success"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- KPI: Producto Estrella -->
    <div class="col-xl-3 col-md-6">
        <div class="card kpi-reportes border-0 shadow-sm h-100" style="border-left-color: #d4af37 !important;">
            <div class="card-body p-4">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-uppercase fw-bold text-warning mb-1" style="font-size: 0.75rem; letter-spacing: 0.05em;">
                            Producto Estrella ⭐
                        </div>
                        <div class="h6 fw-bold text-dark mb-1" id="kpi-producto-estrella">
                            <div class="loading-placeholder" style="width: 140px; height: 22px; min-height: 22px;"></div>
                        </div>
                        <small class="text-muted" id="kpi-estrella-qty">Cargando...</small>
                    </div>
                    <div class="kpi-icono" style="background: rgba(212, 175, 55, 0.1);">
                        <i class="fa-solid fa-star fa-lg text-dorado"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

</div>
<!-- FIN FILA KPIs -->

<!-- ============================================================
     FILA 1 DE GRÁFICOS: Ventas 7 Días + Top 5 Productos
     ============================================================ -->
<div class="row g-4 mb-4">

    <!-- Gráfica de Líneas: Evolución de ventas 7 días -->
    <div class="col-xl-7">
        <div class="card chart-card border-0 shadow-sm h-100">
            <div class="card-header py-3 px-4">
                <div class="d-flex align-items-center justify-content-between">
                    <div class="d-flex align-items-center">
                        <i class="fa-solid fa-chart-line text-dorado me-2"></i>
                        <h6 class="fw-bold text-dark mb-0">Evolución de Ventas — Últimos 7 Días</h6>
                    </div>
                    <span class="badge bg-dark badge-periodo">Semanal</span>
                </div>
            </div>
            <div class="card-body p-4">
                <div class="chart-container">
                    <canvas id="chartVentas7Dias"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- Gráfica de Barras: Top 5 Más Vendidos -->
    <div class="col-xl-5">
        <div class="card chart-card border-0 shadow-sm h-100">
            <div class="card-header py-3 px-4">
                <div class="d-flex align-items-center justify-content-between">
                    <div class="d-flex align-items-center">
                        <i class="fa-solid fa-ranking-star text-dorado me-2"></i>
                        <h6 class="fw-bold text-dark mb-0">Top 5 — Productos Más Vendidos</h6>
                    </div>
                    <span class="badge bg-dark badge-periodo">Mes actual</span>
                </div>
            </div>
            <div class="card-body p-4">
                <div class="chart-container">
                    <canvas id="chartTopProductos"></canvas>
                </div>
            </div>
        </div>
    </div>

</div>

<!-- ============================================================
     FILA 2 DE GRÁFICOS: Ventas por Categoría + Métodos de Pago
     ============================================================ -->
<div class="row g-4 mb-4">

    <!-- Gráfica de Pastel: Ventas por Categoría -->
    <div class="col-xl-6">
        <div class="card chart-card border-0 shadow-sm h-100">
            <div class="card-header py-3 px-4">
                <div class="d-flex align-items-center justify-content-between">
                    <div class="d-flex align-items-center">
                        <i class="fa-solid fa-chart-pie text-dorado me-2"></i>
                        <h6 class="fw-bold text-dark mb-0">Ventas por Categoría Religiosa</h6>
                    </div>
                    <span class="badge bg-dark badge-periodo">Mes actual</span>
                </div>
            </div>
            <div class="card-body p-4">
                <div class="chart-container">
                    <canvas id="chartVentasCategoria"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- Gráfica de Anillo: Métodos de Pago -->
    <div class="col-xl-6">
        <div class="card chart-card border-0 shadow-sm h-100">
            <div class="card-header py-3 px-4">
                <div class="d-flex align-items-center justify-content-between">
                    <div class="d-flex align-items-center">
                        <i class="fa-solid fa-money-bill-transfer text-dorado me-2"></i>
                        <h6 class="fw-bold text-dark mb-0">Distribución de Métodos de Pago</h6>
                    </div>
                    <span class="badge bg-dark badge-periodo">Mes actual</span>
                </div>
            </div>
            <div class="card-body p-4">
                <div class="chart-container">
                    <canvas id="chartMetodosPago"></canvas>
                </div>
            </div>
        </div>
    </div>

</div>

<!-- ============================================================
     FILA 3: Productos menos vendidos + Evolución del Mes
     ============================================================ -->
<div class="row g-4 mb-4">

    <!-- Gráfica de Barras: Bottom 5 Productos menos vendidos -->
    <div class="col-xl-5">
        <div class="card chart-card border-0 shadow-sm h-100">
            <div class="card-header py-3 px-4">
                <div class="d-flex align-items-center justify-content-between">
                    <div class="d-flex align-items-center">
                        <i class="fa-solid fa-arrow-down-short-wide text-danger me-2"></i>
                        <h6 class="fw-bold text-dark mb-0">Productos Menos Vendidos</h6>
                    </div>
                    <span class="badge bg-danger badge-periodo">Atención</span>
                </div>
            </div>
            <div class="card-body p-4">
                <div class="chart-container-sm">
                    <canvas id="chartBottomProductos"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- Gráfica de Área: Evolución de ventas del mes completo -->
    <div class="col-xl-7">
        <div class="card chart-card border-0 shadow-sm h-100">
            <div class="card-header py-3 px-4">
                <div class="d-flex align-items-center justify-content-between">
                    <div class="d-flex align-items-center">
                        <i class="fa-solid fa-chart-area text-primary me-2"></i>
                        <h6 class="fw-bold text-dark mb-0">Evolución de Ventas — <?php echo date('F Y'); ?></h6>
                    </div>
                    <span class="badge bg-primary badge-periodo">Mes completo</span>
                </div>
            </div>
            <div class="card-body p-4">
                <div class="chart-container-sm">
                    <canvas id="chartVentasMes"></canvas>
                </div>
            </div>
        </div>
    </div>

</div>

<!-- ============================================================
     TABLA: Alertas de Stock Bajo
     ============================================================ -->
<div class="row mb-4">
    <div class="col-12">
        <div class="card chart-card border-0 shadow-sm">
            <div class="card-header py-3 px-4">
                <div class="d-flex align-items-center justify-content-between">
                    <div class="d-flex align-items-center">
                        <i class="fa-solid fa-triangle-exclamation text-danger me-2"></i>
                        <h6 class="fw-bold text-dark mb-0">Alertas de Inventario — Productos por Reponer</h6>
                    </div>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0 align-middle">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-4" width="40%">Producto</th>
                                <th width="25%">Categoría</th>
                                <th width="15%" class="text-center">Stock Mínimo</th>
                                <th width="20%" class="text-center">Stock Actual</th>
                            </tr>
                        </thead>
                        <tbody id="tablaStockBajoBody">
                            <tr>
                                <td colspan="4" class="text-center py-4">
                                    <div class="loading-placeholder" style="width: 200px; height: 20px; min-height: 20px; margin: 0 auto;"></div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once '../../includes/footer.php'; ?>

<!-- Script de Reportes (después del footer que ya carga jQuery, Bootstrap, Chart.js y SweetAlert2) -->
<script src="reportes.js"></script>
