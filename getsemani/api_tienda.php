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
require_once __DIR__ . '/includes/mailer.php';

// Auto-migración defensiva de la base de datos (material y galería)
try {
    $pdo->exec("ALTER TABLE productos ADD COLUMN material VARCHAR(100) DEFAULT 'General'");
} catch (Throwable $tMig1) {}
try {
    $pdo->exec("ALTER TABLE productos ADD COLUMN imagen_frontal VARCHAR(255) NULL");
    $pdo->exec("ALTER TABLE productos ADD COLUMN imagen_trasera VARCHAR(255) NULL");
} catch (Throwable $tMigCols) {}

// Limpieza de números de venta vacíos para evitar colisión de unicidad
try {
    $pdo->exec("UPDATE ventas SET numero_venta = CONCAT('WEB-', id, '-', UNIX_TIMESTAMP(created_at)) WHERE numero_venta = '' OR numero_venta IS NULL");
} catch (Throwable $tMig3) {}


// Reparación automática transparente si se detecta mojibake en la BD
try {
    $chkMoj = $pdo->query("SELECT id FROM productos WHERE nombre LIKE '%├▒%' OR nombre LIKE '%├¡%' OR nombre LIKE '%├│%' LIMIT 1");
    if ($chkMoj && $chkMoj->fetch()) {
        $reps = [
            ['├▒', 'ñ'], ['├¡', 'í'], ['├│', 'ó'], ['├í', 'á'], ['├⌐', 'é'], ['├║', 'ú'],
            ['├æ', 'Ñ'], ['├ì', 'Í'], ['├ô', 'Ó'], ['├ü', 'Á'], ['├ë', 'É'], ['├Ü', 'Ú']
        ];
        foreach ($reps as $r) {
            $f = $r[0]; $t = $r[1];
            $pdo->exec("UPDATE productos SET nombre = REPLACE(nombre, '$f', '$t'), descripcion = REPLACE(descripcion, '$f', '$t'), material = REPLACE(material, '$f', '$t')");
            $pdo->exec("UPDATE categorias SET nombre = REPLACE(nombre, '$f', '$t')");
            $pdo->exec("UPDATE banners_inicio SET titulo = REPLACE(titulo, '$f', '$t'), descripcion = REPLACE(descripcion, '$f', '$t')");
            $pdo->exec("UPDATE preguntas_frecuentes SET pregunta = REPLACE(pregunta, '$f', '$t'), respuesta = REPLACE(respuesta, '$f', '$t')");
        }
    }
} catch (Throwable $tRep) {}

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

// Función de saneamiento de mojibake (CP437 y doble UTF-8)
function deshacerMojibake($cadena) {
    if (!is_string($cadena) || $cadena === '') return $cadena;
    $mapa = [
        '├▒' => 'ñ', '├¡' => 'í', '├│' => 'ó', '├í' => 'á', '├⌐' => 'é', '├║' => 'ú',
        '├æ' => 'Ñ', '├ì' => 'Í', '├ô' => 'Ó', '├ü' => 'Á', '├ë' => 'É', '├Ü' => 'Ú',
        '├¿' => 'è', '├á' => 'à', '├╝' => 'ü',
        'Ã±' => 'ñ', 'Ã¡' => 'á', 'Ã©' => 'é', 'Ã­' => 'í', 'Ã³' => 'ó', 'Ãº' => 'ú',
        'Ã‘' => 'Ñ', 'Ã' => 'Á', 'Ã‰' => 'É', 'Ã' => 'Í', 'Ã“' => 'Ó', 'Ãš' => 'Ú'
    ];
    return strtr($cadena, $mapa);
}

