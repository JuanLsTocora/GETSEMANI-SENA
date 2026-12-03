Manual de Usuario — Sistema POS GETSEMANÍ
Este manual te guiará paso a paso para operar las funciones principales de tu sistema de Punto de Venta (POS) en tu entorno de desarrollo.

1. Terminal Punto de Venta (POS)
La pantalla principal para facturar y atender a los clientes en tiempo real.

🛒 Cómo Registrar una Venta:
Buscar el artículo: En la columna izquierda, haz clic en la barra de Búsqueda de Productos y escribe el nombre o el ID del artículo. El sistema filtrará las coincidencias automáticamente.

Agregar al Carrito: Revisa la tarjeta de stock disponible. Si hay existencias, presiona el botón + (Agregar). El producto se cargará de inmediato en la lista del lado derecho.

Modificar Cantidades: En el carrito de compras, puedes usar los botones + o - para ajustar las unidades de un artículo. Si intentas exceder el stock físico real, el sistema bloqueará la acción con una alerta de advertencia.

Procesar el Pago:

Selecciona el Método de Pago (Efectivo, Nequi o DaviPlata).

En el campo Efectivo Recibido, ingresa el monto entregado por el cliente. Si el dinero es insuficiente, el botón de cobro permanecerá bloqueado.

Si el monto es correcto, el sistema calculará Su Cambio en color verde.

Finalizar: Haz clic en el botón Finalizar Venta (Cobrar) y confirma. La pantalla se limpiará automáticamente para la siguiente transacción.

2. Módulo de Inventario
Espacio dedicado al control, abastecimiento y auditoría del stock físico disponible.

📦 Gestión de Movimientos:
Registrar una Entrada (Abastecimiento): Haz clic en el botón Entrada. Selecciona el producto, introduce la cantidad que ingresa a la tienda y añade un motivo detallado (ej. "Compra a proveedor"). Al guardar, el inventario general aumentará automáticamente.

Registrar una Salida (Mermas o Pérdidas): Haz clic en Salida. Selecciona el producto e indica las unidades que se retiran. Añade la justificación obligatoria (ej. "Producto roto o dañado"). Nota: El sistema no permite registrar salidas superiores al stock actual para evitar saldos negativos.

Ajuste de Stock (Auditoría): Si realizas un conteo físico en estanterías y los números no cuadran con el sistema, presiona Ajuste. Selecciona el producto e ingresa la cantidad real exacta que tienes en la mano. El backend calculará de forma automática la diferencia matemática y corregirá el inventario.

3. Historial de Ventas
El registro cronológico de todas las transacciones comerciales procesadas.

🔍 Consultas y Corrección de Errores:
Filtros Avanzados: Utiliza los campos de fecha "Desde" y "Hasta" en el panel superior y presiona Filtrar Ventas para auditar un día o periodo específico.

Inspeccionar un Ticket: En la tabla de registros, localiza la venta y presiona el botón con el icono de ojo (Ver Detalle). Se desplegará un modal emergente con el desglose exacto de los artículos comprados, precios cobrados y el total definitivo.

Anular una Venta: Si se cometió un error en el cobro:

Identifica la factura (debe tener un badge verde de estado Activo).

Presiona el botón rojo de Anular (icono prohibido).

Confirma la acción en la alerta emergente.

Efecto automático: La venta cambiará a estado Anulado (badge rojo), el botón se deshabilitará permanentemente, los productos vendidos se reintegrarán al stock de forma inmediata y se generará una alerta de entrada en el historial de inventario bajo el concepto de "Venta Anulada".

4. Dashboard — Resumen General
El centro de control visual e inteligencia del negocio.

Al iniciar sesión o hacer clic en la sección Dashboard, el sistema recopila y resume de forma instantánea el estado comercial de la tienda:

Tarjetas de KPI: Monitorea en tiempo real los ingresos monetarios del día actual, el volumen de transacciones ejecutadas y el número global de productos en catálogo.

Alertas de Inventario: Si un artículo llega a un nivel crítico (5 unidades o menos), se listará en la sección inferior indicando la etiqueta de "Reabastecer". Si todo se encuentra en orden, verás un indicador verde de "¡Inventario Saludable!".

Gráficas Estadísticas: Evalúa visualmente la dinámica de ingresos económicos de la última semana y analiza el gráfico circular para conocer el Top 5 de Productos Más Vendidos de tu establecimiento. (Las ventas anuladas se excluyen automáticamente para evitar gráficos alterados).

Desarrollado por Juan Luis Tocora — Técnico en Desarrollo de Software.
