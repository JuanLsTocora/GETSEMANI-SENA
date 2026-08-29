<?php
// /includes/navbar.php
?>
<div id="content">
    <nav class="navbar navbar-expand-lg navbar-custom py-3 px-4">
        <div class="container-fluid">
            <button type="button" id="sidebarCollapse" class="btn bg-dorado">
                <i class="fa-solid fa-bars"></i>
            </button>
            
            <div class="ms-auto d-flex align-items-center">
                <span class="me-3 fw-bold text-dark">
                    <i class="fa-solid fa-user-circle me-1 text-dorado"></i> 
                    <?php echo isset($_SESSION['nombre_admin']) ? $_SESSION['nombre_admin'] : 'Administrador'; ?>
                </span>
                <a href="../../" class="btn btn-outline-dark btn-sm me-2" title="Ir a la Tienda Web">
                    <i class="fa-solid fa-store me-1 text-dorado"></i> Tienda Web
                </a>
                <a href="../../logout/index.php" class="btn btn-dark btn-sm" title="Cerrar Sesión">
                    <i class="fa-solid fa-sign-out-alt"></i> Salir
                </a>
            </div>
        </div>
    </nav>
    
    <!-- Inicio del contenedor donde se inyectará el módulo -->
    <div class="container-fluid p-4">
