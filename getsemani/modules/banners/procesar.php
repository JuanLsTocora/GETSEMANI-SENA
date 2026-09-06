<?php
// /modules/banners/procesar.php
session_start();
header('Content-Type: application/json; charset=UTF-8');

if (!isset($_SESSION['id_administrador'])) {
    echo json_encode(['status' => 'error', 'message' => 'Acceso denegado. Inicia sesión.']);
    exit();
}

require_once '../../config/conexion.php';

// Auto-migración de columnas si no existen
try {
    $pdo->exec("ALTER TABLE banners_inicio ADD COLUMN mostrar_desvanecido TINYINT(1) DEFAULT 0");
} catch (Exception $e) {}
try {
    $pdo->exec("ALTER TABLE banners_inicio ADD COLUMN mostrar_boton TINYINT(1) DEFAULT 1");
} catch (Exception $e) {}

$accion = $_REQUEST['accion'] ?? '';

try {
    switch ($accion) {
        case 'listar':
            $stmt = $pdo->query("SELECT * FROM banners_inicio ORDER BY orden ASC, id DESC");
            $banners = $stmt->fetchAll(PDO::FETCH_ASSOC);
            echo json_encode(['data' => $banners], JSON_UNESCAPED_UNICODE);
            break;

        case 'obtener':
            $id = (int)($_GET['id'] ?? 0);
            $stmt = $pdo->prepare("SELECT * FROM banners_inicio WHERE id = ?");
            $stmt->execute([$id]);
            $banner = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($banner) {
                echo json_encode(['status' => 'success', 'data' => $banner], JSON_UNESCAPED_UNICODE);
            } else {
                echo json_encode(['status' => 'error', 'message' => 'Banner no encontrado.']);
            }
            break;

        case 'guardar':
            $titulo = trim($_POST['titulo'] ?? '');
            $descripcion = trim($_POST['descripcion'] ?? '');
            $orden = (int)($_POST['orden'] ?? 1);
            $activo = (int)($_POST['activo'] ?? 1);
            $mostrar_desvanecido = (int)($_POST['mostrar_desvanecido'] ?? 0);
            $mostrar_boton = (int)($_POST['mostrar_boton'] ?? 1);

            // Subir imagen
            $ruta_imagen = '';
            if (isset($_FILES['imagen']) && $_FILES['imagen']['error'] === UPLOAD_ERR_OK) {
                $dirDestino = '../../uploads/banners/';
                if (!is_dir($dirDestino)) {
                    mkdir($dirDestino, 0777, true);
                }

                $ext = strtolower(pathinfo($_FILES['imagen']['name'], PATHINFO_EXTENSION));
                $formatosPermitidos = ['jpg', 'jpeg', 'png', 'webp', 'gif'];

                if (!in_array($ext, $formatosPermitidos)) {
                    echo json_encode(['status' => 'error', 'message' => 'Formato de imagen no válido. Usa JPG, PNG o WEBP.']);
                    exit();
                }

                $nombreArchivo = 'banner_' . uniqid() . '.' . $ext;
                $rutaCompleta = $dirDestino . $nombreArchivo;

                if (move_uploaded_file($_FILES['imagen']['tmp_name'], $rutaCompleta)) {
                    $ruta_imagen = 'uploads/banners/' . $nombreArchivo;
                } else {
                    echo json_encode(['status' => 'error', 'message' => 'Error al guardar la imagen en el servidor.']);
                    exit();
                }
            } else {
                echo json_encode(['status' => 'error', 'message' => 'Debes seleccionar una imagen para el banner.']);
                exit();
            }

            $stmt = $pdo->prepare("INSERT INTO banners_inicio (ruta_imagen, titulo, descripcion, orden, activo, mostrar_desvanecido, mostrar_boton) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$ruta_imagen, $titulo, $descripcion, $orden, $activo, $mostrar_desvanecido, $mostrar_boton]);

            echo json_encode(['status' => 'success', 'message' => 'Banner guardado exitosamente.']);
            break;

        case 'editar':
            $id = (int)($_POST['id'] ?? 0);
            $titulo = trim($_POST['titulo'] ?? '');
            $descripcion = trim($_POST['descripcion'] ?? '');
            $orden = (int)($_POST['orden'] ?? 1);
            $activo = (int)($_POST['activo'] ?? 1);
            $mostrar_desvanecido = (int)($_POST['mostrar_desvanecido'] ?? 0);
            $mostrar_boton = (int)($_POST['mostrar_boton'] ?? 1);

            if ($id <= 0) {
                echo json_encode(['status' => 'error', 'message' => 'ID de banner inválido.']);
                exit();
            }

            // Comprobar si subieron nueva imagen
            $sqlExtra = "";
            $params = [$titulo, $descripcion, $orden, $activo, $mostrar_desvanecido, $mostrar_boton];

            if (isset($_FILES['imagen']) && $_FILES['imagen']['error'] === UPLOAD_ERR_OK) {
                $dirDestino = '../../uploads/banners/';
                if (!is_dir($dirDestino)) {
                    mkdir($dirDestino, 0777, true);
                }

                $ext = strtolower(pathinfo($_FILES['imagen']['name'], PATHINFO_EXTENSION));
                $nombreArchivo = 'banner_' . uniqid() . '.' . $ext;
                $rutaCompleta = $dirDestino . $nombreArchivo;

                if (move_uploaded_file($_FILES['imagen']['tmp_name'], $rutaCompleta)) {
                    // Borrar imagen anterior si existía
                    $stmtAnt = $pdo->prepare("SELECT ruta_imagen FROM banners_inicio WHERE id = ?");
                    $stmtAnt->execute([$id]);
                    $ant = $stmtAnt->fetch();
                    if ($ant && !empty($ant['ruta_imagen']) && file_exists('../../' . $ant['ruta_imagen'])) {
                        @unlink('../../' . $ant['ruta_imagen']);
                    }

                    $sqlExtra = ", ruta_imagen = ?";
                    $params[] = 'uploads/banners/' . $nombreArchivo;
                }
            }

            $params[] = $id;
            $stmt = $pdo->prepare("UPDATE banners_inicio SET titulo = ?, descripcion = ?, orden = ?, activo = ?, mostrar_desvanecido = ?, mostrar_boton = ? $sqlExtra WHERE id = ?");
            $stmt->execute($params);

            echo json_encode(['status' => 'success', 'message' => 'Banner actualizado exitosamente.']);
            break;

        case 'eliminar':
            $id = (int)($_POST['id'] ?? 0);
            if ($id <= 0) {
                echo json_encode(['status' => 'error', 'message' => 'ID inválido.']);
                exit();
            }

            $stmtAnt = $pdo->prepare("SELECT ruta_imagen FROM banners_inicio WHERE id = ?");
            $stmtAnt->execute([$id]);
            $ant = $stmtAnt->fetch();
            if ($ant && !empty($ant['ruta_imagen']) && file_exists('../../' . $ant['ruta_imagen'])) {
                @unlink('../../' . $ant['ruta_imagen']);
            }

            $stmt = $pdo->prepare("DELETE FROM banners_inicio WHERE id = ?");
            $stmt->execute([$id]);

            echo json_encode(['status' => 'success', 'message' => 'Banner eliminado correctamente.']);
            break;

        default:
            echo json_encode(['status' => 'error', 'message' => 'Acción no reconocida.']);
            break;
    }
} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => 'Error en base de datos: ' . $e->getMessage()]);
}
