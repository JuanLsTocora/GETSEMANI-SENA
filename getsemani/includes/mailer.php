<?php
// /includes/mailer.php - Despachador de correos electrónicos para Getsemaní POS y Tienda Web

require_once __DIR__ . '/../config/conexion.php';

class GetsemaniMailer {
    private $pdo;
    private $config;

    public function __construct($pdo) {
        $this->pdo = $pdo;
        $this->cargarConfiguracion();
    }

    private function cargarConfiguracion() {
        try {
            $stmt = $this->pdo->query("SELECT * FROM configuracion_contacto LIMIT 1");
            $this->config = $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (Throwable $e) {
            $this->config = null;
        }

        if (!$this->config) {
            $this->config = [
                'nombre_tienda' => 'Artículos Religiosos Getsemaní',
                'correo_tienda' => 'getsemani.neiva@gmail.com',
                'correo_notificaciones' => 'getsemani.neiva@gmail.com',
                'smtp_host' => 'smtp.gmail.com',
                'smtp_port' => 587,
                'smtp_user' => '',
                'smtp_pass' => ''
            ];
        }
    }

    public function getCorreoNotificaciones() {
        return !empty($this->config['correo_notificaciones']) 
            ? trim($this->config['correo_notificaciones']) 
            : 'getsemani.neiva@gmail.com';
    }

    /**
     * Enviar correo usando SMTP Socket directo (compatible con Gmail) o fallback mail()
     */
    public function enviar($destinatario, $asunto, $cuerpoHtml, $copiaOculta = null) {
        $remitente = !empty($this->config['correo_tienda']) ? $this->config['correo_tienda'] : 'getsemani.neiva@gmail.com';
        $nombreRemitente = !empty($this->config['nombre_tienda']) ? $this->config['nombre_tienda'] : 'Getsemaní';

        $smtpHost = !empty($this->config['smtp_host']) ? trim($this->config['smtp_host']) : 'smtp.gmail.com';
        $smtpPort = !empty($this->config['smtp_port']) ? (int)$this->config['smtp_port'] : 587;
        $smtpUser = !empty($this->config['smtp_user']) ? trim($this->config['smtp_user']) : '';
        $smtpPass = !empty($this->config['smtp_pass']) ? trim($this->config['smtp_pass']) : '';

        // Si hay credenciales SMTP configuradas, usamos el socket SMTP directo
        if (!empty($smtpUser) && !empty($smtpPass)) {
            $resultado = $this->enviarViaSmtp($smtpHost, $smtpPort, $smtpUser, $smtpPass, $remitente, $nombreRemitente, $destinatario, $asunto, $cuerpoHtml, $copiaOculta);
            $this->registrarLog($destinatario, $asunto, $resultado['status'] === 'success' ? 'enviado' : 'fallido', $resultado['mensaje']);
            return $resultado;
        }

        // Fallback: usar mail() estándar de PHP si no hay credenciales SMTP configuradas
        $headers  = "MIME-Version: 1.0\r\n";
        $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
        $headers .= "From: =?UTF-8?B?" . base64_encode($nombreRemitente) . "?= <{$remitente}>\r\n";
        $headers .= "Reply-To: {$remitente}\r\n";
        $headers .= "X-Mailer: PHP/" . phpversion() . "\r\n";
        if ($copiaOculta) {
            $headers .= "Bcc: {$copiaOculta}\r\n";
        }

        $enviado = @mail($destinatario, "=?UTF-8?B?" . base64_encode($asunto) . "?=", $cuerpoHtml, $headers);
        if ($enviado) {
            $this->registrarLog($destinatario, $asunto, 'enviado', 'Enviado mediante mail() de PHP');
            return ['status' => 'success', 'mensaje' => 'Correo enviado correctamente vía mail()'];
        } else {
            $msg = 'No hay credenciales SMTP configuradas y mail() local no pudo entregar el mensaje. Configure su cuenta de Gmail en el POS.';
            $this->registrarLog($destinatario, $asunto, 'fallido', $msg);
            return ['status' => 'error', 'mensaje' => $msg];
        }
    }

    private function enviarViaSmtp($host, $port, $user, $pass, $from, $fromName, $to, $subject, $bodyHtml, $bcc = null) {
        $timeout = 15;
        $errno = 0;
        $errstr = '';

        $isSsl = ($port == 465);
        $connectHost = $isSsl ? "ssl://{$host}" : $host;

        $socket = @fsockopen($connectHost, $port, $errno, $errstr, $timeout);
        if (!$socket) {
            return ['status' => 'error', 'mensaje' => "No se pudo conectar a {$host}:{$port} ($errstr)"];
        }

        stream_set_timeout($socket, $timeout);

        $read = function() use ($socket) {
            $data = '';
            while ($str = fgets($socket, 515)) {
                $data .= $str;
                if (substr($str, 3, 1) === ' ') break;
            }
            return $data;
        };

        $write = function($cmd) use ($socket) {
            fputs($socket, $cmd . "\r\n");
        };

        $res = $read();
        if (substr($res, 0, 3) !== '220') {
            fclose($socket);
            return ['status' => 'error', 'mensaje' => "Respuesta inesperada al conectar: $res"];
        }

        $write("EHLO " . (gethostname() ?: 'localhost'));
        $res = $read();

        // STARTTLS para puerto 587
        if ($port == 587) {
            $write("STARTTLS");
            $res = $read();
            if (substr($res, 0, 3) !== '220') {
                fclose($socket);
                return ['status' => 'error', 'mensaje' => "Fallo en STARTTLS: $res"];
            }

            if (!stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT | STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT)) {
                fclose($socket);
                return ['status' => 'error', 'mensaje' => "Fallo al iniciar cifrado TLS"];
            }

            $write("EHLO " . (gethostname() ?: 'localhost'));
            $res = $read();
        }

        // Autenticación
        $write("AUTH LOGIN");
        $res = $read();
        if (substr($res, 0, 3) !== '334') {
            fclose($socket);
            return ['status' => 'error', 'mensaje' => "AUTH LOGIN no aceptado: $res"];
        }

        $write(base64_encode($user));
        $res = $read();
        if (substr($res, 0, 3) !== '334') {
            fclose($socket);
            return ['status' => 'error', 'mensaje' => "Usuario SMTP no aceptado: $res"];
        }

        $write(base64_encode($pass));
        $res = $read();
        if (substr($res, 0, 3) !== '235') {
            fclose($socket);
            return ['status' => 'error', 'mensaje' => "Contraseña SMTP o clave de aplicación de Gmail incorrecta: $res"];
        }

        // Remitente y Destinatario
        $write("MAIL FROM: <{$from}>");
        $res = $read();
        if (substr($res, 0, 3) !== '250') {
            fclose($socket);
            return ['status' => 'error', 'mensaje' => "MAIL FROM rechazado: $res"];
        }

        $write("RCPT TO: <{$to}>");
        $res = $read();
        if (substr($res, 0, 3) !== '250' && substr($res, 0, 3) !== '251') {
            fclose($socket);
            return ['status' => 'error', 'mensaje' => "RCPT TO rechazado para {$to}: $res"];
        }

        if ($bcc) {
            $write("RCPT TO: <{$bcc}>");
            $read();
        }

        $write("DATA");
        $res = $read();
        if (substr($res, 0, 3) !== '354') {
            fclose($socket);
            return ['status' => 'error', 'mensaje' => "DATA no aceptado: $res"];
        }

        $headers  = "From: =?UTF-8?B?" . base64_encode($fromName) . "?= <{$from}>\r\n";
        $headers .= "To: <{$to}>\r\n";
        $headers .= "Subject: =?UTF-8?B?" . base64_encode($subject) . "?=\r\n";
        $headers .= "MIME-Version: 1.0\r\n";
        $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
        $headers .= "Date: " . date('r') . "\r\n";
        $headers .= "X-Mailer: Getsemani POS Mailer\r\n";

        $messageData = $headers . "\r\n" . $bodyHtml . "\r\n.";
        $write($messageData);
        $res = $read();

        $write("QUIT");
        fclose($socket);

        if (substr($res, 0, 3) === '250') {
            return ['status' => 'success', 'mensaje' => 'Correo entregado exitosamente a Gmail'];
        } else {
            return ['status' => 'error', 'mensaje' => "Error al finalizar envío: $res"];
        }
    }

