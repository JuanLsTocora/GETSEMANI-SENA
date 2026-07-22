<?php
// api_bot.php - Endpoint API enriquecido y limpio para Botpress Cloud (Bot Lily - POS Getsemaní)
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Content-Type: application/json; charset=UTF-8");

// Manejo de pre-flight OPTIONS para solicitudes HTTP desde Botpress
if (isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Cargar la conexión a la base de datos MySQL
require_once __DIR__ . '/config/conexion.php';

// Obtener la acción deseada por GET, POST o JSON body
$action = $_GET['action'] ?? $_POST['action'] ?? null;
$query = $_GET['query'] ?? $_POST['query'] ?? $_GET['nombre'] ?? $_POST['nombre'] ?? null;

if (!$action) {
    // Si viene en el body como JSON
    $inputRaw = @file_get_contents('php://input');
    if ($inputRaw) {
        $inputData = json_decode($inputRaw, true);
        if (isset($inputData['action'])) {
            $action = $inputData['action'];
        }
        if (isset($inputData['query'])) {
            $query = $inputData['query'];
        }
    }
}

// Acción por defecto
if (!$action) {
    $action = 'resumen';
}

try {
    switch ($action) {

        case 'buscar_producto':
            if (empty($query)) {
                echo json_encode([
                    'status' => 'error',
                    'mensaje' => 'Por favor indique el nombre del producto a buscar.'
                ], JSON_UNESCAPED_UNICODE);
                exit;
            }

            $stmtBusqueda = $pdo->prepare("
                SELECT p.nombre, p.precio_venta, p.stock_actual, p.stock_minimo, c.nombre AS categoria
                FROM productos p
                INNER JOIN categorias c ON p.id_categoria = c.id
                WHERE (p.nombre LIKE :term OR p.descripcion LIKE :term OR c.nombre LIKE :term)
                  AND p.estado = 'Activo'
                ORDER BY p.stock_actual DESC
                LIMIT 10
            ");
            $stmtBusqueda->execute([':term' => "%{$query}%"]);
            $resultados = $stmtBusqueda->fetchAll(PDO::FETCH_ASSOC);

            if (count($resultados) > 0) {
                $lineasRes = [];
                foreach ($resultados as $item) {
                    $alertaTxt = ($item['stock_actual'] <= $item['stock_minimo']) ? " (⚠️ Stock bajo)" : "";
                    $lineasRes[] = sprintf(
                        "• **%s** (%s): %s - Quedan **%d unidades**%s",
                        $item['nombre'],
                        $item['categoria'],
                        '$ ' . number_format($item['precio_venta'], 0, ',', '.'),
                        $item['stock_actual'],
                        $alertaTxt
                    );
                }
                $textoMensaje = sprintf("📦 **Resultados de la búsqueda para '%s':**\n\n%s", $query, implode("\n", $lineasRes));
            } else {
                $textoMensaje = sprintf("No encontré ningún producto religioso que coincida con '%s'.", $query);
            }

            $response = [
                'status' => 'success',
                'action' => 'buscar_producto',
                'query' => $query,
                'total_encontrados' => count($resultados),
                'productos' => $resultados,
                'mensaje' => $textoMensaje
            ];
            break;

        case 'ventas_categoria':
            // Agrupar ventas del mes por categoría
            $stmtCat = $pdo->query("
                SELECT c.id AS id_categoria, c.nombre AS categoria, 
                       SUM(vd.cantidad) AS total_unidades, 
                       SUM(vd.subtotal) AS total_ingresos
                FROM ventas_detalle vd
                INNER JOIN productos p ON vd.id_producto = p.id
                INNER JOIN categorias c ON p.id_categoria = c.id
                INNER JOIN ventas v ON vd.id_venta = v.id
                WHERE MONTH(v.created_at) = MONTH(CURDATE())
                  AND YEAR(v.created_at) = YEAR(CURDATE())
                  AND v.estado = 'Activo'
                GROUP BY c.id, c.nombre
                ORDER BY total_ingresos DESC
            ");
            $categoriasVentas = $stmtCat->fetchAll(PDO::FETCH_ASSOC);

            $mensajeCat = "✝️ **Ventas de este mes por Categoría y Productos:**\n\n";
            
            if (count($categoriasVentas) > 0) {
                foreach ($categoriasVentas as $cat) {
                    $mensajeCat .= sprintf(
                        "• **%s:** %s COP (%d unidades vendidas)\n",
                        $cat['categoria'],
                        '$ ' . number_format($cat['total_ingresos'], 0, ',', '.'),
                        $cat['total_unidades']
                    );
                    
                    // Consultar los detalles específicos de productos vendidos de esta categoría
                    $stmtProdDetalle = $pdo->prepare("
                        SELECT p.nombre, SUM(vd.cantidad) AS cantidad_prod
                        FROM ventas_detalle vd
                        INNER JOIN productos p ON vd.id_producto = p.id
                        INNER JOIN ventas v ON vd.id_venta = v.id
                        WHERE p.id_categoria = :id_cat
                          AND MONTH(v.created_at) = MONTH(CURDATE())
                          AND YEAR(v.created_at) = YEAR(CURDATE())
                          AND v.estado = 'Activo'
                        GROUP BY p.id, p.nombre
                        ORDER BY cantidad_prod DESC
                    ");
                    $stmtProdDetalle->execute([':id_cat' => $cat['id_categoria']]);
                    $productosDeCategoria = $stmtProdDetalle->fetchAll(PDO::FETCH_ASSOC);
                    
                    foreach ($productosDeCategoria as $p) {
                        $mensajeCat .= sprintf("  - _%s_ (%d unds)\n", $p['nombre'], $p['cantidad_prod']);
                    }
                    $mensajeCat .= "\n";
                }
            } else {
                $mensajeCat .= "Aún no se han registrado ventas este mes.";
            }

            $response = [
                'status' => 'success',
                'action' => 'ventas_categoria',
                'datos' => $categoriasVentas,
                'mensaje' => trim($mensajeCat)
            ];
            break;

        case 'ventas_dia':
            $stmtDia = $pdo->query("
                SELECT COALESCE(SUM(total), 0) AS total_dia, COUNT(id) AS total_transacciones
                FROM ventas
                WHERE DATE(created_at) = CURDATE() AND estado = 'Activo'
            ");
            $resDia = $stmtDia->fetch(PDO::FETCH_ASSOC);
            $totalDia = floatval($resDia['total_dia']);
            $transaccionesDia = intval($resDia['total_transacciones']);

            $stmtMetodos = $pdo->query("
                SELECT metodo_pago, COALESCE(SUM(total), 0) AS total_metodo, COUNT(id) AS transacciones
                FROM ventas
                WHERE DATE(created_at) = CURDATE() AND estado = 'Activo'
                GROUP BY metodo_pago
            ");
            $metodosPago = $stmtMetodos->fetchAll(PDO::FETCH_ASSOC);

            $stmtEstrella = $pdo->query("
                SELECT p.nombre, SUM(vd.cantidad) AS total_unidades
                FROM ventas_detalle vd
                INNER JOIN productos p ON vd.id_producto = p.id
                INNER JOIN ventas v ON vd.id_venta = v.id
                WHERE DATE(v.created_at) = CURDATE() AND v.estado = 'Activo'
                GROUP BY vd.id_producto, p.nombre
                ORDER BY total_unidades DESC
                LIMIT 1
            ");
            $productoEstrella = $stmtEstrella->fetch(PDO::FETCH_ASSOC);

            $textoMetodos = "";
            if (count($metodosPago) > 0) {
                $lineasMetodos = [];
                foreach ($metodosPago as $m) {
                    $lineasMetodos[] = sprintf("  - %s: %s (%d venta/s)", $m['metodo_pago'], '$ ' . number_format($m['total_metodo'], 0, ',', '.'), $m['transacciones']);
                }
                $textoMetodos = implode("\n", $lineasMetodos);
            } else {
                $textoMetodos = "  - No se registraron ventas hoy.";
            }

            $textoEstrella = $productoEstrella 
                ? sprintf("%s (%d unds)", $productoEstrella['nombre'], $productoEstrella['total_unidades'])
                : "Ninguno hoy";

            $response = [
                'status' => 'success',
                'action' => 'ventas_dia',
                'fecha' => date('Y-m-d'),
                'total_dia_raw' => $totalDia,
                'total_dia_cop' => '$ ' . number_format($totalDia, 0, ',', '.'),
                'total_transacciones' => $transaccionesDia,
                'metodos_pago' => $metodosPago,
                'metodos_pago_texto' => $textoMetodos,
                'producto_estrella' => $textoEstrella,
                'mensaje' => sprintf(
                    "📊 **Reporte de Ventas de Hoy:**\n• Ventas de hoy: %s (%d venta/s)\n• Producto más vendido hoy: %s\n\n💵 **Métodos de pago hoy:**\n%s",
                    '$ ' . number_format($totalDia, 0, ',', '.'),
                    $transaccionesDia,
                    $textoEstrella,
                    $textoMetodos
                )
            ];
            break;

        case 'ventas_mes':
            $stmt = $pdo->query("
                SELECT COALESCE(SUM(total), 0) AS total_mes, COUNT(id) AS total_transacciones
                FROM ventas
                WHERE MONTH(created_at) = MONTH(CURDATE())
                  AND YEAR(created_at) = YEAR(CURDATE())
                  AND estado = 'Activo'
            ");
            $res = $stmt->fetch(PDO::FETCH_ASSOC);
            $totalMes = floatval($res['total_mes']);
            $transaccionesMes = intval($res['total_transacciones']);

            $response = [
                'status' => 'success',
                'action' => 'ventas_mes',
                'mes' => date('m/Y'),
                'total_mes_raw' => $totalMes,
                'total_mes_cop' => '$ ' . number_format($totalMes, 0, ',', '.'),
                'total_transacciones' => $transaccionesMes,
                'mensaje' => sprintf(
                    "📅 **Ventas del mes (%s):** %s (%d ventas)",
                    date('m/Y'),
                    '$ ' . number_format($totalMes, 0, ',', '.'),
                    $transaccionesMes
                )
            ];
            break;

        case 'top_productos':
            $stmt = $pdo->query("
                SELECT p.nombre, SUM(vd.cantidad) AS total_vendido, SUM(vd.subtotal) AS ingresos
                FROM ventas_detalle vd
                INNER JOIN productos p ON vd.id_producto = p.id
                INNER JOIN ventas v ON vd.id_venta = v.id
                WHERE MONTH(v.created_at) = MONTH(CURDATE())
                  AND YEAR(v.created_at) = YEAR(CURDATE())
                  AND v.estado = 'Activo'
                GROUP BY vd.id_producto, p.nombre
                ORDER BY total_vendido DESC
                LIMIT 5
            ");
            $top = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $mensajeTop = "🏆 **Productos más vendidos del mes:**\n\n";
            if (count($top) > 0) {
                $pos = 1;
                foreach ($top as $item) {
                    $mensajeTop .= sprintf("%d. **%s**: %d unds - Ingresos: %s\n", $pos++, $item['nombre'], $item['total_vendido'], '$ ' . number_format($item['ingresos'], 0, ',', '.'));
                }
            } else {
                $mensajeTop .= "No se registran ventas en el mes actual.";
            }

            $response = [
                'status' => 'success',
                'action' => 'top_productos',
                'datos' => $top,
                'mensaje' => trim($mensajeTop)
            ];
            break;

        case 'bajo_stock':
        case 'alerta_stock':
            $stmt = $pdo->query("
                SELECT nombre, stock_actual, stock_minimo
                FROM productos
                WHERE stock_actual <= stock_minimo AND estado = 'Activo'
                ORDER BY stock_actual ASC
            ");
            $productos = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $mensajeStock = "⚠️ **Productos con stock bajo:**\n\n";
            if (count($productos) > 0) {
                foreach ($productos as $p) {
                    $mensajeStock .= sprintf("• **%s**: Quedan %d unds (Stock mín: %d)\n", $p['nombre'], $p['stock_actual'], $p['stock_minimo']);
                }
            } else {
                $mensajeStock = "¡Excelente! No hay productos con stock crítico.";
            }

            $response = [
                'status' => 'success',
                'action' => 'alerta_stock',
                'total_alertas' => count($productos),
                'productos' => $productos,
                'mensaje' => trim($mensajeStock)
            ];
            break;

        case 'resumen':
        case 'kpi':
        default:
            // 1. Ventas Día
            $stmtDia = $pdo->query("
                SELECT COALESCE(SUM(total), 0) AS total_dia, COUNT(id) AS transacciones_dia
                FROM ventas
                WHERE DATE(created_at) = CURDATE() AND estado = 'Activo'
            ");
            $resDia = $stmtDia->fetch(PDO::FETCH_ASSOC);
            $totalDia = floatval($resDia['total_dia']);

            // 2. Métodos de Pago Hoy
            $stmtMetodos = $pdo->query("
                SELECT metodo_pago, COALESCE(SUM(total), 0) AS total_metodo, COUNT(id) AS transacciones
                FROM ventas
                WHERE DATE(created_at) = CURDATE() AND estado = 'Activo'
                GROUP BY metodo_pago
            ");
            $metodosPago = $stmtMetodos->fetchAll(PDO::FETCH_ASSOC);

            $lineasMetodos = [];
            foreach ($metodosPago as $m) {
                $lineasMetodos[] = sprintf("  - **%s:** %s (%d venta/s)", $m['metodo_pago'], '$ ' . number_format($m['total_metodo'], 0, ',', '.'), $m['transacciones']);
            }
            $textoMetodos = count($lineasMetodos) > 0 ? implode("\n", $lineasMetodos) : "  - Sin ventas hoy";

            // 3. Producto Estrella Hoy
            $stmtEstrella = $pdo->query("
                SELECT p.nombre, SUM(vd.cantidad) AS total_unidades
                FROM ventas_detalle vd
                INNER JOIN productos p ON vd.id_producto = p.id
                INNER JOIN ventas v ON vd.id_venta = v.id
                WHERE DATE(v.created_at) = CURDATE() AND v.estado = 'Activo'
                GROUP BY vd.id_producto, p.nombre
                ORDER BY total_unidades DESC
                LIMIT 1
            ");
            $productoEstrella = $stmtEstrella->fetch(PDO::FETCH_ASSOC);
            $textoEstrella = $productoEstrella 
                ? sprintf("%s (%d unds)", $productoEstrella['nombre'], $productoEstrella['total_unidades'])
                : "Ninguno hoy";

            // 4. Ventas Mes
            $stmtMes = $pdo->query("
                SELECT COALESCE(SUM(total), 0) AS total_mes, COUNT(id) AS transacciones_mes
                FROM ventas
                WHERE MONTH(created_at) = MONTH(CURDATE())
                  AND YEAR(created_at) = YEAR(CURDATE())
                  AND estado = 'Activo'
            ");
            $resMes = $stmtMes->fetch(PDO::FETCH_ASSOC);
            $totalMes = floatval($resMes['total_mes']);

            // 5. Alertas Stock
            $stmtStock = $pdo->query("
                SELECT COUNT(id) AS total_alerta
                FROM productos
                WHERE stock_actual <= stock_minimo AND estado = 'Activo'
            ");
            $resStock = $stmtStock->fetch(PDO::FETCH_ASSOC);
            $alertas = intval($resStock['total_alerta']);

            // Formateo visual limpio sin dobles viñetas ni asteriscos innecesarios
            $mensajeConsolidado = sprintf(
                "📋 **Reporte completo de hoy (Getsemaní POS)**\n\n• **Ventas de hoy:** %s (%d venta/s)\n• **Producto más vendido hoy:** %s\n\n💵 **Métodos de pago hoy:**\n%s\n\n• **Ventas del mes:** %s (%d ventas)\n• **Productos por agotar:** %d productos",
                '$ ' . number_format($totalDia, 0, ',', '.'),
                intval($resDia['transacciones_dia']),
                $textoEstrella,
                $textoMetodos,
                '$ ' . number_format($totalMes, 0, ',', '.'),
                intval($resMes['transacciones_mes']),
                $alertas
            );

            $response = [
                'status' => 'success',
                'action' => 'resumen',
                'fecha' => date('Y-m-d H:i:s'),
                'ventas_dia' => [
                    'monto_raw' => $totalDia,
                    'monto_cop' => '$ ' . number_format($totalDia, 0, ',', '.'),
                    'transacciones' => intval($resDia['transacciones_dia'])
                ],
                'metodos_pago_hoy' => $metodosPago,
                'metodos_pago_texto' => $textoMetodos,
                'producto_estrella_hoy' => $textoEstrella,
                'ventas_mes' => [
                    'monto_raw' => $totalMes,
                    'monto_cop' => '$ ' . number_format($totalMes, 0, ',', '.'),
                    'transacciones' => intval($resMes['transacciones_mes'])
                ],
                'productos_alerta_stock' => $alertas,
                'mensaje' => $mensajeConsolidado
            ];
            break;
    }

    echo json_encode($response, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'mensaje' => 'Error en el servidor: ' . $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}
