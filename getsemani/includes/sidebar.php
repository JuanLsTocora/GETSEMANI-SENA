<?php
// /includes/sidebar.php
$current_page = basename(dirname($_SERVER['PHP_SELF']));
?>
<nav id="sidebar">
    <div class="sidebar-header text-center">
        <h4 class="mb-0 fw-bold text-dorado">GETSEMANÍ</h4>
        <small class="text-muted">Sistema POS</small>
    </div>

    <ul class="list-unstyled components">
        <li class="<?php echo ($current_page == 'dashboard') ? 'active' : ''; ?>">
            <a href="../../modules/dashboard/index.php"><i class="fa-solid fa-chart-line"></i> Dashboard</a>
        </li>
        <li class="<?php echo ($current_page == 'categorias') ? 'active' : ''; ?>">
            <a href="../../modules/categorias/index.php"><i class="fa-solid fa-tags"></i> Categorías</a>
        </li>
        <li class="<?php echo ($current_page == 'productos') ? 'active' : ''; ?>">
            <a href="../../modules/productos/index.php"><i class="fa-solid fa-cross"></i> Productos</a>
        </li>
        <li class="<?php echo ($current_page == 'inventario') ? 'active' : ''; ?>">
            <a href="../../modules/inventario/index.php"><i class="fa-solid fa-boxes-stacked"></i> Inventario</a>
        </li>
        <li class="<?php echo ($current_page == 'punto_venta') ? 'active' : ''; ?>">
            <a href="../../modules/punto_venta/index.php"><i class="fa-solid fa-cash-register"></i> Punto de Venta</a>
        </li>
        <li class="<?php echo ($current_page == 'historial_ventas') ? 'active' : ''; ?>">
            <a href="../../modules/historial_ventas/index.php"><i class="fa-solid fa-receipt"></i> Historial Ventas</a>
        </li>
        <li class="<?php echo ($current_page == 'reportes') ? 'active' : ''; ?>">
            <a href="../../modules/reportes/index.php"><i class="fa-solid fa-file-invoice-dollar"></i> Reportes</a>
        </li>
        <li class="<?php echo ($current_page == 'banners') ? 'active' : ''; ?>">
            <a href="../../modules/banners/index.php"><i class="fa-solid fa-images"></i> Gestión de Banners</a>
        </li>
        <li class="<?php echo ($current_page == 'promociones') ? 'active' : ''; ?>">
            <a href="../../modules/promociones/index.php"><i class="fa-solid fa-photo-film"></i> Ofertas y Videos</a>
        </li>
        <li class="<?php echo ($current_page == 'configuracion') ? 'active' : ''; ?>">
            <a href="../../modules/configuracion/index.php"><i class="fa-solid fa-gear"></i> Configuración</a>
        </li>
    </ul>
</nav>
