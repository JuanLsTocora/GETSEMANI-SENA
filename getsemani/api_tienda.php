<?php
// api_tienda.php - Endpoint API para la tienda web
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Content-Type: application/json; charset=UTF-8");

// Manejo de pre-flight OPTIONS
if (isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once __DIR__ . '/config/conexion.php';

$action = $_GET['action'] ?? null;
if (!$action) {
    $inputRaw = @file_get_contents('php://input');
    if ($inputRaw) {
        $inputData = json_decode($inputRaw, true);
        if (isset($inputData['action'])) {
            $action = $inputData['action'];
        }
    }
}

// Función auxiliar para convertir rutas de imágenes a URLs públicas
function obtenerUrlImagen($rutaRelativa) {
    if (empty($rutaRelativa)) return "";
    $rutaLimpia = str_replace('../../', '', $rutaRelativa);
    $rutaLimpia = ltrim($rutaLimpia, '/');
    
    // Aquí forzamos localhost porque la tienda local consultará a localhost
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $scheme = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') ? 'https' : 'http';
    
    return "{$scheme}://{$host}/PHP/Antigravity PRUEBA/GETSEMANI-SENA/getsemani/{$rutaLimpia}";
}

try {
    switch ($action) {
        case 'productos':
            $stmt = $pdo->query("
                SELECT p.id, p.nombre, p.precio_venta, p.descripcion, p.imagen, p.stock_actual, c.nombre AS categoria
                FROM productos p
                LEFT JOIN categorias c ON p.id_categoria = c.id
                WHERE p.estado = 'Activo' AND p.stock_actual > 0
                ORDER BY p.nombre ASC
            ");
            $resultados = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            $productos = [];
            foreach ($resultados as $row) {
                // Parsear la categoría para generar el slug que espera el front (ej: "Imágenes Religiosas" -> "imagenes")
                $catSlug = strtolower(str_replace([' ', 'í', 'á', 'é', 'ó', 'ú'], ['_', 'i', 'a', 'e', 'o', 'u'], $row['categoria']));
                
                $productos[] = [
                    'id' => (string)$row['id'],
                    'name' => $row['nombre'],
                    'price' => (float)$row['precio_venta'],
                    'category' => $catSlug,
                    'categoryName' => $row['categoria'],
                    'material' => 'Catálogo General', // Valor por defecto
                    'image' => obtenerUrlImagen($row['imagen']),
                    'shortDescription' => mb_substr($row['descripcion'], 0, 80) . '...',
                    'description' => $row['descripcion'],
                    'stock' => (int)$row['stock_actual']
                ];
            }
            
            echo json_encode([
                'status' => 'success',
                'data' => $productos
            ], JSON_UNESCAPED_UNICODE);
            break;
            
        case 'crear_pedido':
            $inputRaw = @file_get_contents('php://input');
            $data = json_decode($inputRaw, true);
            
            if (!$data || empty($data['lines'])) {
                throw new Exception("Datos de pedido inválidos o carrito vacío.");
            }
            
            // Iniciar transacción
            $pdo->beginTransaction();
            
            $total = (float)$data['total'];
            $metodo_pago = isset($data['metodo_pago']) ? $data['metodo_pago'] : 'Pedido Web';
            
            // Insertar venta
            $stmtVenta = $pdo->prepare("
                INSERT INTO ventas (total, metodo_pago, estado, created_at)
                VALUES (:total, :metodo_pago, 'Activo', NOW())
            ");
            $stmtVenta->execute([
                ':total' => $total,
                ':metodo_pago' => $metodo_pago
            ]);
            $id_venta = $pdo->lastInsertId();
            
            // Procesar cada línea del pedido
            foreach ($data['lines'] as $line) {
                $id_producto = (int)$line['productId'];
                $cantidad = (int)$line['qty'];
                $precio_unitario = (float)$line['price'];
                $subtotal = $cantidad * $precio_unitario;
                
                // Verificar stock
                $stmtCheck = $pdo->prepare("SELECT stock_actual, nombre FROM productos WHERE id = :id");
                $stmtCheck->execute([':id' => $id_producto]);
                $prod = $stmtCheck->fetch(PDO::FETCH_ASSOC);
                
                if (!$prod || $prod['stock_actual'] < $cantidad) {
                    throw new Exception("Stock insuficiente para el producto ID: {$id_producto}");
                }
                
                // Insertar detalle
                $stmtDetalle = $pdo->prepare("
                    INSERT INTO ventas_detalle (id_venta, id_producto, cantidad, precio_unitario, subtotal)
                    VALUES (:id_venta, :id_producto, :cantidad, :precio_unitario, :subtotal)
                ");
                $stmtDetalle->execute([
                    ':id_venta' => $id_venta,
                    ':id_producto' => $id_producto,
                    ':cantidad' => $cantidad,
                    ':precio_unitario' => $precio_unitario,
                    ':subtotal' => $subtotal
                ]);
                
                // Descontar stock
                $stmtUpdateStock = $pdo->prepare("
                    UPDATE productos SET stock_actual = stock_actual - :cantidad WHERE id = :id
                ");
                $stmtUpdateStock->execute([
                    ':cantidad' => $cantidad,
                    ':id' => $id_producto
                ]);
            }
            
            $pdo->commit();
            
            echo json_encode([
                'status' => 'success',
                'mensaje' => 'Pedido registrado correctamente en el POS.',
                'id_venta' => $id_venta
            ], JSON_UNESCAPED_UNICODE);
            break;
            
        default:
            throw new Exception("Acción no válida.");
    }
} catch (Exception $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'mensaje' => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}
