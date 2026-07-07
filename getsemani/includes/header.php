<?php
// /includes/header.php
session_start();

// Validar seguridad: Si no hay sesión, redireccionar al login
if (!isset($_SESSION['id_administrador'])) {
    header("Location: ../../login/index.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>GETSEMANÍ - Panel Administrativo</title>
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- FontAwesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <!-- DataTables -->
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
    <!-- SweetAlert2 -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <style>
        :root {
            --dorado: #d4af37;
            --negro: #212529;
            --gris: #f8f9fa;
            --blanco: #ffffff;
        }
        body {
            background-color: var(--gris);
            overflow-x: hidden;
        }
        /* Estructura del menú lateral */
        .wrapper {
            display: flex;
            width: 100%;
            align-items: stretch;
        }
        #sidebar {
            min-width: 250px;
            max-width: 250px;
            background: var(--negro);
            color: var(--blanco);
            min-height: 100vh;
            transition: all 0.3s;
        }
        #sidebar.active {
            margin-left: -250px;
        }
        #sidebar .sidebar-header {
            padding: 20px;
            background: #1a1e21;
            border-bottom: 2px solid var(--dorado);
        }
        #sidebar ul.components {
            padding: 20px 0;
        }
        #sidebar ul li a {
            padding: 15px 20px;
            font-size: 1.05em;
            display: block;
            color: rgba(255,255,255,0.8);
            text-decoration: none;
            transition: 0.2s;
        }
        #sidebar ul li a:hover, #sidebar ul li.active > a {
            color: var(--dorado);
            background: rgba(255,255,255,0.05);
            border-left: 4px solid var(--dorado);
        }
        #sidebar ul li a i {
            margin-right: 10px;
            width: 20px;
            text-align: center;
        }
        #content {
            width: 100%;
            padding: 0;
            min-height: 100vh;
            transition: all 0.3s;
        }
        .navbar-custom {
            background-color: var(--blanco);
            box-shadow: 0 2px 5px rgba(0,0,0,0.05);
        }
        /* Utilidades para los módulos */
        .card-kpi {
            border-left: 4px solid var(--dorado);
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
        }
        .text-dorado {
            color: var(--dorado) !important;
        }
        .bg-dorado {
            background-color: var(--dorado) !important;
            color: white;
        }
    </style>
</head>
<body>
<div class="wrapper">
