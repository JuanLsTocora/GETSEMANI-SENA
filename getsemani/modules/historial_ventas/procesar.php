<?php
// /modules/historial_ventas/procesar.php
// Se requiere el archivo de conexión a la base de datos usando PDO
require_once '../../config/conexion.php';

// Establecer cabecera para retornar respuestas en formato JSON
header('Content-Type: application/json');

// Obtener la acción solicitada por POST o GET
$accion = $_POST['accion'] ?? $_GET['accion'] ?? '';

try {
    switch ($accion) {
        case 'listar_ventas':
            // Recibir parámetros de filtros por rango de fechas
            $fechaInicio = $_GET['fecha_inicio'] ?? '';
            $fechaFin = $_GET['fecha_fin'] ?? '';

            $condiciones = [];
            $parametros = [];

            if (!empty($fechaInicio)) {
                $condiciones[] = "DATE(created_at) >= :fecha_inicio";
                $parametros[':fecha_inicio'] = $fechaInicio;
            }
            if (!empty($fechaFin)) {
                $condiciones[] = "DATE(created_at) <= :fecha_fin";
                $parametros[':fecha_fin'] = $fechaFin;
            }

            $sqlWhere = "";
            if (count($condiciones) > 0) {
                $sqlWhere = " WHERE " . implode(" AND ", $condiciones);
            }

            // Consultar las ventas registradas
            $consultaSql = "SELECT id, numero_venta, subtotal, descuento, total, metodo_pago, dinero_recibido, cambio, observaciones, estado, created_at 
                            FROM ventas 
                            " . $sqlWhere . " 
                            ORDER BY id DESC";

            $sentencia = $pdo->prepare($consultaSql);
            $sentencia->execute($parametros);
            $ventas = $sentencia->fetchAll(PDO::FETCH_ASSOC);

            echo json_encode(['status' => 'success', 'data' => $ventas]);
            break;

        case 'ver_detalle':
            // Obtener el ID de la venta
            $idVenta = intval($_GET['id_venta'] ?? 0);

            if ($idVenta <= 0) {
                echo json_encode(['status' => 'error', 'message' => 'ID de venta no válido.']);
                exit;
            }

            // Consultar el detalle de la venta asociando el nombre, código Y LA IMAGEN de los productos
            $consultaSql = "SELECT vd.id, vd.id_producto, p.nombre AS nombre_producto, p.codigo AS codigo_producto, p.imagen,
                                   vd.cantidad, vd.precio_unitario, vd.subtotal 
                            FROM ventas_detalle vd 
                            INNER JOIN productos p ON vd.id_producto = p.id 
                            WHERE vd.id_venta = :id_venta";

            $sentencia = $pdo->prepare($consultaSql);
            $sentencia->execute([':id_venta' => $idVenta]);
            $detalles = $sentencia->fetchAll(PDO::FETCH_ASSOC);

            echo json_encode(['status' => 'success', 'data' => $detalles]);
            break;

        case 'anular_venta':
            // Recibir ID de la venta a anular
            $idVenta = intval($_POST['id_venta'] ?? 0);

            if ($idVenta <= 0) {
                echo json_encode(['status' => 'error', 'message' => 'ID de venta no válido.']);
                exit;
            }

            // 1. Consultar el estado actual de la venta y su folio para verificar que se pueda anular
            $sentenciaVenta = $pdo->prepare("SELECT numero_venta, estado FROM ventas WHERE id = :id");
            $sentenciaVenta->execute([':id' => $idVenta]);
            $venta = $sentenciaVenta->fetch(PDO::FETCH_ASSOC);

            if (!$venta) {
                echo json_encode(['status' => 'error', 'message' => 'La venta especificada no existe.']);
                exit;
            }

            if ($venta['estado'] === 'Anulado') {
                echo json_encode(['status' => 'error', 'message' => 'Esta venta ya se encuentra anulada.']);
                exit;
            }

            $numeroVenta = $venta['numero_venta'];

            // Iniciar transacción segura PDO
            try {
                $pdo->beginTransaction();

                // a) Cambiar el estado de la venta a 'Anulada'
                $sentenciaAnular = $pdo->prepare("UPDATE ventas SET estado = 'Anulado' WHERE id = :id");
                $sentenciaAnular->execute([':id' => $idVenta]);

                // b) Consultar los artículos de esa venta en 'ventas_detalle'
                $sentenciaDetalles = $pdo->prepare("SELECT id_producto, cantidad FROM ventas_detalle WHERE id_venta = :id_venta");
                $sentenciaDetalles->execute([':id_venta' => $idVenta]);
                $articulos = $sentenciaDetalles->fetchAll(PDO::FETCH_ASSOC);

                // Instanciar sentencias preparadas de actualización para el bucle
                $sentenciaDeducirStock = $pdo->prepare("SELECT stock_actual FROM productos WHERE id = :id FOR UPDATE");
                $sentenciaActualizarStock = $pdo->prepare("UPDATE productos SET stock_actual = :stock_actual WHERE id = :id");
                $sentenciaInsertarMovimiento = $pdo->prepare("INSERT INTO inventario_movimientos 
                    (id_producto, tipo_movimiento, cantidad, stock_anterior, stock_nuevo, motivo, observaciones) 
                    VALUES 
                    (:id_producto, 'Entrada', :cantidad, :stock_anterior, :stock_nuevo, 'Venta Anulada', :observaciones)");

                // c) Devolver las cantidades vendidas al stock de cada producto y registrar el movimiento de inventario
                foreach ($articulos as $articulo) {
                    $idProducto = intval($articulo['id_producto']);
                    $cantidadDevuelta = intval($articulo['cantidad']);

                    // Obtener stock actual aplicando bloqueo FOR UPDATE
                    $sentenciaDeducirStock->execute([':id' => $idProducto]);
                    $stockActual = intval($sentenciaDeducirStock->fetchColumn());

                    $stockNuevo = $stockActual + $cantidadDevuelta;

                    // Actualizar la tabla productos
                    $sentenciaActualizarStock->execute([
                        ':stock_actual' => $stockNuevo,
                        ':id' => $idProducto
                    ]);

                    // Registrar en inventario_movimientos de tipo 'Entrada'
                    $sentenciaInsertarMovimiento->execute([
                        ':id_producto' => $idProducto,
                        ':cantidad' => $cantidadDevuelta,
                        ':stock_anterior' => $stockActual,
                        ':stock_nuevo' => $stockNuevo,
                        ':observaciones' => "Reintegro automático por anulación de Folio #{$numeroVenta}"
                    ]);
                }

                // Confirmar transacción
                $pdo->commit();

                echo json_encode(['status' => 'success', 'message' => "La venta {$numeroVenta} ha sido anulada con éxito y el stock de los productos ha sido reintegrado."]);

            } catch (Exception $excepcionTransaccion) {
                // Revertir en caso de errores en cascada
                $pdo->rollBack();
                echo json_encode(['status' => 'error', 'message' => 'Error al procesar la anulación de la venta: ' . $excepcionTransaccion->getMessage()]);
            }
            break;

        default:
            echo json_encode(['status' => 'error', 'message' => 'Acción no permitida o no definida.']);
            break;
    }
} catch (PDOException $excepcionPdo) {
    echo json_encode(['status' => 'error', 'message' => 'Error en la base de datos: ' . $excepcionPdo->getMessage()]);
}
?>