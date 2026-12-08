-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Servidor: sql112.infinityfree.com
-- Tiempo de generación: 08-12-2026 a las 01:06:24
-- Versión del servidor: 11.8.10-MariaDB
-- Versión de PHP: 8.4.28

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de datos: `if0_42815929_solartesoco`
--

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `alertas`
--

CREATE TABLE `alertas` (
  `id` int(11) NOT NULL,
  `titulo` varchar(150) NOT NULL,
  `mensaje` text NOT NULL,
  `tipo` enum('info','warning','success','danger') DEFAULT 'info',
  `dirigido_a` enum('todos','productor') DEFAULT 'todos',
  `productor_id` int(11) DEFAULT NULL,
  `leido` tinyint(1) DEFAULT 0,
  `usuario_id` int(11) DEFAULT NULL,
  `solar_id` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Volcado de datos para la tabla `alertas`
--

INSERT INTO `alertas` (`id`, `titulo`, `mensaje`, `tipo`, `dirigido_a`, `productor_id`, `leido`, `usuario_id`, `solar_id`, `created_at`) VALUES
(3, 'bajo rendimiento', 'mejorar produccion', 'warning', 'todos', NULL, 0, NULL, 4, '2026-10-28 06:17:57'),
(4, 'bajo rendimiento', 'mejorar', 'info', 'todos', NULL, 0, NULL, 4, '2026-10-28 19:09:58');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `cultivos`
--

CREATE TABLE `cultivos` (
  `id` int(11) NOT NULL,
  `productor_id` int(11) DEFAULT NULL,
  `nombre` varchar(100) NOT NULL,
  `tipo` enum('hortaliza','frutal','grano','tubérculo','medicinal','ornamental','otros') DEFAULT 'otros',
  `ciclo` enum('corto','mediano','largo') DEFAULT 'mediano',
  `dias_cosecha` int(11) DEFAULT NULL,
  `descripcion` text DEFAULT NULL,
  `imagen` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Volcado de datos para la tabla `cultivos`
--

INSERT INTO `cultivos` (`id`, `productor_id`, `nombre`, `tipo`, `ciclo`, `dias_cosecha`, `descripcion`, `imagen`, `created_at`, `updated_at`) VALUES
(6, 6, 'maiz', 'hortaliza', 'corto', 120, '', NULL, '2026-10-14 20:41:21', '2026-10-14 20:41:21'),
(7, 6, 'cacao', 'hortaliza', 'corto', 200, 'chocolate', NULL, '2026-10-28 18:14:54', '2026-10-28 18:14:54'),
(9, 6, 'cebolla', 'hortaliza', 'corto', 100, '', NULL, '2026-10-28 18:53:25', '2026-10-28 18:53:25'),
(10, 6, 'carlos', 'hortaliza', 'corto', 345, 'n', NULL, '2026-10-28 18:59:53', '2026-10-28 18:59:53');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `produccion`
--

CREATE TABLE `produccion` (
  `id` int(11) NOT NULL,
  `solar_id` int(11) NOT NULL,
  `cultivo_id` int(11) NOT NULL,
  `fecha_siembra` date DEFAULT NULL,
  `fecha_cosecha` date DEFAULT NULL,
  `cantidad_sembrada` decimal(10,2) DEFAULT NULL,
  `cantidad_cosechada` decimal(10,2) DEFAULT NULL,
  `cantidad_consumo` decimal(10,2) DEFAULT NULL,
  `cantidad_venta` decimal(10,2) DEFAULT NULL,
  `cantidad_merma` decimal(10,2) DEFAULT NULL,
  `precio_venta` decimal(10,2) DEFAULT NULL,
  `ingreso_total` decimal(10,2) DEFAULT NULL,
  `unidad_medida` enum('kg','lb','unidades','manojos','litros') DEFAULT 'kg',
  `rendimiento` decimal(10,2) DEFAULT NULL,
  `metodo_cultivo` enum('tradicional','agroecologico','mixto') DEFAULT 'tradicional',
  `observaciones` text DEFAULT NULL,
  `imagen` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Volcado de datos para la tabla `produccion`
--

INSERT INTO `produccion` (`id`, `solar_id`, `cultivo_id`, `fecha_siembra`, `fecha_cosecha`, `cantidad_sembrada`, `cantidad_cosechada`, `cantidad_consumo`, `cantidad_venta`, `cantidad_merma`, `precio_venta`, `ingreso_total`, `unidad_medida`, `rendimiento`, `metodo_cultivo`, `observaciones`, `imagen`, `created_at`, `updated_at`) VALUES
(4, 4, 6, '2025-08-01', '2026-08-01', 40.00, 35.00, 5.00, 10.00, 20.00, 12.00, 120.00, 'kg', 100.00, 'tradicional', '', NULL, '2026-10-14 21:17:30', '2026-10-14 21:17:30'),
(5, 7, 6, NULL, NULL, 20.00, 180.00, 34.00, 3.00, 3.00, 40.00, 120.00, 'kg', 450.00, 'agroecologico', 'ninguna', NULL, '2026-10-28 06:16:53', '2026-10-28 06:16:53'),
(6, 8, 7, '2026-02-12', '2026-03-30', 100.00, 300.00, 20.00, 280.00, 20.00, 60.00, 16800.00, 'kg', 93.75, 'tradicional', 'ninguna', NULL, '2026-10-28 18:18:10', '2026-10-28 18:18:10');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `productores`
--

CREATE TABLE `productores` (
  `id` int(11) NOT NULL,
  `usuario_id` int(11) DEFAULT NULL,
  `codigo` varchar(50) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `tipo_productor` enum('familiar','comunitario','particular') DEFAULT 'familiar',
  `antiguedad` int(11) DEFAULT NULL,
  `verificado` tinyint(1) DEFAULT 0,
  `activo` tinyint(1) DEFAULT 1,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Volcado de datos para la tabla `productores`
--

INSERT INTO `productores` (`id`, `usuario_id`, `codigo`, `email`, `tipo_productor`, `antiguedad`, `verificado`, `activo`, `created_at`, `updated_at`) VALUES
(6, 6, NULL, 'alvin@gmail.com', 'familiar', NULL, 0, 0, '2026-10-14 17:52:27', '2026-10-28 06:18:52'),
(8, NULL, NULL, 'pedro@gmail.com', 'comunitario', NULL, 1, 1, '2026-10-28 18:07:58', '2026-10-28 18:07:58'),
(10, 8, NULL, 'jassielalvin@gmail.com', 'familiar', NULL, 0, 1, '2026-12-02 07:00:29', '2026-12-02 07:00:29');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `solares`
--

CREATE TABLE `solares` (
  `id` int(11) NOT NULL,
  `productor_id` int(11) NOT NULL,
  `nombre` varchar(100) NOT NULL,
  `ubicacion` varchar(255) NOT NULL,
  `latitud` decimal(10,8) DEFAULT NULL,
  `longitud` decimal(11,8) DEFAULT NULL,
  `tamanio` decimal(10,2) DEFAULT NULL COMMENT 'Metros cuadrados',
  `tipo_terreno` enum('plano','ondulado','con pendiente') DEFAULT 'plano',
  `estado` enum('activo','inactivo','en recuperacion') DEFAULT 'activo',
  `observaciones` text DEFAULT NULL,
  `imagen` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Volcado de datos para la tabla `solares`
--

INSERT INTO `solares` (`id`, `productor_id`, `nombre`, `ubicacion`, `latitud`, `longitud`, `tamanio`, `tipo_terreno`, `estado`, `observaciones`, `imagen`, `created_at`, `updated_at`) VALUES
(4, 6, 'solar alvin', 'calle 39', 21.00000000, 89.00000000, 1300.00, 'plano', 'activo', 'ninguna', NULL, '2026-10-14 18:27:48', '2026-10-14 18:27:48'),
(7, 6, 'solar chan', 'calle 45', 20.00000000, -86.00000000, 1200.00, 'ondulado', 'activo', 'ninguna', NULL, '2026-10-28 06:15:57', '2026-10-28 06:15:57'),
(8, 6, 'solar pool', 'calle34 tesoco', 23.00000000, -67.00000000, 3000.00, 'plano', 'activo', 'ninguna', 'uploads/solares/solar_8_1793211656.jpg', '2026-10-28 18:09:20', '2026-10-28 18:20:56'),
(9, 6, 'VAL', 'TESOCO', 21.00000000, 23.00000000, 100.00, 'plano', 'activo', '', NULL, '2026-12-07 08:12:01', '2026-12-07 08:12:01');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `usuarios`
--

CREATE TABLE `usuarios` (
  `id` int(11) NOT NULL,
  `nombre_usuario` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `nombre_completo` varchar(150) NOT NULL,
  `rol` enum('admin','productor') DEFAULT 'productor',
  `es_super` tinyint(1) DEFAULT 0,
  `activo` tinyint(1) DEFAULT 1,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Volcado de datos para la tabla `usuarios`
--

INSERT INTO `usuarios` (`id`, `nombre_usuario`, `email`, `password`, `nombre_completo`, `rol`, `es_super`, `activo`, `created_at`, `updated_at`) VALUES
(6, 'alvin', 'alvin@gmail.com', '$2y$12$0eL7G55bnJf.h9QMhVwPIeiPw.XMNA3hE0OSaLkdVvZ8ARwv6m0YK', 'Alvin Maglah Ek', 'productor', 0, 1, '2026-10-14 17:52:27', '2026-10-28 16:19:55'),
(7, 'carlos', 'carlos@gmail.com', '$2y$12$HvB8a6ypq41IoY7Cf5ZYu.zBd2cGGDWbaoQRM3jiHZS8.1/O6IdiC', 'carlos martinez', 'productor', 0, 1, '2026-10-14 18:43:12', '2026-11-10 01:47:41'),
(8, 'acziwos', 'jassielalvin@gmail.com', '$2y$12$D6UvwO/9ePi85jok0FDWx.1Zgs58IGTDbdKGME0haqSino46C262m', 'alvin chan', 'productor', 0, 1, '2026-12-02 07:00:29', '2026-12-02 07:00:29'),
(9, '', 'admin@gmail.com', '$2y$12$MOItbVbDvGt1OLGD.RKynuLYF08nT3nLHbXLXi8WfDapnE.TMlLqi', 'admin', 'admin', 0, 1, '2026-12-02 07:09:29', '2026-12-02 07:09:29');

--
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `alertas`
--
ALTER TABLE `alertas`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_alertas_usuario` (`usuario_id`),
  ADD KEY `fk_alertas_solar` (`solar_id`),
  ADD KEY `fk_alertas_productor` (`productor_id`);

--
-- Indices de la tabla `cultivos`
--
ALTER TABLE `cultivos`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_cultivos_productor` (`productor_id`);

--
-- Indices de la tabla `produccion`
--
ALTER TABLE `produccion`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_produccion_solar` (`solar_id`),
  ADD KEY `fk_produccion_cultivo` (`cultivo_id`);

--
-- Indices de la tabla `productores`
--
ALTER TABLE `productores`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `codigo` (`codigo`),
  ADD KEY `fk_productores_usuario` (`usuario_id`);

--
-- Indices de la tabla `solares`
--
ALTER TABLE `solares`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_solares_productor` (`productor_id`);

--
-- Indices de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `nombre_usuario` (`nombre_usuario`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `alertas`
--
ALTER TABLE `alertas`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT de la tabla `cultivos`
--
ALTER TABLE `cultivos`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT de la tabla `produccion`
--
ALTER TABLE `produccion`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT de la tabla `productores`
--
ALTER TABLE `productores`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT de la tabla `solares`
--
ALTER TABLE `solares`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- Restricciones para tablas volcadas
--

--
-- Filtros para la tabla `alertas`
--
ALTER TABLE `alertas`
  ADD CONSTRAINT `fk_alertas_productor` FOREIGN KEY (`productor_id`) REFERENCES `productores` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_alertas_solar` FOREIGN KEY (`solar_id`) REFERENCES `solares` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_alertas_usuario` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Filtros para la tabla `cultivos`
--
ALTER TABLE `cultivos`
  ADD CONSTRAINT `fk_cultivos_productor` FOREIGN KEY (`productor_id`) REFERENCES `productores` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Filtros para la tabla `produccion`
--
ALTER TABLE `produccion`
  ADD CONSTRAINT `fk_produccion_cultivo` FOREIGN KEY (`cultivo_id`) REFERENCES `cultivos` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_produccion_solar` FOREIGN KEY (`solar_id`) REFERENCES `solares` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Filtros para la tabla `productores`
--
ALTER TABLE `productores`
  ADD CONSTRAINT `fk_productores_usuario` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Filtros para la tabla `solares`
--
ALTER TABLE `solares`
  ADD CONSTRAINT `fk_solares_productor` FOREIGN KEY (`productor_id`) REFERENCES `productores` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
