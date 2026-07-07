<?php
// /login/procesar.php
session_start();
require_once '../config/conexion.php';

// Validar que los datos vengan por POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // Sanitizar entrada
    $usuario_ingresado = trim($_POST['usuario']);
    $password_ingresada = trim($_POST['password']);

    // Validar campos vacíos
    if (empty($usuario_ingresado) || empty($password_ingresada)) {
        $_SESSION['error_login'] = 'Por favor, complete todos los campos.';
        header("Location: index.php");
        exit();
    }

    try {
        // Consultar el administrador (Solo hay 1 registro)
        $sql = "SELECT id, nombre, password FROM administrador WHERE usuario = :usuario LIMIT 1";
        $stmt = $pdo->prepare($sql);
        $stmt->bindParam(':usuario', $usuario_ingresado, PDO::PARAM_STR);
        $stmt->execute();
        
        $admin = $stmt->fetch();

        // Verificar si existe el usuario y si la contraseña es correcta
        if ($admin && password_verify($password_ingresada, $admin['password'])) {
            
            // Generar variables de sesión
            $_SESSION['id_administrador'] = $admin['id'];
            $_SESSION['nombre_admin'] = $admin['nombre'];

            // Registrar la acción en los logs
            $ip_usuario = $_SERVER['REMOTE_ADDR'];
            $accion = "Inicio de sesión exitoso";
            
            $sql_log = "INSERT INTO logs (id_administrador, accion, ip) VALUES (:id_admin, :accion, :ip)";
            $stmt_log = $pdo->prepare($sql_log);
            $stmt_log->execute([
                ':id_admin' => $admin['id'],
                ':accion' => $accion,
                ':ip' => $ip_usuario
            ]);

            // Redirigir al Dashboard
            header("Location: ../modules/dashboard/index.php");
            exit();

        } else {
            // Credenciales incorrectas
            $_SESSION['error_login'] = 'El usuario o la contraseña son incorrectos.';
            header("Location: index.php");
            exit();
        }

    } catch (PDOException $e) {
        $_SESSION['error_login'] = 'Error interno del servidor.';
        header("Location: index.php");
        exit();
    }

} else {
    // Si alguien intenta acceder directamente a este archivo por URL
    header("Location: index.php");
    exit();
}
?>