    private function registrarLog($destinatario, $asunto, $estado, $detalle) {
        try {
            $stmt = $this->pdo->prepare("INSERT INTO email_logs (destinatario, asunto, estado, detalle) VALUES (?, ?, ?, ?)");
            $stmt->execute([$destinatario, $asunto, $estado, $detalle]);
        } catch (Throwable $e) {}
    }
}

/**
 * Plantilla HTML elegante para notificación de nuevo mensaje de contacto
 */
function plantillaHtmlContacto($nombre, $correo, $telefono, $asunto, $mensaje) {
    $fecha = date('d/m/Y H:i');
    return "
    <div style='font-family: Arial, sans-serif; background-color: #f7f4ed; padding: 30px; color: #3d0c11;'>
        <div style='max-width: 600px; margin: 0 auto; background: #ffffff; border-radius: 12px; border: 1px solid #d4af37; overflow: hidden; box-shadow: 0 4px 15px rgba(0,0,0,0.08);'>
            <div style='background-color: #4a0e17; padding: 25px; text-align: center; color: #fbf9f4;'>
                <h2 style='margin: 0; font-family: Georgia, serif; color: #d4af37; font-size: 24px;'>Artículos Religiosos Getsemaní</h2>
                <p style='margin: 5px 0 0 0; font-size: 13px; letter-spacing: 2px; text-transform: uppercase;'>Nuevo Mensaje de Contacto Web</p>
            </div>
            <div style='padding: 30px;'>
                <p style='font-size: 15px; margin-top: 0;'>Has recibido una nueva consulta a través del formulario de la tienda online:</p>
                <table style='width: 100%; border-collapse: collapse; margin-top: 20px; font-size: 14px;'>
                    <tr style='border-bottom: 1px solid #eee;'>
                        <td style='padding: 10px 0; font-weight: bold; width: 30%; color: #4a0e17;'>Nombre:</td>
                        <td style='padding: 10px 0;'>$nombre</td>
                    </tr>
                    <tr style='border-bottom: 1px solid #eee;'>
                        <td style='padding: 10px 0; font-weight: bold; color: #4a0e17;'>Correo:</td>
                        <td style='padding: 10px 0;'><a href='mailto:$correo' style='color: #4a0e17;'>$correo</a></td>
                    </tr>
                    <tr style='border-bottom: 1px solid #eee;'>
                        <td style='padding: 10px 0; font-weight: bold; color: #4a0e17;'>Teléfono / WhatsApp:</td>
                        <td style='padding: 10px 0;'>$telefono</td>
                    </tr>
                    <tr style='border-bottom: 1px solid #eee;'>
                        <td style='padding: 10px 0; font-weight: bold; color: #4a0e17;'>Asunto:</td>
                        <td style='padding: 10px 0;'>$asunto</td>
                    </tr>
                    <tr style='border-bottom: 1px solid #eee;'>
                        <td style='padding: 10px 0; font-weight: bold; color: #4a0e17;'>Fecha:</td>
                        <td style='padding: 10px 0;'>$fecha</td>
                    </tr>
                </table>
                <div style='margin-top: 25px; padding: 18px; background-color: #faf8f5; border-left: 4px solid #d4af37; border-radius: 4px;'>
                    <strong style='color: #4a0e17; display: block; margin-bottom: 8px;'>Mensaje del cliente:</strong>
                    <p style='margin: 0; line-height: 1.6; white-space: pre-wrap; font-size: 14px;'>$mensaje</p>
                </div>
                <div style='margin-top: 30px; text-align: center;'>
                    <a href='mailto:$correo?subject=Re: " . rawurlencode($asunto) . "' style='background: #4a0e17; color: #ffffff; padding: 12px 25px; text-decoration: none; border-radius: 25px; font-weight: bold; display: inline-block;'>Responder al Cliente</a>
                </div>
            </div>
            <div style='background-color: #faf8f5; padding: 15px; text-align: center; font-size: 12px; color: #888; border-top: 1px solid #eee;'>
                Mensaje registrado en el sistema POS Getsemaní · Neiva, Huila
            </div>
        </div>
    </div>";
}

