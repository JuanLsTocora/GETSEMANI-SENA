<?php
// /index.php
session_start();

// Si existe la sesión del administrador, redirigir al Dashboard
if (isset($_SESSION['id_administrador'])) {
    header("Location: modules/dashboard/index.php");
    exit();
} else {
    // Si no, redirigir al Login
    header("Location: login/index.php");
    exit();
}
?>
