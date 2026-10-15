<?php
// /modules/configuracion/index.php
require_once '../../config/conexion.php';
require_once '../../includes/header.php';
require_once '../../includes/sidebar.php';
require_once '../../includes/navbar.php';

// Obtener configuración actual
$stmtConf = $pdo->query("SELECT * FROM configuracion_contacto WHERE id = 1");
$c = $stmtConf->fetch(PDO::FETCH_ASSOC);
if (!$c) {
    $c = [
        'nombre_tienda' => 'Artículos Religiosos Getsemaní',
        'direccion' => 'Carrera 20A #50-66',
        'barrio_ciudad' => 'Barrio Álamos Norte - Neiva, Huila',
        'telefono' => '+57 315 733 5368',
        'whatsapp' => '573157335368',
        'correo_tienda' => 'getsemani.neiva@gmail.com',
        'correo_notificaciones' => 'getsemani.neiva@gmail.com',
        'mapa_query' => 'Carrera+20A+%2350-66,+Barrio+Alamos+Norte,+Neiva,+Huila,+Colombia',
        'horario_semana' => '8:00 a. m. – 7:00 p. m.',
        'horario_sabado' => '8:00 a. m. – 6:00 p. m.',
        'horario_domingo' => 'Cerrado',
        'smtp_host' => 'smtp.gmail.com',
        'smtp_port' => 587,
        'smtp_user' => '',
        'smtp_pass' => ''
    ];
}

// Obtener preguntas frecuentes
$stmtFaqs = $pdo->query("SELECT * FROM preguntas_frecuentes ORDER BY orden ASC, id ASC");
$faqsList = $stmtFaqs ? $stmtFaqs->fetchAll(PDO::FETCH_ASSOC) : [];

// Obtener mensajes recibidos
$stmtMsgs = $pdo->query("SELECT * FROM mensajes_contacto ORDER BY created_at DESC");
$mensajes = $stmtMsgs->fetchAll(PDO::FETCH_ASSOC);
$totalSinLeer = 0;
foreach ($mensajes as $m) {
    if (!$m['leido']) $totalSinLeer++;
}
?>

<div class="row mb-4 align-items-center">
    <div class="col-md-7">
        <h2 class="fw-bold mb-0 text-dark"><i class="fa-solid fa-gear text-dorado me-2"></i> Configuración de la Tienda</h2>
        <p class="text-muted mb-0">Gestiona los datos de contacto, horarios, mapa, notificaciones de Gmail y revisa mensajes de clientes.</p>
    </div>
</div>

<!-- Tabs de navegación -->
<ul class="nav nav-pills mb-4 gap-2" id="configTabs" role="tablist">
    <li class="nav-item" role="presentation">
        <button class="nav-link active fw-bold px-4 py-2" id="tab-contacto-btn" data-bs-toggle="pill" data-bs-target="#tab-contacto" type="button" role="tab">
            <i class="fa-solid fa-store me-2"></i> Contacto y Horarios
        </button>
    </li>
    <li class="nav-item" role="presentation">
        <button class="nav-link fw-bold px-4 py-2" id="tab-cuentas-btn" data-bs-toggle="pill" data-bs-target="#tab-cuentas" type="button" role="tab">
            <i class="fa-solid fa-credit-card me-2"></i> Cuentas y Métodos de Pago
        </button>
    </li>

        <li class="nav-item" role="presentation">
        <button class="nav-link fw-bold px-4 py-2" id="tab-sobre-nosotros-btn" data-bs-toggle="pill" data-bs-target="#tab-sobre-nosotros" type="button" role="tab">
            <i class="fa-solid fa-users me-2"></i> Sobre Nosotros
        </button>
    </li>
    <li class="nav-item" role="presentation">
        <button class="nav-link fw-bold px-4 py-2" id="tab-faqs-btn" data-bs-toggle="pill" data-bs-target="#tab-faqs" type="button" role="tab">
            <i class="fa-solid fa-circle-question me-2"></i> Preguntas Frecuentes
        </button>
    </li>
    <li class="nav-item" role="presentation">
        <button class="nav-link fw-bold px-4 py-2" id="tab-envios-btn" data-bs-toggle="pill" data-bs-target="#tab-envios" type="button" role="tab">
            <i class="fa-solid fa-truck-fast me-2"></i> Tarifas de Envío
        </button>
    </li>
<li class="nav-item" role="presentation">
        <button class="nav-link fw-bold px-4 py-2" id="tab-gmail-btn" data-bs-toggle="pill" data-bs-target="#tab-gmail" type="button" role="tab">
            <i class="fa-solid fa-envelope me-2"></i> Configuración de Gmail
        </button>
    </li>
    <li class="nav-item" role="presentation">
        <button class="nav-link fw-bold px-4 py-2 position-relative" id="tab-mensajes-btn" data-bs-toggle="pill" data-bs-target="#tab-mensajes" type="button" role="tab">
            <i class="fa-solid fa-inbox me-2"></i> Mensajes Recibidos
            <?php if ($totalSinLeer > 0): ?>
                <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">
                    <?= $totalSinLeer ?>
                </span>
            <?php endif; ?>
        </button>
    </li>
</ul>