/**
 * Plantilla HTML para nuevo pedido realizado en la tienda
 */
function plantillaHtmlPedido($numeroVenta, $cliente, $total, $subtotal, $metodoPago, $lineas) {
    $fecha = date('d/m/Y H:i');
    $nombreCliente = !empty($cliente['nombre']) ? htmlspecialchars($cliente['nombre']) : 'Cliente Web';
    $correoCliente = !empty($cliente['correo']) ? htmlspecialchars($cliente['correo']) : '';
    $direccion = !empty($cliente['direccion']) ? htmlspecialchars($cliente['direccion']) : 'Entrega acordada';
    $envioNombre = !empty($cliente['envio_nombre']) ? htmlspecialchars($cliente['envio_nombre']) : 'Estándar';
    $envioCosto = isset($cliente['envio_costo']) ? (float)$cliente['envio_costo'] : 0;

    $totalFmt = number_format($total, 0, ',', '.');
    $subtotalFmt = number_format($subtotal, 0, ',', '.');
    $envioFmt = number_format($envioCosto, 0, ',', '.');

    $filasProductos = '';
    foreach ($lineas as $l) {
        $nombreP = htmlspecialchars($l['nombre'] ?? ("Producto #" . $l['productId']));
        $cant = (int)$l['qty'];
        $precio = number_format($l['price'], 0, ',', '.');
        $sub = number_format($cant * $l['price'], 0, ',', '.');
        $filasProductos .= "
        <tr style='border-bottom: 1px solid #eee;'>
            <td style='padding: 10px 0;'><strong>$nombreP</strong></td>
            <td style='padding: 10px 0; text-align: center;'>$cant</td>
            <td style='padding: 10px 0; text-align: right;'>$$precio</td>
            <td style='padding: 10px 0; text-align: right; font-weight: bold;'>$$sub</td>
        </tr>";
    }

    return "
    <div style='font-family: Arial, sans-serif; background-color: #f7f4ed; padding: 30px; color: #3d0c11;'>
        <div style='max-width: 620px; margin: 0 auto; background: #ffffff; border-radius: 12px; border: 1px solid #d4af37; overflow: hidden; box-shadow: 0 4px 15px rgba(0,0,0,0.08);'>
            <div style='background-color: #4a0e17; padding: 25px; text-align: center; color: #fbf9f4;'>
                <h2 style='margin: 0; font-family: Georgia, serif; color: #d4af37; font-size: 24px;'>Artículos Religiosos Getsemaní</h2>
                <p style='margin: 5px 0 0 0; font-size: 13px; letter-spacing: 2px; text-transform: uppercase;'>Nuevo Pedido Registrado</p>
                <div style='margin-top: 10px; display: inline-block; background: rgba(212,175,55,0.2); padding: 5px 15px; border-radius: 20px; font-weight: bold; color: #d4af37;'>
                    Pedido #$numeroVenta
                </div>
            </div>
            <div style='padding: 30px;'>
                <div style='display: flex; justify-content: space-between; margin-bottom: 20px; font-size: 14px;'>
                    <div>
                        <strong>Datos del Cliente:</strong><br>
                        $nombreCliente<br>
                        " . ($correoCliente ? "<a href='mailto:$correoCliente' style='color:#4a0e17;'>$correoCliente</a><br>" : "") . "
                        Dirección: $direccion
                    </div>
                    <div style='text-align: right;'>
                        <strong>Fecha:</strong> $fecha<br>
                        <strong>Pago:</strong> $metodoPago<br>
                        <strong>Envío:</strong> $envioNombre
                    </div>
                </div>

                <table style='width: 100%; border-collapse: collapse; margin-top: 15px; font-size: 14px;'>
                    <thead>
                        <tr style='border-bottom: 2px solid #d4af37; text-align: left; color: #4a0e17;'>
                            <th style='padding: 8px 0;'>Artículo</th>
                            <th style='padding: 8px 0; text-align: center;'>Cant</th>
                            <th style='padding: 8px 0; text-align: right;'>Precio</th>
                            <th style='padding: 8px 0; text-align: right;'>Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        $filasProductos
                    </tbody>
                </table>

                <div style='margin-top: 25px; border-top: 1px solid #ddd; padding-top: 15px; font-size: 14px;'>
                    <div style='display: flex; justify-content: space-between; padding: 4px 0;'>
                        <span>Subtotal:</span>
                        <span>$$subtotalFmt COP</span>
                    </div>
                    <div style='display: flex; justify-content: space-between; padding: 4px 0;'>
                        <span>Costo de Envío ($envioNombre):</span>
                        <span>$$envioFmt COP</span>
                    </div>
                    <div style='display: flex; justify-content: space-between; padding: 8px 0; border-top: 2px solid #4a0e17; font-size: 18px; font-weight: bold; color: #4a0e17; margin-top: 8px;'>
                        <span>TOTAL:</span>
                        <span style='color: #d4af37;'>$$totalFmt COP</span>
                    </div>
                </div>
            </div>
            <div style='background-color: #faf8f5; padding: 15px; text-align: center; font-size: 12px; color: #888; border-top: 1px solid #eee;'>
                Pedido guardado en la base de datos y registrado en el inventario del POS Getsemaní
            </div>
        </div>
    </div>";
}


