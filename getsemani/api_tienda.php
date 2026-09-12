<?php
// api_tienda.php - Endpoint API para la tienda web
ini_set('display_errors', 0);
error_reporting(E_ALL);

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

// Auto-migración defensiva de la base de datos (material y galería)
try {
    $pdo->exec("ALTER TABLE productos ADD COLUMN material VARCHAR(100) DEFAULT 'General'");
} catch (Throwable $tMig1) {}

// Limpieza de números de venta vacíos para evitar colisión de unicidad
try {
    $pdo->exec("UPDATE ventas SET numero_venta = CONCAT('WEB-', id, '-', UNIX_TIMESTAMP(created_at)) WHERE numero_venta = '' OR numero_venta IS NULL");
} catch (Throwable $tMig3) {}

try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS productos_imagenes (
        id INT AUTO_INCREMENT PRIMARY KEY,
        id_producto INT NOT NULL,
        ruta_imagen VARCHAR(255) NOT NULL,
        orden INT DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX (id_producto)
    )");
} catch (Throwable $tMig2) {}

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
    $rutaLimpia = str_replace(['../../', '../', './'], '', $rutaRelativa);
    $rutaLimpia = ltrim($rutaLimpia, '/');
    
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $scheme = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') ? 'https' : 'http';
    $dirActual = isset($_SERVER['SCRIPT_NAME']) ? dirname($_SERVER['SCRIPT_NAME']) : '';
    $dirActual = rtrim(str_replace('\\', '/', $dirActual), '/.');
    if ($dirActual === '.') $dirActual = '';
    
    return "{$scheme}://{$host}{$dirActual}/{$rutaLimpia}";
}