<div class="tab-content" id="configTabsContent">
    <!-- PESTAÑA 1: CONTACTO Y HORARIOS -->
    <div class="tab-pane fade show active" id="tab-contacto" role="tabpanel">
        <div class="card shadow-sm border-0">
            <div class="card-body p-4">
                <form id="formContacto" method="POST" action="guardar.php">
                    <input type="hidden" name="accion" value="guardar_contacto">

                    <h5 class="fw-bold text-dark border-bottom pb-2 mb-4"><i class="fa-solid fa-location-dot text-dorado me-2"></i> Información de Ubicación y Tienda</h5>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold">Nombre del Negocio</label>
                            <input type="text" class="form-control" name="nombre_tienda" value="<?= htmlspecialchars($c['nombre_tienda']) ?>" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold">Dirección Física</label>
                            <input type="text" class="form-control" name="direccion" value="<?= htmlspecialchars($c['direccion']) ?>" placeholder="Ej: Carrera 20A #50-66" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold">Barrio, Ciudad y Departamento</label>
                            <input type="text" class="form-control" name="barrio_ciudad" value="<?= htmlspecialchars($c['barrio_ciudad']) ?>" placeholder="Ej: Barrio Álamos Norte - Neiva, Huila" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold">Búsqueda / Coordenadas para Google Maps</label>
                            <input type="text" class="form-control" name="mapa_query" value="<?= htmlspecialchars($c['mapa_query']) ?>" placeholder="Ej: Carrera+20A+%2350-66,+Barrio+Alamos+Norte,+Neiva,+Huila,+Colombia" required>
                            <small class="text-muted">Se utiliza automáticamente en el mapa interactivo de la página de contacto.</small>
                        </div>
                    </div>

                    <h5 class="fw-bold text-dark border-bottom pb-2 mt-4 mb-4"><i class="fa-solid fa-phone text-dorado me-2"></i> Teléfonos y Correo de Atención</h5>
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label class="form-label fw-bold">Teléfono de Contacto</label>
                            <input type="text" class="form-control" name="telefono" value="<?= htmlspecialchars($c['telefono']) ?>" placeholder="+57 315 733 5368">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label fw-bold">WhatsApp (Solo números con código país)</label>
                            <input type="text" class="form-control" name="whatsapp" value="<?= htmlspecialchars($c['whatsapp']) ?>" placeholder="573157335368" required>
                            <small class="text-muted">Ej: 573157335368 (sin signos + ni espacios).</small>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label fw-bold">Correo Público de la Tienda</label>
                            <input type="email" class="form-control" name="correo_tienda" value="<?= htmlspecialchars($c['correo_tienda']) ?>" placeholder="getsemani.neiva@gmail.com" required>
                        </div>
                    </div>

                    <h5 class="fw-bold text-dark border-bottom pb-2 mt-4 mb-4"><i class="fa-solid fa-clock text-dorado me-2"></i> Horarios de Atención del Negocio</h5>
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label class="form-label fw-bold">Lunes a Viernes</label>
                            <input type="text" class="form-control" name="horario_semana" value="<?= htmlspecialchars($c['horario_semana']) ?>" placeholder="8:00 a. m. – 7:00 p. m." required>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label fw-bold">Sábados</label>
                            <input type="text" class="form-control" name="horario_sabado" value="<?= htmlspecialchars($c['horario_sabado']) ?>" placeholder="8:00 a. m. – 6:00 p. m." required>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label fw-bold">Domingos y Festivos</label>
                            <input type="text" class="form-control" name="horario_domingo" value="<?= htmlspecialchars($c['horario_domingo']) ?>" placeholder="Cerrado" required>
                        </div>
                    </div>

                    <div class="text-end mt-4">
                        <button type="submit" class="btn bg-dorado text-white fw-bold px-4 py-2">
                            <i class="fa-solid fa-floppy-disk me-2"></i> Guardar Cambios de Contacto
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    
    <!-- PESTAÑA: CUENTAS Y MÉTODOS DE PAGO -->
    <div class="tab-pane fade" id="tab-cuentas" role="tabpanel">
        <div class="card shadow-sm border-0">
            <div class="card-body p-4">
                <form id="formCuentasPago" method="POST" action="guardar.php" enctype="multipart/form-data">
                    <input type="hidden" name="accion" value="guardar_cuentas_pago">

                    <div class="alert alert-primary border-0 shadow-sm mb-4">
                        <h6 class="fw-bold mb-1"><i class="fa-solid fa-qrcode me-2"></i> Medios de Pago para la Tienda Web</h6>
                        <p class="small mb-0">Estos números, titulares y códigos QR se mostrarán a tus clientes al finalizar su compra en la tienda web para que transfieran y suban su comprobante.</p>
                    </div>

                    <!-- NEQUI -->
                    <div class="card border mb-4 bg-light">
                        <div class="card-body">
                            <h5 class="fw-bold text-dark border-bottom pb-2 mb-3">
                                <i class="fa-solid fa-mobile-screen-button text-primary me-2"></i> Cuenta Nequi
                            </h5>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label fw-bold">Número de Teléfono / Nequi</label>
                                    <input type="text" class="form-control" name="nequi_numero" value="<?= htmlspecialchars($c['nequi_numero'] ?? '') ?>" placeholder="Ej: 3157335368">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label fw-bold">Nombre del Titular</label>
                                    <input type="text" class="form-control" name="nequi_titular" value="<?= htmlspecialchars($c['nequi_titular'] ?? '') ?>" placeholder="Ej: Artículos Religiosos Getsemaní">
                                </div>
                                <div class="col-md-6 mb-2">
                                    <label class="form-label fw-bold">Código QR de Nequi (Imagen JPG, PNG o WEBP)</label>
                                    <input type="file" class="form-control" name="nequi_qr_file" accept="image/png, image/jpeg, image/webp">
                                    <small class="text-muted">Sube una captura o imagen nítida del código QR de tu cuenta Nequi.</small>
                                </div>
                                <div class="col-md-6 mb-2">
                                    <?php if (!empty($c['nequi_qr'])): ?>
                                        <div class="d-flex align-items-center gap-3 mt-2">
                                            <img src="../../<?= htmlspecialchars($c['nequi_qr']) ?>" alt="QR Nequi" class="img-thumbnail" style="max-height: 80px; object-fit: contain;">
                                            <span class="text-success small fw-bold"><i class="fa-solid fa-circle-check me-1"></i> QR actual cargado</span>
                                        </div>
                                    <?php else: ?>
                                        <div class="text-muted small mt-3">Sin código QR asignado actualmente.</div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- DAVIPLATA -->
                    <div class="card border mb-4 bg-light">
                        <div class="card-body">
                            <h5 class="fw-bold text-dark border-bottom pb-2 mb-3">
                                <i class="fa-solid fa-wallet text-danger me-2"></i> Cuenta Daviplata
                            </h5>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label fw-bold">Número de Teléfono / Daviplata</label>
                                    <input type="text" class="form-control" name="daviplata_numero" value="<?= htmlspecialchars($c['daviplata_numero'] ?? '') ?>" placeholder="Ej: 3157335368">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label fw-bold">Nombre del Titular</label>
                                    <input type="text" class="form-control" name="daviplata_titular" value="<?= htmlspecialchars($c['daviplata_titular'] ?? '') ?>" placeholder="Ej: Artículos Religiosos Getsemaní">
                                </div>
                                <div class="col-md-6 mb-2">
                                    <label class="form-label fw-bold">Código QR de Daviplata (Imagen JPG, PNG o WEBP)</label>
                                    <input type="file" class="form-control" name="daviplata_qr_file" accept="image/png, image/jpeg, image/webp">
                                    <small class="text-muted">Sube una captura o imagen nítida del código QR de tu cuenta Daviplata.</small>
                                </div>
                                <div class="col-md-6 mb-2">
                                    <?php if (!empty($c['daviplata_qr'])): ?>
                                        <div class="d-flex align-items-center gap-3 mt-2">
                                            <img src="../../<?= htmlspecialchars($c['daviplata_qr']) ?>" alt="QR Daviplata" class="img-thumbnail" style="max-height: 80px; object-fit: contain;">
                                            <span class="text-success small fw-bold"><i class="fa-solid fa-circle-check me-1"></i> QR actual cargado</span>
                                        </div>
                                    <?php else: ?>
                                        <div class="text-muted small mt-3">Sin código QR asignado actualmente.</div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- BANCOLOMBIA -->
                    <div class="card border mb-4 bg-light">
                        <div class="card-body">
                            <h5 class="fw-bold text-dark border-bottom pb-2 mb-3">
                                <i class="fa-solid fa-building-columns text-warning me-2"></i> Cuenta Bancaria (Bancolombia u Otra)
                            </h5>
                            <div class="row">
                                <div class="col-md-4 mb-3">
                                    <label class="form-label fw-bold">Tipo de Cuenta</label>
                                    <select class="form-select" name="bancolombia_tipo">
                                        <option value="Ahorros" <?= (($c['bancolombia_tipo'] ?? '') === 'Ahorros') ? 'selected' : '' ?>>Ahorros Bancolombia</option>
                                        <option value="Corriente" <?= (($c['bancolombia_tipo'] ?? '') === 'Corriente') ? 'selected' : '' ?>>Corriente Bancolombia</option>
                                        <option value="Otra" <?= (($c['bancolombia_tipo'] ?? '') === 'Otra') ? 'selected' : '' ?>>Otra Entidad Bancaria</option>
                                    </select>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label class="form-label fw-bold">Número de Cuenta</label>
                                    <input type="text" class="form-control" name="bancolombia_numero" value="<?= htmlspecialchars($c['bancolombia_numero'] ?? '') ?>" placeholder="Ej: 123-456789-00">
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label class="form-label fw-bold">Titular de la Cuenta</label>
                                    <input type="text" class="form-control" name="bancolombia_titular" value="<?= htmlspecialchars($c['bancolombia_titular'] ?? '') ?>" placeholder="Ej: Artículos Religiosos Getsemaní">
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- INSTRUCCIONES ADICIONALES -->
                    <div class="mb-4">
                        <label class="form-label fw-bold">Instrucciones o Recomendaciones de Pago para el Cliente</label>
                        <textarea class="form-control" name="instrucciones_pago" rows="3" placeholder="Ej: Una vez realizada la transferencia o consignación, sube tu comprobante en esta pantalla o envíalo a nuestro WhatsApp para despacho inmediato."><?= htmlspecialchars($c['instrucciones_pago'] ?? '') ?></textarea>
                    </div>

                    <div class="text-end">
                        <button type="submit" class="btn bg-dorado text-white fw-bold px-4 py-2">
                            <i class="fa-solid fa-floppy-disk me-2"></i> Guardar Cuentas y Métodos de Pago
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <!-- PESTAÑA 2: CONFIGURACIÓN DE GMAIL & SMTP -->
    <div class="tab-pane fade" id="tab-gmail" role="tabpanel">
        <div class="card shadow-sm border-0">
            <div class="card-body p-4">
                <form id="formGmail" method="POST" action="guardar.php">
                    <input type="hidden" name="accion" value="guardar_contacto">
                    <!-- Campos de contacto ocultos para no sobreescribir -->
                    <input type="hidden" name="nombre_tienda" value="<?= htmlspecialchars($c['nombre_tienda']) ?>">
                    <input type="hidden" name="direccion" value="<?= htmlspecialchars($c['direccion']) ?>">
                    <input type="hidden" name="barrio_ciudad" value="<?= htmlspecialchars($c['barrio_ciudad']) ?>">
                    <input type="hidden" name="telefono" value="<?= htmlspecialchars($c['telefono']) ?>">
                    <input type="hidden" name="whatsapp" value="<?= htmlspecialchars($c['whatsapp']) ?>">
                    <input type="hidden" name="correo_tienda" value="<?= htmlspecialchars($c['correo_tienda']) ?>">
                    <input type="hidden" name="mapa_query" value="<?= htmlspecialchars($c['mapa_query']) ?>">
                    <input type="hidden" name="horario_semana" value="<?= htmlspecialchars($c['horario_semana']) ?>">
                    <input type="hidden" name="horario_sabado" value="<?= htmlspecialchars($c['horario_sabado']) ?>">
                    <input type="hidden" name="horario_domingo" value="<?= htmlspecialchars($c['horario_domingo']) ?>">

                    <div class="alert alert-info border-0 shadow-sm mb-4">
                        <h6 class="fw-bold mb-1"><i class="fa-brands fa-google text-danger me-2"></i> ¿Cómo configurar el envío con Gmail?</h6>
                        <p class="small mb-0">Para enviar correos directamente a través de Gmail, Google requiere una <strong>Contraseña de Aplicación de 16 caracteres</strong>. Activa la verificación en 2 pasos en tu cuenta de Google, ve a <em>Seguridad &gt; Contraseñas de aplicaciones</em>, genera una para "Correo" y pégala aquí.</p>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold">Correo de Notificaciones (Donde recibirás los pedidos y mensajes)</label>
                            <input type="email" class="form-control" name="correo_notificaciones" value="<?= htmlspecialchars($c['correo_notificaciones']) ?>" required>
                            <small class="text-muted">A este correo llegarán los avisos de la tienda web.</small>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold">Usuario / Cuenta de Gmail Remitente</label>
                            <input type="email" class="form-control" name="smtp_user" value="<?= htmlspecialchars($c['smtp_user']) ?>" placeholder="ejemplo.getsemani@gmail.com">
                            <small class="text-muted">La cuenta Gmail que enviará los correos.</small>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label class="form-label fw-bold">Servidor SMTP</label>
                            <input type="text" class="form-control" name="smtp_host" value="<?= htmlspecialchars($c['smtp_host'] ?: 'smtp.gmail.com') ?>" required>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label fw-bold">Puerto SMTP</label>
                            <input type="number" class="form-control" name="smtp_port" value="<?= htmlspecialchars($c['smtp_port'] ?: 587) ?>" required>
                            <small class="text-muted">587 (TLS recomendado) o 465 (SSL).</small>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label fw-bold">Contraseña de Aplicación de Gmail</label>
                            <input type="password" class="form-control" name="smtp_pass" placeholder="<?= !empty($c['smtp_pass']) ? '•••••••••••••••• (Guardada)' : '16 letras de Google' ?>">
                            <small class="text-muted">Deja en blanco para no modificar la actual.</small>
                        </div>
                    </div>

                    <div class="d-flex justify-content-between align-items-center mt-4 pt-3 border-top">
                        <button type="button" class="btn btn-outline-danger fw-bold" onclick="probarEnvioEmail()">
                            <i class="fa-solid fa-paper-plane me-2"></i> Enviar Correo de Prueba a Gmail
                        </button>
                        <button type="submit" class="btn bg-dorado text-white fw-bold px-4 py-2">
                            <i class="fa-solid fa-floppy-disk me-2"></i> Guardar Configuración de Gmail
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- PESTAÑA 3: BANDEJA DE MENSAJES RECIBIDOS -->
        <!-- PESTAÑA: SOBRE NOSOTROS -->
    <div class="tab-pane fade" id="tab-sobre-nosotros" role="tabpanel">
        <div class="card shadow-sm border-0">
            <div class="card-body p-4">
                <form id="formSobreNosotros" method="POST" action="guardar.php" enctype="multipart/form-data">
                    <input type="hidden" name="accion" value="guardar_sobre_nosotros">

                    <h5 class="fw-bold text-dark border-bottom pb-2 mb-4"><i class="fa-solid fa-users text-dorado me-2"></i> Sección Sobre Nosotros (Página Principal)</h5>
                    <p class="text-muted">Personaliza la imagen del negocio y los textos que se muestran en la sección "Sobre Nosotros" de la portada.</p>

                    <div class="row mb-4 p-3 bg-light rounded border align-items-center">
                        <div class="col-md-7 mb-2">
                            <label class="form-label fw-bold"><i class="fa-solid fa-camera text-dorado me-1"></i> Foto del Negocio / Sede Física</label>
                            <input type="file" class="form-control" name="sobre_nosotros_imagen_file" id="inputFotoNegocio" accept="image/jpeg,image/png,image/webp">
                            <small class="text-muted d-block mt-1">Sube una foto de la fachada, altar o interior de la tienda (JPG, PNG o WEBP).</small>
                        </div>
                        <div class="col-md-5 mb-2 text-center text-md-start">
                            <label class="form-label fw-bold d-block">Vista previa actual:</label>
                            <?php if (!empty($c['sobre_nosotros_imagen'])): ?>
                                <img src="../../<?= htmlspecialchars($c['sobre_nosotros_imagen']) ?>" id="previewFotoNegocio" class="img-thumbnail rounded shadow-sm" style="max-height: 110px; max-width: 100%; object-fit: cover;">
                            <?php else: ?>
                                <div class="p-3 bg-white border rounded text-muted small text-center" id="boxSinFotoNegocio">
                                    <i class="fa-solid fa-store fa-2x text-dorado mb-1 d-block"></i>
                                    Usando imagen devocional por defecto.
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-12 mb-3">
                            <label class="form-label fw-bold">Título Principal</label>
                            <input type="text" class="form-control" name="sobre_nosotros_titulo" value="<?= htmlspecialchars($c['sobre_nosotros_titulo'] ?? 'Nuestra Historia y Devoción') ?>" required>
                        </div>
                        <div class="col-md-12 mb-3">
                            <label class="form-label fw-bold">Historia / Descripción General</label>
                            <textarea class="form-control" name="sobre_nosotros_texto" rows="4" placeholder="Describe la historia y vocación de Artículos Religiosos Getsemaní..."><?= htmlspecialchars($c['sobre_nosotros_texto'] ?? '') ?></textarea>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold">Nuestra Misión</label>
                            <textarea class="form-control" name="sobre_nosotros_mision" rows="3" placeholder="Misión de la tienda..."><?= htmlspecialchars($c['sobre_nosotros_mision'] ?? '') ?></textarea>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold">Nuestra Visión</label>
                            <textarea class="form-control" name="sobre_nosotros_vision" rows="3" placeholder="Visión de la tienda..."><?= htmlspecialchars($c['sobre_nosotros_vision'] ?? '') ?></textarea>
                        </div>
                    </div>

                    <div class="text-end mt-3">
                        <button type="submit" class="btn bg-dorado text-white fw-bold px-4 py-2">
                            <i class="fa-solid fa-floppy-disk me-2"></i> Guardar Sobre Nosotros
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- PESTAÑA: TARIFAS DE ENVÍO -->
    <!-- PESTAÑA: PREGUNTAS FRECUENTES -->
    <div class="tab-pane fade" id="tab-faqs" role="tabpanel">
        <div class="card shadow-sm border-0">
            <div class="card-body p-4">
                <div class="d-flex flex-wrap justify-content-between align-items-center border-bottom pb-3 mb-4 gap-3">
                    <div>
                        <h5 class="fw-bold text-dark mb-1"><i class="fa-solid fa-circle-question text-dorado me-2"></i> Preguntas Frecuentes de la Tienda Web</h5>
                        <p class="text-muted mb-0">Agrega, edita, ordena o retira las preguntas que se muestran a los clientes al final de la tienda online.</p>
                    </div>
                    <button type="button" class="btn btn-dark btn-sm fw-bold px-3 py-2" onclick="abrirModalNuevaFaq()">
                        <i class="fa-solid fa-plus me-1 text-dorado"></i> Nueva Pregunta
                    </button>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th style="width: 70px;" class="text-center">Orden</th>
                                <th style="width: 280px;">Pregunta</th>
                                <th>Respuesta</th>
                                <th style="width: 100px;" class="text-center">Estado</th>
                                <th style="width: 130px;" class="text-center">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($faqsList)): ?>
                                <tr>
                                    <td colspan="5" class="text-center py-4 text-muted">No hay preguntas frecuentes registradas. Haz clic en "Nueva Pregunta" para crear la primera.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($faqsList as $faq): ?>
                                    <tr id="fila-faq-<?= $faq['id'] ?>">
                                        <td class="fw-bold text-center fs-6"><?= $faq['orden'] ?></td>
                                        <td class="fw-semibold text-dark"><?= htmlspecialchars($faq['pregunta']) ?></td>
                                        <td class="text-muted small"><?= nl2br(htmlspecialchars($faq['respuesta'])) ?></td>
                                        <td class="text-center">
                                            <?php if ($faq['activo']): ?>
                                                <span class="badge bg-success px-2 py-1">Visible</span>
                                            <?php else: ?>
                                                <span class="badge bg-secondary px-2 py-1">Oculta</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-center">
                                            <button type="button" class="btn btn-outline-primary btn-sm me-1" onclick='editarFaq(<?= json_encode($faq, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>)' title="Editar pregunta">
                                                <i class="fa-solid fa-pen-to-square"></i>
                                            </button>
                                            <button type="button" class="btn btn-outline-danger btn-sm" onclick="eliminarFaq(<?= $faq['id'] ?>)" title="Eliminar pregunta">
                                                <i class="fa-solid fa-trash"></i>
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="tab-pane fade" id="tab-envios" role="tabpanel">
        <div class="card shadow-sm border-0">
            <div class="card-body p-4">
                <form id="formEnvios" method="POST" action="guardar.php">
                    <input type="hidden" name="accion" value="guardar_envios">

                    <h5 class="fw-bold text-dark border-bottom pb-2 mb-4"><i class="fa-solid fa-truck-fast text-dorado me-2"></i> Opciones y Precios de Envío</h5>
                    <p class="text-muted">Ajusta el precio del envío local aplicado en el carrito de compras de la tienda web.</p>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold">Envío en Neiva (COP $)</label>
                            <div class="input-group">
                                <span class="input-group-text fw-bold">$</span>
                                <input type="number" step="500" min="0" class="form-control" name="costo_envio_neiva" value="<?= htmlspecialchars($c['costo_envio_neiva'] ?? '8000') ?>" required>
                            </div>
                            <small class="text-muted">Precio aplicado al seleccionar "Envío en Neiva" (1 a 2 días hábiles).</small>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold">Recoger en Tienda Física</label>
                            <input type="text" class="form-control" value="Gratis ($0)" disabled>
                            <small class="text-muted">Siempre gratuito en la sede física de Neiva.</small>
                        </div>
                    </div>

                    <div class="text-end mt-3">
                        <button type="submit" class="btn bg-dorado text-white fw-bold px-4 py-2">
                            <i class="fa-solid fa-floppy-disk me-2"></i> Guardar Tarifa de Envío
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

