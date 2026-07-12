<?php
// /modules/productos/procesar.php
// Se requiere el archivo de conexión a la base de datos usando PDO
require_once '../../config/conexion.php';

// Establecer cabecera para retornar respuestas en formato JSON
header('Content-Type: application/json');

// Obtener la acción solicitada por POST o GET
$accion = $_POST['accion'] ?? $_GET['accion'] ?? '';

try {
    switch ($accion) {
        case 'listar':
            // Consulta para obtener todos los productos activos y asociar el nombre de su categoría
            $consultaSql = "SELECT p.id, p.codigo, p.codigo_barras, p.nombre, p.descripcion, 
                                   p.id_categoria, c.nombre AS nombre_categoria, p.costo, 
                                   p.precio_venta, p.stock_actual, p.stock_minimo, p.imagen, p.estado 
                            FROM productos p 
                            INNER JOIN categorias c ON p.id_categoria = c.id 
                            WHERE p.estado = 'Activo' 
                            ORDER BY p.id DESC";
            
            $sentencia = $pdo->query($consultaSql);
            $productos = $sentencia->fetchAll(PDO::FETCH_ASSOC);
            
            // Retornar la lista en formato JSON compatible con DataTables
            echo json_encode(['status' => 'success', 'data' => $productos]);
            break;

        case 'guardar':
            // Recibir y sanitizar las entradas del formulario
            $nombre = trim($_POST['nombre'] ?? '');
            $descripcion = trim($_POST['descripcion'] ?? '');
            $idCategoria = intval($_POST['id_categoria'] ?? 0);
            $costo = floatval($_POST['costo'] ?? 0);
            $precioVenta = floatval($_POST['precio_venta'] ?? 0);
            $stockActual = intval($_POST['stock_actual'] ?? 0);
            $stockMinimo = intval($_POST['stock_minimo'] ?? 5);
            $rutaImagenDestino = null;

            // Validar campos obligatorios
            if (empty($nombre) || empty($idCategoria) || $costo <= 0 || $precioVenta <= 0) {
                echo json_encode(['status' => 'error', 'message' => 'Por favor complete todos los campos obligatorios con valores válidos.']);
                exit;
            }

            // Generar código único automáticamente en formato PRD-XXXXXX (siendo X dígitos numéricos)
            // Se realiza la verificación en base de datos para asegurar su unicidad absoluta
            do {
                $codigo = 'PRD-' . str_pad(mt_rand(100000, 999999), 6, '0', STR_PAD_LEFT);
                $sentenciaVerificar = $pdo->prepare("SELECT id FROM productos WHERE codigo = :codigo");
                $sentenciaVerificar->execute([':codigo' => $codigo]);
            } while ($sentenciaVerificar->fetch());

            // El código de barras se setea en NULL por defecto ya que no se solicita
            $codigoBarras = null;

            // Procesar la subida de la imagen si se envió un archivo y no contiene errores
            if (isset($_FILES['imagen']) && $_FILES['imagen']['error'] === UPLOAD_ERR_OK) {
                $archivoNombre = $_FILES['imagen']['name'];
                $archivoTemporal = $_FILES['imagen']['tmp_name'];
                $archivoTamano = $_FILES['imagen']['size'];
                $archivoExtension = strtolower(pathinfo($archivoNombre, PATHINFO_EXTENSION));

                // Extensiones permitidas para la imagen
                $extensionesPermitidas = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
                if (!in_array($archivoExtension, $extensionesPermitidas)) {
                    echo json_encode(['status' => 'error', 'message' => 'Formato de imagen no permitido (solo JPG, JPEG, PNG, WEBP, GIF).']);
                    exit;
                }

                // Validar que el tamaño no supere los 2MB
                $tamanoMaximo = 2 * 1024 * 1024; // 2 Megabytes
                if ($archivoTamano > $tamanoMaximo) {
                    echo json_encode(['status' => 'error', 'message' => 'El tamaño de la imagen no debe superar los 2MB.']);
                    exit;
                }

                // Definir carpeta de destino
                $carpetaDestino = '../../uploads/productos/';
                // Generar nombre de archivo único
                $nuevoNombreArchivo = uniqid('prod_', true) . '.' . $archivoExtension;
                $rutaDestinoFisico = $carpetaDestino . $nuevoNombreArchivo;

                // Crear carpeta si no existe (mecanismo de respaldo)
                if (!is_dir($carpetaDestino)) {
                    mkdir($carpetaDestino, 0777, true);
                }

                // Mover el archivo subido a la carpeta destino
                if (move_uploaded_file($archivoTemporal, $rutaDestinoFisico)) {
                    // Guardamos la ruta relativa para persistir en la base de datos
                    $rutaImagenDestino = 'uploads/productos/' . $nuevoNombreArchivo;
                } else {
                    echo json_encode(['status' => 'error', 'message' => 'Error al mover la imagen al servidor.']);
                    exit;
                }
            }

            // Insertar el nuevo producto usando sentencias preparadas de PDO
            $sentenciaInsertar = $pdo->prepare("INSERT INTO productos 
                (codigo, codigo_barras, nombre, descripcion, id_categoria, costo, precio_venta, stock_actual, stock_minimo, imagen, estado) 
                VALUES 
                (:codigo, :codigo_barras, :nombre, :descripcion, :id_categoria, :costo, :precio_venta, :stock_actual, :stock_minimo, :imagen, 'Activo')");

            $sentenciaInsertar->execute([
                ':codigo' => $codigo,
                ':codigo_barras' => $codigoBarras,
                ':nombre' => $nombre,
                ':descripcion' => $descripcion,
                ':id_categoria' => $idCategoria,
                ':costo' => $costo,
                ':precio_venta' => $precioVenta,
                ':stock_actual' => $stockActual,
                ':stock_minimo' => $stockMinimo,
                ':imagen' => $rutaImagenDestino
            ]);

            echo json_encode(['status' => 'success', 'message' => 'Producto registrado correctamente.']);
            break;

        case 'obtener':
            // Obtener el ID por parámetro GET
            $idProducto = $_GET['id'] ?? 0;
            
            // Buscar el producto en la base de datos
            $sentenciaBuscar = $pdo->prepare("SELECT id, codigo, codigo_barras, nombre, descripcion, id_categoria, costo, precio_venta, stock_actual, stock_minimo, imagen FROM productos WHERE id = :id AND estado = 'Activo'");
            $sentenciaBuscar->execute([':id' => $idProducto]);
            $producto = $sentenciaBuscar->fetch(PDO::FETCH_ASSOC);

            if ($producto) {
                echo json_encode(['status' => 'success', 'data' => $producto]);
            } else {
                echo json_encode(['status' => 'error', 'message' => 'Producto no encontrado.']);
            }
            break;

        case 'editar':
            // Recibir y sanitizar las entradas para actualización
            $idProducto = intval($_POST['id'] ?? 0);
            $nombre = trim($_POST['nombre'] ?? '');
            $descripcion = trim($_POST['descripcion'] ?? '');
            $idCategoria = intval($_POST['id_categoria'] ?? 0);
            $costo = floatval($_POST['costo'] ?? 0);
            $precioVenta = floatval($_POST['precio_venta'] ?? 0);
            $stockActual = intval($_POST['stock_actual'] ?? 0);
            $stockMinimo = intval($_POST['stock_minimo'] ?? 5);

            // Validar campos obligatorios y ID válido
            if (empty($idProducto) || empty($nombre) || empty($idCategoria) || $costo <= 0 || $precioVenta <= 0) {
                echo json_encode(['status' => 'error', 'message' => 'Datos insuficientes o incorrectos para realizar la actualización.']);
                exit;
            }

            // Consultar el producto actual para conservar o reemplazar la imagen anterior
            $sentenciaProductoActual = $pdo->prepare("SELECT imagen FROM productos WHERE id = :id");
            $sentenciaProductoActual->execute([':id' => $idProducto]);
            $productoActual = $sentenciaProductoActual->fetch(PDO::FETCH_ASSOC);
            $rutaImagenDestino = $productoActual['imagen'] ?? null;

            // Procesar nueva imagen si se seleccionó una
            if (isset($_FILES['imagen']) && $_FILES['imagen']['error'] === UPLOAD_ERR_OK) {
                $archivoNombre = $_FILES['imagen']['name'];
                $archivoTemporal = $_FILES['imagen']['tmp_name'];
                $archivoTamano = $_FILES['imagen']['size'];
                $archivoExtension = strtolower(pathinfo($archivoNombre, PATHINFO_EXTENSION));

                // Validar extensión
                $extensionesPermitidas = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
                if (!in_array($archivoExtension, $extensionesPermitidas)) {
                    echo json_encode(['status' => 'error', 'message' => 'Formato de imagen no permitido (solo JPG, JPEG, PNG, WEBP, GIF).']);
                    exit;
                }

                // Validar tamaño
                $tamanoMaximo = 2 * 1024 * 1024;
                if ($archivoTamano > $tamanoMaximo) {
                    echo json_encode(['status' => 'error', 'message' => 'El tamaño de la imagen no debe superar los 2MB.']);
                    exit;
                }

                // Carpeta de destino
                $carpetaDestino = '../../uploads/productos/';
                $nuevoNombreArchivo = uniqid('prod_', true) . '.' . $archivoExtension;
                $rutaDestinoFisico = $carpetaDestino . $nuevoNombreArchivo;

                if (!is_dir($carpetaDestino)) {
                    mkdir($carpetaDestino, 0777, true);
                }

                if (move_uploaded_file($archivoTemporal, $rutaDestinoFisico)) {
                    // Borrar físicamente la imagen anterior si existía para optimizar espacio
                    if (!empty($productoActual['imagen'])) {
                        $rutaImagenAnteriorFisica = '../../' . $productoActual['imagen'];
                        if (file_exists($rutaImagenAnteriorFisica)) {
                            unlink($rutaImagenAnteriorFisica);
                        }
                    }
                    // Actualizar con la nueva ruta de imagen
                    $rutaImagenDestino = 'uploads/productos/' . $nuevoNombreArchivo;
                } else {
                    echo json_encode(['status' => 'error', 'message' => 'Error al subir la nueva imagen al servidor.']);
                    exit;
                }
            }

            // Actualizar el producto en la base de datos (excluyendo código y código de barras)
            $sentenciaActualizar = $pdo->prepare("UPDATE productos SET 
                nombre = :nombre, 
                descripcion = :descripcion, 
                id_categoria = :id_categoria, 
                costo = :costo, 
                precio_venta = :precio_venta, 
                stock_actual = :stock_actual, 
                stock_minimo = :stock_minimo, 
                imagen = :imagen 
                WHERE id = :id");

            $sentenciaActualizar->execute([
                ':nombre' => $nombre,
                ':descripcion' => $descripcion,
                ':id_categoria' => $idCategoria,
                ':costo' => $costo,
                ':precio_venta' => $precioVenta,
                ':stock_actual' => $stockActual,
                ':stock_minimo' => $stockMinimo,
                ':imagen' => $rutaImagenDestino,
                ':id' => $idProducto
            ]);

            echo json_encode(['status' => 'success', 'message' => 'Producto actualizado correctamente.']);
            break;

        case 'eliminar':
            // Recibir ID por parámetro POST
            $idProducto = $_POST['id'] ?? 0;

            if (empty($idProducto)) {
                echo json_encode(['status' => 'error', 'message' => 'ID de producto no válido.']);
                exit;
            }

            // Aplicar borrado lógico cambiando el estado del producto a 'Inactivo'
            // Nota: Conforme a las reglas de base de datos, nunca eliminamos registros físicamente.
            $sentenciaEliminar = $pdo->prepare("UPDATE productos SET estado = 'Inactivo' WHERE id = :id");
            $sentenciaEliminar->execute([':id' => $idProducto]);

            echo json_encode(['status' => 'success', 'message' => 'Producto eliminado correctamente del sistema.']);
            break;

        default:
            echo json_encode(['status' => 'error', 'message' => 'Acción no permitida o no definida.']);
            break;
    }
} catch (PDOException $excepcion) {
    // Captura de errores de la base de datos
    echo json_encode(['status' => 'error', 'message' => 'Error en la base de datos: ' . $excepcion->getMessage()]);
}
?>