try {
    switch ($action) {
        case 'banners':
            $banners = [];
            try {
                $stmt = $pdo->query("SELECT * FROM banners_inicio WHERE activo = 1 ORDER BY orden ASC, id DESC");
                $resultados = $stmt->fetchAll(PDO::FETCH_ASSOC);
                foreach ($resultados as $row) {
                    $banners[] = [
                        'id' => (string)$row['id'],
                        'image' => obtenerUrlImagen($row['ruta_imagen']),
                        'title' => $row['titulo'] ?? '',
                        'description' => $row['descripcion'] ?? '',
                        'show_overlay' => isset($row['mostrar_desvanecido']) ? (bool)(int)$row['mostrar_desvanecido'] : false,
                        'show_button' => isset($row['mostrar_boton']) ? (bool)(int)$row['mostrar_boton'] : true
                    ];
                }
            } catch (Throwable $t) {
                $banners = [];
            }
            
            echo json_encode([
                'status' => 'success',
                'data' => $banners
            ], JSON_UNESCAPED_UNICODE);
            break;
            
        case 'productos':
            $sort = $_GET['sort'] ?? '';
            
            // Comprobar si la columna 'material' existe para evitar error 1054
            $hasMaterial = false;
            try {
                $chkCol = $pdo->query("SHOW COLUMNS FROM productos LIKE 'material'");
                $hasMaterial = ($chkCol && $chkCol->fetch() !== false);
            } catch (Throwable $tCol) {}

            $selectMaterial = $hasMaterial ? "COALESCE(p.material, 'General') AS material" : "'General' AS material";

            $selectExtra = "";
            $orderBy = "ORDER BY p.nombre ASC";
            
            if ($sort === 'vendidos') {
                $selectExtra = ", (SELECT COALESCE(SUM(cantidad), 0) FROM ventas_detalle WHERE id_producto = p.id) as total_vendido";
                $orderBy = "ORDER BY total_vendido DESC, p.nombre ASC";
            } elseif ($sort === 'nuevos') {
                $orderBy = "ORDER BY p.id DESC";
            }
            
            $resultados = [];
            try {
                $query = "
                    SELECT p.id, p.nombre, p.precio_venta, p.descripcion, p.imagen, p.stock_actual, 
                           {$selectMaterial},
                           c.nombre AS categoria {$selectExtra}
                    FROM productos p
                    LEFT JOIN categorias c ON p.id_categoria = c.id
                    WHERE p.estado = 'Activo' AND p.stock_actual > 0
                    {$orderBy}
                ";
                $stmt = $pdo->query($query);
                $resultados = $stmt->fetchAll(PDO::FETCH_ASSOC);
            } catch (Throwable $e1) {
                try {
                    $querySimple = "
                        SELECT p.id, p.nombre, p.precio_venta, p.descripcion, p.imagen, p.stock_actual, 
                               {$selectMaterial},
                               c.nombre AS categoria
                        FROM productos p
                        LEFT JOIN categorias c ON p.id_categoria = c.id
                        WHERE p.estado = 'Activo' AND p.stock_actual > 0
                        ORDER BY p.id DESC
                    ";
                    $stmt = $pdo->query($querySimple);
                    $resultados = $stmt->fetchAll(PDO::FETCH_ASSOC);
                } catch (Throwable $e2) {
                    $queryUltra = "
                        SELECT p.id, p.nombre, p.precio_venta, p.descripcion, p.imagen, p.stock_actual,
                               'General' AS material,
                               'General' AS categoria
                        FROM productos p
                        WHERE p.estado = 'Activo'
                        ORDER BY p.id DESC
                    ";
                    $stmt = $pdo->query($queryUltra);
                    $resultados = $stmt->fetchAll(PDO::FETCH_ASSOC);
                }
            }

            // Consultar imágenes adicionales de la tabla productos_imagenes
            $galeriaMap = [];
            try {
                $stmtGal = $pdo->query("SELECT id_producto, ruta_imagen FROM productos_imagenes ORDER BY orden ASC, id ASC");
                while ($gRow = $stmtGal->fetch(PDO::FETCH_ASSOC)) {
                    $galeriaMap[$gRow['id_producto']][] = obtenerUrlImagen($gRow['ruta_imagen']);
                }
            } catch (Throwable $tGal) {}
            
            $productos = [];
            foreach ($resultados as $row) {
                $catSlug = strtolower(str_replace([' ', 'á', 'é', 'í', 'ó', 'ú', 'ñ'], ['_', 'a', 'e', 'i', 'o', 'u', 'n'], $row['categoria'] ?? 'general'));
                
                $imgPrincipal = obtenerUrlImagen($row['imagen']);
                $todasLasImagenes = [];
                if (!empty($imgPrincipal)) {
                    $todasLasImagenes[] = $imgPrincipal;
                }
                if (!empty($galeriaMap[$row['id']])) {
                    foreach ($galeriaMap[$row['id']] as $imgExtra) {
                        if (!in_array($imgExtra, $todasLasImagenes)) {
                            $todasLasImagenes[] = $imgExtra;
                        }
                    }
                }

                $mat = !empty($row['material']) ? trim($row['material']) : 'General';
                
                $productos[] = [
                    'id' => (string)$row['id'],
                    'name' => $row['nombre'],
                    'price' => (float)$row['precio_venta'],
                    'category' => $catSlug,
                    'categoryName' => $row['categoria'] ?? 'General',
                    'material' => $mat,
                    'image' => $imgPrincipal,
                    'images' => $todasLasImagenes,
                    'shortDescription' => mb_substr($row['descripcion'] ?? '', 0, 80) . '...',
                    'description' => $row['descripcion'] ?? '',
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
            
            $pdo->beginTransaction();
            
            $total = (float)($data['total'] ?? 0);
            $subtotal = isset($data['subtotal']) ? (float)$data['subtotal'] : $total;
            
            // 1. Generar número de venta único seguro con prefijo WEB
            do {
                $numeroVenta = 'WEB-' . date('YmdHis') . mt_rand(10, 99);
                $stmtCheckNum = $pdo->prepare("SELECT id FROM ventas WHERE numero_venta = :numero_venta");
                $stmtCheckNum->execute([':numero_venta' => $numeroVenta]);
            } while ($stmtCheckNum->fetch());
            
            // 2. Mapear método de pago admitido por el ENUM ('Efectivo', 'Nequi', 'DaviPlata')
            $metodoRaw = $data['metodo_pago'] ?? 'Efectivo';
            if (stripos($metodoRaw, 'Nequi') !== false) {
                $metodoPagoEnum = 'Nequi';
            } elseif (stripos($metodoRaw, 'DaviPlata') !== false || stripos($metodoRaw, 'Daviplata') !== false) {
                $metodoPagoEnum = 'DaviPlata';
            } else {
                $metodoPagoEnum = 'Efectivo';
            }
            
            // 3. Preparar observaciones completas con datos del cliente web
            $observaciones = "Pedido Web #" . $numeroVenta;
            if (!empty($data['cliente']) && is_array($data['cliente'])) {
                $c = $data['cliente'];
                $partes = [];
                if (!empty($c['nombre'])) $partes[] = "Cliente: " . trim($c['nombre']);
                if (!empty($c['correo'])) $partes[] = "Email: " . trim($c['correo']);
                if (!empty($c['telefono'])) $partes[] = "Tel: " . trim($c['telefono']);
                if (!empty($c['direccion'])) $partes[] = "Dir: " . trim($c['direccion']);
                if (!empty($c['envio_nombre'])) {
                    $envCost = isset($c['envio_costo']) ? ' ($' . number_format($c['envio_costo'], 0, ',', '.') . ')' : '';
                    $partes[] = "Envío: " . trim($c['envio_nombre']) . $envCost;
                }
                if (!empty($metodoRaw)) $partes[] = "Método: " . trim($metodoRaw);
                if (!empty($partes)) {
                    $observaciones = implode(" | ", $partes);
                }
            } else {
                $observaciones = "Pedido Web | Método reportado: " . $metodoRaw;
            }
            
            // 4. Insertar la venta completando todas las columnas requeridas de la tabla ventas
            $stmtVenta = $pdo->prepare("
                INSERT INTO ventas (numero_venta, subtotal, descuento, total, metodo_pago, dinero_recibido, cambio, observaciones, estado, created_at)
                VALUES (:numero_venta, :subtotal, 0.00, :total, :metodo_pago, :dinero_recibido, 0.00, :observaciones, 'Activo', NOW())
            ");
            $stmtVenta->execute([
                ':numero_venta'   => $numeroVenta,
                ':subtotal'       => $subtotal,
                ':total'          => $total,
                ':metodo_pago'    => $metodoPagoEnum,
                ':dinero_recibido'=> $total,
                ':observaciones'  => $observaciones
            ]);
            $id_venta = $pdo->lastInsertId();
            
            // 5. Insertar detalle de venta y descontar stock
            foreach ($data['lines'] as $line) {
                $id_producto = (int)$line['productId'];
                $cantidad = (int)$line['qty'];
                $precio_unitario = (float)$line['price'];
                $subtotal_linea = $cantidad * $precio_unitario;
                
                $stmtCheck = $pdo->prepare("SELECT stock_actual, nombre FROM productos WHERE id = :id FOR UPDATE");
                $stmtCheck->execute([':id' => $id_producto]);
                $prod = $stmtCheck->fetch(PDO::FETCH_ASSOC);
                
                if (!$prod || $prod['stock_actual'] < $cantidad) {
                    $nombreProd = $prod ? $prod['nombre'] : "ID #" . $id_producto;
                    throw new Exception("Stock insuficiente para: " . $nombreProd);
                }
                
                $stmtDetalle = $pdo->prepare("
                    INSERT INTO ventas_detalle (id_venta, id_producto, cantidad, precio_unitario, subtotal)
                    VALUES (:id_venta, :id_producto, :cantidad, :precio_unitario, :subtotal)
                ");
                $stmtDetalle->execute([
                    ':id_venta' => $id_venta,
                    ':id_producto' => $id_producto,
                    ':cantidad' => $cantidad,
                    ':precio_unitario' => $precio_unitario,
                    ':subtotal' => $subtotal_linea
                ]);
                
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
                'id_venta' => $id_venta,
                'numero_venta' => $numeroVenta
            ], JSON_UNESCAPED_UNICODE);
            break;
            
        default:
            echo json_encode([
                'status' => 'info',
                'mensaje' => 'API de Tienda Getsemaní funcionando correctamente.',
                'endpoints_disponibles' => [
                    '?action=productos',
                    '?action=productos&sort=vendidos',
                    '?action=productos&sort=nuevos',
                    '?action=banners',
                    'POST ?action=crear_pedido'
                ]
            ], JSON_UNESCAPED_UNICODE);
            break;
    }
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    echo json_encode([
        'status' => 'error',
        'mensaje' => $e->getMessage(),
        'archivo' => basename($e->getFile()),
        'linea' => $e->getLine()
    ], JSON_UNESCAPED_UNICODE);
}
?>
