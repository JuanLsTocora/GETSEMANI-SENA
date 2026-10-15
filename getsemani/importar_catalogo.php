<?php
/**
 * IMPORTADOR AUTOMÁTICO DE PRODUCTOS DESDE FOTOS WEBP
 * Sistema Getsemaní POS
 */
header('Content-Type: text/html; charset=UTF-8');
mb_internal_encoding('UTF-8');

$isCli = (php_sapi_name() === 'cli');

function out($msg, $type = 'info') {
    global $isCli;
    if ($isCli) {
        echo strip_tags($msg) . "\n";
    } else {
        $color = '#333';
        if ($type === 'success') $color = '#28a745';
        if ($type === 'error') $color = '#dc3545';
        if ($type === 'warning') $color = '#d39e00';
        if ($type === 'header') $color = '#0056b3';
        echo "<div style='font-family: monospace; margin: 4px 0; color: {$color};'>{$msg}</div>";
        flush();
    }
}

out("=========================================================================", 'header');
out("   INICIANDO IMPORTACIÓN AUTOMÁTICA DE PRODUCTOS A GETSEMANÍ POS", 'header');
out("=========================================================================", 'header');

require_once __DIR__ . '/config/conexion.php';

if (!isset($pdo)) {
    out("❌ ERROR: No se pudo conectar a la base de datos.", 'error');
    exit(1);
}

// 0. RESET DE TABLAS DE PRODUCTOS Y PRUEBAS
out("🧹 Limpiando tablas de prueba y reseteando IDs a 1...", 'warning');
$pdo->exec("SET FOREIGN_KEY_CHECKS = 0;");
$pdo->exec("TRUNCATE TABLE productos_imagenes;");
$pdo->exec("TRUNCATE TABLE inventario_movimientos;");
$pdo->exec("TRUNCATE TABLE ventas_detalle;");
$pdo->exec("TRUNCATE TABLE ventas;");
$pdo->exec("TRUNCATE TABLE productos;");
$pdo->exec("SET FOREIGN_KEY_CHECKS = 1;");
out("✨ Base de datos lista e inicializada en 0.", 'success');

// 1. DICCIONARIO DE TILDES Y TÍTULOS RELIGIOSOS
$tildesEspanol = [
    'jesus' => 'Jesús',
    'maria' => 'María',
    'jose' => 'José',
    'santisima' => 'Santísima',
    'santisimo' => 'Santísimo',
    'corazon' => 'Corazón',
    'oracion' => 'Oración',
    'oraciones' => 'Oraciones',
    'concepcion' => 'Concepción',
    'misericordia' => 'Misericordia',
    'prospero' => 'Próspero',
    'lucia' => 'Lucía',
    'espiritu' => 'Espíritu',
    'lazaro' => 'Lázaro',
    'senor' => 'Señor',
    'senora' => 'Señora',
    'ano' => 'Año',
    'devocion' => 'Devoción',
    'sabiduria' => 'Sabiduría',
    'comunion' => 'Comunión',
    'renovacion' => 'Renovación',
    'apostoles' => 'Apóstoles',
    'fatima' => 'Fátima',
    'monica' => 'Mónica',
    'arcangel' => 'Arcángel',
    'purgatorio' => 'Purgatorio',
    'paciencia' => 'Paciencia',
    'sda' => 'Sagrada',
    'n-s' => 'Nuestro Señor'
];

function formatearNombreProducto($slug, $categoria, $tildes) {
    if ($categoria === 'MANILLAS') {
        if (preg_match('/^img\D*(\d+)/i', $slug, $mMan)) {
            return 'Manilla #' . $mMan[1];
        }
    }
    if ($slug === 'img-20260919-112540') {
        return 'Libro Devocional Católico';
    }

    $palabras = explode('-', $slug);
    $formateadas = [];
    foreach ($palabras as $p) {
        $pLower = mb_strtolower(trim($p), 'UTF-8');
        if (isset($tildes[$pLower])) {
            $formateadas[] = $tildes[$pLower];
        } else {
            $formateadas[] = mb_convert_case($pLower, MB_CASE_TITLE, 'UTF-8');
        }
    }
    $nombre = implode(' ', $formateadas);

    if ($categoria === 'NOVENAS') {
        if (!preg_match('/^novena\b/i', $nombre)) {
            $nombre = 'Novena ' . $nombre;
        }
    }

    return trim($nombre);
}

// 2. SINCRONIZAR Y ASEGURAR CATEGORÍAS
$categoriasConfig = [
    'CRISTOS' => [
        'nombre' => 'Cristos',
        'descripcion' => 'Crucifijos y Cristos religiosos',
        'prefijo' => 'CRI',
        'material' => 'Madera / Metal / Resina'
    ],
    'LIBROS' => [
        'nombre' => 'Libros',
        'descripcion' => 'Libros y lecturas espirituales',
        'prefijo' => 'LIB',
        'material' => 'Editorial / Impreso'
    ],
    'MANILLAS' => [
        'nombre' => 'Manillas',
        'descripcion' => 'Manillas y pulseras religiosas',
        'prefijo' => 'MAN',
        'material' => 'Tejido / Artesanal'
    ],
    'NOVENAS' => [
        'nombre' => 'Novenas',
        'descripcion' => 'Novenas y folletos de devoción',
        'prefijo' => 'NOV',
        'material' => 'Papel / Folleto'
    ]
];