/**
 * Plantilla HTML cuando el cliente adjunta su comprobante de pago
 */
function plantillaHtmlComprobanteRecibido($numeroVenta, $cliente, $total, $metodoPago, $urlComprobante) {
    $fecha = date('d/m/Y H:i');
    $nombreCliente = !empty($cliente['nombre']) ? htmlspecialchars($cliente['nombre']) : 'Cliente Web';
    $correoCliente = !empty($cliente['correo']) ? htmlspecialchars($cliente['correo']) : 'No especificado';
    $telCliente = !empty($cliente['telefono']) ? htmlspecialchars($cliente['telefono']) : 'No especificado';
    $totalFmt = number_format($total, 0, ',', '.');

    return "
    <div style='font-family: Arial, sans-serif; background-color: #f7f4ed; padding: 30px; color: #3d0c11;'>
        <div style='max-width: 600px; margin: 0 auto; background: #ffffff; border-radius: 12px; border: 1px solid #d4af37; overflow: hidden; box-shadow: 0 4px 15px rgba(0,0,0,0.08);'>
            <div style='background-color: #4a0e17; padding: 25px; text-align: center; color: #fbf9f4;'>
                <h2 style='margin: 0; font-family: Georgia, serif; color: #d4af37; font-size: 24px;'>Artículos Religiosos Getsemaní</h2>
                <p style='margin: 5px 0 0 0; font-size: 13px; letter-spacing: 2px; text-transform: uppercase;'>Comprobante de Pago Recibido</p>
                <div style='margin-top: 10px; display: inline-block; background: rgba(212,175,55,0.2); padding: 5px 15px; border-radius: 20px; font-weight: bold; color: #d4af37;'>
                    Pedido #$numeroVenta
                </div>
            </div>
            <div style='padding: 30px;'>
                <p style='font-size: 15px; margin-top: 0;'>El cliente ha subido su comprobante de transferencia para verificación:</p>
                <table style='width: 100%; border-collapse: collapse; margin-top: 15px; font-size: 14px;'>
                    <tr style='border-bottom: 1px solid #eee;'>
                        <td style='padding: 8px 0; font-weight: bold; width: 35%; color: #4a0e17;'>Cliente:</td>
                        <td style='padding: 8px 0;'>$nombreCliente</td>
                    </tr>
                    <tr style='border-bottom: 1px solid #eee;'>
                        <td style='padding: 8px 0; font-weight: bold; color: #4a0e17;'>Correo:</td>
                        <td style='padding: 8px 0;'><a href='mailto:$correoCliente' style='color:#4a0e17;'>$correoCliente</a></td>
                    </tr>
                    <tr style='border-bottom: 1px solid #eee;'>
                        <td style='padding: 8px 0; font-weight: bold; color: #4a0e17;'>Teléfono:</td>
                        <td style='padding: 8px 0;'>$telCliente</td>
                    </tr>
                    <tr style='border-bottom: 1px solid #eee;'>
                        <td style='padding: 8px 0; font-weight: bold; color: #4a0e17;'>Método Reportado:</td>
                        <td style='padding: 8px 0;'>$metodoPago</td>
                    </tr>
                    <tr style='border-bottom: 1px solid #eee;'>
                        <td style='padding: 8px 0; font-weight: bold; color: #4a0e17;'>Monto a Validar:</td>
                        <td style='padding: 8px 0; font-weight: bold; color: #d4af37; font-size: 16px;'>$$totalFmt COP</td>
                    </tr>
                    <tr style='border-bottom: 1px solid #eee;'>
                        <td style='padding: 8px 0; font-weight: bold; color: #4a0e17;'>Fecha de Subida:</td>
                        <td style='padding: 8px 0;'>$fecha</td>
                    </tr>
                </table>

                " . ($urlComprobante ? "
                <div style='margin-top: 25px; text-align: center;'>
                    <a href='$urlComprobante' target='_blank' style='background: #4a0e17; color: #ffffff; padding: 12px 25px; text-decoration: none; border-radius: 25px; font-weight: bold; display: inline-block;'>
                        🔍 Ver Imagen del Comprobante
                    </a>
                </div>" : "") . "
            </div>
            <div style='background-color: #faf8f5; padding: 15px; text-align: center; font-size: 12px; color: #888; border-top: 1px solid #eee;'>
                Ingresa al POS &gt; Historial de Ventas para confirmar o rechazar el pago.
            </div>
        </div>
    </div>";
}

