<?php
// test.php - Diagnóstico de conexión en cPanel
error_reporting(E_ALL);
ini_set('display_errors', 1);

header('Content-Type: text/html; charset=UTF-8');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Diagnóstico POS Getsemaní</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light p-4">
<div class="container" style="max-width: 650px;">
    <div class="card shadow-sm border-0">
        <div class="card-header bg-dark text-white fw-bold">
            Diagnóstico de Conexión - POS Getsemaní
        </div>
        <div class="card-body">
            <h5>1. Versión de PHP</h5>
            <p class="badge bg-success fs-6">PHP <?= phpversion() ?></p>
            
            <hr>
            <h5>2. Archivo conexion.php</h5>
            <?php
            if (file_exists(__DIR__ . '/config/conexion.php')) {
                echo '<p class="text-success">✔ config/conexion.php existe.</p>';
                require_once __DIR__ . '/config/conexion.php';
            } else {
                echo '<p class="text-danger">✖ config/conexion.php NO encontrado.</p>';
            }
            ?>

            <hr>
            <h5>3. Conexión a Base de Datos (PDO)</h5>
            <?php
            if (isset($pdo)) {
                echo '<div class="alert alert-success">✔ Conexión establecida con éxito a MySQL.</div>';
                
                // Probar tabla productos
                try {
                    $stmt = $pdo->query("SELECT COUNT(*) as total FROM productos");
                    $total = $stmt->fetchColumn();
                    echo '<p class="text-success">✔ Tabla <b>productos</b> encontrada: <b>' . $total . '</b> productos registrados.</p>';
                } catch (Exception $e) {
                    echo '<p class="text-danger">✖ Error al consultar productos: ' . $e->getMessage() . '</p>';
                }

                // Probar tabla categorias
                try {
                    $stmt = $pdo->query("SELECT COUNT(*) as total FROM categorias");
                    $total = $stmt->fetchColumn();
                    echo '<p class="text-success">✔ Tabla <b>categorias</b> encontrada: <b>' . $total . '</b> categorías registradas.</p>';
                } catch (Exception $e) {
                    echo '<p class="text-danger">✖ Error al consultar categorias: ' . $e->getMessage() . '</p>';
                }

                // Probar tabla banners_inicio
                try {
                    $stmt = $pdo->query("SELECT COUNT(*) as total FROM banners_inicio");
                    $total = $stmt->fetchColumn();
                    echo '<p class="text-success">✔ Tabla <b>banners_inicio</b> encontrada: <b>' . $total . '</b> banners registrados.</p>';
                } catch (Exception $e) {
                    echo '<p class="text-warning">⚠ Tabla banners_inicio no existe o error: ' . $e->getMessage() . '</p>';
                }

            } else {
                echo '<div class="alert alert-danger">✖ No hay objeto $pdo disponible. Revisa conexion.php</div>';
            }
            ?>

            <hr>
            <h5>4. Enlaces de prueba</h5>
            <ul>
                <li><a href="api_tienda.php?action=productos" target="_blank">api_tienda.php?action=productos</a></li>
                <li><a href="login/index.php" target="_blank">Login POS</a></li>
                <li><a href="../" target="_blank">Tienda Web (React)</a></li>
            </ul>
        </div>
    </div>
</div>
</body>
</html>