$categoriasIds = [];
$stmtBuscarCat = $pdo->prepare("SELECT id FROM categorias WHERE LOWER(TRIM(nombre)) = LOWER(TRIM(:nombre)) LIMIT 1");
$stmtCrearCat = $pdo->prepare("INSERT INTO categorias (nombre, descripcion, estado) VALUES (:nombre, :descripcion, 'Activo')");

foreach ($categoriasConfig as $key => $cfg) {
    $stmtBuscarCat->execute([':nombre' => $cfg['nombre']]);
    $catRow = $stmtBuscarCat->fetch(PDO::FETCH_ASSOC);
    if ($catRow) {
        $categoriasIds[$key] = (int)$catRow['id'];
        out("📁 Categoría existente: <strong>{$cfg['nombre']}</strong> (ID: {$catRow['id']})");
    } else {
        $stmtCrearCat->execute([
            ':nombre' => $cfg['nombre'],
            ':descripcion' => $cfg['descripcion']
        ]);
        $nuevoId = (int)$pdo->lastInsertId();
        $categoriasIds[$key] = $nuevoId;
        out("✨ Categoría creada: <strong>{$cfg['nombre']}</strong> (ID: {$nuevoId})", 'success');
    }
}

// 3. PREPARAR SENTENCIAS DE INSERCIÓN
$stmtInsertProd = $pdo->prepare("INSERT INTO productos 
    (codigo, codigo_barras, nombre, descripcion, id_categoria, material, costo, precio_venta, stock_actual, stock_minimo, imagen, estado) 
    VALUES 
    (:codigo, NULL, :nombre, :descripcion, :id_categoria, :material, 0.00, :precio_venta, :stock_actual, 5, :imagen, 'Activo')");

$stmtInsertImg = $pdo->prepare("INSERT INTO productos_imagenes 
    (id_producto, ruta_imagen, orden) 
    VALUES 
    (:id_producto, :ruta_imagen, :orden)");

$directorioBase = __DIR__ . '/uploads/productos';
$totalProductosCreados = 0;
$totalImagenesGaleria = 0;
$totalNovenasConStock = 0;
$tiempoInicio = microtime(true);

out("\n" . str_repeat('-', 70));

foreach ($categoriasConfig as $folderKey => $cfg) {
    $folderPath = $directorioBase . '/' . $folderKey;
    if (!is_dir($folderPath)) {
        out("⚠️ Carpeta no encontrada: {$folderPath}", 'warning');
        continue;
    }

    $archivos = glob($folderPath . '/*.webp');
    if (empty($archivos)) {
        out("ℹ️ No hay archivos .webp en {$folderKey}");
        continue;
    }

    out("\n📁 Procesando <strong>{$cfg['nombre']}</strong> (" . count($archivos) . " fotos .webp)...", 'header');

    // AGRUPAR FOTOS
    $grupos = [];

    foreach ($archivos as $archivo) {
        $nombreArchivo = basename($archivo);
        $sinExt = preg_replace('/\.webp$/i', '', $nombreArchivo);

        if ($folderKey === 'MANILLAS') {
            // Cada foto en MANILLAS es un producto individual independiente
            $baseKey = $sinExt;
            $rol = 'frontal';
            $stock = 10;
        } elseif (strpos($sinExt, 'justo-juez') === 0) {
            // Caso especial: Justo Juez con variantes
            if ($sinExt === 'justo-juez-1-10') {
                $baseKey = 'justo-juez-v1';
                $rol = 'frontal';
                $stock = 10;
            } elseif ($sinExt === 'justo-juez-2') {
                $baseKey = 'justo-juez-v1';
                $rol = 'trasera';
                $stock = 10;
            } elseif ($sinExt === 'justo-juez-1-9') {
                $baseKey = 'justo-juez-v2';
                $rol = 'frontal';
                $stock = 9;
            } elseif ($sinExt === 'justo-juez-2-1') {
                $baseKey = 'justo-juez-v2';
                $rol = 'trasera';
                $stock = 9;
            } else {
                $baseKey = 'justo-juez-extra';
                $rol = 'trasera';
                $stock = 10;
            }
        } else {
            // Regex general: base-(numero_foto_1_a_9)-(stock_o_extra)
            // ej: a-la-milagrosa-1-11 => base: a-la-milagrosa, num: 1, extra: 11
            // ej: santa-lucia-3 => base: santa-lucia, num: 3, extra: null
            // ej: jesus-nazareno-1 => base: jesus-nazareno, num: 1, extra: null
            $match = null;
            if (preg_match('/^(.*?)-([1-9])(?:-(\d+))?$/', $sinExt, $match)) {
                $baseKey = $match[1];
                $numFoto = (int)$match[2];
                $extra = isset($match[3]) ? (int)$match[3] : null;

                if ($numFoto === 1) {
                    $rol = 'frontal';
                    $stock = ($folderKey === 'NOVENAS' && $extra !== null) ? $extra : 10;
                } else {
                    $rol = 'trasera';
                    $stock = 10;
                }
            } else {
                // Foto individual sin sufijo de número
                $baseKey = $sinExt;
                $rol = 'frontal';
                $stock = 10;
            }
        }

        if (!isset($grupos[$baseKey])) {
            $grupos[$baseKey] = [
                'base' => $baseKey,
                'frontal' => null,
                'traseras' => [],
                'stock' => 10,
                'stockDetectado' => false
            ];
        }

        if ($rol === 'frontal') {
            $grupos[$baseKey]['frontal'] = $nombreArchivo;
            $grupos[$baseKey]['stock'] = $stock;
            if ($folderKey === 'NOVENAS' && $stock !== 10) {
                $grupos[$baseKey]['stockDetectado'] = true;
            }
        } else {
            $grupos[$baseKey]['traseras'][] = $nombreArchivo;
        }
    }

    // INSERTAR CADA PRODUCTO DE LA CARPETA
    $contadorCategoria = 1;
    $idCat = $categoriasIds[$folderKey];
    $prefijo = $cfg['prefijo'];
    $material = $cfg['material'];

    foreach ($grupos as $slugBase => $datos) {
        $archivoFrontal = $datos['frontal'];
        // Si no hubo frontal explícito, tomar la primera de traseras como frontal
        if (!$archivoFrontal && !empty($datos['traseras'])) {
            $archivoFrontal = array_shift($datos['traseras']);
        }
        if (!$archivoFrontal) continue;

        $slugLimpio = str_replace(['-v1', '-v2', '-extra'], '', $slugBase);
        $nombreProducto = formatearNombreProducto($slugLimpio, $folderKey, $tildesEspanol);
        $codigo = sprintf('%s-%03d', $prefijo, $contadorCategoria);
        $rutaFrontal = 'uploads/productos/' . $folderKey . '/' . $archivoFrontal;
        $stock = $datos['stock'];
        $desc = "Producto oficial de la categoría " . $cfg['nombre'] . ".";

        // Insertar producto
        $stmtInsertProd->execute([
            ':codigo' => $codigo,
            ':nombre' => $nombreProducto,
            ':descripcion' => $desc,
            ':id_categoria' => $idCat,
            ':material' => $material,
            ':precio_venta' => ($folderKey === 'NOVENAS' ? 4000.00 : 0.00),
            ':stock_actual' => $stock,
            ':imagen' => $rutaFrontal
        ]);
        $idProducto = (int)$pdo->lastInsertId();
        $totalProductosCreados++;
        $contadorCategoria++;

        if ($datos['stockDetectado']) {
            $totalNovenasConStock++;
        }

        // Insertar fotos traseras y de galería
        $orden = 1;
        foreach ($datos['traseras'] as $archivoTrasero) {
            $rutaTrasera = 'uploads/productos/' . $folderKey . '/' . $archivoTrasero;
            $stmtInsertImg->execute([
                ':id_producto' => $idProducto,
                ':ruta_imagen' => $rutaTrasera,
                ':orden' => $orden++
            ]);
            $totalImagenesGaleria++;
        }

        $infoStock = $datos['stockDetectado'] ? "📦 Stock real: <strong>{$stock}</strong>" : "Stock: {$stock}";
        $infoTraseras = count($datos['traseras']) > 0 ? " | 🔄 " . count($datos['traseras']) . " foto(s) trasera(s)" : "";
        out("  [{$codigo}] <strong>{$nombreProducto}</strong> ({$infoStock}{$infoTraseras})");
    }
}

$duracion = round(microtime(true) - $tiempoInicio, 2);

out("\n" . str_repeat('=', 70), 'header');
out("                   RESUMEN DE IMPORTACIÓN", 'header');
out(str_repeat('=', 70), 'header');
out(" ✅ Total de productos importados:             <strong>{$totalProductosCreados}</strong>", 'success');
out(" 🖼️ Fotos principales frontales vinculadas:     <strong>{$totalProductosCreados}</strong>");
out(" 🔄 Fotos traseras/adicionales en galería:      <strong>{$totalImagenesGaleria}</strong>");
out(" 📦 Novenas con stock real extraído del nombre: <strong>{$totalNovenasConStock}</strong>", 'success');
out(" ⏱️ Tiempo transcurrido:                        <strong>{$duracion} s</strong>");
out(str_repeat('=', 70), 'header');
out("\n 🎉 ¡IMPORTACIÓN COMPLETADA EXITOSAMENTE! Ya puedes ingresar al POS o a la tienda web.\n", 'success');