/**
 * Plantilla HTML enviada al cliente cuando el administrador aprueba el pago
 */
function plantillaHtmlPagoAprobado($numeroVenta, $nombreCliente, $total, $metodoPago) {
    $fecha = date('d/m/Y H:i');
    $nombre = htmlspecialchars($nombreCliente ?: 'Estimado(a) Cliente');
    $totalFmt = number_format($total, 0, ',', '.');

    return "
    <div style='font-family: Arial, sans-serif; background-color: #f7f4ed; padding: 30px; color: #3d0c11;'>
        <div style='max-width: 600px; margin: 0 auto; background: #ffffff; border-radius: 12px; border: 1px solid #d4af37; overflow: hidden; box-shadow: 0 4px 15px rgba(0,0,0,0.08);'>
            <div style='background-color: #4a0e17; padding: 25px; text-align: center; color: #fbf9f4;'>
                <h2 style='margin: 0; font-family: Georgia, serif; color: #d4af37; font-size: 24px;'>Artículos Religiosos Getsemaní</h2>
                <div style='margin-top: 10px; font-size: 18px; font-weight: bold; color: #48bb78;'>
                    ✓ ¡PAGO CONFIRMADO CON ÉXITO!
                </div>
                <div style='margin-top: 8px; display: inline-block; background: rgba(212,175,55,0.2); padding: 4px 14px; border-radius: 20px; font-weight: bold; color: #d4af37; font-size: 13px;'>
                    Pedido #$numeroVenta
                </div>
            </div>
            <div style='padding: 30px;'>
                <h3 style='margin-top: 0; color: #4a0e17; font-family: Georgia, serif;'>Hola, $nombre</h3>
                <p style='font-size: 15px; line-height: 1.6;'>
                    Hemos verificado satisfactoriamente tu pago por <strong>$$totalFmt COP</strong> mediante <strong>$metodoPago</strong>.
                </p>
                <div style='background: #f0fff4; border-left: 4px solid #48bb78; padding: 15px; border-radius: 4px; margin: 20px 0;'>
                    <strong style='color: #276749; display: block;'>Estado actual: En Preparación</strong>
                    <span style='color: #2f855a; font-size: 14px;'>Estamos empacando tus artículos con el mayor esmero para su despacho y entrega.</span>
                </div>
                <p style='font-size: 14px; color: #666;'>
                    Te notificaremos cualquier novedad del envío. Si tienes alguna duda, puedes escribirnos directamente a nuestro WhatsApp oficial: <strong>+57 315 733 5368</strong>.
                </p>
                <div style='margin-top: 25px; text-align: center;'>
                    <a href='https://wa.me/573157335368?text=Hola%20Getsemani,%20tengo%20una%20pregunta%20sobre%20mi%20pedido%20aprobado%20$numeroVenta' style='background: #4a0e17; color: #ffffff; padding: 12px 25px; text-decoration: none; border-radius: 25px; font-weight: bold; display: inline-block;'>
                        Contactar por WhatsApp
                    </a>
                </div>
            </div>
            <div style='background-color: #faf8f5; padding: 15px; text-align: center; font-size: 12px; color: #888; border-top: 1px solid #eee;'>
                Artículos Religiosos Getsemaní · Carrera 20A #50-66, Neiva (Huila)
            </div>
        </div>
    </div>";
}