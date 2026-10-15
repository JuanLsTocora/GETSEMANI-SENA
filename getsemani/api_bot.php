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
$fechaParam = $_GET['fecha'] ?? $_POST['fecha'] ?? null;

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
        if (isset($inputData['fecha'])) {
            $fechaParam = $inputData['fecha'];
        }
    }
}

// Limpiar y validar fecha
$fecha = date('Y-m-d'); // Por defecto hoy
if (!empty($fechaParam)) {
    $fechaClean = trim($fechaParam);
    
    // 1. Detectar formato MM/YYYY o M/YYYY (ej: "07/2026" o "7/2026")
    if (preg_match('/^(\d{1,2})[\/\-](\d{4})$/', $fechaClean, $m)) {
        $mes = str_pad($m[1], 2, '0', STR_PAD_LEFT);
        $anio = $m[2];
        $fecha = "{$anio}-{$mes}-01";
    }
    // 2. Detectar formato YYYY-MM (ej: "2026-07")
    elseif (preg_match('/^(\d{4})[\/\-](\d{1,2})$/', $fechaClean, $m)) {
        $anio = $m[1];
        $mes = str_pad($m[2], 2, '0', STR_PAD_LEFT);
        $fecha = "{$anio}-{$mes}-01";
    }
    // 3. Formato fecha completa YYYY-MM-DD o DD/MM/YYYY
    else {
        // Si viene en formato latino DD/MM/YYYY (ej: "31/07/2026")
        if (preg_match('/^(\d{1,2})[\/\-](\d{1,2})[\/\-](\d{4})$/', $fechaClean, $m)) {
            $dia = str_pad($m[1], 2, '0', STR_PAD_LEFT);
            $mes = str_pad($m[2], 2, '0', STR_PAD_LEFT);
            $anio = $m[3];
            $fecha = "{$anio}-{$mes}-{$dia}";
        } else {
            $tempFecha = date('Y-m-d', strtotime($fechaClean));
            if ($tempFecha && $tempFecha !== '1970-01-01') {
                $fecha = $tempFecha;
            }
        }
    }
}

