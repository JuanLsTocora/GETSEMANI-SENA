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

// /modules/reportes/api_reportes.php
// API interna que devuelve los datos estadísticos del POS Getsemaní
// para alimentar las gráficas de Chart.js en el módulo de Reportes.
//
// TABLAS UTILIZADAS:
//   - ventas            → columnas: id, total, metodo_pago, created_at, estado
//   - ventas_detalle    → columnas: id_venta, id_producto, cantidad, precio_unitario, subtotal
//   - productos         → columnas: id, nombre, costo, precio_venta, stock_actual, stock_minimo, id_categoria, estado
//   - categorias        → columnas: id, nombre

header("Content-Type: application/json; charset=UTF-8");
require_once '../../config/conexion.php';

// Parámetro de rango de fechas (opcional, para filtros futuros)
$fechaInicio = $_GET['fecha_inicio'] ?? null;
$fechaFin    = $_GET['fecha_fin'] ?? null;

try {
    $response = [];

    // ================================================================
    // 1. KPI CARDS — Métricas principales
    // ================================================================

    // 1a. Ventas de hoy
    $stmt = $pdo->query("
        SELECT COALESCE(SUM(total), 0) AS total_hoy, COUNT(id) AS transacciones_hoy
        FROM ventas
        WHERE DATE(created_at) = CURDATE() AND estado = 'Activo'
    ");
    $kpiHoy = $stmt->fetch(PDO::FETCH_ASSOC);

    // 1b. Ventas del mes
    $stmt = $pdo->query("
        SELECT COALESCE(SUM(total), 0) AS total_mes, COUNT(id) AS transacciones_mes
        FROM ventas
        WHERE MONTH(created_at) = MONTH(CURDATE())
          AND YEAR(created_at)  = YEAR(CURDATE())
          AND estado = 'Activo'
    ");
    $kpiMes = $stmt->fetch(PDO::FETCH_ASSOC);

    // 1c. Ganancia neta del mes (precio_venta - costo)
    $stmt = $pdo->query("
        SELECT COALESCE(SUM((vd.precio_unitario - p.costo) * vd.cantidad), 0) AS ganancia_mes
        FROM ventas_detalle vd
        INNER JOIN productos p ON vd.id_producto = p.id
        INNER JOIN ventas v ON vd.id_venta = v.id
        WHERE MONTH(v.created_at) = MONTH(CURDATE())
          AND YEAR(v.created_at)  = YEAR(CURDATE())
          AND v.estado = 'Activo'
    ");
    $gananciaMes = floatval($stmt->fetchColumn());

    // 1d. Producto más vendido (del mes actual)
    $stmt = $pdo->query("
        SELECT p.nombre, SUM(vd.cantidad) AS total_vendido
        FROM ventas_detalle vd
        INNER JOIN productos p ON vd.id_producto = p.id
        INNER JOIN ventas v ON vd.id_venta = v.id
        WHERE MONTH(v.created_at) = MONTH(CURDATE())
          AND YEAR(v.created_at)  = YEAR(CURDATE())
          AND v.estado = 'Activo'
        GROUP BY vd.id_producto, p.nombre
        ORDER BY total_vendido DESC
        LIMIT 1
    ");
    $productoEstrella = $stmt->fetch(PDO::FETCH_ASSOC);

    $response['kpis'] = [
        'ventas_hoy'            => floatval($kpiHoy['total_hoy']),
        'transacciones_hoy'     => intval($kpiHoy['transacciones_hoy']),
        'ventas_mes'            => floatval($kpiMes['total_mes']),
        'transacciones_mes'     => intval($kpiMes['transacciones_mes']),
        'ganancia_mes'          => $gananciaMes,
        'producto_estrella'     => $productoEstrella ? $productoEstrella['nombre'] : 'Sin datos',
        'producto_estrella_qty' => $productoEstrella ? intval($productoEstrella['total_vendido']) : 0
    ];

    // ================================================================
    // 2. GRÁFICA DE LÍNEAS — Evolución de ventas últimos 7 días
    // ================================================================
    $etiquetas7Dias = [];
    $datos7Dias     = [];

    $stmtDia = $pdo->prepare("
        SELECT COALESCE(SUM(total), 0) AS total_dia
        FROM ventas
        WHERE DATE(created_at) = :fecha AND estado = 'Activo'
    ");

    for ($i = 6; $i >= 0; $i--) {
        $fechaObj = new DateTime("-{$i} days");
        $fechaStr = $fechaObj->format('Y-m-d');
        $etiqueta = $fechaObj->format('d/m');

        $stmtDia->execute([':fecha' => $fechaStr]);
        $totalDelDia = floatval($stmtDia->fetchColumn());

        $etiquetas7Dias[] = $etiqueta;
        $datos7Dias[]     = $totalDelDia;
    }

    $response['ventas_7_dias'] = [
        'etiquetas' => $etiquetas7Dias,
        'datos'     => $datos7Dias
    ];

    // ================================================================
    // 3. GRÁFICA DE BARRAS — Top 5 productos más vendidos (mes actual)
    // ================================================================
    $stmt = $pdo->query("
        SELECT p.nombre AS nombre_producto, SUM(vd.cantidad) AS total_vendido
        FROM ventas_detalle vd
        INNER JOIN productos p ON vd.id_producto = p.id
        INNER JOIN ventas v ON vd.id_venta = v.id
        WHERE MONTH(v.created_at) = MONTH(CURDATE())
          AND YEAR(v.created_at)  = YEAR(CURDATE())
          AND v.estado = 'Activo'
        GROUP BY vd.id_producto, p.nombre
        ORDER BY total_vendido DESC
        LIMIT 5
    ");
    $topProductos = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $response['top_productos'] = [
        'nombres'    => array_column($topProductos, 'nombre_producto'),
        'cantidades' => array_map('intval', array_column($topProductos, 'total_vendido'))
    ];

    // ================================================================
    // 4. GRÁFICA DE PASTEL — Ventas por categoría (mes actual)
    // ================================================================
    $stmt = $pdo->query("
        SELECT c.nombre AS categoria, COALESCE(SUM(vd.subtotal), 0) AS total_ingresos
        FROM ventas_detalle vd
        INNER JOIN productos p ON vd.id_producto = p.id
        INNER JOIN categorias c ON p.id_categoria = c.id
        INNER JOIN ventas v ON vd.id_venta = v.id
        WHERE MONTH(v.created_at) = MONTH(CURDATE())
          AND YEAR(v.created_at)  = YEAR(CURDATE())
          AND v.estado = 'Activo'
        GROUP BY c.id, c.nombre
        ORDER BY total_ingresos DESC
    ");
    $ventasCategorias = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $response['ventas_categoria'] = [
        'categorias' => array_column($ventasCategorias, 'categoria'),
        'ingresos'   => array_map('floatval', array_column($ventasCategorias, 'total_ingresos'))
    ];

    // ================================================================
    // 5. GRÁFICA DE ANILLO — Distribución métodos de pago (mes actual)
    // ================================================================
    $stmt = $pdo->query("
        SELECT metodo_pago, COALESCE(SUM(total), 0) AS total_metodo, COUNT(id) AS cantidad
        FROM ventas
        WHERE MONTH(created_at) = MONTH(CURDATE())
          AND YEAR(created_at)  = YEAR(CURDATE())
          AND estado = 'Activo'
        GROUP BY metodo_pago
        ORDER BY total_metodo DESC
    ");
    $metodosPago = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $response['metodos_pago'] = [
        'metodos'    => array_column($metodosPago, 'metodo_pago'),
        'totales'    => array_map('floatval', array_column($metodosPago, 'total_metodo')),
        'cantidades' => array_map('intval', array_column($metodosPago, 'cantidad'))
    ];

    // ================================================================
    // 6. DATOS EXTRAS — Ventas por día del mes actual (para gráfica mensual)
    // ================================================================
    $stmt = $pdo->query("
        SELECT DATE(created_at) AS fecha, COALESCE(SUM(total), 0) AS total_dia
        FROM ventas
        WHERE MONTH(created_at) = MONTH(CURDATE())
          AND YEAR(created_at)  = YEAR(CURDATE())
          AND estado = 'Activo'
        GROUP BY DATE(created_at)
        ORDER BY fecha ASC
    ");
    $ventasPorDiaMes = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $response['ventas_diarias_mes'] = [
        'fechas'  => array_map(function($r) { return date('d/m', strtotime($r['fecha'])); }, $ventasPorDiaMes),
        'totales' => array_map('floatval', array_column($ventasPorDiaMes, 'total_dia'))
    ];

    // ================================================================
    // 7. PRODUCTOS MENOS VENDIDOS — Bottom 5 (mes actual)
    // ================================================================
    $stmt = $pdo->query("
        SELECT p.nombre AS nombre_producto, COALESCE(SUM(vd.cantidad), 0) AS total_vendido
        FROM productos p
        LEFT JOIN ventas_detalle vd ON p.id = vd.id_producto
        LEFT JOIN ventas v ON vd.id_venta = v.id 
              AND MONTH(v.created_at) = MONTH(CURDATE())
              AND YEAR(v.created_at)  = YEAR(CURDATE())
              AND v.estado = 'Activo'
        WHERE p.estado = 'Activo'
        GROUP BY p.id, p.nombre
        ORDER BY total_vendido ASC
        LIMIT 5
    ");
    $bottomProductos = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $response['bottom_productos'] = [
        'nombres'    => array_column($bottomProductos, 'nombre_producto'),
        'cantidades' => array_map('intval', array_column($bottomProductos, 'total_vendido'))
    ];

    // ================================================================
    // 8. STOCK BAJO — Productos en alerta
    // ================================================================
    $stmt = $pdo->query("
        SELECT p.nombre, c.nombre AS categoria, p.stock_actual, p.stock_minimo
        FROM productos p
        LEFT JOIN categorias c ON p.id_categoria = c.id
        WHERE p.stock_actual <= p.stock_minimo AND p.estado = 'Activo'
        ORDER BY p.stock_actual ASC
        LIMIT 10
    ");
    $stockBajo = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $response['stock_bajo'] = $stockBajo;

    // Respuesta final exitosa
    $response['status'] = 'success';
    echo json_encode($response, JSON_UNESCAPED_UNICODE);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'status'  => 'error',
        'mensaje' => 'Error en el servidor: ' . $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}
