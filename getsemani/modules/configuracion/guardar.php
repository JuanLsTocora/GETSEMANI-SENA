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

// /modules/configuracion/guardar.php
header('Content-Type: application/json; charset=utf-8');
require_once '../../config/conexion.php';
require_once '../../includes/mailer.php';

$accion = $_POST['accion'] ?? ($_GET['accion'] ?? '');

try {
    switch ($accion) {
        case 'guardar_contacto':
            $nombre_tienda = trim($_POST['nombre_tienda'] ?? 'Artículos Religiosos Getsemaní');
            $direccion = trim($_POST['direccion'] ?? '');
            $barrio_ciudad = trim($_POST['barrio_ciudad'] ?? '');
            $telefono = trim($_POST['telefono'] ?? '');
            $whatsapp = trim($_POST['whatsapp'] ?? '');
            $correo_tienda = trim($_POST['correo_tienda'] ?? '');
            $correo_notificaciones = trim($_POST['correo_notificaciones'] ?? '');
            $mapa_query = trim($_POST['mapa_query'] ?? '');
            $horario_semana = trim($_POST['horario_semana'] ?? '');
            $horario_sabado = trim($_POST['horario_sabado'] ?? '');
            $horario_domingo = trim($_POST['horario_domingo'] ?? '');

            // SMTP
            $smtp_host = trim($_POST['smtp_host'] ?? 'smtp.gmail.com');
            $smtp_port = (int)($_POST['smtp_port'] ?? 587);
            $smtp_user = trim($_POST['smtp_user'] ?? '');
            $smtp_pass = trim($_POST['smtp_pass'] ?? '');

            if (empty($smtp_pass)) {
                $stmtCurrent = $pdo->query("SELECT smtp_pass FROM configuracion_contacto WHERE id = 1");
                $smtp_pass = $stmtCurrent->fetchColumn() ?: '';
            }

            $stmt = $pdo->prepare("UPDATE configuracion_contacto SET 
                nombre_tienda = :nombre_tienda,
                direccion = :direccion,
                barrio_ciudad = :barrio_ciudad,
                telefono = :telefono,
                whatsapp = :whatsapp,
                correo_tienda = :correo_tienda,
                correo_notificaciones = :correo_notificaciones,
                mapa_query = :mapa_query,
                horario_semana = :horario_semana,
                horario_sabado = :horario_sabado,
                horario_domingo = :horario_domingo,
                smtp_host = :smtp_host,
                smtp_port = :smtp_port,
                smtp_user = :smtp_user,
                smtp_pass = :smtp_pass
                WHERE id = 1
            ");

            $stmt->execute([
                ':nombre_tienda' => $nombre_tienda,
                ':direccion' => $direccion,
                ':barrio_ciudad' => $barrio_ciudad,
                ':telefono' => $telefono,
                ':whatsapp' => $whatsapp,
                ':correo_tienda' => $correo_tienda,
                ':correo_notificaciones' => $correo_notificaciones,
                ':mapa_query' => $mapa_query,
                ':horario_semana' => $horario_semana,
                ':horario_sabado' => $horario_sabado,
                ':horario_domingo' => $horario_domingo,
                ':smtp_host' => $smtp_host,
                ':smtp_port' => $smtp_port,
                ':smtp_user' => $smtp_user,
                ':smtp_pass' => $smtp_pass
            ]);

            echo json_encode([
                'status' => 'success',
                'mensaje' => 'Configuración de contacto, horarios y Gmail actualizada con éxito.'
            ], JSON_UNESCAPED_UNICODE);
            break;

        case 'guardar_cuentas_pago':
            $nequi_titular = trim($_POST['nequi_titular'] ?? '');
            $nequi_numero = trim($_POST['nequi_numero'] ?? '');
            $daviplata_titular = trim($_POST['daviplata_titular'] ?? '');
            $daviplata_numero = trim($_POST['daviplata_numero'] ?? '');
            $bancolombia_tipo = trim($_POST['bancolombia_tipo'] ?? 'Ahorros');
            $bancolombia_numero = trim($_POST['bancolombia_numero'] ?? '');
            $bancolombia_titular = trim($_POST['bancolombia_titular'] ?? '');
            $instrucciones_pago = trim($_POST['instrucciones_pago'] ?? '');

            // Consultar QRs existentes
            $stmtQ = $pdo->query("SELECT nequi_qr, daviplata_qr FROM configuracion_contacto WHERE id = 1");
            $curQ = $stmtQ->fetch(PDO::FETCH_ASSOC) ?: ['nequi_qr' => '', 'daviplata_qr' => ''];

            $nequi_qr = $curQ['nequi_qr'];
            $daviplata_qr = $curQ['daviplata_qr'];

            $qrDir = __DIR__ . '/../../uploads/qr/';
            if (!is_dir($qrDir)) {
                mkdir($qrDir, 0777, true);
            }

            // Subir QR de Nequi si fue enviado
            if (isset($_FILES['nequi_qr_file']) && $_FILES['nequi_qr_file']['error'] === UPLOAD_ERR_OK) {
                $ext = strtolower(pathinfo($_FILES['nequi_qr_file']['name'], PATHINFO_EXTENSION));
                if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'])) {
                    $nomNequi = 'qr_nequi_' . time() . '.' . $ext;
                    if (move_uploaded_file($_FILES['nequi_qr_file']['tmp_name'], $qrDir . $nomNequi)) {
                        $nequi_qr = 'uploads/qr/' . $nomNequi;
                    }
                }
            }

            // Subir QR de Daviplata si fue enviado
            if (isset($_FILES['daviplata_qr_file']) && $_FILES['daviplata_qr_file']['error'] === UPLOAD_ERR_OK) {
                $ext = strtolower(pathinfo($_FILES['daviplata_qr_file']['name'], PATHINFO_EXTENSION));
                if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'])) {
                    $nomDavi = 'qr_daviplata_' . time() . '.' . $ext;
                    if (move_uploaded_file($_FILES['daviplata_qr_file']['tmp_name'], $qrDir . $nomDavi)) {
                        $daviplata_qr = 'uploads/qr/' . $nomDavi;
                    }
                }
            }

            $stmt = $pdo->prepare("UPDATE configuracion_contacto SET 
                nequi_titular = :nequi_titular,
                nequi_numero = :nequi_numero,
                nequi_qr = :nequi_qr,
                daviplata_titular = :daviplata_titular,
                daviplata_numero = :daviplata_numero,
                daviplata_qr = :daviplata_qr,
                bancolombia_tipo = :bancolombia_tipo,
                bancolombia_numero = :bancolombia_numero,
                bancolombia_titular = :bancolombia_titular,
                instrucciones_pago = :instrucciones_pago
                WHERE id = 1
            ");

            $stmt->execute([
                ':nequi_titular' => $nequi_titular,
                ':nequi_numero' => $nequi_numero,
                ':nequi_qr' => $nequi_qr,
                ':daviplata_titular' => $daviplata_titular,
                ':daviplata_numero' => $daviplata_numero,
                ':daviplata_qr' => $daviplata_qr,
                ':bancolombia_tipo' => $bancolombia_tipo,
                ':bancolombia_numero' => $bancolombia_numero,
                ':bancolombia_titular' => $bancolombia_titular,
                ':instrucciones_pago' => $instrucciones_pago
            ]);

            echo json_encode([
                'status' => 'success',
                'mensaje' => 'Cuentas de pago y códigos QR guardados con éxito.'
            ], JSON_UNESCAPED_UNICODE);
            break;

        case 'probar_email':
            $destinatarioPrueba = trim($_POST['destinatario'] ?? '');
            if (empty($destinatarioPrueba)) {
                $stmtConf = $pdo->query("SELECT correo_notificaciones FROM configuracion_contacto WHERE id = 1");
                $destinatarioPrueba = $stmtConf->fetchColumn();
            }

            if (empty($destinatarioPrueba)) {
                throw new Exception("Indica un correo de destino para la prueba.");
            }

            $mailer = new GetsemaniMailer($pdo);
            $asuntoPrueba = "Prueba de Envío Getsemaní POS (" . date('d/m/Y H:i:s') . ")";
            $htmlPrueba = "
                <div style='font-family: Arial, sans-serif; padding: 20px; background: #fdfaf5;'>
                    <div style='max-width: 500px; margin: auto; background: #fff; padding: 25px; border-radius: 10px; border: 2px solid #d4af37;'>
                        <h2 style='color: #4a0e17; margin-top:0;'>¡Conexión Exitosa con Gmail!</h2>
                        <p>Este es un correo de prueba enviado desde el sistema POS de <strong>Artículos Religiosos Getsemaní</strong>.</p>
                        <p>Los formularios de contacto de la tienda web y las notificaciones de pedidos llegarán sin problemas a esta bandeja.</p>
                        <hr style='border: none; border-top: 1px solid #eee;'>
                        <small style='color: #888;'>Fecha y hora: " . date('d/m/Y H:i:s') . "</small>
                    </div>
                </div>
            ";

            $res = $mailer->enviar($destinatarioPrueba, $asuntoPrueba, $htmlPrueba);
            echo json_encode($res, JSON_UNESCAPED_UNICODE);
            break;

        case 'marcar_leido':
            $id = (int)($_POST['id'] ?? 0);
            $stmt = $pdo->prepare("UPDATE mensajes_contacto SET leido = 1 WHERE id = ?");
            $stmt->execute([$id]);
            echo json_encode(['status' => 'success', 'mensaje' => 'Mensaje marcado como leído.']);
            break;

        case 'eliminar_mensaje':
            $id = (int)($_POST['id'] ?? 0);
            $stmt = $pdo->prepare("DELETE FROM mensajes_contacto WHERE id = ?");
            $stmt->execute([$id]);
            echo json_encode(['status' => 'success', 'mensaje' => 'Mensaje eliminado.']);
            break;

        case 'guardar_sobre_nosotros':
            $titulo = trim($_POST['sobre_nosotros_titulo'] ?? 'Nuestra Historia y Devoción');
            $texto = trim($_POST['sobre_nosotros_texto'] ?? '');
            $mision = trim($_POST['sobre_nosotros_mision'] ?? '');
            $vision = trim($_POST['sobre_nosotros_vision'] ?? '');

            // Obtener imagen actual
            $stmtCur = $pdo->query("SELECT sobre_nosotros_imagen FROM configuracion_contacto WHERE id = 1");
            $imgActual = $stmtCur->fetchColumn() ?: null;

            // Procesar subida de nueva imagen
            if (isset($_FILES['sobre_nosotros_imagen_file']) && $_FILES['sobre_nosotros_imagen_file']['error'] === UPLOAD_ERR_OK) {
                $ext = strtolower(pathinfo($_FILES['sobre_nosotros_imagen_file']['name'], PATHINFO_EXTENSION));
                if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'])) {
                    $dirNegocio = __DIR__ . '/../../uploads/sobre_nosotros/';
                    if (!is_dir($dirNegocio)) {
                        mkdir($dirNegocio, 0777, true);
                    }
                    $nombreArchivo = 'negocio_' . time() . '.' . $ext;
                    if (move_uploaded_file($_FILES['sobre_nosotros_imagen_file']['tmp_name'], $dirNegocio . $nombreArchivo)) {
                        $imgActual = 'uploads/sobre_nosotros/' . $nombreArchivo;
                    }
                }
            }

            $stmt = $pdo->prepare("UPDATE configuracion_contacto SET 
                sobre_nosotros_titulo = :titulo,
                sobre_nosotros_texto = :texto,
                sobre_nosotros_mision = :mision,
                sobre_nosotros_vision = :vision,
                sobre_nosotros_imagen = :imagen
                WHERE id = 1");
            $stmt->execute([
                ':titulo' => $titulo,
                ':texto' => $texto,
                ':mision' => $mision,
                ':vision' => $vision,
                ':imagen' => $imgActual
            ]);

            echo json_encode([
                'status' => 'success',
                'mensaje' => 'Información de Sobre Nosotros y foto del negocio actualizadas con éxito.',
                'imagen' => $imgActual
            ], JSON_UNESCAPED_UNICODE);
            break;

        case 'guardar_envios':
            $costo_envio = floatval($_POST['costo_envio_neiva'] ?? 8000.00);
            $envio_gratis = floatval($_POST['envio_gratis_minimo'] ?? 250000.00);

            $stmt = $pdo->prepare("UPDATE configuracion_contacto SET 
                costo_envio_neiva = :costo,
                envio_gratis_minimo = :envio_gratis
                WHERE id = 1");
            $stmt->execute([
                ':costo' => $costo_envio,
                ':envio_gratis' => $envio_gratis
            ]);

            echo json_encode(['status' => 'success', 'mensaje' => 'Tarifas de envío actualizadas correctamente.']);
            break;

        case 'guardar_faq':
            $id = intval($_POST['faq_id'] ?? 0);
            $pregunta = trim($_POST['pregunta'] ?? '');
            $respuesta = trim($_POST['respuesta'] ?? '');
            $orden = intval($_POST['orden'] ?? 1);
            $activo = isset($_POST['activo']) ? 1 : 0;

            if (empty($pregunta) || empty($respuesta)) {
                throw new Exception("La pregunta y la respuesta son obligatorias.");
            }

            if ($id > 0) {
                $stmt = $pdo->prepare("UPDATE preguntas_frecuentes SET pregunta = :pregunta, respuesta = :respuesta, orden = :orden, activo = :activo WHERE id = :id");
                $stmt->execute([
                    ':pregunta' => $pregunta,
                    ':respuesta' => $respuesta,
                    ':orden' => $orden,
                    ':activo' => $activo,
                    ':id' => $id
                ]);
                echo json_encode(['status' => 'success', 'mensaje' => 'Pregunta frecuente actualizada exitosamente.']);
            } else {
                $stmt = $pdo->prepare("INSERT INTO preguntas_frecuentes (pregunta, respuesta, orden, activo) VALUES (:pregunta, :respuesta, :orden, :activo)");
                $stmt->execute([
                    ':pregunta' => $pregunta,
                    ':respuesta' => $respuesta,
                    ':orden' => $orden,
                    ':activo' => $activo
                ]);
                echo json_encode(['status' => 'success', 'mensaje' => 'Pregunta frecuente agregada exitosamente.']);
            }
            break;

        case 'eliminar_faq':
            $id = intval($_POST['id'] ?? ($_GET['id'] ?? 0));
            if ($id <= 0) throw new Exception("ID de pregunta no válido.");
            $stmt = $pdo->prepare("DELETE FROM preguntas_frecuentes WHERE id = ?");
            $stmt->execute([$id]);
            echo json_encode(['status' => 'success', 'mensaje' => 'Pregunta frecuente eliminada.']);
            break;

        case 'toggle_faq':
            $id = intval($_POST['id'] ?? 0);
            if ($id <= 0) throw new Exception("ID de pregunta no válido.");
            $stmt = $pdo->prepare("UPDATE preguntas_frecuentes SET activo = IF(activo = 1, 0, 1) WHERE id = ?");
            $stmt->execute([$id]);
            echo json_encode(['status' => 'success', 'mensaje' => 'Estado de la pregunta actualizado.']);
            break;

        default:
            throw new Exception("Acción no reconocida.");
    }
} catch (Throwable $e) {
    echo json_encode([
        'status' => 'error',
        'mensaje' => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}