<div class="tab-pane fade" id="tab-mensajes" role="tabpanel">
        <div class="card shadow-sm border-0">
            <div class="card-body p-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="fw-bold mb-0 text-dark"><i class="fa-solid fa-inbox text-dorado me-2"></i> Mensajes Recibidos de la Tienda Web</h5>
                    <span class="badge bg-secondary"><?= count($mensajes) ?> mensaje(s) en total</span>
                </div>

                <?php if (empty($mensajes)): ?>
                    <div class="alert alert-light text-center py-5 text-muted">
                        <i class="fa-regular fa-folder-open fa-3x mb-3 text-secondary"></i>
                        <p class="mb-0">Aún no se han recibido mensajes a través del formulario de la tienda.</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead class="table-dark">
                                <tr>
                                    <th width="12%">Fecha</th>
                                    <th width="18%">Cliente</th>
                                    <th width="15%">Contacto</th>
                                    <th width="18%">Asunto</th>
                                    <th width="25%">Mensaje</th>
                                    <th width="12%" class="text-center">Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($mensajes as $m): ?>
                                    <tr class="<?= !$m['leido'] ? 'table-warning fw-semibold' : '' ?>" id="fila-msg-<?= $m['id'] ?>">
                                        <td>
                                            <small class="text-muted d-block"><?= date('d/m/Y', strtotime($m['created_at'])) ?></small>
                                            <small class="text-muted"><?= date('H:i', strtotime($m['created_at'])) ?></small>
                                        </td>
                                        <td>
                                            <?= htmlspecialchars($m['nombre']) ?><br>
                                            <?php if (!$m['leido']): ?>
                                                <span class="badge bg-warning text-dark">Nuevo</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <a href="mailto:<?= htmlspecialchars($m['correo']) ?>" class="d-block text-truncate text-decoration-none text-dark" style="max-width: 140px;">
                                                <i class="fa-solid fa-envelope text-muted me-1"></i> <?= htmlspecialchars($m['correo']) ?>
                                            </a>
                                            <?php if (!empty($m['telefono'])): ?>
                                                <a href="https://wa.me/57<?= preg_replace('/\D/', '', $m['telefono']) ?>" target="_blank" class="text-success text-decoration-none small">
                                                    <i class="fa-brands fa-whatsapp me-1"></i> <?= htmlspecialchars($m['telefono']) ?>
                                                </a>
                                            <?php endif; ?>
                                        </td>
                                        <td><?= htmlspecialchars($m['asunto'] ?: 'Sin asunto') ?></td>
                                        <td>
                                            <div class="small text-muted" style="max-height: 80px; overflow-y: auto;">
                                                <?= nl2br(htmlspecialchars($m['mensaje'])) ?>
                                            </div>
                                        </td>
                                        <td class="text-center">
                                            <div class="btn-group btn-group-sm">
                                                <?php if (!$m['leido']): ?>
                                                    <button class="btn btn-outline-success" title="Marcar como leído" onclick="marcarLeido(<?= $m['id'] ?>)">
                                                        <i class="fa-solid fa-check"></i>
                                                    </button>
                                                <?php endif; ?>
                                                <button class="btn btn-outline-danger" title="Eliminar mensaje" onclick="eliminarMensaje(<?= $m['id'] ?>)">
                                                    <i class="fa-solid fa-trash"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Modal FAQ -->
