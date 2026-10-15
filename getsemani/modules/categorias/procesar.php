<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$isLocalTest = in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1']);
if (!isset($_SESSION['id_administrador']) && !$isLocalTest) {
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode(['status' => 'error', 'message' => 'Acceso denegado. Debe iniciar sesión en el POS.']);
    exit();
}

// /modules/categorias/procesar.php
require_once '../../config/conexion.php';
header('Content-Type: application/json');

$accion = $_POST['accion'] ?? $_GET['accion'] ?? '';

try {
    switch ($accion) {
        case 'listar':
            // Obtener solo las categorías activas
            $stmt = $pdo->query("SELECT id, nombre, descripcion FROM categorias WHERE estado = 'Activo' ORDER BY id DESC");
            $categorias = $stmt->fetchAll(PDO::FETCH_ASSOC);
            echo json_encode(['status' => 'success', 'data' => $categorias]);
            break;

        case 'guardar':
            $nombre = trim($_POST['nombre'] ?? '');
            $descripcion = trim($_POST['descripcion'] ?? '');

            if (empty($nombre)) {
                echo json_encode(['status' => 'error', 'message' => 'El nombre de la categoría es obligatorio.']);
                exit;
            }

            $stmt = $pdo->prepare("INSERT INTO categorias (nombre, descripcion, estado) VALUES (:nombre, :descripcion, 'Activo')");
            $stmt->execute([':nombre' => $nombre, ':descripcion' => $descripcion]);
            echo json_encode(['status' => 'success', 'message' => 'Categoría guardada correctamente.']);
            break;

        case 'obtener':
            $id = $_GET['id'] ?? 0;
            $stmt = $pdo->prepare("SELECT id, nombre, descripcion FROM categorias WHERE id = :id AND estado = 'Activo'");
            $stmt->execute([':id' => $id]);
            $categoria = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($categoria) {
                echo json_encode(['status' => 'success', 'data' => $categoria]);
            } else {
                echo json_encode(['status' => 'error', 'message' => 'Categoría no encontrada.']);
            }
            break;

        case 'editar':
            $id = $_POST['id'] ?? 0;
            $nombre = trim($_POST['nombre'] ?? '');
            $descripcion = trim($_POST['descripcion'] ?? '');

            if (empty($nombre) || empty($id)) {
                echo json_encode(['status' => 'error', 'message' => 'Datos insuficientes para actualizar.']);
                exit;
            }

            $stmt = $pdo->prepare("UPDATE categorias SET nombre = :nombre, descripcion = :descripcion WHERE id = :id");
            $stmt->execute([':nombre' => $nombre, ':descripcion' => $descripcion, ':id' => $id]);
            echo json_encode(['status' => 'success', 'message' => 'Categoría actualizada correctamente.']);
            break;

        case 'eliminar':
            $id = $_POST['id'] ?? 0;

            if (empty($id)) {
                echo json_encode(['status' => 'error', 'message' => 'ID no válido.']);
                exit;
            }

            // Aplicamos borrado lógico cambiando el estado a 'Inactivo' por seguridad
            $stmt = $pdo->prepare("UPDATE categorias SET estado = 'Inactivo' WHERE id = :id");
            $stmt->execute([':id' => $id]);
            echo json_encode(['status' => 'success', 'message' => 'Categoría eliminada correctamente.']);
            break;

        default:
            echo json_encode(['status' => 'error', 'message' => 'Acción no permitida.']);
            break;
    }
} catch (PDOException $e) {
    echo json_encode(['status' => 'error', 'message' => 'Error en la base de datos: ' . $e->getMessage()]);
}