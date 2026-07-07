<?php
// /logout/index.php
session_start();
require_once '../config/conexion.php';

// Si hay una sesión activa, registramos el cierre en logs
if (isset($_SESSION['id_administrador'])) {
    try {
        $ip_usuario = $_SERVER['REMOTE_ADDR'];
        $accion = "Cierre de sesión";
        
        $sql_log = "INSERT INTO logs (id_administrador, accion, ip) VALUES (:id_admin, :accion, :ip)";
        $stmt_log = $pdo->prepare($sql_log);
        $stmt_log->execute([
            ':id_admin' => $_SESSION['id_administrador'],
            ':accion' => $accion,
            ':ip' => $ip_usuario
        ]);
    } catch (PDOException $e) {
        // En caso de error al guardar el log, continuamos para asegurar que la sesión se cierre
    }
}

// Destruir todas las variables de sesión
session_unset();
session_destroy();

// Redirigir al login
header("Location: ../login/index.php");
exit();
?>