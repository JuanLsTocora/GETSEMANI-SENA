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

// /modules/promociones/procesar.php
header('Content-Type: application/json; charset=utf-8');
require_once '../../config/conexion.php';

$accion = $_POST['accion'] ?? ($_GET['accion'] ?? '');

try {
    switch ($accion) {
        case 'listar':
            $stmt = $pdo->query("SELECT * FROM promociones_multimedia ORDER BY orden ASC, id DESC");
            $promos = $stmt->fetchAll(PDO::FETCH_ASSOC);
            echo json_encode(['status' => 'success', 'data' => $promos], JSON_UNESCAPED_UNICODE);
            break;

        case 'obtener':
            $id = (int)($_GET['id'] ?? 0);
            $stmt = $pdo->prepare("SELECT * FROM promociones_multimedia WHERE id = ?");
            $stmt->execute([$id]);
            $item = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$item) throw new Exception("Elemento no encontrado.");
            echo json_encode(['status' => 'success', 'data' => $item], JSON_UNESCAPED_UNICODE);
            break;

        case 'guardar':
            $id = !empty($_POST['id']) ? (int)$_POST['id'] : 0;
            $titulo = trim($_POST['titulo'] ?? '');
            $descripcion = trim($_POST['descripcion'] ?? '');
            $tipo = ($_POST['tipo'] ?? '') === 'video' ? 'video' : 'imagen';
            $formato = ($_POST['formato'] ?? '') === 'vertical' ? 'vertical' : 'horizontal';
            $url_externa = trim($_POST['url_externa'] ?? '');
            $etiqueta = trim($_POST['etiqueta'] ?? 'Oferta Especial');
            $orden = (int)($_POST['orden'] ?? 1);
            $precio_oferta = !empty($_POST['precio_oferta']) ? (float)$_POST['precio_oferta'] : null;
            $precio_regular = !empty($_POST['precio_regular']) ? (float)$_POST['precio_regular'] : null;
            $activo = isset($_POST['activo']) ? (int)$_POST['activo'] : 1;

            if (empty($titulo)) {
                throw new Exception("El título de la promoción o video es obligatorio.");
            }

            // Manejo de archivo subido (imagen o video)
            $ruta_archivo = null;
            if ($id > 0) {
                $stmtCur = $pdo->prepare("SELECT ruta_archivo FROM promociones_multimedia WHERE id = ?");
                $stmtCur->execute([$id]);
                $ruta_archivo = $stmtCur->fetchColumn();
            }

            if (isset($_FILES['archivo']) && $_FILES['archivo']['error'] === UPLOAD_ERR_OK) {
                $fileTmp = $_FILES['archivo']['tmp_name'];
                $fileName = $_FILES['archivo']['name'];
                $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

                $allowedImgs = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
                $allowedVids = ['mp4', 'webm', 'mov'];

                if ($tipo === 'imagen' && !in_array($ext, $allowedImgs)) {
                    throw new Exception("Formato de imagen inválido. Permitidos: JPG, PNG, WEBP, GIF.");
                }
                if ($tipo === 'video' && !in_array($ext, $allowedVids)) {
                    throw new Exception("Formato de video inválido. Permitidos: MP4, WEBM, MOV.");
                }

                $nuevoNombre = 'promo_' . time() . '_' . mt_rand(100, 999) . '.' . $ext;
                $destinoDir = __DIR__ . '/../../uploads/promociones/';
                if (!is_dir($destinoDir)) {
                    mkdir($destinoDir, 0777, true);
                }
                $destinoRuta = $destinoDir . $nuevoNombre;

                if (move_uploaded_file($fileTmp, $destinoRuta)) {
                    // Borrar archivo anterior si existía
                    if (!empty($ruta_archivo)) {
                        $oldPath = __DIR__ . '/../../' . ltrim(str_replace(['../', './'], '', $ruta_archivo), '/');
                        if (file_exists($oldPath) && is_file($oldPath)) {
                            @unlink($oldPath);
                        }
                    }
                    $ruta_archivo = 'uploads/promociones/' . $nuevoNombre;
                }
            }

            if ($id > 0) {
                $stmt = $pdo->prepare("UPDATE promociones_multimedia SET 
                    titulo = :titulo,
                    descripcion = :descripcion,
                    tipo = :tipo,
                    formato = :formato,
                    ruta_archivo = :ruta_archivo,
                    url_externa = :url_externa,
                    etiqueta = :etiqueta,
                    precio_oferta = :precio_oferta,
                    precio_regular = :precio_regular,
                    orden = :orden,
                    activo = :activo
                    WHERE id = :id");
                $stmt->execute([
                    ':titulo' => $titulo,
                    ':descripcion' => $descripcion,
                    ':tipo' => $tipo,
                    ':formato' => $formato,
                    ':ruta_archivo' => $ruta_archivo,
                    ':url_externa' => $url_externa,
                    ':etiqueta' => $etiqueta,
                    ':precio_oferta' => $precio_oferta,
                    ':precio_regular' => $precio_regular,
                    ':orden' => $orden,
                    ':activo' => $activo,
                    ':id' => $id
                ]);
                $mensaje = "Promoción o video actualizado exitosamente.";
            } else {
                $stmt = $pdo->prepare("INSERT INTO promociones_multimedia 
                    (titulo, descripcion, tipo, formato, ruta_archivo, url_externa, etiqueta, precio_oferta, precio_regular, orden, activo) 
                    VALUES (:titulo, :descripcion, :tipo, :formato, :ruta_archivo, :url_externa, :etiqueta, :precio_oferta, :precio_regular, :orden, :activo)");
                $stmt->execute([
                    ':titulo' => $titulo,
                    ':descripcion' => $descripcion,
                    ':tipo' => $tipo,
                    ':formato' => $formato,
                    ':ruta_archivo' => $ruta_archivo,
                    ':url_externa' => $url_externa,
                    ':etiqueta' => $etiqueta,
                    ':precio_oferta' => $precio_oferta,
                    ':precio_regular' => $precio_regular,
                    ':orden' => $orden,
                    ':activo' => $activo
                ]);
                $mensaje = "Nueva promoción o video guardado exitosamente.";
            }

            echo json_encode(['status' => 'success', 'mensaje' => $mensaje], JSON_UNESCAPED_UNICODE);
            break;

        case 'cambiar_estado':
            $id = (int)($_POST['id'] ?? 0);
            $estado = (int)($_POST['estado'] ?? 1);
            $stmt = $pdo->prepare("UPDATE promociones_multimedia SET activo = ? WHERE id = ?");
            $stmt->execute([$estado, $id]);
            echo json_encode(['status' => 'success', 'mensaje' => 'Estado actualizado.']);
            break;

        case 'eliminar':
            $id = (int)($_POST['id'] ?? 0);
            $stmtCur = $pdo->prepare("SELECT ruta_archivo FROM promociones_multimedia WHERE id = ?");
            $stmtCur->execute([$id]);
            $ruta_archivo = $stmtCur->fetchColumn();

            if (!empty($ruta_archivo)) {
                $oldPath = __DIR__ . '/../../' . ltrim(str_replace(['../', './'], '', $ruta_archivo), '/');
                if (file_exists($oldPath) && is_file($oldPath)) {
                    @unlink($oldPath);
                }
            }

            $stmt = $pdo->prepare("DELETE FROM promociones_multimedia WHERE id = ?");
            $stmt->execute([$id]);
            echo json_encode(['status' => 'success', 'mensaje' => 'Elemento eliminado correctamente.']);
            break;

        default:
            throw new Exception("Acción inválida.");
    }
} catch (Throwable $e) {
    echo json_encode(['status' => 'error', 'mensaje' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}