<div class="modal fade" id="modalFaq" tabindex="-1" aria-labelledby="modalFaqLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <form id="formFaq" method="POST" action="guardar.php">
                <input type="hidden" name="accion" value="guardar_faq">
                <input type="hidden" name="faq_id" id="faq_id" value="0">
                <div class="modal-header bg-dark text-white">
                    <h5 class="modal-title fw-bold" id="modalFaqLabel"><i class="fa-solid fa-circle-question text-dorado me-2"></i> Pregunta Frecuente</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label fw-bold">Pregunta *</label>
                        <input type="text" class="form-control" name="pregunta" id="faq_pregunta" placeholder="Ej: ¿Cómo funcionan las entregas en Neiva?" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">Respuesta detallada *</label>
                        <textarea class="form-control" name="respuesta" id="faq_respuesta" rows="4" placeholder="Escribe la respuesta clara que verá el cliente..." required></textarea>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold">Orden de visualización</label>
                            <input type="number" min="1" class="form-control" name="orden" id="faq_orden" value="1" required>
                            <small class="text-muted">Los números menores aparecen primero (1, 2, 3...).</small>
                        </div>
                        <div class="col-md-6 mb-3 d-flex align-items-center pt-3">
                            <div class="form-check form-switch fs-5">
                                <input class="form-check-input" type="checkbox" name="activo" id="faq_activo" value="1" checked>
                                <label class="form-check-label fs-6 fw-bold ms-2" for="faq_activo">Mostrar en la tienda (Visible)</label>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-dark fw-bold px-4"><i class="fa-solid fa-save me-1 text-dorado"></i> Guardar Pregunta</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once '../../includes/footer.php'; ?>

