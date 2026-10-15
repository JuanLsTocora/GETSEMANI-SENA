<?php
// /modules/productos/procesar.php
session_start();
header('Content-Type: application/json; charset=UTF-8');

if (!isset($_SESSION['id_administrador'])) {
    echo json_encode(['status' => 'error', 'message' => 'Acceso denegado. Debe iniciar sesión.']);
    exit;
}

require_once '../../config/conexion.php';

// Auto-migración de la base de datos
try {
    $pdo->exec("ALTER TABLE productos ADD COLUMN material VARCHAR(100) DEFAULT 'General'");
} catch (Exception $e) {}

try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS productos_imagenes (
        id INT AUTO_INCREMENT PRIMARY KEY,
        id_producto INT NOT NULL,
        ruta_imagen VARCHAR(255) NOT NULL,
        orden INT DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX (id_producto)
    )");
} catch (Exception $e) {}

$accion = $_REQUEST['accion'] ?? '';

try {
    switch ($accion) {
        case 'listar':
            $sentencia = $pdo->query("SELECT 
                p.id, p.codigo, p.codigo_barras, p.nombre, p.descripcion, 
                p.id_categoria, c.nombre AS categoria, p.costo, p.precio_venta, 
                p.stock_actual, p.stock_minimo, p.imagen, p.estado,
                COALESCE(p.material, 'General') AS material
            FROM productos p
            LEFT JOIN categorias c ON p.id_categoria = c.id
            WHERE p.estado = 'Activo'
            ORDER BY p.id DESC");
            $productos = $sentencia->fetchAll(PDO::FETCH_ASSOC);
            echo json_encode(['data' => $productos], JSON_UNESCAPED_UNICODE);
            break;

        case 'guardar':
            $codigo = trim($_POST['codigo'] ?? '');
            $codigoBarras = trim($_POST['codigo_barras'] ?? '');
            $nombre = trim($_POST['nombre'] ?? '');
            $descripcion = trim($_POST['descripcion'] ?? '');
            $idCategoria = intval($_POST['id_categoria'] ?? 0);
            $material = trim($_POST['material'] ?? 'General');
            $costo = floatval($_POST['costo'] ?? 0);
            $precioVenta = floatval($_POST['precio_venta'] ?? 0);
            $stockActual = intval($_POST['stock_actual'] ?? 0);
            $stockMinimo = intval($_POST['stock_minimo'] ?? 5);

            if (empty($codigo) || empty($nombre) || empty($idCategoria) || $costo < 0 || $precioVenta <= 0) {
                echo json_encode(['status' => 'error', 'message' => 'Por favor complete todos los campos obligatorios.']);
                exit;
            }

            // Validar unicidad de código
            $checkCodigo = $pdo->prepare("SELECT id FROM productos WHERE codigo = :codigo AND estado = 'Activo'");
            $checkCodigo->execute([':codigo' => $codigo]);
            if ($checkCodigo->fetch()) {
                echo json_encode(['status' => 'error', 'message' => 'El código de producto ya existe en el inventario.']);
                exit;
            }

            // Subir imagen principal
            $rutaImagenDestino = null;
            $carpetaDestino = '../../uploads/productos/';
            if (!is_dir($carpetaDestino)) {
                mkdir($carpetaDestino, 0777, true);
            }

            if (isset($_FILES['imagen']) && $_FILES['imagen']['error'] === UPLOAD_ERR_OK) {
                $ext = strtolower(pathinfo($_FILES['imagen']['name'], PATHINFO_EXTENSION));
                if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'])) {
                    $nuevoNombre = uniqid('prod_', true) . '.' . $ext;
                    if (move_uploaded_file($_FILES['imagen']['tmp_name'], $carpetaDestino . $nuevoNombre)) {
                        $rutaImagenDestino = 'uploads/productos/' . $nuevoNombre;
                    }
                }
            }

            // Insertar producto
            $stmt = $pdo->prepare("INSERT INTO productos 
                (codigo, codigo_barras, nombre, descripcion, id_categoria, material, costo, precio_venta, stock_actual, stock_minimo, imagen, estado) 
                VALUES 
                (:codigo, :codigo_barras, :nombre, :descripcion, :id_categoria, :material, :costo, :precio_venta, :stock_actual, :stock_minimo, :imagen, 'Activo')");

            $stmt->execute([
                ':codigo' => $codigo,
                ':codigo_barras' => $codigoBarras,
                ':nombre' => $nombre,
                ':descripcion' => $descripcion,
                ':id_categoria' => $idCategoria,
                ':material' => $material,
                ':costo' => $costo,
                ':precio_venta' => $precioVenta,
                ':stock_actual' => $stockActual,
                ':stock_minimo' => $stockMinimo,
                ':imagen' => $rutaImagenDestino
            ]);
            $idProducto = $pdo->lastInsertId();

            // Subir imágenes adicionales de galería si se adjuntaron
            if (isset($_FILES['imagenes_galeria']) && is_array($_FILES['imagenes_galeria']['name'])) {
                $stmtImg = $pdo->prepare("INSERT INTO productos_imagenes (id_producto, ruta_imagen, orden) VALUES (?, ?, ?)");
                $orden = 1;
                foreach ($_FILES['imagenes_galeria']['name'] as $k => $nom) {
                    if ($_FILES['imagenes_galeria']['error'][$k] === UPLOAD_ERR_OK) {
                        $ext = strtolower(pathinfo($nom, PATHINFO_EXTENSION));
                        if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'])) {
                            $nuevoNombre = uniqid('prod_gal_', true) . '.' . $ext;
                            if (move_uploaded_file($_FILES['imagenes_galeria']['tmp_name'][$k], $carpetaDestino . $nuevoNombre)) {
                                $stmtImg->execute([$idProducto, 'uploads/productos/' . $nuevoNombre, $orden++]);
                            }
                        }
                    }
                }
            }

            echo json_encode(['status' => 'success', 'message' => 'Producto registrado correctamente.']);
            break;

        case 'obtener':
            $idProducto = intval($_GET['id'] ?? 0);
            $stmt = $pdo->prepare("SELECT id, codigo, codigo_barras, nombre, descripcion, id_categoria, COALESCE(material, 'General') as material, costo, precio_venta, stock_actual, stock_minimo, imagen FROM productos WHERE id = :id AND estado = 'Activo'");
            $stmt->execute([':id' => $idProducto]);
            $producto = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($producto) {
                // Obtener imágenes de galería
                $stmtGal = $pdo->prepare("SELECT id, ruta_imagen FROM productos_imagenes WHERE id_producto = :id ORDER BY orden ASC, id ASC");
                $stmtGal->execute([':id' => $idProducto]);
                $producto['imagenes_galeria'] = $stmtGal->fetchAll(PDO::FETCH_ASSOC);

                echo json_encode(['status' => 'success', 'data' => $producto], JSON_UNESCAPED_UNICODE);
            } else {
                echo json_encode(['status' => 'error', 'message' => 'Producto no encontrado.']);
            }
            break;

        case 'editar':
            $idProducto = intval($_POST['id'] ?? 0);
            $nombre = trim($_POST['nombre'] ?? '');
            $descripcion = trim($_POST['descripcion'] ?? '');
            $idCategoria = intval($_POST['id_categoria'] ?? 0);
            $material = trim($_POST['material'] ?? 'General');
            $costo = floatval($_POST['costo'] ?? 0);
            $precioVenta = floatval($_POST['precio_venta'] ?? 0);
            $stockActual = intval($_POST['stock_actual'] ?? 0);
            $stockMinimo = intval($_POST['stock_minimo'] ?? 5);

            if (empty($idProducto) || empty($nombre) || empty($idCategoria) || $costo < 0 || $precioVenta <= 0) {
                echo json_encode(['status' => 'error', 'message' => 'Datos insuficientes para la actualización.']);
                exit;
            }

            $stmtActual = $pdo->prepare("SELECT imagen FROM productos WHERE id = :id");
            $stmtActual->execute([':id' => $idProducto]);
            $productoActual = $stmtActual->fetch(PDO::FETCH_ASSOC);
            $rutaImagenDestino = $productoActual['imagen'] ?? null;

            $carpetaDestino = '../../uploads/productos/';
            if (!is_dir($carpetaDestino)) {
                mkdir($carpetaDestino, 0777, true);
            }

            // Si subieron nueva imagen principal
            if (isset($_FILES['imagen']) && $_FILES['imagen']['error'] === UPLOAD_ERR_OK) {
                $ext = strtolower(pathinfo($_FILES['imagen']['name'], PATHINFO_EXTENSION));
                if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'])) {
                    $nuevoNombre = uniqid('prod_', true) . '.' . $ext;
                    if (move_uploaded_file($_FILES['imagen']['tmp_name'], $carpetaDestino . $nuevoNombre)) {
                        if (!empty($productoActual['imagen']) && file_exists('../../' . $productoActual['imagen'])) {
                            @unlink('../../' . $productoActual['imagen']);
                        }
                        $rutaImagenDestino = 'uploads/productos/' . $nuevoNombre;
                    }
                }
            }

            // Actualizar tabla productos
            $stmtUpdate = $pdo->prepare("UPDATE productos SET 
                nombre = :nombre, 
                descripcion = :descripcion, 
                id_categoria = :id_categoria, 
                material = :material,
                costo = :costo, 
                precio_venta = :precio_venta, 
                stock_actual = :stock_actual, 
                stock_minimo = :stock_minimo, 
                imagen = :imagen, imagen_frontal = :imagen 
                WHERE id = :id");

            $stmtUpdate->execute([
                ':nombre' => $nombre,
                ':descripcion' => $descripcion,
                ':id_categoria' => $idCategoria,
                ':material' => $material,
                ':costo' => $costo,
                ':precio_venta' => $precioVenta,
                ':stock_actual' => $stockActual,
                ':stock_minimo' => $stockMinimo,
                ':imagen' => $rutaImagenDestino,
                ':id' => $idProducto
            ]);

            // Subir nuevas imágenes adicionales de galería
            if (isset($_FILES['imagenes_galeria']) && is_array($_FILES['imagenes_galeria']['name'])) {
                $stmtImg = $pdo->prepare("INSERT INTO productos_imagenes (id_producto, ruta_imagen, orden) VALUES (?, ?, ?)");
                $orden = 10;
                foreach ($_FILES['imagenes_galeria']['name'] as $k => $nom) {
                    if ($_FILES['imagenes_galeria']['error'][$k] === UPLOAD_ERR_OK) {
                        $ext = strtolower(pathinfo($nom, PATHINFO_EXTENSION));
                        if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'])) {
                            $nuevoNombre = uniqid('prod_gal_', true) . '.' . $ext;
                            if (move_uploaded_file($_FILES['imagenes_galeria']['tmp_name'][$k], $carpetaDestino . $nuevoNombre)) {
                                $stmtImg->execute([$idProducto, 'uploads/productos/' . $nuevoNombre, $orden++]);
                            }
                        }
                    }
                }
            }

            echo json_encode(['status' => 'success', 'message' => 'Producto actualizado correctamente.']);
            break;

        case 'eliminar_imagen_galeria':
            $idImagen = intval($_POST['id_imagen'] ?? 0);
            if ($idImagen <= 0) {
                echo json_encode(['status' => 'error', 'message' => 'ID de imagen inválido.']);
                exit;
            }

            $stmtBuscar = $pdo->prepare("SELECT ruta_imagen FROM productos_imagenes WHERE id = ?");
            $stmtBuscar->execute([$idImagen]);
            $img = $stmtBuscar->fetch(PDO::FETCH_ASSOC);

            if ($img) {
                if (!empty($img['ruta_imagen']) && file_exists('../../' . $img['ruta_imagen'])) {
                    @unlink('../../' . $img['ruta_imagen']);
                }
                $stmtDel = $pdo->prepare("DELETE FROM productos_imagenes WHERE id = ?");
                $stmtDel->execute([$idImagen]);
                echo json_encode(['status' => 'success', 'message' => 'Imagen eliminada de la galería.']);
            } else {
                echo json_encode(['status' => 'error', 'message' => 'Imagen no encontrada.']);
            }
            break;

        case 'eliminar':
            $idProducto = intval($_POST['id'] ?? 0);
            if ($idProducto <= 0) {
                echo json_encode(['status' => 'error', 'message' => 'ID de producto inválido.']);
                exit;
            }

            $stmtEliminar = $pdo->prepare("UPDATE productos SET estado = 'Inactivo' WHERE id = :id");
            $stmtEliminar->execute([':id' => $idProducto]);

            echo json_encode(['status' => 'success', 'message' => 'Producto eliminado correctamente del sistema.']);
            break;

        default:
            echo json_encode(['status' => 'error', 'message' => 'Acción no permitida o no definida.']);
            break;
    }
} catch (PDOException $ex) {
    echo json_encode(['status' => 'error', 'message' => 'Error en base de datos: ' . $ex->getMessage()]);
}
?>
