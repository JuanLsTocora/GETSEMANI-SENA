<?php
// /modules/punto_venta/ticket.php
// Emisión e impresión de tirilla térmica de 80 mm para el sistema POS GETSEMANÍ
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../../config/conexion.php';

// Validar sesión de usuario administrador/cajero
if (!isset($_SESSION['id_administrador'])) {
    die("Acceso denegado. Debe iniciar sesión en el sistema POS.");
}

$idVenta = isset($_GET['id']) ? intval($_GET['id']) : 0;
$numVenta = isset($_GET['num']) ? trim($_GET['num']) : '';

if ($idVenta <= 0 && empty($numVenta)) {
    die("Error: Parámetro de venta no válido.");
}

try {
    // 1. Consultar encabezado de la venta
    if ($idVenta > 0) {
        $stmtVenta = $pdo->prepare("SELECT * FROM ventas WHERE id = :id LIMIT 1");
        $stmtVenta->execute([':id' => $idVenta]);
    } else {
        $stmtVenta = $pdo->prepare("SELECT * FROM ventas WHERE numero_venta = :num LIMIT 1");
        $stmtVenta->execute([':num' => $numVenta]);
    }
    
    $venta = $stmtVenta->fetch(PDO::FETCH_ASSOC);

    if (!$venta) {
        die("Error: La venta solicitada no existe o ha sido eliminada.");
    }

    $idVentaReal = $venta['id'];

    // 2. Consultar artículos vendidos
    $stmtDetalle = $pdo->prepare("
        SELECT vd.*, p.nombre AS nombre_producto, p.codigo 
        FROM ventas_detalle vd 
        JOIN productos p ON p.id = vd.id_producto 
        WHERE vd.id_venta = :id_venta
    ");
    $stmtDetalle->execute([':id_venta' => $idVentaReal]);
    $detalles = $stmtDetalle->fetchAll(PDO::FETCH_ASSOC);

    // 3. Consultar datos de la empresa / contacto
    $stmtConfig = $pdo->query("SELECT * FROM configuracion_contacto LIMIT 1");
    $config = $stmtConfig ? $stmtConfig->fetch(PDO::FETCH_ASSOC) : null;

    $nombreTienda = $config['nombre_tienda'] ?? 'ARTÍCULOS RELIGIOSOS GETSEMANÍ';
    $direccion = $config['direccion'] ?? 'Cra. 20A #50-66 · Álamos Norte';
    $ciudad = $config['barrio_ciudad'] ?? 'Neiva, Huila';
    $telefono = $config['telefono'] ?? '+57 322 734 6876';
    $cajero = $_SESSION['nombre_admin'] ?? 'Mariela Cuellar';

} catch (PDOException $e) {
    die("Error al consultar el ticket: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Ticket de Venta - <?= htmlspecialchars($venta['numero_venta']) ?></title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
  <style>
    /* RESET & ESTILOS DE PANTALLA */
    * {
      box-sizing: border-box;
      margin: 0;
      padding: 0;
    }
    body {
      background-color: #f1f5f9;
      font-family: 'Consolas', 'Courier New', Courier, monospace;
      font-size: 11.5px;
      color: #000;
      display: flex;
      flex-direction: column;
      align-items: center;
      padding: 20px 10px;
    }

    /* BARRA DE HERRAMIENTAS EN PANTALLA */
    .toolbar {
      width: 320px;
      margin-bottom: 15px;
      display: flex;
      gap: 10px;
      justify-content: center;
    }
    .btn-action {
      padding: 8px 14px;
      font-size: 12px;
      font-weight: bold;
      border: none;
      border-radius: 6px;
      cursor: pointer;
      display: flex;
      align-items: center;
      gap: 6px;
      transition: all 0.2s ease;
    }
    .btn-print {
      background-color: #198754;
      color: #ffffff;
      flex: 1;
    }
    .btn-print:hover {
      background-color: #157347;
    }
    .btn-close {
      background-color: #64748b;
      color: #ffffff;
    }
    .btn-close:hover {
      background-color: #475569;
    }

    /* CONTENEDOR TÉRMICO (BOBINA 80 MM) */
    .ticket-container {
      width: 80mm;
      max-width: 320px;
      background: #ffffff;
      padding: 14px 12px;
      box-shadow: 0 4px 15px rgba(0, 0, 0, 0.15);
      border-radius: 4px;
    }
    .center {
      text-align: center;
    }
    .right {
      text-align: right;
    }
    .left {
      text-align: left;
    }
    .bold {
      font-weight: bold;
    }
    .line {
      border-bottom: 1px dashed #000000;
      margin: 8px 0;
    }
    .line-double {
      border-bottom: 2px solid #000000;
      margin: 8px 0;
    }

    /* TABLA DE ARTÍCULOS */
    table.items-table {
      width: 100%;
      border-collapse: collapse;
      font-size: 11px;
      margin: 4px 0;
    }
    table.items-table th {
      padding: 4px 0;
      border-bottom: 1px solid #000;
      font-weight: bold;
    }
    table.items-table td {
      padding: 3px 0;
      vertical-align: top;
    }

    /* TABLA DE TOTALES */
    table.totals-table {
      width: 100%;
      border-collapse: collapse;
      font-size: 11px;
    }
    table.totals-table td {
      padding: 2px 0;
    }

    .badge-estado {
      display: inline-block;
      padding: 2px 6px;
      font-size: 10px;
      font-weight: bold;
      border-radius: 3px;
      text-transform: uppercase;
    }
    .badge-anulado {
      background-color: #fee2e2;
      color: #b91c1c;
      border: 1px solid #ef4444;
    }

    /* REGLAS DE IMPRESIÓN OFICIAL POS */
    @media print {
      @page {
        margin: 0;
        size: 80mm auto;
      }
      html, body {
        background: #ffffff !important;
        padding: 0 !important;
        margin: 0 !important;
        width: 100% !important;
      }
      .no-print {
        display: none !important;
      }
      .ticket-container {
        width: 100% !important;
        max-width: 80mm !important;
        box-shadow: none !important;
        border-radius: 0 !important;
        padding: 6mm 4mm !important;
      }
    }
  </style>
</head>
<body>

  <!-- BARRA DE ACCIÓN SUPERIOR (SOLO EN PANTALLA) -->
  <div class="toolbar no-print">
    <button class="btn-action btn-print" onclick="window.print()">
      <i class="fa-solid fa-print"></i> Imprimir Ticket (Ctrl + P)
    </button>
    <button class="btn-action btn-close" onclick="window.close()">
      <i class="fa-solid fa-xmark"></i> Cerrar
    </button>
  </div>

  <!-- COMPROBANTE TÉRMICO -->
  <div class="ticket-container">
    
    <!-- ENCABEZADO DE LA EMPRESA -->
    <div class="center bold" style="font-size: 13px; letter-spacing: 0.5px;">
      <?= htmlspecialchars($nombreTienda) ?>
    </div>
    <div class="center" style="font-size: 10.5px; margin-top: 2px;">
      NIT: 1075254890-4
    </div>
    <div class="center" style="font-size: 10.5px;">
      <?= htmlspecialchars($direccion) ?>
    </div>
    <div class="center" style="font-size: 10.5px;">
      <?= htmlspecialchars($ciudad) ?>
    </div>
    <div class="center" style="font-size: 10.5px;">
      Tel: <?= htmlspecialchars($telefono) ?>
    </div>

    <div class="line"></div>

    <!-- DATOS DE LA VENTA -->
    <table class="totals-table">
      <tr>
        <td><strong>TICKET DE VENTA:</strong></td>
        <td class="right bold">#<?= htmlspecialchars($venta['numero_venta']) ?></td>
      </tr>
      <tr>
        <td><strong>FECHA / HORA:</strong></td>
        <td class="right"><?= date('d/m/Y H:i:s', strtotime($venta['created_at'])) ?></td>
      </tr>
      <tr>
        <td><strong>CAJERO:</strong></td>
        <td class="right"><?= htmlspecialchars($cajero) ?></td>
      </tr>
      <?php if ($venta['estado'] === 'Anulado'): ?>
      <tr>
        <td><strong>ESTADO:</strong></td>
        <td class="right"><span class="badge-estado badge-anulado">ANULADO</span></td>
      </tr>
      <?php endif; ?>
    </table>

    <div class="line"></div>

    <!-- DETALLE DE ARTÍCULOS -->
    <table class="items-table">
      <thead>
        <tr>
          <th class="left" style="width: 60%;">CANT/ARTÍCULO</th>
          <th class="right" style="width: 40%;">SUBTOTAL</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($detalles as $item): ?>
        <tr>
          <td class="left">
            <?= intval($item['cantidad']) ?>x <?= htmlspecialchars($item['nombre_producto']) ?>
            <div style="font-size: 9.5px; color: #475569;">
              @ $<?= number_format($item['precio_unitario'], 0, ',', '.') ?> COP
            </div>
          </td>
          <td class="right bold">
            $<?= number_format($item['subtotal'], 0, ',', '.') ?>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>

    <div class="line"></div>

    <!-- TOTALES Y LIQUIDACIÓN -->
    <table class="totals-table">
      <tr>
        <td class="bold">SUBTOTAL:</td>
        <td class="right">$<?= number_format($venta['subtotal'], 0, ',', '.') ?></td>
      </tr>
      <tr>
        <td class="bold">IVA (0% Exento):</td>
        <td class="right">$0</td>
      </tr>
      <tr style="font-size: 13.5px;">
        <td class="bold" style="padding: 4px 0;">TOTAL A PAGAR:</td>
        <td class="right bold" style="padding: 4px 0;">$<?= number_format($venta['total'], 0, ',', '.') ?> COP</td>
      </tr>
      <tr style="border-top: 1px dotted #000;">
        <td style="padding-top: 4px;">MÉTODO DE PAGO:</td>
        <td class="right" style="padding-top: 4px;"><?= htmlspecialchars($venta['metodo_pago']) ?></td>
      </tr>
      <tr>
        <td>EFECTIVO RECIBIDO:</td>
        <td class="right">$<?= number_format($venta['dinero_recibido'], 0, ',', '.') ?></td>
      </tr>
      <tr class="bold">
        <td>SU CAMBIO:</td>
        <td class="right">$<?= number_format($venta['cambio'], 0, ',', '.') ?> COP</td>
      </tr>
    </table>

    <?php if (!empty($venta['observaciones'])): ?>
    <div class="line"></div>
    <div style="font-size: 10px;">
      <strong>Obs:</strong> <?= htmlspecialchars($venta['observaciones']) ?>
    </div>
    <?php endif; ?>

    <div class="line"></div>

    <!-- MENSAJE DEVOCIONAL DE DESPEDIDA -->
    <div class="center" style="font-style: italic; margin-top: 6px; line-height: 1.4;">
      ¡Gracias por su compra!<br>
      Que Dios y la Santísima Virgen bendigan su hogar.
    </div>

    <div class="center" style="font-size: 9px; color: #64748b; margin-top: 8px;">
      Sistema POS Getsemaní · Impreso el <?= date('d/m/Y H:i') ?>
    </div>

  </div>

  <script>
    // Si viene el parámetro autoprint=1, abrir directamente el diálogo de impresión
    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.get('autoprint') === '1') {
      window.onload = function() {
        window.print();
      };
    }
  </script>
</body>
</html>