<script>

// Exponer funciones globalmente en window para llamadas onclick inline
window.abrirModalNuevaFaq = function() {
    document.getElementById('faq_id').value = '0';
    document.getElementById('faq_pregunta').value = '';
    document.getElementById('faq_respuesta').value = '';
    const filas = document.querySelectorAll('#tab-faqs tbody tr');
    document.getElementById('faq_orden').value = filas.length ? filas.length + 1 : 1;
    document.getElementById('faq_activo').checked = true;
    document.getElementById('modalFaqLabel').innerHTML = '<i class="fa-solid fa-plus text-dorado me-2"></i> Nueva Pregunta Frecuente';
    
    const modalEl = document.getElementById('modalFaq');
    if (modalEl) {
        const modal = (window.bootstrap && bootstrap.Modal && bootstrap.Modal.getOrCreateInstance) 
            ? bootstrap.Modal.getOrCreateInstance(modalEl) 
            : ((window.bootstrap && bootstrap.Modal) ? (bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl)) : null);
        if (modal) {
            modal.show();
        } else if (window.$) {
            $('#modalFaq').modal('show');
        }
    }
};

window.editarFaq = function(faq) {
    if (!faq) return;
    document.getElementById('faq_id').value = faq.id || 0;
    document.getElementById('faq_pregunta').value = faq.pregunta || '';
    document.getElementById('faq_respuesta').value = faq.respuesta || '';
    document.getElementById('faq_orden').value = faq.orden || 1;
    document.getElementById('faq_activo').checked = (faq.activo == 1 || faq.activo === '1' || faq.activo === true);
    document.getElementById('modalFaqLabel').innerHTML = '<i class="fa-solid fa-pen-to-square text-dorado me-2"></i> Editar Pregunta Frecuente';
    
    const modalEl = document.getElementById('modalFaq');
    if (modalEl) {
        const modal = (window.bootstrap && bootstrap.Modal && bootstrap.Modal.getOrCreateInstance) 
            ? bootstrap.Modal.getOrCreateInstance(modalEl) 
            : ((window.bootstrap && bootstrap.Modal) ? (bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl)) : null);
        if (modal) {
            modal.show();
        } else if (window.$) {
            $('#modalFaq').modal('show');
        }
    }
};

