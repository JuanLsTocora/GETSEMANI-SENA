-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Servidor: 127.0.0.1
-- Tiempo de generación: 19-07-2026 a las 04:59:56
-- Versión del servidor: 10.4.32-MariaDB
-- Versión de PHP: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de datos: `getsemani_pos`
--

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `administrador`
--

CREATE TABLE `administrador` (
  `id` int(11) NOT NULL,
  `nombre` varchar(100) NOT NULL,
  `usuario` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `administrador`
--

INSERT INTO `administrador` (`id`, `nombre`, `usuario`, `password`, `created_at`, `updated_at`) VALUES
(1, 'Mariela Cuellar', 'Mariela', '$2y$10$yCe4Zsse8UXRbBNbZ9uHDeEqf2GzEvRVGkqVKylSZKXwMurKw2riW', '2026-07-07 13:26:13', '2026-07-18 22:28:49');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `categorias`
--

CREATE TABLE `categorias` (
  `id` int(11) NOT NULL,
  `nombre` varchar(100) NOT NULL,
  `descripcion` text DEFAULT NULL,
  `estado` enum('Activo','Inactivo') DEFAULT 'Activo',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `categorias`
--

INSERT INTO `categorias` (`id`, `nombre`, `descripcion`, `estado`, `created_at`, `updated_at`) VALUES
(13, 'VELADORAS', '', 'Inactivo', '2026-07-19 02:23:39', '2026-07-19 02:58:24'),
(14, 'Novenas', '', 'Inactivo', '2026-07-19 02:27:56', '2026-07-19 02:58:22');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `configuracion`
--

CREATE TABLE `configuracion` (
  `id` int(11) NOT NULL,
  `nombre_empresa` varchar(100) NOT NULL,
  `logo` varchar(255) DEFAULT NULL,
  `direccion` varchar(255) DEFAULT NULL,
  `telefono` varchar(50) DEFAULT NULL,
  `correo` varchar(100) DEFAULT NULL,
  `moneda` varchar(10) DEFAULT 'COP'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `inventario_movimientos`
--

CREATE TABLE `inventario_movimientos` (
  `id` int(11) NOT NULL,
  `id_producto` int(11) NOT NULL,
  `tipo_movimiento` enum('Entrada','Salida','Ajuste') NOT NULL,
  `cantidad` int(11) NOT NULL,
  `stock_anterior` int(11) NOT NULL,
  `stock_nuevo` int(11) NOT NULL,
  `motivo` varchar(255) NOT NULL,
  `observaciones` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `inventario_movimientos`
--

INSERT INTO `inventario_movimientos` (`id`, `id_producto`, `tipo_movimiento`, `cantidad`, `stock_anterior`, `stock_nuevo`, `motivo`, `observaciones`, `created_at`) VALUES
(6, 8, 'Entrada', 25, 15, 40, 'Inventario', NULL, '2026-07-19 02:25:29'),
(7, 8, 'Salida', 3, 40, 37, 'Venta Realizada', 'Venta Nº VTA-2026071904370359', '2026-07-19 02:37:03'),
(8, 9, 'Salida', 2, 24, 22, 'Venta Realizada', 'Venta Nº VTA-2026071904370359', '2026-07-19 02:37:03'),
(9, 9, 'Salida', 4, 22, 18, 'Venta Realizada', 'Venta Nº VTA-2026071904562080', '2026-07-19 02:56:20'),
(10, 8, 'Salida', 4, 37, 33, 'Venta Realizada', 'Venta Nº VTA-2026071904562080', '2026-07-19 02:56:20'),
(11, 8, 'Salida', 2, 33, 31, 'Venta Realizada', 'Venta Nº VTA-2026071904564011', '2026-07-19 02:56:40'),
(12, 9, 'Salida', 4, 18, 14, 'Venta Realizada', 'Venta Nº VTA-2026071904564011', '2026-07-19 02:56:40'),
(13, 8, 'Entrada', 3, 31, 34, 'Venta Anulada', 'Reintegro automático por anulación de Folio #VTA-2026071904370359', '2026-07-19 02:57:50'),
(14, 9, 'Entrada', 2, 14, 16, 'Venta Anulada', 'Reintegro automático por anulación de Folio #VTA-2026071904370359', '2026-07-19 02:57:50'),
(15, 9, 'Entrada', 4, 16, 20, 'Venta Anulada', 'Reintegro automático por anulación de Folio #VTA-2026071904562080', '2026-07-19 02:57:53'),
(16, 8, 'Entrada', 4, 34, 38, 'Venta Anulada', 'Reintegro automático por anulación de Folio #VTA-2026071904562080', '2026-07-19 02:57:53'),
(17, 8, 'Entrada', 2, 38, 40, 'Venta Anulada', 'Reintegro automático por anulación de Folio #VTA-2026071904564011', '2026-07-19 02:57:56'),
(18, 9, 'Entrada', 4, 20, 24, 'Venta Anulada', 'Reintegro automático por anulación de Folio #VTA-2026071904564011', '2026-07-19 02:57:56');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `logs`
--

CREATE TABLE `logs` (
  `id` int(11) NOT NULL,
  `id_administrador` int(11) NOT NULL,
  `accion` varchar(255) NOT NULL,
  `detalles` text DEFAULT NULL,
  `ip` varchar(45) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `logs`
--

INSERT INTO `logs` (`id`, `id_administrador`, `accion`, `detalles`, `ip`, `created_at`) VALUES
(1, 1, 'Inicio de sesión exitoso', NULL, '127.0.0.1', '2026-07-07 13:26:28'),
(2, 1, 'Cierre de sesión', NULL, '127.0.0.1', '2026-07-07 13:37:05'),
(3, 1, 'Inicio de sesión exitoso', NULL, '127.0.0.1', '2026-07-07 13:37:23'),
(4, 1, 'Cierre de sesión', NULL, '127.0.0.1', '2026-07-07 14:28:37'),
(5, 1, 'Inicio de sesión exitoso', NULL, '127.0.0.1', '2026-07-07 14:28:43'),
(6, 1, 'Cierre de sesión', NULL, '127.0.0.1', '2026-07-07 14:32:33'),
(7, 1, 'Inicio de sesión exitoso', NULL, '127.0.0.1', '2026-07-07 14:32:38'),
(8, 1, 'Inicio de sesión exitoso', NULL, '127.0.0.1', '2026-07-08 18:41:00'),
(9, 1, 'Inicio de sesión exitoso', NULL, '127.0.0.1', '2026-07-08 19:56:05'),
(10, 1, 'Inicio de sesión exitoso', NULL, '127.0.0.1', '2026-07-11 20:54:53'),
(11, 1, 'Cierre de sesión', NULL, '127.0.0.1', '2026-07-12 00:02:34'),
(12, 1, 'Inicio de sesión exitoso', NULL, '127.0.0.1', '2026-07-16 18:49:09'),
(13, 1, 'Inicio de sesión exitoso', NULL, '127.0.0.1', '2026-07-18 22:14:12'),
(14, 1, 'Cierre de sesión', NULL, '127.0.0.1', '2026-07-18 22:29:00'),
(15, 1, 'Inicio de sesión exitoso', NULL, '127.0.0.1', '2026-07-18 22:29:05'),
(16, 1, 'Inicio de sesión exitoso', NULL, '127.0.0.1', '2026-07-19 02:14:45'),
(17, 1, 'Cierre de sesión', NULL, '127.0.0.1', '2026-07-19 02:26:46'),
(18, 1, 'Inicio de sesión exitoso', NULL, '127.0.0.1', '2026-07-19 02:27:40'),
(19, 1, 'Cierre de sesión', NULL, '127.0.0.1', '2026-07-19 02:46:10'),
(20, 1, 'Inicio de sesión exitoso', NULL, '127.0.0.1', '2026-07-19 02:46:23');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `productos`
--

CREATE TABLE `productos` (
  `id` int(11) NOT NULL,
  `codigo` varchar(50) NOT NULL,
  `codigo_barras` varchar(100) DEFAULT NULL,
  `nombre` varchar(150) NOT NULL,
  `descripcion` text DEFAULT NULL,
  `id_categoria` int(11) NOT NULL,
  `costo` decimal(10,2) NOT NULL,
  `precio_venta` decimal(10,2) NOT NULL,
  `stock_actual` int(11) NOT NULL DEFAULT 0,
  `stock_minimo` int(11) NOT NULL DEFAULT 5,
  `imagen` varchar(255) DEFAULT NULL,
  `estado` enum('Activo','Inactivo') DEFAULT 'Activo',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `productos`
--

INSERT INTO `productos` (`id`, `codigo`, `codigo_barras`, `nombre`, `descripcion`, `id_categoria`, `costo`, `precio_venta`, `stock_actual`, `stock_minimo`, `imagen`, `estado`, `created_at`, `updated_at`) VALUES
(8, 'PRD-745329', NULL, 'Velon N11', 'N11', 13, 10000.00, 15000.00, 40, 5, 'uploads/productos/prod_6a5c357f7206d6.59139793.jpg', 'Inactivo', '2026-07-19 02:25:03', '2026-07-19 02:58:15'),
(9, 'PRD-389494', NULL, 'Novena San Jose Sencilla', '', 14, 1700.00, 3000.00, 24, 5, 'uploads/productos/prod_6a5c369b015651.03680875.jpg', 'Inactivo', '2026-07-19 02:29:47', '2026-07-19 02:58:18');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `ventas`
--

CREATE TABLE `ventas` (
  `id` int(11) NOT NULL,
  `numero_venta` varchar(50) NOT NULL,
  `subtotal` decimal(12,2) NOT NULL,
  `descuento` decimal(12,2) DEFAULT 0.00,
  `total` decimal(12,2) NOT NULL,
  `metodo_pago` enum('Efectivo','Nequi','DaviPlata') NOT NULL DEFAULT 'Efectivo',
  `dinero_recibido` decimal(12,2) NOT NULL,
  `cambio` decimal(12,2) NOT NULL,
  `observaciones` text DEFAULT NULL,
  `estado` enum('Activo','Anulado') DEFAULT 'Activo',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `ventas`
--

INSERT INTO `ventas` (`id`, `numero_venta`, `subtotal`, `descuento`, `total`, `metodo_pago`, `dinero_recibido`, `cambio`, `observaciones`, `estado`, `created_at`) VALUES
(5, 'VTA-2026071904370359', 51000.00, 0.00, 51000.00, 'Efectivo', 67500.00, 16500.00, NULL, 'Anulado', '2026-07-19 02:37:03'),
(6, 'VTA-2026071904562080', 72000.00, 0.00, 72000.00, 'Nequi', 72000.00, 0.00, NULL, 'Anulado', '2026-07-19 02:56:20'),
(7, 'VTA-2026071904564011', 42000.00, 0.00, 42000.00, 'Efectivo', 50000.00, 8000.00, NULL, 'Anulado', '2026-07-19 02:56:40');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `ventas_detalle`
--

CREATE TABLE `ventas_detalle` (
  `id` int(11) NOT NULL,
  `id_venta` int(11) NOT NULL,
  `id_producto` int(11) NOT NULL,
  `cantidad` int(11) NOT NULL,
  `precio_unitario` decimal(10,2) NOT NULL,
  `subtotal` decimal(12,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `ventas_detalle`
--

INSERT INTO `ventas_detalle` (`id`, `id_venta`, `id_producto`, `cantidad`, `precio_unitario`, `subtotal`) VALUES
(5, 5, 8, 3, 15000.00, 45000.00),
(6, 5, 9, 2, 3000.00, 6000.00),
(7, 6, 9, 4, 3000.00, 12000.00),
(8, 6, 8, 4, 15000.00, 60000.00),
(9, 7, 8, 2, 15000.00, 30000.00),
(10, 7, 9, 4, 3000.00, 12000.00);

--
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `administrador`
--
ALTER TABLE `administrador`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `usuario` (`usuario`);

--
-- Indices de la tabla `categorias`
--
ALTER TABLE `categorias`
  ADD PRIMARY KEY (`id`);

--
-- Indices de la tabla `configuracion`
--
ALTER TABLE `configuracion`
  ADD PRIMARY KEY (`id`);

--
-- Indices de la tabla `inventario_movimientos`
--
ALTER TABLE `inventario_movimientos`
  ADD PRIMARY KEY (`id`),
  ADD KEY `id_producto` (`id_producto`),
  ADD KEY `idx_movimiento_fecha` (`created_at`);

--
-- Indices de la tabla `logs`
--
ALTER TABLE `logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `id_administrador` (`id_administrador`);

--
-- Indices de la tabla `productos`
--
ALTER TABLE `productos`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `codigo` (`codigo`),
  ADD KEY `id_categoria` (`id_categoria`),
  ADD KEY `idx_producto_codigo` (`codigo`),
  ADD KEY `idx_producto_barras` (`codigo_barras`);

--
-- Indices de la tabla `ventas`
--
ALTER TABLE `ventas`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `numero_venta` (`numero_venta`),
  ADD KEY `idx_venta_numero` (`numero_venta`),
  ADD KEY `idx_venta_fecha` (`created_at`);

--
-- Indices de la tabla `ventas_detalle`
--
ALTER TABLE `ventas_detalle`
  ADD PRIMARY KEY (`id`),
  ADD KEY `id_venta` (`id_venta`),
  ADD KEY `id_producto` (`id_producto`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `administrador`
--
ALTER TABLE `administrador`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT de la tabla `categorias`
--
ALTER TABLE `categorias`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT de la tabla `configuracion`
--
ALTER TABLE `configuracion`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `inventario_movimientos`
--
ALTER TABLE `inventario_movimientos`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;

--
-- AUTO_INCREMENT de la tabla `logs`
--
ALTER TABLE `logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT de la tabla `productos`
--
ALTER TABLE `productos`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT de la tabla `ventas`
--
ALTER TABLE `ventas`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT de la tabla `ventas_detalle`
--
ALTER TABLE `ventas_detalle`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- Restricciones para tablas volcadas
--

--
-- Filtros para la tabla `inventario_movimientos`
--
ALTER TABLE `inventario_movimientos`
  ADD CONSTRAINT `inventario_movimientos_ibfk_1` FOREIGN KEY (`id_producto`) REFERENCES `productos` (`id`);

--
-- Filtros para la tabla `logs`
--
ALTER TABLE `logs`
  ADD CONSTRAINT `logs_ibfk_1` FOREIGN KEY (`id_administrador`) REFERENCES `administrador` (`id`);

--
-- Filtros para la tabla `productos`
--
ALTER TABLE `productos`
  ADD CONSTRAINT `productos_ibfk_1` FOREIGN KEY (`id_categoria`) REFERENCES `categorias` (`id`);

--
-- Filtros para la tabla `ventas_detalle`
--
ALTER TABLE `ventas_detalle`
  ADD CONSTRAINT `ventas_detalle_ibfk_1` FOREIGN KEY (`id_venta`) REFERENCES `ventas` (`id`),
  ADD CONSTRAINT `ventas_detalle_ibfk_2` FOREIGN KEY (`id_producto`) REFERENCES `productos` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
