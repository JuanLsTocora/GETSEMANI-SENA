<?php
// /logout/index.php
session_start();
require_once '../config/conexion.php';

if (isset($_SESSION['id_administrador'])) {
    try {
        $ip_usuario = $_SERVER['REMOTE_ADDR'];
        $sql_log = "INSERT INTO logs (id_administrador, accion, ip) VALUES (:id_admin, 'Cierre de sesión', :ip)";
        $stmt_log = $pdo->prepare($sql_log);
        $stmt_log->execute([
            ':id_admin' => $_SESSION['id_administrador'],
            ':ip' => $ip_usuario
        ]);
    } catch (Exception $e) {}
}

// Destruir todas las variables de sesión
session_unset();
session_destroy();

// Redirigir directamente a la página principal de la tienda web
$host = $_SERVER['HTTP_HOST'] ?? '';
$is_local = ($host === 'localhost' || strpos($host, '127.0.0.1') !== false);

if ($is_local) {
    $url_tienda_web = 'http://localhost:8080/prueba_getsemani/';
} else {
    $uri = $_SERVER['REQUEST_URI'] ?? '';
    if (preg_match('#^(.*?)/pos/#i', $uri, $matches)) {
        $base = $matches[1];
        $url_tienda_web = ($base === '' ? '/' : $base . '/');
    } else {
        $url_tienda_web = '/prueba_getsemani/';
    }
}

header("Location: " . $url_tienda_web);
exit();
?>