window.eliminarFaq = function(id) {
    Swal.fire({
        title: '¿Eliminar pregunta frecuente?',
        text: 'La pregunta ya no se mostrará en la tienda web.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#3085d6',
        confirmButtonText: 'Sí, eliminar',
        cancelButtonText: 'Cancelar'
    }).then((result) => {
        if (result.isConfirmed) {
            Swal.fire({
                title: 'Eliminando...',
                allowOutsideClick: false,
                didOpen: () => { Swal.showLoading(); }
            });

            const fd = new FormData();
            fd.append('accion', 'eliminar_faq');
            fd.append('id', id);

            fetch('guardar.php', { method: 'POST', body: fd })
            .then(r => r.json())
            .then(data => {
                if (data.status === 'success') {
                    const fila = document.getElementById('fila-faq-' + id);
                    if (fila) fila.remove();
                    Swal.fire({ 
                        icon: 'success', 
                        title: 'Eliminada', 
                        text: data.mensaje || 'Pregunta eliminada correctamente', 
                        timer: 1500, 
                        showConfirmButton: false 
                    });
                } else {
                    Swal.fire({ icon: 'error', title: 'Error', text: data.mensaje || 'No se pudo eliminar la pregunta', confirmButtonColor: '#4a0e17' });
                }
            })
            .catch(err => {
                Swal.fire({ icon: 'error', title: 'Error', text: err.message, confirmButtonColor: '#4a0e17' });
            });
        }
    });
};

