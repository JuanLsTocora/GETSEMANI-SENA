<?php
// api_bot.php - Endpoint API perfeccionado para Botpress Cloud (Bot Lily - POS Getsemaní)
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

$action = $_GET['action'] ?? $_POST['action'] ?? null;
$query = $_GET['query'] ?? $_POST['query'] ?? $_GET['nombre'] ?? $_POST['nombre'] ?? null;

if (!$action) {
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
        case 'resumen':
        case 'kpi':
        default:
            // 1. Ventas e ingresos HOY
            $stmtDia = $pdo->query("
                SELECT COALESCE(SUM(total), 0) AS total_dia, COUNT(id) AS transacciones_dia
                FROM ventas
                WHERE DATE(created_at) = CURDATE() AND estado = 'Activo'
            ");
            $resDia = $stmtDia->fetch(PDO::FETCH_ASSOC);
            $totalDia = floatval($resDia['total_dia']);

            // 2. GANANCIA NETA HOY
            $stmtGananciaDia = $pdo->query("
                SELECT COALESCE(SUM((vd.precio_unitario - p.costo) * vd.cantidad), 0) AS ganancia_dia
                FROM ventas_detalle vd
                INNER JOIN productos p ON vd.id_producto = p.id
                INNER JOIN ventas v ON vd.id_venta = v.id
                WHERE DATE(v.created_at) = CURDATE() AND v.estado = 'Activo'
            ");
            $resGananciaDia = $stmtGananciaDia->fetch(PDO::FETCH_ASSOC);
            $gananciaDia = floatval($resGananciaDia['ganancia_dia']);

            // 3. COMPARATIVA AYER
            $stmtAyer = $pdo->query("
                SELECT COALESCE(SUM(total), 0) AS total_ayer
                FROM ventas
                WHERE DATE(created_at) = SUBDATE(CURDATE(), 1) AND estado = 'Activo'
            ");
            $resAyer = $stmtAyer->fetch(PDO::FETCH_ASSOC);
            $totalAyer = floatval($resAyer['total_ayer']);

            $diferenciaAyer = $totalDia - $totalAyer;
            $txtComparativa = "";
            if ($totalAyer == 0 && $totalDia > 0) {
                $txtComparativa = "¡Hoy ha superado las ventas de ayer! (Ayer: $ 0).";
            } elseif ($diferenciaAyer > 0) {
                $txtComparativa = sprintf("¡Excelente! Hoy llevamos %s más que ayer.", '$ ' . number_format($diferenciaAyer, 0, ',', '.'));
            } elseif ($diferenciaAyer < 0) {
                $txtComparativa = sprintf("Ayer se vendió %s más que el día de hoy.", '$ ' . number_format(abs($diferenciaAyer), 0, ',', '.'));
            } else {
                $txtComparativa = "Las ventas de hoy se mantienen igual que ayer.";
            }

            // 4. PRODUCTO ESTRELLA (Hoy con fallback al Mes)
            $stmtEstrellaHoy = $pdo->query("
                SELECT p.nombre, SUM(vd.cantidad) AS total_unidades
                FROM ventas_detalle vd
                INNER JOIN productos p ON vd.id_producto = p.id
                INNER JOIN ventas v ON vd.id_venta = v.id
                WHERE DATE(v.created_at) = CURDATE() AND v.estado = 'Activo'
                GROUP BY vd.id_producto, p.nombre
                ORDER BY total_unidades DESC
                LIMIT 1
            ");
            $prodEstrellaHoy = $stmtEstrellaHoy->fetch(PDO::FETCH_ASSOC);

            if ($prodEstrellaHoy) {
                $textoEstrella = sprintf("%s (%d unidades hoy)", $prodEstrellaHoy['nombre'], $prodEstrellaHoy['total_unidades']);
            } else {
                // Fallback: Producto estrella del mes
                $stmtEstrellaMes = $pdo->query("
                    SELECT p.nombre, SUM(vd.cantidad) AS total_unidades
                    FROM ventas_detalle vd
                    INNER JOIN productos p ON vd.id_producto = p.id
                    INNER JOIN ventas v ON vd.id_venta = v.id
                    WHERE MONTH(v.created_at) = MONTH(CURDATE())
                      AND YEAR(v.created_at) = YEAR(CURDATE())
                      AND v.estado = 'Activo'
                    GROUP BY vd.id_producto, p.nombre
                    ORDER BY total_unidades DESC
                    LIMIT 1
                ");
                $prodEstrellaMes = $stmtEstrellaMes->fetch(PDO::FETCH_ASSOC);
                $textoEstrella = $prodEstrellaMes
                    ? sprintf("%s (%d unidades en el mes - líder de ventas)", $prodEstrellaMes['nombre'], $prodEstrellaMes['total_unidades'])
                    : "Aún no hay productos vendidos este mes";
            }

            // 5. VENTAS POR CATEGORÍA RELIGIOSA (Incluidas en el payload principal)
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

            $mensajeCat = "✝️ **Ventas de este mes por Categoría Religiosa y Productos:**\n\n";
            if (count($categoriasVentas) > 0) {
                foreach ($categoriasVentas as $cat) {
                    $mensajeCat .= sprintf(
                        "• **%s:** %s COP (%d unidades vendidas)\n",
                        $cat['categoria'],
                        '$ ' . number_format($cat['total_ingresos'], 0, ',', '.'),
                        $cat['total_unidades']
                    );
                    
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
                $mensajeCat .= "Aún no se han registrado ventas por categoría este mes.";
            }

            // 6. VALOR TOTAL DEL INVENTARIO
            $stmtInventario = $pdo->query("
                SELECT COALESCE(SUM(stock_actual * precio_venta), 0) AS valor_venta_total
                FROM productos
                WHERE estado = 'Activo'
            ");
            $resInventario = $stmtInventario->fetch(PDO::FETCH_ASSOC);
            $valorInventarioVenta = floatval($resInventario['valor_venta_total']);

            // 7. LISTA SUGERIDA DE PEDIDO AL PROVEEDOR
            $stmtPedido = $pdo->query("
                SELECT nombre, stock_actual, stock_minimo, (stock_minimo * 2 - stock_actual) AS sugerido
                FROM productos
                WHERE stock_actual <= stock_minimo AND estado = 'Activo'
                ORDER BY stock_actual ASC
            ");
            $articulosPedido = $stmtPedido->fetchAll(PDO::FETCH_ASSOC);

            $txtPedidoProveedor = "";
            if (count($articulosPedido) > 0) {
                $lineasPed = [];
                foreach ($articulosPedido as $ap) {
                    $cantPedir = max(intval($ap['sugerido']), 5);
                    $lineasPed[] = sprintf("  - **%s:** Quedan %d unds (Pedir sugerido: **%d unds**)", $ap['nombre'], $ap['stock_actual'], $cantPedir);
                }
                $txtPedidoProveedor = implode("\n", $lineasPed);
            } else {
                $txtPedidoProveedor = "  - ¡Excelente! Todo el stock está surtido, no se necesitan pedidos urgentes.";
            }

            // 8. MÉTODOS DE PAGO HOY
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

            // 9. VENTAS Y GANANCIA MES
            $stmtMes = $pdo->query("
                SELECT COALESCE(SUM(total), 0) AS total_mes, COUNT(id) AS transacciones_mes
                FROM ventas
                WHERE MONTH(created_at) = MONTH(CURDATE())
                  AND YEAR(created_at) = YEAR(CURDATE())
                  AND estado = 'Activo'
            ");
            $resMes = $stmtMes->fetch(PDO::FETCH_ASSOC);
            $totalMes = floatval($resMes['total_mes']);

            $stmtGananciaMes = $pdo->query("
                SELECT COALESCE(SUM((vd.precio_unitario - p.costo) * vd.cantidad), 0) AS ganancia_mes
                FROM ventas_detalle vd
                INNER JOIN productos p ON vd.id_producto = p.id
                INNER JOIN ventas v ON vd.id_venta = v.id
                WHERE MONTH(v.created_at) = MONTH(CURDATE())
                  AND YEAR(v.created_at) = YEAR(CURDATE())
                  AND v.estado = 'Activo'
            ");
            $resGananciaMes = $stmtGananciaMes->fetch(PDO::FETCH_ASSOC);
            $gananciaMes = floatval($resGananciaMes['ganancia_mes']);

            // Formatear mensaje consolidado para Lily
            $mensajeConsolidado = sprintf(
                "📋 **Informe General Getsemaní POS:**\n\n" .
                "• **Ventas de hoy:** %s (%d venta/s)\n" .
                "• **Ganancia limpia de hoy:** %s\n" .
                "• **Producto más vendido:** %s\n" .
                "• **Comparativa con ayer:** %s\n\n" .
                "💵 **Métodos de pago hoy:**\n%s\n\n" .
                "📅 **Ventas del mes:** %s | **Ganancia mes:** %s (%d ventas)\n" .
                "📦 **Valor total mercancía en tienda:** %s\n\n" .
                "✝️ **Ventas por Categoría:**\n%s\n\n" .
                "📝 **Sugerencia de pedido a proveedores:**\n%s",
                '$ ' . number_format($totalDia, 0, ',', '.'),
                intval($resDia['transacciones_dia']),
                '$ ' . number_format($gananciaDia, 0, ',', '.'),
                $textoEstrella,
                $txtComparativa,
                $textoMetodos,
                '$ ' . number_format($totalMes, 0, ',', '.'),
                '$ ' . number_format($gananciaMes, 0, ',', '.'),
                intval($resMes['transacciones_mes']),
                '$ ' . number_format($valorInventarioVenta, 0, ',', '.'),
                trim($mensajeCat),
                $txtPedidoProveedor
            );

            $response = [
                'status' => 'success',
                'action' => 'resumen',
                'fecha' => date('Y-m-d H:i:s'),
                'ventas_dia' => '$ ' . number_format($totalDia, 0, ',', '.'),
                'ganancia_dia' => '$ ' . number_format($gananciaDia, 0, ',', '.'),
                'producto_estrella' => $textoEstrella,
                'ventas_ayer' => '$ ' . number_format($totalAyer, 0, ',', '.'),
                'comparativa_ayer' => $txtComparativa,
                'ventas_mes' => '$ ' . number_format($totalMes, 0, ',', '.'),
                'ganancia_mes' => '$ ' . number_format($gananciaMes, 0, ',', '.'),
                'ventas_categoria' => trim($mensajeCat),
                'valor_inventario' => '$ ' . number_format($valorInventarioVenta, 0, ',', '.'),
                'pedido_proveedor' => $txtPedidoProveedor,
                'metodos_pago_texto' => $textoMetodos,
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
