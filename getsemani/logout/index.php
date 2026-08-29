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

// Redirigir a la tienda web
header("Location: ../../");
exit();
?>