// Función auxiliar para convertir rutas de imagenes a URLs públicas completas
function obtenerUrlImagen($rutaRelativa) {
    if (empty($rutaRelativa)) return "";
    $rutaLimpia = str_replace('../../', '', $rutaRelativa);
    $rutaLimpia = ltrim($rutaLimpia, '/');
    
    $host = $_SERVER['HTTP_HOST'] ?? 'tecnicosuperiorneiva.com.co';
    $scheme = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') ? 'https' : 'http';
    
    $dirActual = isset($_SERVER['SCRIPT_NAME']) ? dirname($_SERVER['SCRIPT_NAME']) : '';
    $dirActual = rtrim(str_replace('\\', '/', $dirActual), '/. ');
    if ($dirActual === '.') $dirActual = '';
    return "{$scheme}://{$host}{$dirActual}/{$rutaLimpia}";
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
                SELECT p.nombre, p.precio_venta, p.stock_actual, p.stock_minimo, p.imagen, c.nombre AS categoria
                FROM productos p
                INNER JOIN categorias c ON p.id_categoria = c.id
                WHERE (p.nombre LIKE :term OR p.descripcion LIKE :term OR c.nombre LIKE :term)
                  AND p.estado = 'Activo'
                ORDER BY p.stock_actual DESC
                LIMIT 10
            ");
            $stmtBusqueda->execute([':term' => "%{$query}%"]);
            $resultados = $stmtBusqueda->fetchAll(PDO::FETCH_ASSOC);

            $primeraImagen = "";
            if (count($resultados) > 0) {
                $lineasRes = [];
                foreach ($resultados as $idx => $item) {
                    if ($idx === 0 && !empty($item['imagen'])) {
                        $primeraImagen = obtenerUrlImagen($item['imagen']);
                    }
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
                'imagen_producto' => $primeraImagen,
                'mensaje' => $textoMensaje
            ];
            break;

        // REPORTES MENSUALES E INVENTARIOS CONSOLIDADOS
        case 'resumen_mes':
            $mesActual = date('m', strtotime($fecha));
            $anioActual = date('Y', strtotime($fecha));

            // Si no especificaron fecha en la URL y el mes en curso tiene 0 ventas, buscar si el mes anterior sí tiene ventas
            if (empty($fechaParam)) {
                $stmtCheck = $pdo->prepare("SELECT COUNT(id) FROM ventas WHERE MONTH(created_at) = :mes AND YEAR(created_at) = :anio AND estado = 'Activo'");
                $stmtCheck->execute([':mes' => $mesActual, ':anio' => $anioActual]);
                if (intval($stmtCheck->fetchColumn()) === 0) {
                    $fechaMesAnterior = date('Y-m-d', strtotime('first day of last month'));
                    $mesAnt = date('m', strtotime($fechaMesAnterior));
                    $anioAnt = date('Y', strtotime($fechaMesAnterior));
                    $stmtCheckAnt = $pdo->prepare("SELECT COUNT(id) FROM ventas WHERE MONTH(created_at) = :mes AND YEAR(created_at) = :anio AND estado = 'Activo'");
                    $stmtCheckAnt->execute([':mes' => $mesAnt, ':anio' => $anioAnt]);
                    if (intval($stmtCheckAnt->fetchColumn()) > 0) {
                        $fecha = $fechaMesAnterior;
                        $mesActual = $mesAnt;
                        $anioActual = $anioAnt;
                    }
                }
            }
            $mesTexto = date('m/Y', strtotime($fecha));

            // Ventas Mes
            $stmtMes = $pdo->prepare("
                SELECT COALESCE(SUM(total), 0) AS total_mes, COUNT(id) AS transacciones_mes
                FROM ventas
                WHERE MONTH(created_at) = :mes AND YEAR(created_at) = :anio AND estado = 'Activo'
            ");
            $stmtMes->execute([':mes' => $mesActual, ':anio' => $anioActual]);
            $resMes = $stmtMes->fetch(PDO::FETCH_ASSOC);
            $totalMes = floatval($resMes['total_mes']);
            $transaccionesMes = intval($resMes['transacciones_mes']);

            // Ganancia Mes
            $stmtGananciaMes = $pdo->prepare("
                SELECT COALESCE(SUM((vd.precio_unitario - p.costo) * vd.cantidad), 0) AS ganancia_mes
                FROM ventas_detalle vd
                INNER JOIN productos p ON vd.id_producto = p.id
                INNER JOIN ventas v ON vd.id_venta = v.id
                WHERE MONTH(v.created_at) = :mes AND YEAR(v.created_at) = :anio AND v.estado = 'Activo'
            ");
            $stmtGananciaMes->execute([':mes' => $mesActual, ':anio' => $anioActual]);
            $resGananciaMes = $stmtGananciaMes->fetch(PDO::FETCH_ASSOC);
            $gananciaMes = floatval($resGananciaMes['ganancia_mes']);

            // Producto Estrella del Mes (con imagen)
            $stmtEstrellaMes = $pdo->prepare("
                SELECT p.nombre, p.imagen, SUM(vd.cantidad) AS total_unidades
                FROM ventas_detalle vd
                INNER JOIN productos p ON vd.id_producto = p.id
                INNER JOIN ventas v ON vd.id_venta = v.id
                WHERE MONTH(v.created_at) = :mes AND YEAR(v.created_at) = :anio AND v.estado = 'Activo'
                GROUP BY vd.id_producto, p.nombre, p.imagen
                ORDER BY total_unidades DESC
                LIMIT 1
            ");
            $stmtEstrellaMes->execute([':mes' => $mesActual, ':anio' => $anioActual]);
            $prodEstrellaMes = $stmtEstrellaMes->fetch(PDO::FETCH_ASSOC);
            $textoEstrellaMes = $prodEstrellaMes 
                ? sprintf("%s (%d unidades)", $prodEstrellaMes['nombre'], $prodEstrellaMes['total_unidades'])
                : "Ninguno en este mes";
            $imagenEstrellaMes = ($prodEstrellaMes && !empty($prodEstrellaMes['imagen'])) 
                ? obtenerUrlImagen($prodEstrellaMes['imagen']) 
                : "";

            // Ventas por Categoría del Mes
            $stmtCat = $pdo->prepare("
                SELECT c.id AS id_categoria, c.nombre AS categoria, 
                       SUM(vd.cantidad) AS total_unidades, 
                       SUM(vd.subtotal) AS total_ingresos
                FROM ventas_detalle vd
                INNER JOIN productos p ON vd.id_producto = p.id
                INNER JOIN categorias c ON p.id_categoria = c.id
                INNER JOIN ventas v ON vd.id_venta = v.id
                WHERE MONTH(v.created_at) = :mes AND YEAR(v.created_at) = :anio AND v.estado = 'Activo'
                GROUP BY c.id, c.nombre
                ORDER BY total_ingresos DESC
            ");
            $stmtCat->execute([':mes' => $mesActual, ':anio' => $anioActual]);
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
                    
                    $stmtProdDetalle = $pdo->prepare("
                        SELECT p.nombre, SUM(vd.cantidad) AS cantidad_prod
                        FROM ventas_detalle vd
                        INNER JOIN productos p ON vd.id_producto = p.id
                        INNER JOIN ventas v ON vd.id_venta = v.id
                        WHERE p.id_categoria = :id_cat
                          AND MONTH(v.created_at) = :mes AND YEAR(v.created_at) = :anio AND v.estado = 'Activo'
                        GROUP BY p.id, p.nombre
                        ORDER BY cantidad_prod DESC
                    ");
                    $stmtProdDetalle->execute([':id_cat' => $cat['id_categoria'], ':mes' => $mesActual, ':anio' => $anioActual]);
                    $productosDeCategoria = $stmtProdDetalle->fetchAll(PDO::FETCH_ASSOC);
                    
                    foreach ($productosDeCategoria as $p) {
                        $mensajeCat .= sprintf("  - _%s_ (%d unds)\n", $p['nombre'], $p['cantidad_prod']);
                    }
                    $mensajeCat .= "\n";
                }
            } else {
                $mensajeCat .= "Aún no se han registrado ventas por categoría este mes.";
            }

            // Valor Total del Inventario
            $stmtInventario = $pdo->query("
                SELECT COALESCE(SUM(stock_actual * precio_venta), 0) AS valor_venta_total
                FROM productos
                WHERE estado = 'Activo'
            ");
            $resInventario = $stmtInventario->fetch(PDO::FETCH_ASSOC);
            $valorInventarioVenta = floatval($resInventario['valor_venta_total']);

            // Lista Sugerida Pedido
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

            $mensajeMesConsolidado = sprintf(
                "📅 **Reporte Mensual Acumulado (%s):**\n\n" .
                "• **Ventas totales del mes:** %s (%d ventas)\n" .
                "• **Ganancia neta del mes:** %s\n" .
                "⭐ **Producto estrella del mes:** %s\n" .
                "📦 **Valor de mercancía en tienda:** %s\n\n" .
                "%s\n" .
                "📝 **Sugerencia de pedido a proveedores:**\n%s",
                $mesTexto,
                '$ ' . number_format($totalMes, 0, ',', '.'),
                $transaccionesMes,
                '$ ' . number_format($gananciaMes, 0, ',', '.'),
                $textoEstrellaMes,
                '$ ' . number_format($valorInventarioVenta, 0, ',', '.'),
                trim($mensajeCat),
                $txtPedidoProveedor
            );

            $response = [
                'status' => 'success',
                'action' => 'resumen_mes',
                'mes' => $mesTexto,
                'ventas_mes' => '$ ' . number_format($totalMes, 0, ',', '.'),
                'ganancia_mes' => '$ ' . number_format($gananciaMes, 0, ',', '.'),
                'producto_estrella' => $textoEstrellaMes,
                'imagen_estrella' => $imagenEstrellaMes,
                'ventas_categoria' => trim($mensajeCat),
                'valor_inventario' => '$ ' . number_format($valorInventarioVenta, 0, ',', '.'),
                'pedido_proveedor' => $txtPedidoProveedor,
                'mensaje' => $mensajeMesConsolidado
            ];
            break;

        // REPORTE DIARIO DE CUALQUIER FECHA (Sin datos de acumulado del mes)
        case 'resumen':
        case 'resumen_dia':
        case 'kpi':
        default:
            $fechaTexto = date('d/m/Y', strtotime($fecha));

            // 1. Ventas e ingresos del DÍA
            $stmtDia = $pdo->prepare("
                SELECT COALESCE(SUM(total), 0) AS total_dia, COUNT(id) AS transacciones_dia
                FROM ventas
                WHERE DATE(created_at) = :fecha AND estado = 'Activo'
            ");
            $stmtDia->execute([':fecha' => $fecha]);
            $resDia = $stmtDia->fetch(PDO::FETCH_ASSOC);
            $totalDia = floatval($resDia['total_dia']);
            $transaccionesDia = intval($resDia['transacciones_dia']);

            // 2. GANANCIA NETA del DÍA
            $stmtGananciaDia = $pdo->prepare("
                SELECT COALESCE(SUM((vd.precio_unitario - p.costo) * vd.cantidad), 0) AS ganancia_dia
                FROM ventas_detalle vd
                INNER JOIN productos p ON vd.id_producto = p.id
                INNER JOIN ventas v ON vd.id_venta = v.id
                WHERE DATE(v.created_at) = :fecha AND v.estado = 'Activo'
            ");
            $stmtGananciaDia->execute([':fecha' => $fecha]);
            $resGananciaDia = $stmtGananciaDia->fetch(PDO::FETCH_ASSOC);
            $gananciaDia = floatval($resGananciaDia['ganancia_dia']);

            // 3. COMPARATIVA CON EL DÍA ANTERIOR
            $stmtAyer = $pdo->prepare("
                SELECT COALESCE(SUM(total), 0) AS total_ayer
                FROM ventas
                WHERE DATE(created_at) = SUBDATE(:fecha, 1) AND estado = 'Activo'
            ");
            $stmtAyer->execute([':fecha' => $fecha]);
            $resAyer = $stmtAyer->fetch(PDO::FETCH_ASSOC);
            $totalAyer = floatval($resAyer['total_ayer']);

            $diferenciaAyer = $totalDia - $totalAyer;
            $txtComparativa = "";
            if ($totalAyer == 0 && $totalDia > 0) {
                $txtComparativa = "¡Superó las ventas del día anterior! (Día anterior: $ 0).";
            } elseif ($diferenciaAyer > 0) {
                $txtComparativa = sprintf("¡Excelente! Se vendió %s más que el día anterior.", '$ ' . number_format($diferenciaAyer, 0, ',', '.'));
            } elseif ($diferenciaAyer < 0) {
                $txtComparativa = sprintf("El día anterior se vendió %s más que esta fecha.", '$ ' . number_format(abs($diferenciaAyer), 0, ',', '.'));
            } else {
                $txtComparativa = "Las ventas de este día se mantuvieron igual que el día anterior.";
            }

            // 4. PRODUCTO ESTRELLA DEL DÍA
            $stmtEstrellaHoy = $pdo->prepare("
                SELECT p.nombre, p.imagen, SUM(vd.cantidad) AS total_unidades
                FROM ventas_detalle vd
                INNER JOIN productos p ON vd.id_producto = p.id
                INNER JOIN ventas v ON vd.id_venta = v.id
                WHERE DATE(v.created_at) = :fecha AND v.estado = 'Activo'
                GROUP BY vd.id_producto, p.nombre, p.imagen
                ORDER BY total_unidades DESC
                LIMIT 1
            ");
            $stmtEstrellaHoy->execute([':fecha' => $fecha]);
            $prodEstrellaHoy = $stmtEstrellaHoy->fetch(PDO::FETCH_ASSOC);
            $textoEstrella = $prodEstrellaHoy 
                ? sprintf("%s (%d unidades)", $prodEstrellaHoy['nombre'], $prodEstrellaHoy['total_unidades'])
                : "Ninguno en esta fecha";
            $imagenEstrellaDia = ($prodEstrellaHoy && !empty($prodEstrellaHoy['imagen'])) 
                ? obtenerUrlImagen($prodEstrellaHoy['imagen']) 
                : "";

            // 5. MÉTODOS DE PAGO DEL DÍA
            $stmtMetodos = $pdo->prepare("
                SELECT metodo_pago, COALESCE(SUM(total), 0) AS total_metodo, COUNT(id) AS transacciones
                FROM ventas
                WHERE DATE(created_at) = :fecha AND estado = 'Activo'
                GROUP BY metodo_pago
            ");
            $stmtMetodos->execute([':fecha' => $fecha]);
            $metodosPago = $stmtMetodos->fetchAll(PDO::FETCH_ASSOC);

            $lineasMetodos = [];
            foreach ($metodosPago as $m) {
                $lineasMetodos[] = sprintf("  - **%s:** %s (%d venta/s)", $m['metodo_pago'], '$ ' . number_format($m['total_metodo'], 0, ',', '.'), $m['transacciones']);
            }
            $textoMetodos = count($lineasMetodos) > 0 ? implode("\n", $lineasMetodos) : "  - Sin ventas registradas";

            // 6. VENTAS POR CATEGORÍA DEL DÍA SELECCIONADO
            $stmtCatDia = $pdo->prepare("
                SELECT c.id AS id_categoria, c.nombre AS categoria, 
                       SUM(vd.cantidad) AS total_unidades, 
                       SUM(vd.subtotal) AS total_ingresos
                FROM ventas_detalle vd
                INNER JOIN productos p ON vd.id_producto = p.id
                INNER JOIN categorias c ON p.id_categoria = c.id
                INNER JOIN ventas v ON vd.id_venta = v.id
                WHERE DATE(v.created_at) = :fecha AND v.estado = 'Activo'
                GROUP BY c.id, c.nombre
                ORDER BY total_ingresos DESC
            ");
            $stmtCatDia->execute([':fecha' => $fecha]);
            $categoriasVentasDia = $stmtCatDia->fetchAll(PDO::FETCH_ASSOC);

            $mensajeCatDia = "";
            if (count($categoriasVentasDia) > 0) {
                $lineasCat = [];
                foreach ($categoriasVentasDia as $cat) {
                    $itemCatTxt = sprintf("• **%s:** %s (%d unidades vendidas)", $cat['categoria'], '$ ' . number_format($cat['total_ingresos'], 0, ',', '.'), $cat['total_unidades']);
                    
                    // Detalle de productos vendidos de esta categoría ese día
                    $stmtProdDetalleDia = $pdo->prepare("
                        SELECT p.nombre, SUM(vd.cantidad) AS cantidad_prod
                        FROM ventas_detalle vd
                        INNER JOIN productos p ON vd.id_producto = p.id
                        INNER JOIN ventas v ON vd.id_venta = v.id
                        WHERE p.id_categoria = :id_cat
                          AND DATE(v.created_at) = :fecha AND v.estado = 'Activo'
                        GROUP BY p.id, p.nombre
                        ORDER BY cantidad_prod DESC
                    ");
                    $stmtProdDetalleDia->execute([':id_cat' => $cat['id_categoria'], ':fecha' => $fecha]);
                    $productosDeCategoriaDia = $stmtProdDetalleDia->fetchAll(PDO::FETCH_ASSOC);
                    
                    $lineasProds = [];
                    foreach ($productosDeCategoriaDia as $p) {
                        $lineasProds[] = sprintf("  - _%s_ (%d unds)", $p['nombre'], $p['cantidad_prod']);
                    }
                    $itemCatTxt .= "\n" . implode("\n", $lineasProds);
                    $lineasCat[] = $itemCatTxt;
                }
                $mensajeCatDia = implode("\n\n", $lineasCat);
            } else {
                $mensajeCatDia = "  - Sin ventas registradas por categoría.";
            }

            // Formatear mensaje diario consolidado
            $mensajeConsolidado = sprintf(
                "📋 **Informe Detallado del Día (%s):**\n\n" .
                "• **Ventas del día:** %s (%d venta/s)\n" .
                "• **Ganancia limpia:** %s\n" .
                "• **Producto más vendido:** %s\n" .
                "• **Comparativa con día anterior:** %s\n\n" .
                "💵 **Métodos de pago:**\n%s\n\n" .
                "✝️ **Ventas por Categoría:**\n%s",
                $fechaTexto,
                '$ ' . number_format($totalDia, 0, ',', '.'),
                $transaccionesDia,
                '$ ' . number_format($gananciaDia, 0, ',', '.'),
                $textoEstrella,
                $txtComparativa,
                $textoMetodos,
                $mensajeCatDia
            );

            $response = [
                'status' => 'success',
                'action' => 'resumen_dia',
                'fecha' => $fecha,
                'fecha_formateada' => $fechaTexto,
                'ventas_dia' => '$ ' . number_format($totalDia, 0, ',', '.'),
                'ganancia_dia' => '$ ' . number_format($gananciaDia, 0, ',', '.'),
                'producto_estrella' => $textoEstrella,
                'imagen_estrella' => $imagenEstrellaDia,
                'ventas_ayer' => '$ ' . number_format($totalAyer, 0, ',', '.'),
                'comparativa_ayer' => $txtComparativa,
                'metodos_pago_texto' => $textoMetodos,
                'ventas_categoria_dia' => $mensajeCatDia,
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