function limpiarEstructuraMojibake($data) {
    if (is_array($data)) {
        foreach ($data as $k => $v) {
            $data[$k] = limpiarEstructuraMojibake($v);
        }
        return $data;
    }
    if (is_string($data)) {
        return deshacerMojibake($data);
    }
    return $data;
}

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
        
        case 'reparar_caracteres':
            $reps = [
                ['├▒', 'ñ'], ['├¡', 'í'], ['├│', 'ó'], ['├í', 'á'], ['├⌐', 'é'], ['├║', 'ú'],
                ['├æ', 'Ñ'], ['├ì', 'Í'], ['├ô', 'Ó'], ['├ü', 'Á'], ['├ë', 'É'], ['├Ü', 'Ú'],
                ['Ã±', 'ñ'], ['Ã¡', 'á'], ['Ã©', 'é'], ['Ã­', 'í'], ['Ã³', 'ó'], ['Ãº', 'ú']
            ];
            $tablas = [
                ['productos', ['nombre', 'descripcion', 'material']],
                ['categorias', ['nombre']],
                ['banners_inicio', ['titulo', 'descripcion']],
                ['preguntas_frecuentes', ['pregunta', 'respuesta']],
                ['configuracion_contacto', ['direccion', 'mensaje_bienvenida']]
            ];
            foreach ($reps as $r) {
                $f = $r[0]; $t = $r[1];
                foreach ($tablas as $tbl) {
                    $tabla = $tbl[0];
                    $cols = $tbl[1];
                    $sets = [];
                    foreach ($cols as $col) {
                        $sets[] = "$col = REPLACE($col, '$f', '$t')";
                    }
                    try {
                        $pdo->exec("UPDATE $tabla SET " . implode(', ', $sets));
                    } catch (Throwable $tTbl) {}
                }
            }
            echo json_encode([
                'status' => 'success',
                'mensaje' => 'Todos los caracteres especiales y tildes han sido reparados exitosamente en la base de datos.'
            ], JSON_UNESCAPED_UNICODE);
            break;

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
                'data' => limpiarEstructuraMojibake($banners)
            ], JSON_UNESCAPED_UNICODE);
            break;
            
        case 'productos':
            $sort = $_GET['sort'] ?? '';
            
            $hasMaterial = false;
            try {
                $chkCol = $pdo->query("SHOW COLUMNS FROM productos LIKE 'material'");
                $hasMaterial = ($chkCol && $chkCol->fetch() !== false);
            } catch (Throwable $tCol) {}

            $sql = "
                SELECT 
                    p.id, 
                    p.nombre, 
                    p.precio_venta, 
                    c.nombre AS categoria, 
                    p.imagen,
                    p.imagen_frontal,
                    p.imagen_trasera, 
                    " . ($hasMaterial ? "p.material," : "'General' AS material,") . "
                    p.descripcion, 
                    p.stock_actual,
                    COALESCE(SUM(vd.cantidad), 0) AS total_vendido
                FROM productos p
                LEFT JOIN categorias c ON p.id_categoria = c.id
                LEFT JOIN ventas_detalle vd ON p.id = vd.id_producto
                WHERE (p.estado = 'Activo' OR p.estado IS NULL) AND p.stock_actual > 0
                GROUP BY p.id
            ";
            
            if ($sort === 'vendidos') {
                $sql .= " ORDER BY total_vendido DESC, p.id DESC";
            } elseif ($sort === 'nuevos') {
                $sql .= " ORDER BY p.id DESC";
            } else {
                $sql .= " ORDER BY p.nombre ASC";
            }
            
            $stmt = $pdo->query($sql);
            $resultados = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            $stmtImg = $pdo->prepare("SELECT ruta_imagen FROM productos_imagenes WHERE id_producto = :id_producto ORDER BY orden ASC, id ASC");
            
            $productos = [];
            foreach ($resultados as $row) {
                $catNombre = mb_strtolower(trim($row['categoria'] ?? 'general'));
                $catSlug = 'general';
                if (strpos($catNombre, 'medalla') !== false) {
                    $catSlug = 'medallas';
                } elseif (strpos($catNombre, 'novena') !== false) {
                    $catSlug = 'novenas';
                } elseif (strpos($catNombre, 'cristo') !== false || strpos($catNombre, 'cruz') !== false) {
                    $catSlug = 'cristos';
                } elseif (strpos($catNombre, 'libro') !== false) {
                    $catSlug = 'libros';
                } elseif (strpos($catNombre, 'manilla') !== false) {
                    $catSlug = 'manillas';
                } elseif (strpos($catNombre, 'velon') !== false || strpos($catNombre, 'vela') !== false || strpos($catNombre, 'cirio') !== false) {
                    $catSlug = 'velones';
                } elseif (strpos($catNombre, 'rosario') !== false) {
                    $catSlug = 'rosarios';
                } elseif (strpos($catNombre, 'imagen') !== false || strpos($catNombre, 'figura') !== false) {
                    $catSlug = 'imagenes';
                }
                
                $imgPrincipal = obtenerUrlImagen($row['imagen']);
                $todasLasImagenes = [];
                if (!empty($imgPrincipal)) {
                    $todasLasImagenes[] = $imgPrincipal;
                }
                
                try {
                    $stmtImg->execute([':id_producto' => $row['id']]);
                    $galeria = $stmtImg->fetchAll(PDO::FETCH_COLUMN);
                    foreach ($galeria as $rutaGal) {
                        $urlGal = obtenerUrlImagen($rutaGal);
                        if (!empty($urlGal) && !in_array($urlGal, $todasLasImagenes)) {
                            $todasLasImagenes[] = $urlGal;
                        }
                    }
                } catch (Throwable $tImg) {}
                
                if (empty($todasLasImagenes)) {
                    $todasLasImagenes[] = obtenerUrlImagen('uploads/productos/default.png');
                }
                if (empty($imgPrincipal)) {
                    $imgPrincipal = $todasLasImagenes[0];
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
                    'imagen_frontal' => $imgPrincipal,
                    'imagen_trasera' => (count($todasLasImagenes) > 1 ? $todasLasImagenes[1] : null),
                    'images' => $todasLasImagenes,
                    'shortDescription' => mb_substr($row['descripcion'] ?? '', 0, 80) . '...',
                    'description' => $row['descripcion'] ?? '',
                    'stock' => (int)$row['stock_actual']
                ];
            }
            
            echo json_encode([
                'status' => 'success',
                'data' => limpiarEstructuraMojibake($productos)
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
            
            do {
                $numeroVenta = 'WEB-' . date('YmdHis') . mt_rand(10, 99);
                $stmtCheckNum = $pdo->prepare("SELECT id FROM ventas WHERE numero_venta = :numero_venta");
                $stmtCheckNum->execute([':numero_venta' => $numeroVenta]);
            } while ($stmtCheckNum->fetch());
            
            $metodoRaw = $data['metodo_pago'] ?? 'Efectivo';
            if (stripos($metodoRaw, 'Nequi') !== false) {
                $metodoPagoEnum = 'Nequi';
            } elseif (stripos($metodoRaw, 'DaviPlata') !== false || stripos($metodoRaw, 'Daviplata') !== false) {
                $metodoPagoEnum = 'DaviPlata';
            } else {
                $metodoPagoEnum = 'Efectivo';
            }
            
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
            
            $stmtVenta = $pdo->prepare("
                INSERT INTO ventas (numero_venta, subtotal, descuento, total, metodo_pago, estado_pago, dinero_recibido, cambio, observaciones, estado, created_at)
                VALUES (:numero_venta, :subtotal, 0.00, :total, :metodo_pago, 'Pendiente', :dinero_recibido, 0.00, :observaciones, 'Activo', NOW())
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
            
            $lineasDetalle = [];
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

                $lineasDetalle[] = [
                    'productId' => $id_producto,
                    'nombre' => $prod['nombre'],
                    'qty' => $cantidad,
                    'price' => $precio_unitario
                ];
            }
            
            $pdo->commit();

            // Despacho de notificación a Gmail y confirmación al cliente
            try {
                $mailer = new GetsemaniMailer($pdo);
                $correoDestino = $mailer->getCorreoNotificaciones();
                $clienteData = $data['cliente'] ?? [];
                $htmlPedido = plantillaHtmlPedido($numeroVenta, $clienteData, $total, $subtotal, $metodoPagoEnum, $lineasDetalle);
                $correoCliente = !empty($clienteData['correo']) ? trim($clienteData['correo']) : null;
                $mailer->enviar($correoDestino, "Nuevo Pedido Web #$numeroVenta", $htmlPedido, $correoCliente);
            } catch (Throwable $tMail) {}
            
            echo json_encode([
                'status' => 'success',
                'mensaje' => 'Pedido registrado correctamente en el POS.',
                'id_venta' => $id_venta,
                'numero_venta' => $numeroVenta
            ], JSON_UNESCAPED_UNICODE);
            break;

        case 'contacto':
            $stmt = $pdo->query("SELECT * FROM configuracion_contacto LIMIT 1");
            $conf = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$conf) {
                $conf = [
                    'nombre_tienda' => 'Artículos Religiosos Getsemaní',
                    'direccion' => 'Carrera 20A #50-66',
                    'barrio_ciudad' => 'Barrio Álamos Norte - Neiva, Huila',
                    'telefono' => '+57 315 733 5368',
                    'whatsapp' => '573157335368',
                    'correo_tienda' => 'getsemani.neiva@gmail.com',
                    'mapa_query' => 'Carrera+20A+%2350-66,+Barrio+Alamos+Norte,+Neiva,+Huila,+Colombia',
                    'horario_semana' => '8:00 a. m. – 7:00 p. m.',
                    'horario_sabado' => '8:00 a. m. – 6:00 p. m.',
                    'horario_domingo' => 'Cerrado'
                ];
            }
            if (!empty($conf['sobre_nosotros_imagen'])) {
                $conf['sobre_nosotros_imagen'] = obtenerUrlImagen($conf['sobre_nosotros_imagen']);
            }
            if (!empty($conf['nequi_qr'])) {
                $conf['nequi_qr'] = obtenerUrlImagen($conf['nequi_qr']);
            }
            if (!empty($conf['daviplata_qr'])) {
                $conf['daviplata_qr'] = obtenerUrlImagen($conf['daviplata_qr']);
            }
            unset($conf['smtp_pass']);
            echo json_encode([
                'status' => 'success',
                'data' => limpiarEstructuraMojibake($conf)
            ], JSON_UNESCAPED_UNICODE);
            break;

        case 'contacto_enviar':
            $inputRaw = @file_get_contents('php://input');
            $datos = json_decode($inputRaw, true);
            if (!$datos) {
                $datos = $_POST;
            }
            $nombre = trim($datos['nombre'] ?? '');
            $correo = trim($datos['correo'] ?? '');
            $telefono = trim($datos['telefono'] ?? '');
            $asunto = trim($datos['asunto'] ?? 'Consulta desde la web');
            $mensaje = trim($datos['mensaje'] ?? '');

            if (empty($nombre) || empty($correo) || empty($mensaje)) {
                throw new Exception("Por favor completa los campos obligatorios: nombre, correo y mensaje.");
            }

            $stmtMsg = $pdo->prepare("INSERT INTO mensajes_contacto (nombre, correo, telefono, asunto, mensaje) VALUES (?, ?, ?, ?, ?)");
            $stmtMsg->execute([$nombre, $correo, $telefono, $asunto, $mensaje]);
            $idMsg = $pdo->lastInsertId();

            $mailStatus = 'not_sent';
            try {
                $mailer = new GetsemaniMailer($pdo);
                $destino = $mailer->getCorreoNotificaciones();
                $htmlContacto = plantillaHtmlContacto($nombre, $correo, $telefono, $asunto, $mensaje);
                $resEnvio = $mailer->enviar($destino, "Nuevo Mensaje Web: $asunto", $htmlContacto);
                $mailStatus = $resEnvio['status'];
            } catch (Throwable $t) {
                $mailStatus = 'error';
            }

            echo json_encode([
                'status' => 'success',
                'mensaje' => 'Tu mensaje ha sido enviado y registrado correctamente. Nos pondremos en contacto pronto.',
                'id_mensaje' => $idMsg,
                'email_status' => $mailStatus
            ], JSON_UNESCAPED_UNICODE);
            break;

        case 'faqs':
        case 'preguntas_frecuentes':
            $stmt = $pdo->query("SELECT id, pregunta, respuesta, orden, activo FROM preguntas_frecuentes WHERE activo = 1 ORDER BY orden ASC, id ASC");
            $faqs = $stmt->fetchAll(PDO::FETCH_ASSOC);
            echo json_encode(['status' => 'success', 'data' => limpiarEstructuraMojibake($faqs)], JSON_UNESCAPED_UNICODE);
            break;

        case 'promociones':
            $stmt = $pdo->query("SELECT * FROM promociones_multimedia WHERE activo = 1 ORDER BY orden ASC, id DESC");
            $promos = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $lista = [];
            foreach ($promos as $row) {
                $mediaUrl = !empty($row['ruta_archivo']) ? obtenerUrlImagen($row['ruta_archivo']) : ($row['url_externa'] ?? '');
                $lista[] = [
                    'id' => (string)$row['id'],
                    'titulo' => $row['titulo'],
                    'descripcion' => $row['descripcion'] ?? '',
                    'tipo' => $row['tipo'],
                    'formato' => $row['formato'] ?? 'horizontal',
                    'media_url' => $mediaUrl,
                    'url_externa' => $row['url_externa'] ?? '',
                    'etiqueta' => $row['etiqueta'] ?? 'Oferta Especial',
                    'precio_oferta' => $row['precio_oferta'] ? (float)$row['precio_oferta'] : null,
                    'precio_regular' => $row['precio_regular'] ? (float)$row['precio_regular'] : null,
                    'orden' => (int)$row['orden']
                ];
            }
            echo json_encode([
                'status' => 'success',
                'data' => limpiarEstructuraMojibake($lista)
            ], JSON_UNESCAPED_UNICODE);
            break;

        case 'cuentas_pago':
            $stmt = $pdo->query("SELECT nequi_titular, nequi_numero, nequi_qr, daviplata_titular, daviplata_numero, daviplata_qr, bancolombia_tipo, bancolombia_numero, bancolombia_titular, instrucciones_pago FROM configuracion_contacto WHERE id = 1");
            $cp = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$cp) {
                $cp = [
                    'nequi_titular' => 'Artículos Religiosos Getsemaní',
                    'nequi_numero' => '3157335368',
                    'nequi_qr' => '',
                    'daviplata_titular' => 'Artículos Religiosos Getsemaní',
                    'daviplata_numero' => '3157335368',
                    'daviplata_qr' => '',
                    'bancolombia_tipo' => 'Ahorros',
                    'bancolombia_numero' => '',
                    'bancolombia_titular' => 'Artículos Religiosos Getsemaní',
                    'instrucciones_pago' => ''
                ];
            }
            $cp['nequi_qr_url'] = !empty($cp['nequi_qr']) ? obtenerUrlImagen($cp['nequi_qr']) : '';
            $cp['daviplata_qr_url'] = !empty($cp['daviplata_qr']) ? obtenerUrlImagen($cp['daviplata_qr']) : '';
            echo json_encode(['status' => 'success', 'data' => $cp], JSON_UNESCAPED_UNICODE);
            break;

        case 'subir_comprobante':
            $numeroVenta = trim($_POST['numero_venta'] ?? '');
            if (empty($numeroVenta)) {
                throw new Exception("Número de pedido no proporcionado.");
            }

            $stmtCheck = $pdo->prepare("SELECT id, total, metodo_pago, observaciones FROM ventas WHERE numero_venta = ?");
            $stmtCheck->execute([$numeroVenta]);
            $venta = $stmtCheck->fetch(PDO::FETCH_ASSOC);
            if (!$venta) {
                throw new Exception("El pedido #$numeroVenta no existe en el sistema.");
            }

            if (!isset($_FILES['comprobante']) || $_FILES['comprobante']['error'] !== UPLOAD_ERR_OK) {
                throw new Exception("Por favor selecciona una foto o archivo de tu comprobante.");
            }

            $fileTmp = $_FILES['comprobante']['tmp_name'];
            $fileName = $_FILES['comprobante']['name'];
            $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
            $permitidos = ['jpg', 'jpeg', 'png', 'webp', 'pdf'];

            if (!in_array($ext, $permitidos)) {
                throw new Exception("Formato inválido. Sube una foto en JPG, PNG, WEBP o archivo PDF.");
            }

            $dirComp = __DIR__ . '/uploads/comprobantes/';
            if (!is_dir($dirComp)) {
                mkdir($dirComp, 0777, true);
            }

            $nuevoNombre = 'comp_' . preg_replace('/[^a-zA-Z0-9_-]/', '', $numeroVenta) . '_' . time() . '.' . $ext;
            $destino = $dirComp . $nuevoNombre;

            if (!move_uploaded_file($fileTmp, $destino)) {
                throw new Exception("Error al guardar el comprobante en el servidor.");
            }

            $rutaRelativa = 'uploads/comprobantes/' . $nuevoNombre;
            $stmtUpd = $pdo->prepare("UPDATE ventas SET estado_pago = 'Comprobante_Enviado', comprobante_pago = ? WHERE numero_venta = ?");
            $stmtUpd->execute([$rutaRelativa, $numeroVenta]);

            try {
                $mailer = new GetsemaniMailer($pdo);
                $destinoMail = $mailer->getCorreoNotificaciones();
                $urlCompPublica = obtenerUrlImagen($rutaRelativa);

                $clienteInfo = ['nombre' => 'Cliente Web', 'correo' => '', 'telefono' => ''];
                if (!empty($venta['observaciones'])) {
                    if (preg_match('/Cliente:\s*([^|]+)/i', $venta['observaciones'], $m)) $clienteInfo['nombre'] = trim($m[1]);
                    if (preg_match('/Email:\s*([^|]+)/i', $venta['observaciones'], $m)) $clienteInfo['correo'] = trim($m[1]);
                    if (preg_match('/Tel:\s*([^|]+)/i', $venta['observaciones'], $m)) $clienteInfo['telefono'] = trim($m[1]);
                }

                $htmlComp = plantillaHtmlComprobanteRecibido($numeroVenta, $clienteInfo, $venta['total'], $venta['metodo_pago'], $urlCompPublica);
                $mailer->enviar($destinoMail, "Comprobante de Pago Subido: Pedido #$numeroVenta", $htmlComp);
            } catch (Throwable $tMail) {}

            echo json_encode([
                'status' => 'success',
                'mensaje' => '¡Comprobante recibido con éxito! Tu pago está en proceso de verificación por Getsemaní.',
                'comprobante_url' => obtenerUrlImagen($rutaRelativa),
                'estado_pago' => 'Comprobante_Enviado'
            ], JSON_UNESCAPED_UNICODE);
            break;

        case 'consultar_pedido':
            $num = trim($_GET['numero'] ?? ($_POST['numero'] ?? ''));
            if (empty($num)) throw new Exception("Número de pedido requerido.");
            $stmt = $pdo->prepare("SELECT numero_venta, total, subtotal, metodo_pago, estado_pago, comprobante_pago, observaciones, created_at FROM ventas WHERE numero_venta = ?");
            $stmt->execute([$num]);
            $v = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$v) throw new Exception("No encontramos el pedido con número: $num");
            $v['comprobante_url'] = !empty($v['comprobante_pago']) ? obtenerUrlImagen($v['comprobante_pago']) : '';
            echo json_encode(['status' => 'success', 'data' => $v], JSON_UNESCAPED_UNICODE);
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
                    '?action=promociones',
                    '?action=cuentas_pago',
                    'POST ?action=crear_pedido',
                    'POST ?action=subir_comprobante',
                    '?action=consultar_pedido&numero=...'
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
