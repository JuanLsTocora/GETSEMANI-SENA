<?php
// /config/conexion.php

$host = 'localhost';
$dbname = 'getsemani_pos';
$usuario_db = 'root'; // Usuario por defecto en XAMPP
$password_db = '';    // Sin contraseña por defecto en XAMPP

try {
    // Instanciar PDO
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $usuario_db, $password_db);
    
    // Configurar el manejo de errores para que lance excepciones
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Configurar el modo de obtención de datos a un arreglo asociativo
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    // Si hay error, detener la ejecución y mostrar mensaje
    die("Error de conexión a la base de datos: " . $e->getMessage());
}
?>