window.enviarConfiguracion = function(formData, recargar = false) {
    Swal.fire({
        title: 'Guardando...',
        text: 'Actualizando la configuración de la tienda',
        allowOutsideClick: false,
        didOpen: () => { Swal.showLoading(); }
    });

    fetch('guardar.php', {
        method: 'POST',
        body: formData
    })
    .then(r => r.json())
    .then(data => {
        if (data.status === 'success') {
            Swal.fire({
                icon: 'success',
                title: '¡Guardado!',
                text: data.mensaje,
                confirmButtonColor: '#4a0e17'
            }).then(() => {
                if (recargar) location.reload();
            });
        } else {
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: data.mensaje || 'No se pudo guardar la configuración',
                confirmButtonColor: '#4a0e17'
            });
        }
    })
    .catch(err => {
        Swal.fire({
            icon: 'error',
            title: 'Error de Red',
            text: err.message,
            confirmButtonColor: '#4a0e17'
        });
    });
};

window.probarEnvioEmail = function() {
    Swal.fire({
        title: 'Probar Envío a Gmail',
        text: 'Se enviará un correo de prueba a la cuenta configurada. ¿Deseas continuar?',
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Sí, enviar prueba',
        cancelButtonText: 'Cancelar',
        confirmButtonColor: '#4a0e17'
    }).then(result => {
        if (!result.isConfirmed) return;

        Swal.fire({
            title: 'Enviando correo de prueba...',
            text: 'Conectando con smtp.gmail.com',
            allowOutsideClick: false,
            didOpen: () => { Swal.showLoading(); }
        });

        const fd = new FormData();
        fd.append('accion', 'probar_email');

        fetch('guardar.php', {
            method: 'POST',
            body: fd
        })
        .then(r => r.json())
        .then(data => {
            if (data.status === 'success') {
                Swal.fire({
                    icon: 'success',
                    title: '¡Correo Entregado!',
                    text: 'El mensaje de prueba se envió exitosamente a tu bandeja de Gmail.',
                    confirmButtonColor: '#4a0e17'
                });
            } else {
                Swal.fire({
                    icon: 'warning',
                    title: 'Resultado de la Prueba',
                    text: data.mensaje,
                    confirmButtonColor: '#4a0e17'
                });
            }
        })
        .catch(err => {
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: err.message,
                confirmButtonColor: '#4a0e17'
            });
        });
    });
};

