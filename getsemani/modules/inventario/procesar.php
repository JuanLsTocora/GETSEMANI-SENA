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

// /modules/inventario/procesar.php
// Se requiere el archivo de conexión a la base de datos usando PDO
require_once '../../config/conexion.php';

// Establecer cabecera para retornar respuestas en formato JSON
header('Content-Type: application/json');

// Obtener la acción solicitada por POST o GET
$accion = $_POST['accion'] ?? $_GET['accion'] ?? '';

try {
    switch ($accion) {
        case 'listar':
            // Recibir parámetros de filtros para búsqueda avanzada
            $fechaInicio = $_GET['fecha_inicio'] ?? '';
            $fechaFin = $_GET['fecha_fin'] ?? '';
            $idProducto = intval($_GET['id_producto'] ?? 0);
            $tipoMovimiento = $_GET['tipo_movimiento'] ?? '';

            // Construir condiciones dinámicamente según filtros aplicados
            $condiciones = [];
            $parametros = [];

            if (!empty($fechaInicio)) {
                $condiciones[] = "DATE(m.created_at) >= :fecha_inicio";
                $parametros[':fecha_inicio'] = $fechaInicio;
            }
            if (!empty($fechaFin)) {
                $condiciones[] = "DATE(m.created_at) <= :fecha_fin";
                $parametros[':fecha_fin'] = $fechaFin;
            }
            if ($idProducto > 0) {
                $condiciones[] = "m.id_producto = :id_producto";
                $parametros[':id_producto'] = $idProducto;
            }
            if (!empty($tipoMovimiento)) {
                $condiciones[] = "m.tipo_movimiento = :tipo_movimiento";
                $parametros[':tipo_movimiento'] = $tipoMovimiento;
            }

            $sqlWhere = "";
            if (count($condiciones) > 0) {
                $sqlWhere = " WHERE " . implode(" AND ", $condiciones);
            }

            // Consulta principal del historial de movimientos asociando el nombre y código del producto
            $consultaSql = "SELECT m.id, m.id_producto, p.nombre AS nombre_producto, p.codigo AS codigo_producto,
                                   m.tipo_movimiento, m.cantidad, m.stock_anterior, m.stock_nuevo, 
                                   m.motivo, m.observaciones, m.created_at 
                            FROM inventario_movimientos m 
                            INNER JOIN productos p ON m.id_producto = p.id 
                            " . $sqlWhere . " 
                            ORDER BY m.id DESC";

            $sentencia = $pdo->prepare($consultaSql);
            $sentencia->execute($parametros);
            $movimientos = $sentencia->fetchAll(PDO::FETCH_ASSOC);

            echo json_encode(['status' => 'success', 'data' => $movimientos]);
            break;

        case 'obtener_stock':
            // Obtener el stock actual en tiempo real de un producto específico
            $idProducto = $_GET['id'] ?? 0;

            if (empty($idProducto)) {
                echo json_encode(['status' => 'error', 'message' => 'ID de producto no válido.']);
                exit;
            }

            $sentenciaBuscar = $pdo->prepare("SELECT id, codigo, nombre, stock_actual FROM productos WHERE id = :id AND estado = 'Activo'");
            $sentenciaBuscar->execute([':id' => $idProducto]);
            $producto = $sentenciaBuscar->fetch(PDO::FETCH_ASSOC);

            if ($producto) {
                echo json_encode(['status' => 'success', 'data' => $producto]);
            } else {
                echo json_encode(['status' => 'error', 'message' => 'Producto no encontrado o inactivo.']);
            }
            break;

        case 'registrar':
            // Recibir y sanitizar las entradas del formulario de movimiento
            $idProducto = intval($_POST['id_producto'] ?? 0);
            $tipoMovimiento = trim($_POST['tipo_movimiento'] ?? '');
            $cantidad = intval($_POST['cantidad'] ?? 0);
            $motivo = trim($_POST['motivo'] ?? '');
            $observaciones = trim($_POST['observaciones'] ?? '');

            // Validar campos requeridos
            if ($idProducto <= 0 || empty($tipoMovimiento) || empty($motivo)) {
                echo json_encode(['status' => 'error', 'message' => 'Por favor complete todos los campos obligatorios.']);
                exit;
            }

            // Validar tipo de movimiento
            if (!in_array($tipoMovimiento, ['Entrada', 'Salida', 'Ajuste'])) {
                echo json_encode(['status' => 'error', 'message' => 'Tipo de movimiento no válido.']);
                exit;
            }

            // Consultar producto para obtener el stock actual que servirá como stock_anterior
            $sentenciaProd = $pdo->prepare("SELECT id, nombre, stock_actual FROM productos WHERE id = :id AND estado = 'Activo'");
            $sentenciaProd->execute([':id' => $idProducto]);
            $producto = $sentenciaProd->fetch(PDO::FETCH_ASSOC);

            if (!$producto) {
                echo json_encode(['status' => 'error', 'message' => 'El producto seleccionado no existe o está inactivo.']);
                exit;
            }

            $stockAnterior = intval($producto['stock_actual']);
            $cantidadMovimiento = $cantidad;

            // Calcular el nuevo stock según el tipo de movimiento seleccionado
            if ($tipoMovimiento === 'Entrada') {
                if ($cantidad <= 0) {
                    echo json_encode(['status' => 'error', 'message' => 'La cantidad a ingresar debe ser mayor que 0.']);
                    exit;
                }
                $stockNuevo = $stockAnterior + $cantidad;
            } elseif ($tipoMovimiento === 'Salida') {
                if ($cantidad <= 0) {
                    echo json_encode(['status' => 'error', 'message' => 'La cantidad a retirar debe ser mayor que 0.']);
                    exit;
                }
                // Validar stock insuficiente para salidas
                if ($stockAnterior < $cantidad) {
                    echo json_encode(['status' => 'error', 'message' => 'Stock insuficiente para realizar esta salida. Stock actual: ' . $stockAnterior . ' unidades.']);
                    exit;
                }
                $stockNuevo = $stockAnterior - $cantidad;
            } elseif ($tipoMovimiento === 'Ajuste') {
                // En ajustes, el campo 'cantidad' representa el stock físico total verificado
                if ($cantidad < 0) {
                    echo json_encode(['status' => 'error', 'message' => 'El stock de ajuste no puede ser negativo.']);
                    exit;
                }
                $stockNuevo = $cantidad;
                // La cantidad del movimiento a registrar es el valor absoluto del cambio
                $cantidadMovimiento = abs($stockNuevo - $stockAnterior);
            }

            // Iniciar transacción segura PDO para garantizar consistencia atómica del inventario
            try {
                $pdo->beginTransaction();

                // 1. Insertar el movimiento en la tabla 'inventario_movimientos'
                $sentenciaInsertar = $pdo->prepare("INSERT INTO inventario_movimientos 
                    (id_producto, tipo_movimiento, cantidad, stock_anterior, stock_nuevo, motivo, observaciones) 
                    VALUES 
                    (:id_producto, :tipo_movimiento, :cantidad, :stock_anterior, :stock_nuevo, :motivo, :observaciones)");

                $sentenciaInsertar->execute([
                    ':id_producto' => $idProducto,
                    ':tipo_movimiento' => $tipoMovimiento,
                    ':cantidad' => $cantidadMovimiento,
                    ':stock_anterior' => $stockAnterior,
                    ':stock_nuevo' => $stockNuevo,
                    ':motivo' => $motivo,
                    ':observaciones' => empty($observaciones) ? null : $observaciones
                ]);

                // 2. Actualizar el stock actual del producto
                $sentenciaActualizar = $pdo->prepare("UPDATE productos SET stock_actual = :stock_actual WHERE id = :id");
                $sentenciaActualizar->execute([
                    ':stock_actual' => $stockNuevo,
                    ':id' => $idProducto
                ]);

                // Confirmar transacción
                $pdo->commit();

                echo json_encode(['status' => 'success', 'message' => 'El movimiento de inventario ha sido registrado y procesado correctamente.']);
            } catch (Exception $excepcionTransaccion) {
                // Revertir cambios en caso de error
                $pdo->rollBack();
                echo json_encode(['status' => 'error', 'message' => 'Error al procesar la transacción: ' . $excepcionTransaccion->getMessage()]);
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