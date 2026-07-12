<?php
/**
 * MÓDULO 7: INVENTARIO - CONTROLADOR AJAX (procesar.php)
 * Lógica transaccional segura PDO para GETSEMANÍ POS
 */

require_once '../../config/conexion.php';
header('Content-Type: application/json; charset=utf-8');

// Helper universal de conexión
function getConexionPOS() {
    if (isset($GLOBALS['conexion'])) return $GLOBALS['conexion'];
    if (isset($GLOBALS['pdo'])) return $GLOBALS['pdo'];
    if (isset($GLOBALS['conn'])) return $GLOBALS['conn'];
    if (isset($GLOBALS['db'])) return $GLOBALS['db'];
    if (class_exists('Conexion') && method_exists('Conexion', 'conectar')) {
        return Conexion::conectar();
    }
    return null;
}

$db = getConexionPOS();

if (!$db) {
    echo json_encode(['status' => 'error', 'message' => 'No se pudo detectar la conexión PDO a la base de datos en conexion.php.']);
    exit;
}

$accion = $_POST['accion'] ?? '';

try {
    // -------------------------------------------------------------------------
    // 1. LISTAR HISTORIAL (AJAX DATATABLES CON FILTROS)
    // -------------------------------------------------------------------------
    if ($accion === 'listar') {
        $filtro_tipo = $_POST['filtro_tipo'] ?? '';
        $filtro_producto = $_POST['filtro_producto'] ?? '';
        $filtro_desde = $_POST['filtro_desde'] ?? '';
        $filtro_hasta = $_POST['filtro_hasta'] ?? '';

        // Comprobamos el nombre de tu tabla de historial (por si en tu BD se llama diferente)
        $tablaMovimientos = 'inventario_movimientos';
        try {
            $db->query("SELECT 1 FROM inventario_movimientos LIMIT 1");
        } catch (Exception $e) {
            $tablaMovimientos = 'inventario'; // Respaldo común
        }

        $sql = "SELECT i.*, p.nombre AS producto_nombre 
                FROM {$tablaMovimientos} i
                INNER JOIN productos p ON i.producto_id = p.id
                WHERE 1=1";
        
        $params = [];

        if (!empty($filtro_tipo)) {
            $sql .= " AND i.tipo_movimiento = :tipo";
            $params[':tipo'] = $filtro_tipo;
        }
        if (!empty($filtro_producto)) {
            $sql .= " AND i.producto_id = :producto_id";
            $params[':producto_id'] = $filtro_producto;
        }
        if (!empty($filtro_desde)) {
            $sql .= " AND DATE(i.fecha_hora) >= :desde";
            $params[':desde'] = $filtro_desde;
        }
        if (!empty($filtro_hasta)) {
            $sql .= " AND DATE(i.fecha_hora) <= :hasta";
            $params[':hasta'] = $filtro_hasta;
        }

        $sql .= " ORDER BY i.id DESC";

        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $data = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($data as &$row) {
            $row['fecha_hora'] = date('d/m/Y H:i', strtotime($row['fecha_hora']));
            
            $badgeClass = 'bg-secondary';
            if ($row['tipo_movimiento'] === 'Entrada') $badgeClass = 'badge-entrada';
            if ($row['tipo_movimiento'] === 'Salida') $badgeClass = 'badge-salida';
            if ($row['tipo_movimiento'] === 'Ajuste') $badgeClass = 'badge-ajuste';
            
            $row['tipo_movimiento'] = '<span class="badge ' . $badgeClass . ' px-2 py-1">' . htmlspecialchars($row['tipo_movimiento']) . '</span>';
            $row['producto_nombre'] = '<strong class="text-dark">' . htmlspecialchars($row['producto_nombre']) . '</strong>';
            $row['motivo'] = htmlspecialchars($row['motivo'] ?? 'Sin especificar');
            $row['observaciones'] = !empty($row['observaciones']) ? htmlspecialchars($row['observaciones']) : '<span class="text-muted fst-italic">Ninguna</span>';
        }

        echo json_encode(['data' => $data]);
        exit;
    }

    // -------------------------------------------------------------------------
    // 2. OBTENER STOCK EN TIEMPO REAL
    // -------------------------------------------------------------------------
    if ($accion === 'obtener_stock') {
        $producto_id = intval($_POST['producto_id'] ?? 0);
        $stmt = $db->prepare("SELECT stock_actual FROM productos WHERE id = :id");
        $stmt->execute([':id' => $producto_id]);
        $stock = $stmt->fetchColumn();

        if ($stock !== false) {
            echo json_encode(['status' => 'success', 'stock' => intval($stock)]);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Producto no encontrado']);
        }
        exit;
    }

    // -------------------------------------------------------------------------
    // 3. LISTADO MINI PARA REFRESCAR SELECTS
    // -------------------------------------------------------------------------
    if ($accion === 'listar_productos_mini') {
        $stmt = $db->query("SELECT id, nombre, stock_actual FROM productos ORDER BY nombre ASC");
        $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode(['status' => 'success', 'data' => $data]);
        exit;
    }

    // -------------------------------------------------------------------------
    // 4. REGISTRAR MOVIMIENTO (TRANSACCIÓN PDO)
    // -------------------------------------------------------------------------
    if ($accion === 'registrar') {
        $producto_id = intval($_POST['producto_id'] ?? 0);
        $tipo_movimiento = trim($_POST['tipo_movimiento'] ?? '');
        $cantidad_input = intval($_POST['cantidad'] ?? 0);
        $motivo = trim($_POST['motivo'] ?? '');
        $observaciones = trim($_POST['observaciones'] ?? '');

        if ($producto_id <= 0 || empty($tipo_movimiento) || $cantidad_input < 0) {
            echo json_encode(['status' => 'error', 'message' => 'Por favor complete todos los campos requeridos correctamente.']);
            exit;
        }

        // Detectar nombre de tabla
        $tablaMovimientos = 'inventario_movimientos';
        try {
            $db->query("SELECT 1 FROM inventario_movimientos LIMIT 1");
        } catch (Exception $e) {
            $tablaMovimientos = 'inventario';
        }

        $db->beginTransaction();

        try {
            $stmtProd = $db->prepare("SELECT stock_actual, nombre FROM productos WHERE id = :id FOR UPDATE");
            $stmtProd->execute([':id' => $producto_id]);
            $producto = $stmtProd->fetch(PDO::FETCH_ASSOC);

            if (!$producto) {
                throw new Exception("El producto seleccionado no existe en la base de datos.");
            }

            $stock_anterior = intval($producto['stock_actual']);
            $stock_nuevo = $stock_anterior;
            $cantidad_movimiento = $cantidad_input;

            if ($tipo_movimiento === 'Entrada') {
                if ($cantidad_input <= 0) throw new Exception("La cantidad para una entrada debe ser mayor a 0.");
                $stock_nuevo = $stock_anterior + $cantidad_input;
            } 
            elseif ($tipo_movimiento === 'Salida') {
                if ($cantidad_input <= 0) throw new Exception("La cantidad para una salida debe ser mayor a 0.");
                if ($cantidad_input > $stock_anterior) {
                    throw new Exception("No hay stock suficiente para realizar esta salida. Stock actual: " . $stock_anterior);
                }
                $stock_nuevo = $stock_anterior - $cantidad_input;
            } 
            elseif ($tipo_movimiento === 'Ajuste') {
                $stock_nuevo = $cantidad_input;
                $cantidad_movimiento = abs($stock_nuevo - $stock_anterior);
            } 
            else {
                throw new Exception("Tipo de movimiento no válido.");
            }

            $stmtUpdate = $db->prepare("UPDATE productos SET stock_actual = :stock_nuevo WHERE id = :id");
            $stmtUpdate->execute([
                ':stock_nuevo' => $stock_nuevo,
                ':id' => $producto_id
            ]);

            $stmtInsert = $db->prepare("
                INSERT INTO {$tablaMovimientos} 
                (producto_id, tipo_movimiento, cantidad, stock_anterior, stock_nuevo, motivo, observaciones, fecha_hora)
                VALUES 
                (:producto_id, :tipo_movimiento, :cantidad, :stock_anterior, :stock_nuevo, :motivo, :observaciones, NOW())
            ");
            $stmtInsert->execute([
                ':producto_id' => $producto_id,
                ':tipo_movimiento' => $tipo_movimiento,
                ':cantidad' => $cantidad_movimiento,
                ':stock_anterior' => $stock_anterior,
                ':stock_nuevo' => $stock_nuevo,
                ':motivo' => $motivo,
                ':observaciones' => $observaciones
            ]);

            $db->commit();

            echo json_encode([
                'status' => 'success', 
                'message' => 'Movimiento registrado correctamente. Stock actualizado a ' . $stock_nuevo . ' unidades.'
            ]);
            exit;

        } catch (Exception $ex) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            echo json_encode(['status' => 'error', 'message' => $ex->getMessage()]);
            exit;
        }
    }

    echo json_encode(['status' => 'error', 'message' => 'Acción no válida o no definida.']);
    exit;

} catch (PDOException $e) {
    if ($db->inTransaction()) {
        $db->rollBack();
    }
    echo json_encode(['status' => 'error', 'message' => 'Error de Base de Datos: ' . $e->getMessage()]);
    exit;
}