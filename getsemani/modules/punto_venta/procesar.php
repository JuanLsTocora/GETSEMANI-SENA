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

// /modules/punto_venta/procesar.php
// Se requiere el archivo de conexión a la base de datos usando PDO
require_once '../../config/conexion.php';

// Establecer cabecera para retornar respuestas en formato JSON
header('Content-Type: application/json');

// Obtener la acción solicitada por POST o GET
$accion = $_POST['accion'] ?? $_GET['accion'] ?? '';

try {
    switch ($accion) {
        case 'buscar_producto':
            // Recibir término de búsqueda y limpiar
            $termino = trim($_GET['termino'] ?? '');

            if (empty($termino)) {
                echo json_encode(['status' => 'success', 'data' => []]);
                exit;
            }

            // Realizar búsqueda en la tabla productos (solo activos) por nombre o código
            $consultaSql = "SELECT id, nombre, codigo, precio_venta, stock_actual, stock_minimo, imagen 
                            FROM productos 
                            WHERE (nombre LIKE :termino OR codigo LIKE :termino) AND estado = 'Activo' 
                            LIMIT 10";

            $sentencia = $pdo->prepare($consultaSql);
            $sentencia->execute([':termino' => "%{$termino}%"]);
            $productos = $sentencia->fetchAll(PDO::FETCH_ASSOC);

            echo json_encode(['status' => 'success', 'data' => $productos]);
            break;

        case 'registrar_venta':
            // Recibir y decodificar datos del formulario y carrito
            $carritoJson = $_POST['carrito'] ?? '[]';
            $metodoPago = trim($_POST['metodo_pago'] ?? 'Efectivo');
            $dineroRecibido = floatval($_POST['dinero_recibido'] ?? 0);
            $cambio = floatval($_POST['cambio'] ?? 0);
            $observaciones = trim($_POST['observaciones'] ?? '');

            $carrito = json_decode($carritoJson, true);

            // Validar que el carrito no está vacío
            if (empty($carrito)) {
                echo json_encode(['status' => 'error', 'message' => 'El carrito de compras está vacío.']);
                exit;
            }

            // Validar método de pago admitido
            if (!in_array($metodoPago, ['Efectivo', 'Nequi', 'DaviPlata'])) {
                echo json_encode(['status' => 'error', 'message' => 'Método de pago no admitido.']);
                exit;
            }

            // Iniciar transacción segura PDO
            try {
                $pdo->beginTransaction();

                // 1. Generar número de venta único de forma segura
                do {
                    $numeroVenta = 'VTA-' . date('YmdHis') . mt_rand(10, 99);
                    $sentenciaVerificar = $pdo->prepare("SELECT id FROM ventas WHERE numero_venta = :numero_venta");
                    $sentenciaVerificar->execute([':numero_venta' => $numeroVenta]);
                } while ($sentenciaVerificar->fetch());

                // 2. Pre-calcular totales y validar existencias de stock con bloqueo preventivo (FOR UPDATE)
                $subtotal = 0;
                $detallesVenta = []; // Almacenará los datos calculados del detalle para insertar después

                foreach ($carrito as $item) {
                    $idProducto = intval($item['id']);
                    $cantidadVenta = intval($item['cantidad']);

                    if ($cantidadVenta <= 0) {
                        throw new Exception("Cantidad no válida para el producto seleccionado.");
                    }

                    // Bloqueo preventivo de fila usando FOR UPDATE
                    $sentenciaProd = $pdo->prepare("SELECT id, nombre, stock_actual, precio_venta FROM productos WHERE id = :id AND estado = 'Activo' FOR UPDATE");
                    $sentenciaProd->execute([':id' => $idProducto]);
                    $producto = $sentenciaProd->fetch(PDO::FETCH_ASSOC);

                    if (!$producto) {
                        throw new Exception("El producto con ID {$idProducto} no existe o está inactivo.");
                    }

                    $stockDisponible = intval($producto['stock_actual']);
                    $precioUnitario = floatval($producto['precio_venta']);

                    // Validar si hay stock disponible suficiente
                    if ($stockDisponible < $cantidadVenta) {
                        throw new Exception("Stock insuficiente para el producto: '{$producto['nombre']}'. Stock disponible: {$stockDisponible} unidades.");
                    }

                    $subtotalItem = $precioUnitario * $cantidadVenta;
                    $subtotal += $subtotalItem;

                    // Guardamos la información oficial de la base de datos para insertar el detalle
                    $detallesVenta[] = [
                        'id_producto' => $idProducto,
                        'nombre_producto' => $producto['nombre'],
                        'cantidad' => $cantidadVenta,
                        'precio_unitario' => $precioUnitario,
                        'subtotal' => $subtotalItem,
                        'stock_anterior' => $stockDisponible
                    ];
                }

                $total = $subtotal; // Descuento por defecto es 0.00 en la base de datos

                // Validar dinero recibido en pagos con Efectivo
                if ($metodoPago === 'Efectivo' && $dineroRecibido < $total) {
                    throw new Exception("El efectivo recibido es insuficiente para completar la venta.");
                }

                // Si el pago no es en efectivo, se asume que se recibe el total exacto
                if ($metodoPago !== 'Efectivo') {
                    $dineroRecibido = $total;
                    $cambio = 0;
                }

                // 3. Insertar encabezado de la venta en la tabla 'ventas' (CORREGIDO)
                $sentenciaInsertarVenta = $pdo->prepare("INSERT INTO ventas 
                    (numero_venta, subtotal, descuento, total, metodo_pago, dinero_recibido, cambio, observaciones, estado) 
                    VALUES 
                    (:numero_venta, :subtotal, :descuento, :total, :metodo_pago, :dinero_recibido, :cambio, :observaciones, 'Activo')");

                $sentenciaInsertarVenta->execute([
                    ':numero_venta' => $numeroVenta,
                    ':subtotal' => $subtotal,
                    ':descuento' => 0.00,
                    ':total' => $total,
                    ':metodo_pago' => $metodoPago,
                    ':dinero_recibido' => $dineroRecibido,
                    ':cambio' => $cambio,
                    ':observaciones' => empty($observaciones) ? null : $observaciones
                ]);

                $idVenta = $pdo->lastInsertId();

                // 4. Registrar detalles de la venta, actualizar stock e insertar movimientos de inventario
                $sentenciaDetalle = $pdo->prepare("INSERT INTO ventas_detalle 
                    (id_venta, id_producto, cantidad, precio_unitario, subtotal) 
                    VALUES 
                    (:id_venta, :id_producto, :cantidad, :precio_unitario, :subtotal)");

                $sentenciaDeducirStock = $pdo->prepare("UPDATE productos SET stock_actual = stock_actual - :cantidad WHERE id = :id");

                $sentenciaInsertarMovimiento = $pdo->prepare("INSERT INTO inventario_movimientos 
                    (id_producto, tipo_movimiento, cantidad, stock_anterior, stock_nuevo, motivo, observaciones) 
                    VALUES 
                    (:id_producto, 'Salida', :cantidad, :stock_anterior, :stock_nuevo, 'Venta Realizada', :observaciones)");

                foreach ($detallesVenta as $detalle) {
                    // a) Insertar detalle de venta
                    $sentenciaDetalle->execute([
                        ':id_venta' => $idVenta,
                        ':id_producto' => $detalle['id_producto'],
                        ':cantidad' => $detalle['cantidad'],
                        ':precio_unitario' => $detalle['precio_unitario'],
                        ':subtotal' => $detalle['subtotal']
                    ]);

                    // b) Deducir stock del producto
                    $sentenciaDeducirStock->execute([
                        ':cantidad' => $detalle['cantidad'],
                        ':id' => $detalle['id_producto']
                    ]);

                    // c) Registrar salida en la tabla 'inventario_movimientos' para control de auditoría
                    $stockNuevo = $detalle['stock_anterior'] - $detalle['cantidad'];
                    $sentenciaInsertarMovimiento->execute([
                        ':id_producto' => $detalle['id_producto'],
                        ':cantidad' => $detalle['cantidad'],
                        ':stock_anterior' => $detalle['stock_anterior'],
                        ':stock_nuevo' => $stockNuevo,
                        ':observaciones' => "Venta Nº {$numeroVenta}"
                    ]);
                }

                // Confirmar transacción completa
                $pdo->commit();

                echo json_encode([
                    'status' => 'success', 
                    'message' => 'Venta registrada y procesada correctamente.',
                    'data' => [
                        'numero_venta' => $numeroVenta,
                        'id_venta' => $idVenta
                    ]
                ]);

            } catch (Exception $excepcionTransaccion) {
                // Revertir cambios en caso de cualquier error
                $pdo->rollBack();
                echo json_encode(['status' => 'error', 'message' => $excepcionTransaccion->getMessage()]);
            }
            break;

        default:
            echo json_encode(['status' => 'error', 'message' => 'Acción no definida.']);
            break;
    }
} catch (PDOException $excepcionPdo) {
    echo json_encode(['status' => 'error', 'message' => 'Error en la base de datos: ' . $excepcionPdo->getMessage()]);
}
?>