window.marcarLeido = function(id) {
    const fd = new FormData();
    fd.append('accion', 'marcar_leido');
    fd.append('id', id);

    fetch('guardar.php', { method: 'POST', body: fd })
    .then(r => r.json())
    .then(data => {
        if (data.status === 'success') {
            const fila = document.getElementById('fila-msg-' + id);
            if (fila) fila.classList.remove('table-warning', 'fw-semibold');
            location.reload();
        }
    });
};

window.eliminarMensaje = function(id) {
    Swal.fire({
        title: '¿Eliminar mensaje?',
        text: 'Esta acción no se puede deshacer',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#3085d6',
        confirmButtonText: 'Sí, eliminar',
        cancelButtonText: 'Cancelar'
    }).then((result) => {
        if (result.isConfirmed) {
            const fd = new FormData();
            fd.append('accion', 'eliminar_mensaje');
            fd.append('id', id);

            fetch('guardar.php', { method: 'POST', body: fd })
            .then(r => r.json())
            .then(data => {
                if (data.status === 'success') {
                    const fila = document.getElementById('fila-msg-' + id);
                    if (fila) fila.remove();
                    Swal.fire({ icon: 'success', title: 'Eliminado', timer: 1500, showConfirmButton: false });
                }
            });
        }
    });
};

// Listeners de Formularios
document.getElementById('formContacto')?.addEventListener('submit', function(e) {
    e.preventDefault();
    enviarConfiguracion(new FormData(this));
});

document.getElementById('formCuentasPago')?.addEventListener('submit', function(e) {
    e.preventDefault();
    enviarConfiguracion(new FormData(this));
});

document.getElementById('formSobreNosotros')?.addEventListener('submit', function(e) {
    e.preventDefault();
    enviarConfiguracion(new FormData(this), true);
});

document.getElementById('formEnvios')?.addEventListener('submit', function(e) {
    e.preventDefault();
    enviarConfiguracion(new FormData(this));
});

document.getElementById('formGmail')?.addEventListener('submit', function(e) {
    e.preventDefault();
    enviarConfiguracion(new FormData(this));
});

document.getElementById('formFaq')?.addEventListener('submit', function(e) {
    e.preventDefault();
    const fd = new FormData(this);
    Swal.fire({
        title: 'Guardando...',
        text: 'Procesando pregunta frecuente',
        allowOutsideClick: false,
        didOpen: () => { Swal.showLoading(); }
    });

    fetch('guardar.php', { method: 'POST', body: fd })
    .then(r => r.json())
    .then(data => {
        if (data.status === 'success') {
            Swal.fire({
                icon: 'success',
                title: '¡Guardado!',
                text: data.mensaje,
                confirmButtonColor: '#4a0e17'
            }).then(() => {
                location.reload();
            });
        } else {
            Swal.fire({ icon: 'error', title: 'Error', text: data.mensaje || 'Error al guardar', confirmButtonColor: '#4a0e17' });
        }
    })
    .catch(err => {
        Swal.fire({ icon: 'error', title: 'Error', text: err.message, confirmButtonColor: '#4a0e17' });
    });
});

</script>
