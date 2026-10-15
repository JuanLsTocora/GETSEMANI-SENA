<?php
// /login/procesar.php
session_start();
require_once '../config/conexion.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usuario_ingresado = trim($_POST['usuario'] ?? '');
    $password_ingresada = trim($_POST['password'] ?? '');
    $origen = $_POST['origen'] ?? '';
    $return_url = $_POST['return_url'] ?? $_SERVER['HTTP_REFERER'] ?? '';

    // Función auxiliar para redirigir en caso de error
    $redirect_error = function() use ($origen, $return_url) {
        if ($origen === 'web') {
            if (!empty($return_url)) {
                $base = strtok($return_url, '?');
                header("Location: " . $base . "?error=1");
            } else {
                $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
                $host_only = explode(':', $host)[0];
                header("Location: http://" . $host_only . ":8080/admin?error=1");
            }
        } else {
            $_SESSION['error_login'] = 'El usuario o la contraseña son incorrectos.';
            header("Location: index.php");
        }
        exit();
    };

    if (empty($usuario_ingresado) || empty($password_ingresada)) {
        if ($origen === 'web') {
            $redirect_error();
        } else {
            $_SESSION['error_login'] = 'Por favor, complete todos los campos.';
            header("Location: index.php");
            exit();
        }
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
            $redirect_error();
        }

    } catch (PDOException $e) {
        $redirect_error();
    }

} else {
    header("Location: index.php");
    exit();
}