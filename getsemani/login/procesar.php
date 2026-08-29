<?php
// /login/procesar.php
session_start();
require_once '../config/conexion.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usuario_ingresado = trim($_POST['usuario'] ?? '');
    $password_ingresada = trim($_POST['password'] ?? '');
    $origen = $_POST['origen'] ?? '';

    if (empty($usuario_ingresado) || empty($password_ingresada)) {
        if ($origen === 'web') {
            header("Location: ../../admin?error=1");
        } else {
            $_SESSION['error_login'] = 'Por favor, complete todos los campos.';
            header("Location: index.php");
        }
        exit();
    }

    try {
        $sql = "SELECT id, nombre, password FROM administrador WHERE usuario = :usuario LIMIT 1";
        $stmt = $pdo->prepare($sql);
        $stmt->bindParam(':usuario', $usuario_ingresado, PDO::PARAM_STR);
        $stmt->execute();
        
        $admin = $stmt->fetch();

        if ($admin && password_verify($password_ingresada, $admin['password'])) {
            $_SESSION['id_administrador'] = $admin['id'];
            $_SESSION['nombre_admin'] = $admin['nombre'];

            try {
                $ip_usuario = $_SERVER['REMOTE_ADDR'];
                $sql_log = "INSERT INTO logs (id_administrador, accion, ip) VALUES (:id_admin, 'Inicio de sesión exitoso', :ip)";
                $stmt_log = $pdo->prepare($sql_log);
                $stmt_log->execute([':id_admin' => $admin['id'], ':ip' => $ip_usuario]);
            } catch (Exception $ex) {}

            // Redirige directamente al Dashboard del POS sin pedir login de nuevo
            header("Location: ../modules/dashboard/index.php");
            exit();

        } else {
            if ($origen === 'web') {
                header("Location: ../../admin?error=1");
            } else {
                $_SESSION['error_login'] = 'El usuario o la contraseña son incorrectos.';
                header("Location: index.php");
            }
            exit();
        }

    } catch (PDOException $e) {
        if ($origen === 'web') {
            header("Location: ../../admin?error=1");
        } else {
            $_SESSION['error_login'] = 'Error interno del servidor.';
            header("Location: index.php");
        }
        exit();
    }

} else {
    header("Location: index.php");
    exit();
}
