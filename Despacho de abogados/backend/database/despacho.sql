-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Servidor: 127.0.0.1
-- Tiempo de generación: 25-03-2026 a las 15:02:22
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
-- Base de datos: `despacho`
--

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `abogados`
--

CREATE TABLE `abogados` (
  `id_abogado` int(11) NOT NULL,
  `especialidad` varchar(100) DEFAULT NULL,
  `experiencia_anos` int(11) DEFAULT 0,
  `perfil_profesional` text DEFAULT NULL,
  `esta_disponible` tinyint(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `abogados`
--

INSERT INTO `abogados` (`id_abogado`, `especialidad`, `experiencia_anos`, `perfil_profesional`, `esta_disponible`) VALUES
(2, 'Derecho Civil', 10, 'Experto en litigio civil, contratos y resolución de conflictos comerciales.', 1),
(3, 'Derecho Familiar', 8, 'Especialista en mediación, divorcios y custodia de menores.', 1),
(4, 'Derecho Laboral', 12, 'Experto en demandas laborales y negociaciones sindicales.', 1),
(5, 'Derecho Penal', 15, 'Defensa criminal y asesoría en procesos penales complejos.', 1),
(6, 'Derecho Administrativo', 7, 'Especialista en trámites administrativos y gestión pública.', 1);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `abogado_producto`
--

CREATE TABLE `abogado_producto` (
  `id_abogado` int(11) NOT NULL,
  `id_producto` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `abogado_producto`
--

INSERT INTO `abogado_producto` (`id_abogado`, `id_producto`) VALUES
(2, 1),
(2, 2),
(2, 3),
(2, 4),
(2, 5),
(2, 17),
(3, 2),
(3, 6),
(3, 7),
(3, 8),
(3, 18),
(4, 9),
(4, 10),
(4, 11),
(4, 19),
(5, 12),
(5, 13),
(6, 14),
(6, 15),
(6, 16);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `carritos`
--

CREATE TABLE `carritos` (
  `id_carrito` int(11) NOT NULL,
  `id_cliente` int(11) NOT NULL,
  `id_abogado` int(11) NOT NULL,
  `total` decimal(10,2) DEFAULT 0.00,
  `item_count` int(11) DEFAULT 0,
  `fecha` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `carritos`
--

INSERT INTO `carritos` (`id_carrito`, `id_cliente`, `id_abogado`, `total`, `item_count`, `fecha`) VALUES
(21, 21, 3, 0.00, 0, '2026-03-11 14:53:07');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `carrito_detalle_producto`
--

CREATE TABLE `carrito_detalle_producto` (
  `id_carrito` int(11) NOT NULL,
  `id_producto` int(11) NOT NULL,
  `precio_unitario` decimal(10,2) DEFAULT NULL,
  `cantidad` int(11) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `carrito_detalle_producto`
--

INSERT INTO `carrito_detalle_producto` (`id_carrito`, `id_producto`, `precio_unitario`, `cantidad`) VALUES
(21, 18, 1200.00, 1);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `casos`
--

CREATE TABLE `casos` (
  `id_caso` int(11) NOT NULL,
  `id_venta` int(11) DEFAULT NULL,
  `titulo` varchar(200) DEFAULT NULL,
  `estado` enum('registrado','en_revision','en_proceso','esperando_documentos','completado') DEFAULT 'registrado',
  `fecha_inicio` date DEFAULT NULL,
  `ultima_actualizacion` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `casos`
--

INSERT INTO `casos` (`id_caso`, `id_venta`, `titulo`, `estado`, `fecha_inicio`, `ultima_actualizacion`) VALUES
(1, 1, 'Divorcio - Caso Cliente Test', 'registrado', '2026-02-25', '2026-02-26 00:37:46');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `clientes`
--

CREATE TABLE `clientes` (
  `id_cliente` int(11) NOT NULL,
  `direccion` varchar(100) DEFAULT NULL,
  `rfc` varchar(13) DEFAULT NULL,
  `saldo` decimal(12,2) DEFAULT 0.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `clientes`
--

INSERT INTO `clientes` (`id_cliente`, `direccion`, `rfc`, `saldo`) VALUES
(7, 'Av. Paseo de la Reforma 505, CDMX', 'XAXX010101000', 0.00),
(8, 'Calle Juárez 123, Mexicali', 'XAXX020202000', 0.00),
(9, 'Boulevard López Mateos 890, Guadalajara', 'XAXX030303000', 0.00),
(10, NULL, NULL, 100.00),
(11, 'Avenida Principal #123', 'EJPL800101ABC', 10000.00),
(12, NULL, NULL, 1234567.00),
(13, NULL, NULL, 1300.00),
(14, NULL, NULL, 234.00),
(15, NULL, NULL, 9999.00),
(16, NULL, NULL, 9999.00),
(17, NULL, NULL, 10000.00),
(18, NULL, NULL, 900.00),
(21, NULL, NULL, 10000.00),
(22, NULL, NULL, 7500.00);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `clientes_facturacion`
--

CREATE TABLE `clientes_facturacion` (
  `id_facturacion` int(11) NOT NULL,
  `id_usuario` int(11) NOT NULL,
  `rfc` varchar(20) DEFAULT NULL,
  `razon_social` varchar(200) DEFAULT NULL,
  `correo` varchar(150) DEFAULT NULL,
  `telefono` varchar(30) DEFAULT NULL,
  `calle` varchar(150) DEFAULT NULL,
  `numero_ext` varchar(20) DEFAULT NULL,
  `numero_int` varchar(20) DEFAULT NULL,
  `colonia` varchar(120) DEFAULT NULL,
  `municipio` varchar(120) DEFAULT NULL,
  `estado` varchar(120) DEFAULT NULL,
  `pais` varchar(100) DEFAULT NULL,
  `cp` varchar(10) DEFAULT NULL,
  `regimen` varchar(100) DEFAULT NULL,
  `uso_cfdi` varchar(10) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `clientes_facturacion`
--

INSERT INTO `clientes_facturacion` (`id_facturacion`, `id_usuario`, `rfc`, `razon_social`, `correo`, `telefono`, `calle`, `numero_ext`, `numero_int`, `colonia`, `municipio`, `estado`, `pais`, `cp`, `regimen`, `uso_cfdi`, `created_at`, `updated_at`) VALUES
(1, 7, 'XAXX010101000', 'Carlos Cliente Test', 'carlos.cliente@gmail.com', '5556666666', 'Av. Paseo de la Reforma', '505', '', 'Cuauhtémoc', 'Cuauhtémoc', 'CDMX', 'México', '06500', 'Régimen General', 'G03', '2026-02-25 18:37:46', '2026-02-25 18:37:46'),
(2, 8, 'XAXX020202000', 'María López Rodríguez', 'maria.lopez@outlook.com', '5557777777', 'Calle Juárez', '123', '', 'Centro', 'Mexicali', 'Baja California', 'México', '21000', 'Régimen General', 'G03', '2026-02-25 18:37:46', '2026-02-25 18:37:46'),
(3, 9, 'XAXX030303000', 'José García Martínez', 'jose.garcia@hotmail.com', '5558888888', 'Boulevard López Mateos', '890', '', 'Chapultepec', 'Guadalajara', 'Jalisco', 'México', '44100', 'Régimen General', 'G03', '2026-02-25 18:37:46', '2026-02-25 18:37:46');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `disponibilidad_horaria`
--

CREATE TABLE `disponibilidad_horaria` (
  `id_disponibilidad` int(11) NOT NULL,
  `id_abogado` int(11) DEFAULT NULL,
  `dia_semana` enum('Lunes','Martes','Miércoles','Jueves','Viernes','Sábado') DEFAULT NULL,
  `hora_inicio` time DEFAULT NULL,
  `hora_fin` time DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `disponibilidad_horaria`
--

INSERT INTO `disponibilidad_horaria` (`id_disponibilidad`, `id_abogado`, `dia_semana`, `hora_inicio`, `hora_fin`) VALUES
(1, 2, 'Lunes', '08:00:00', '17:00:00'),
(2, 2, 'Martes', '08:00:00', '17:00:00'),
(3, 2, 'Miércoles', '08:00:00', '17:00:00'),
(4, 2, 'Jueves', '08:00:00', '17:00:00'),
(5, 2, 'Viernes', '08:00:00', '15:00:00'),
(6, 3, 'Lunes', '09:00:00', '18:00:00'),
(7, 3, 'Martes', '09:00:00', '18:00:00'),
(8, 3, 'Miércoles', '09:00:00', '18:00:00'),
(9, 3, 'Jueves', '09:00:00', '18:00:00'),
(10, 3, 'Viernes', '09:00:00', '16:00:00'),
(11, 3, 'Sábado', '10:00:00', '14:00:00'),
(12, 4, 'Martes', '08:00:00', '17:00:00'),
(13, 4, 'Miércoles', '08:00:00', '17:00:00'),
(14, 4, 'Jueves', '08:00:00', '17:00:00'),
(15, 4, 'Viernes', '08:00:00', '15:00:00'),
(16, 5, 'Lunes', '10:00:00', '19:00:00'),
(17, 5, 'Martes', '10:00:00', '19:00:00'),
(18, 5, 'Miércoles', '10:00:00', '19:00:00'),
(19, 6, 'Lunes', '08:00:00', '17:00:00'),
(20, 6, 'Miércoles', '08:00:00', '17:00:00'),
(21, 6, 'Viernes', '08:00:00', '17:00:00');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `metodos_pago`
--

CREATE TABLE `metodos_pago` (
  `id_metodo_pago` int(11) NOT NULL,
  `nombre` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `metodos_pago`
--

INSERT INTO `metodos_pago` (`id_metodo_pago`, `nombre`) VALUES
(5, 'Efectivo en Ventanilla'),
(3, 'PayPal'),
(1, 'Tarjeta de Crédito'),
(2, 'Tarjeta de Débito'),
(4, 'Transferencia Bancaria');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `productos`
--

CREATE TABLE `productos` (
  `id_producto` int(11) NOT NULL,
  `sku` varchar(60) DEFAULT NULL,
  `nombre` varchar(150) NOT NULL,
  `categoria` varchar(100) DEFAULT NULL,
  `descripcion` text DEFAULT NULL,
  `precio` decimal(10,2) NOT NULL,
  `stock` int(11) NOT NULL DEFAULT 0,
  `activo` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `productos`
--

INSERT INTO `productos` (`id_producto`, `sku`, `nombre`, `categoria`, `descripcion`, `precio`, `stock`, `activo`, `created_at`) VALUES
(1, 'SRV-001', 'Divorcio Express', 'Servicios Civiles', 'Trámite rápido de disolución vincular sin contestación', 5000.00, 100, 1, '2026-02-26 00:37:46'),
(2, 'SRV-002', 'Asesoría Civil', 'Servicios Civiles', 'Consulta de 1 hora sobre temas civiles, laborales y mercantiles', 800.00, 100, 1, '2026-02-26 00:37:46'),
(3, 'SRV-003', 'Redacción de Contratos', 'Servicios Civiles', 'Redacción, revisión y asesoría en contratos mercantiles', 2500.00, 49, 1, '2026-02-26 00:37:46'),
(4, 'SRV-004', 'Herencia y Sucesión', 'Servicios Civiles', 'Asesoría completa en procesos de herencia', 6000.00, 30, 1, '2026-02-26 00:37:46'),
(5, 'SRV-005', 'Mediación de Conflictos', 'Servicios Civiles', 'Sesiones de mediación para resolver disputas', 1500.00, 50, 1, '2026-02-26 00:37:46'),
(6, 'SRV-006', 'Custodia de Menores', 'Servicios Familiares', 'Representación legal en procesos de custodia', 4500.00, 40, 1, '2026-02-26 00:37:46'),
(7, 'SRV-007', 'Pensión Alimenticia', 'Servicios Familiares', 'Trámite de fijación o modificación de pensión alimenticia', 3500.00, 45, 1, '2026-02-26 00:37:46'),
(8, 'SRV-008', 'Separación de Bienes', 'Servicios Familiares', 'Asesoría y trámite de separación de bienes matrimoniales', 3000.00, 35, 1, '2026-02-26 00:37:46'),
(9, 'SRV-009', 'Demanda Laboral', 'Servicios Laborales', 'Representación en demandas laborales ante JLCA', 5500.00, 25, 1, '2026-02-26 00:37:46'),
(10, 'SRV-010', 'Liquidación por Despido', 'Servicios Laborales', 'Cálculo y gestión de liquidaciones laborales', 2000.00, 60, 1, '2026-02-26 00:37:46'),
(11, 'SRV-011', 'Contrato Laboral', 'Servicios Laborales', 'Redacción y revisión de contratos laborales', 1200.00, 70, 1, '2026-02-26 00:37:46'),
(12, 'SRV-012', 'Defensa Penal', 'Servicios Penales', 'Defensa integral en procesos penales', 8000.00, 20, 1, '2026-02-26 00:37:46'),
(13, 'SRV-013', 'Amparo Penal', 'Servicios Penales', 'Presentación y seguimiento de juicio de amparo', 6500.00, 15, 1, '2026-02-26 00:37:46'),
(14, 'SRV-014', 'Trámite Vehicular', 'Servicios Administrativos', 'Gestión de placas, tenencia y documentos vehiculares', 1200.00, 80, 1, '2026-02-26 00:37:46'),
(15, 'SRV-015', 'Licencia de Conducir', 'Servicios Administrativos', 'Asesoría y gestión de licencia de conducir', 500.00, 100, 1, '2026-02-26 00:37:46'),
(16, 'SRV-016', 'Infonavit y Afiliaciones', 'Servicios Administrativos', 'Gestión de créditos Infonavit y afiliaciones', 2000.00, 40, 1, '2026-02-26 00:37:46'),
(17, 'TRM-001', 'Registro Civil', 'Trámites Civiles', 'Registro de nacimiento, matrimonio, defunción', 800.00, 100, 1, '2026-02-26 00:37:46'),
(18, 'TRM-002', 'Permiso de Construcción', 'Trámites Administrativos', 'Gestión de permisos de obra', 1200.00, 50, 1, '2026-02-26 00:37:46'),
(19, 'TRM-003', 'Patente', 'Trámites Administrativos', 'Solicitud de patente y propiedad intelectual', 2000.00, 30, 1, '2026-02-26 00:37:46');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `resenas`
--

CREATE TABLE `resenas` (
  `id_resena` int(11) NOT NULL,
  `id_caso` int(11) DEFAULT NULL,
  `id_cliente` int(11) DEFAULT NULL,
  `id_abogado` int(11) DEFAULT NULL,
  `puntuacion` int(11) DEFAULT NULL CHECK (`puntuacion` between 1 and 5),
  `comentario` text DEFAULT NULL,
  `fecha` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `usuarios`
--

CREATE TABLE `usuarios` (
  `id_usuario` int(11) NOT NULL,
  `nombre` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `telefono` varchar(20) DEFAULT NULL,
  `rol` enum('abogado','cliente','admin') NOT NULL DEFAULT 'cliente',
  `saldo` decimal(12,2) NOT NULL DEFAULT 10000.00,
  `fecha_creacion` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `usuarios`
--

INSERT INTO `usuarios` (`id_usuario`, `nombre`, `email`, `password`, `telefono`, `rol`, `saldo`, `fecha_creacion`) VALUES
(1, 'Administrador Sistema', 'admin@despacho.com', '$2y$10$ilXi3bTwAZBmeJfDxRssXuNXF76A35StYTZZ8uML2luYvhwQ0mwLe', '5551234567', 'admin', 10000.00, '2026-02-26 00:37:46'),
(2, 'Lic. Juan Pérez Rodríguez', 'juan.perez@despacho.com', '$2y$10$ilXi3bTwAZBmeJfDxRssXuNXF76A35StYTZZ8uML2luYvhwQ0mwLe', '5551111111', 'abogado', 10000.00, '2026-02-26 00:37:46'),
(3, 'Lic. Ana María González López', 'ana.maria@despacho.com', '$2y$10$ilXi3bTwAZBmeJfDxRssXuNXF76A35StYTZZ8uML2luYvhwQ0mwLe', '5552222222', 'abogado', 10000.00, '2026-02-26 00:37:46'),
(4, 'Lic. Carlos Alberto Martínez', 'carlos.alberto@despacho.com', '$2y$10$ilXi3bTwAZBmeJfDxRssXuNXF76A35StYTZZ8uML2luYvhwQ0mwLe', '5553333333', 'abogado', 10000.00, '2026-02-26 00:37:46'),
(5, 'Lic. Patricia Sánchez Flores', 'patricia.sanchez@despacho.com', '$2y$10$ilXi3bTwAZBmeJfDxRssXuNXF76A35StYTZZ8uML2luYvhwQ0mwLe', '5554444444', 'abogado', 10000.00, '2026-02-26 00:37:46'),
(6, 'Lic. Roberto Díaz Velázquez', 'roberto.diaz@despacho.com', '$2y$10$ilXi3bTwAZBmeJfDxRssXuNXF76A35StYTZZ8uML2luYvhwQ0mwLe', '5555555555', 'abogado', 10000.00, '2026-02-26 00:37:46'),
(7, 'Carlos Cliente Test', 'carlos.cliente@gmail.com', '$2y$10$ilXi3bTwAZBmeJfDxRssXuNXF76A35StYTZZ8uML2luYvhwQ0mwLe', '5556666666', 'cliente', 10000.00, '2026-02-26 00:37:46'),
(8, 'María López Rodríguez', 'maria.lopez@outlook.com', '$2y$10$ilXi3bTwAZBmeJfDxRssXuNXF76A35StYTZZ8uML2luYvhwQ0mwLe', '5557777777', 'cliente', 10000.00, '2026-02-26 00:37:46'),
(9, 'José García Martínez', 'jose.garcia@hotmail.com', '$2y$10$ilXi3bTwAZBmeJfDxRssXuNXF76A35StYTZZ8uML2luYvhwQ0mwLe', '5558888888', 'cliente', 10000.00, '2026-02-26 00:37:46'),
(10, 'qwe', 'qwe@gmail.com', '$2y$10$0yp1ZNXz/8e.rK2pTC4Wn.qgbAwvJlUDjNFEKwxiRRvHnwPMO.xAe', '12345678790', 'cliente', 100.00, '2026-02-26 01:44:42'),
(11, 'Cliente Ejemplo', 'cliente@despacho.com', '$2y$10$AnmlXD1CkZvRdBdKMtyVYul0D7AZ2wM6k2qfzIx9pVoklZMkt8vZ.', '5555555555', 'cliente', 10000.00, '2026-02-26 02:43:29'),
(12, 'adwa', 'xsc@gmail.com', '$2y$10$bG3AT5LoeRfQtrT2loL6BuGC7aftGHeboIINC/AYfFK4MRRwHOGu6', '1234567890', 'cliente', 1234567.00, '2026-02-26 02:54:09'),
(13, 'qwerty', 'jok9@gmail.com', '$2y$10$8NP2auHNAbDtInC7nxC3TOgLmUT8crJcy/bTuLRpr7a9kNCBPfeN.', '1234567890', 'cliente', 1300.00, '2026-02-26 15:56:42'),
(14, 'hjdfbgi', 'iusrrfiu@gmail.com', '$2y$10$1pfezJAZ.E6vzpNa4Ypsd.VhcjqIZTtmwT2WiETzv.gqNzg.qLni2', '1234567890', 'cliente', 234.00, '2026-02-26 15:58:32'),
(15, 'lol', 'lol@example.com', '$2y$10$EHuAtTp2vtRd6nEMNb1UHurizcaRQ5ZFgKcPgQZ.mYOWPotDTL366', '12345678790', 'cliente', 9999.00, '2026-02-26 16:23:14'),
(16, 'pepe el pollo', 'pepe@example.com', '$2y$10$LHtKBRRpFxezoDGGYvAi8eQcYZNFsS.xUjoljIf1/nYk8sFfZD5ZG', '1234567890', 'cliente', 9999.00, '2026-02-26 16:29:52'),
(17, 'Maximo Decimo Meridio', 'Maximus@example.com', '$2y$10$fMC7wa92lwCTzUdDWr72V.TSUHx6k7J0fsU1ibQP/Qndz8EY50EYO', '1234567890', 'cliente', 10000.00, '2026-03-06 04:42:17'),
(18, 'Carlos', 'Carlitos@gmail.com', '$2y$10$NJXidqmcYbZoKWz0S2qXJ.WQuL5XGy9N9sMYGFRRVjTs3B.7VXZ4S', '1234567890', 'cliente', 900.00, '2026-03-06 04:45:13'),
(21, 'Yael', 'jokevil@gmail.com', '$2y$10$r06cLDtpBsIr2e4jtgHHYuPNaAHRAwyB5w8iUGCzXH89//sy7M8nG', '1234567890', 'cliente', 10000.00, '2026-03-10 15:39:08'),
(22, 'jok', 'jok12@gmail.com', '$2y$10$wuN..xTo.Epw5X4NzkCW.erlA0cGETE672pq3MhY0KXD5newGg/1G', '1478523690', 'cliente', 7500.00, '2026-03-24 16:05:16');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `ventas`
--

CREATE TABLE `ventas` (
  `id_venta` int(11) NOT NULL,
  `id_cliente` int(11) NOT NULL,
  `id_abogado` int(11) NOT NULL,
  `id_metodo_pago` int(11) NOT NULL,
  `total` decimal(10,2) DEFAULT 0.00,
  `pagado` tinyint(1) DEFAULT 0,
  `estatus` enum('CREADA','PROCESADA','CANCELADA') DEFAULT 'CREADA',
  `fecha` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `ventas`
--

INSERT INTO `ventas` (`id_venta`, `id_cliente`, `id_abogado`, `id_metodo_pago`, `total`, `pagado`, `estatus`, `fecha`) VALUES
(1, 7, 2, 1, 5000.00, 0, 'CREADA', '2026-02-26 00:37:46'),
(2, 12, 3, 1, 800.00, 0, 'CANCELADA', '2026-02-26 02:54:31'),
(3, 12, 3, 1, 2500.00, 0, 'CANCELADA', '2026-02-26 03:03:48'),
(4, 12, 5, 1, 6000.00, 0, 'CANCELADA', '2026-02-26 03:09:17'),
(5, 12, 2, 1, 43500.00, 0, 'CANCELADA', '2026-02-26 14:21:05'),
(6, 12, 4, 1, 9300.00, 0, 'CANCELADA', '2026-02-26 14:24:58'),
(7, 15, 3, 1, 9300.00, 0, 'CANCELADA', '2026-02-26 16:23:29'),
(8, 15, 3, 1, 3300.00, 0, 'CANCELADA', '2026-02-26 16:24:58'),
(9, 16, 2, 1, 7500.00, 0, 'CANCELADA', '2026-02-26 16:31:27'),
(10, 16, 3, 1, 800.00, 0, 'CANCELADA', '2026-02-26 16:34:56'),
(11, 16, 4, 1, 2500.00, 0, 'CANCELADA', '2026-02-26 16:35:32'),
(12, 16, 2, 1, 6000.00, 0, 'CANCELADA', '2026-02-26 16:36:25'),
(13, 16, 2, 1, 500.00, 0, 'CANCELADA', '2026-02-26 16:37:43'),
(14, 18, 3, 1, 500.00, 0, 'CANCELADA', '2026-03-06 04:54:59'),
(16, 21, 3, 1, 5000.00, 0, 'CANCELADA', '2026-03-11 14:27:13'),
(17, 21, 2, 1, 1200.00, 0, 'CANCELADA', '2026-03-11 14:28:45'),
(18, 21, 3, 1, 2000.00, 0, 'CANCELADA', '2026-03-11 14:39:00'),
(19, 21, 3, 1, 800.00, 0, 'CANCELADA', '2026-03-11 14:51:10'),
(20, 22, 2, 1, 2500.00, 0, 'CANCELADA', '2026-03-24 16:05:47'),
(21, 22, 2, 1, 2500.00, 0, 'CREADA', '2026-03-24 16:10:33');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `venta_detalle_producto`
--

CREATE TABLE `venta_detalle_producto` (
  `id_venta` int(11) NOT NULL,
  `id_producto` int(11) NOT NULL,
  `precio_unitario` decimal(10,2) DEFAULT NULL,
  `cantidad` int(11) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `venta_detalle_producto`
--

INSERT INTO `venta_detalle_producto` (`id_venta`, `id_producto`, `precio_unitario`, `cantidad`) VALUES
(1, 1, 5000.00, 1),
(2, 2, 800.00, 1),
(3, 3, 2500.00, 1),
(4, 4, 6000.00, 1),
(5, 1, 5000.00, 1),
(5, 2, 800.00, 1),
(5, 3, 2500.00, 1),
(5, 4, 6000.00, 1),
(5, 5, 1500.00, 1),
(5, 6, 4500.00, 1),
(5, 7, 3500.00, 1),
(5, 8, 3000.00, 1),
(5, 9, 5500.00, 1),
(5, 10, 2000.00, 1),
(5, 11, 1200.00, 1),
(5, 12, 8000.00, 1),
(6, 2, 800.00, 1),
(6, 3, 2500.00, 1),
(6, 4, 6000.00, 1),
(7, 2, 800.00, 1),
(7, 3, 2500.00, 1),
(7, 4, 6000.00, 1),
(8, 2, 800.00, 1),
(8, 3, 2500.00, 1),
(9, 1, 5000.00, 1),
(9, 3, 2500.00, 1),
(10, 2, 800.00, 1),
(11, 3, 2500.00, 1),
(12, 4, 6000.00, 1),
(13, 15, 500.00, 1),
(14, 15, 500.00, 1),
(16, 1, 5000.00, 1),
(17, 18, 1200.00, 1),
(18, 19, 2000.00, 1),
(19, 17, 800.00, 1),
(20, 3, 2500.00, 1),
(21, 3, 2500.00, 1);

--
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `abogados`
--
ALTER TABLE `abogados`
  ADD PRIMARY KEY (`id_abogado`),
  ADD KEY `especialidad` (`especialidad`),
  ADD KEY `esta_disponible` (`esta_disponible`);

--
-- Indices de la tabla `abogado_producto`
--
ALTER TABLE `abogado_producto`
  ADD PRIMARY KEY (`id_abogado`,`id_producto`),
  ADD KEY `id_producto` (`id_producto`);

--
-- Indices de la tabla `carritos`
--
ALTER TABLE `carritos`
  ADD PRIMARY KEY (`id_carrito`),
  ADD KEY `id_cliente` (`id_cliente`),
  ADD KEY `id_abogado` (`id_abogado`);

--
-- Indices de la tabla `carrito_detalle_producto`
--
ALTER TABLE `carrito_detalle_producto`
  ADD PRIMARY KEY (`id_carrito`,`id_producto`),
  ADD KEY `id_producto` (`id_producto`);

--
-- Indices de la tabla `casos`
--
ALTER TABLE `casos`
  ADD PRIMARY KEY (`id_caso`),
  ADD UNIQUE KEY `id_venta` (`id_venta`),
  ADD KEY `estado` (`estado`),
  ADD KEY `id_venta_2` (`id_venta`);

--
-- Indices de la tabla `clientes`
--
ALTER TABLE `clientes`
  ADD PRIMARY KEY (`id_cliente`);

--
-- Indices de la tabla `clientes_facturacion`
--
ALTER TABLE `clientes_facturacion`
  ADD PRIMARY KEY (`id_facturacion`),
  ADD UNIQUE KEY `id_usuario` (`id_usuario`),
  ADD KEY `rfc` (`rfc`),
  ADD KEY `razon_social` (`razon_social`);

--
-- Indices de la tabla `disponibilidad_horaria`
--
ALTER TABLE `disponibilidad_horaria`
  ADD PRIMARY KEY (`id_disponibilidad`),
  ADD KEY `id_abogado` (`id_abogado`);

--
-- Indices de la tabla `metodos_pago`
--
ALTER TABLE `metodos_pago`
  ADD PRIMARY KEY (`id_metodo_pago`),
  ADD UNIQUE KEY `nombre` (`nombre`);

--
-- Indices de la tabla `productos`
--
ALTER TABLE `productos`
  ADD PRIMARY KEY (`id_producto`),
  ADD UNIQUE KEY `sku` (`sku`),
  ADD KEY `categoria` (`categoria`),
  ADD KEY `nombre` (`nombre`),
  ADD KEY `activo` (`activo`);

--
-- Indices de la tabla `resenas`
--
ALTER TABLE `resenas`
  ADD PRIMARY KEY (`id_resena`),
  ADD UNIQUE KEY `id_caso` (`id_caso`),
  ADD KEY `id_cliente` (`id_cliente`),
  ADD KEY `id_abogado` (`id_abogado`),
  ADD KEY `puntuacion` (`puntuacion`);

--
-- Indices de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  ADD PRIMARY KEY (`id_usuario`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `email_2` (`email`),
  ADD KEY `rol` (`rol`);

--
-- Indices de la tabla `ventas`
--
ALTER TABLE `ventas`
  ADD PRIMARY KEY (`id_venta`),
  ADD KEY `id_metodo_pago` (`id_metodo_pago`),
  ADD KEY `id_cliente` (`id_cliente`),
  ADD KEY `id_abogado` (`id_abogado`),
  ADD KEY `estatus` (`estatus`),
  ADD KEY `fecha` (`fecha`);

--
-- Indices de la tabla `venta_detalle_producto`
--
ALTER TABLE `venta_detalle_producto`
  ADD PRIMARY KEY (`id_venta`,`id_producto`),
  ADD KEY `id_venta` (`id_venta`),
  ADD KEY `id_producto` (`id_producto`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `carritos`
--
ALTER TABLE `carritos`
  MODIFY `id_carrito` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=24;

--
-- AUTO_INCREMENT de la tabla `casos`
--
ALTER TABLE `casos`
  MODIFY `id_caso` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT de la tabla `clientes_facturacion`
--
ALTER TABLE `clientes_facturacion`
  MODIFY `id_facturacion` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT de la tabla `disponibilidad_horaria`
--
ALTER TABLE `disponibilidad_horaria`
  MODIFY `id_disponibilidad` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=22;

--
-- AUTO_INCREMENT de la tabla `metodos_pago`
--
ALTER TABLE `metodos_pago`
  MODIFY `id_metodo_pago` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT de la tabla `productos`
--
ALTER TABLE `productos`
  MODIFY `id_producto` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=20;

--
-- AUTO_INCREMENT de la tabla `resenas`
--
ALTER TABLE `resenas`
  MODIFY `id_resena` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  MODIFY `id_usuario` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=23;

--
-- AUTO_INCREMENT de la tabla `ventas`
--
ALTER TABLE `ventas`
  MODIFY `id_venta` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=22;

--
-- Restricciones para tablas volcadas
--

--
-- Filtros para la tabla `abogados`
--
ALTER TABLE `abogados`
  ADD CONSTRAINT `abogados_ibfk_1` FOREIGN KEY (`id_abogado`) REFERENCES `usuarios` (`id_usuario`) ON DELETE CASCADE;

--
-- Filtros para la tabla `abogado_producto`
--
ALTER TABLE `abogado_producto`
  ADD CONSTRAINT `abogado_producto_ibfk_1` FOREIGN KEY (`id_abogado`) REFERENCES `abogados` (`id_abogado`) ON DELETE CASCADE,
  ADD CONSTRAINT `abogado_producto_ibfk_2` FOREIGN KEY (`id_producto`) REFERENCES `productos` (`id_producto`) ON DELETE CASCADE;

--
-- Filtros para la tabla `carritos`
--
ALTER TABLE `carritos`
  ADD CONSTRAINT `carritos_ibfk_1` FOREIGN KEY (`id_cliente`) REFERENCES `clientes` (`id_cliente`) ON DELETE CASCADE,
  ADD CONSTRAINT `carritos_ibfk_2` FOREIGN KEY (`id_abogado`) REFERENCES `abogados` (`id_abogado`) ON DELETE CASCADE;

--
-- Filtros para la tabla `carrito_detalle_producto`
--
ALTER TABLE `carrito_detalle_producto`
  ADD CONSTRAINT `carrito_detalle_producto_ibfk_1` FOREIGN KEY (`id_carrito`) REFERENCES `carritos` (`id_carrito`) ON DELETE CASCADE,
  ADD CONSTRAINT `carrito_detalle_producto_ibfk_2` FOREIGN KEY (`id_producto`) REFERENCES `productos` (`id_producto`) ON DELETE CASCADE;

--
-- Filtros para la tabla `casos`
--
ALTER TABLE `casos`
  ADD CONSTRAINT `casos_ibfk_1` FOREIGN KEY (`id_venta`) REFERENCES `ventas` (`id_venta`) ON DELETE CASCADE;

--
-- Filtros para la tabla `clientes`
--
ALTER TABLE `clientes`
  ADD CONSTRAINT `clientes_ibfk_1` FOREIGN KEY (`id_cliente`) REFERENCES `usuarios` (`id_usuario`) ON DELETE CASCADE;

--
-- Filtros para la tabla `clientes_facturacion`
--
ALTER TABLE `clientes_facturacion`
  ADD CONSTRAINT `clientes_facturacion_ibfk_1` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id_usuario`) ON DELETE CASCADE;

--
-- Filtros para la tabla `disponibilidad_horaria`
--
ALTER TABLE `disponibilidad_horaria`
  ADD CONSTRAINT `disponibilidad_horaria_ibfk_1` FOREIGN KEY (`id_abogado`) REFERENCES `abogados` (`id_abogado`) ON DELETE CASCADE;

--
-- Filtros para la tabla `resenas`
--
ALTER TABLE `resenas`
  ADD CONSTRAINT `resenas_ibfk_1` FOREIGN KEY (`id_caso`) REFERENCES `casos` (`id_caso`) ON DELETE CASCADE,
  ADD CONSTRAINT `resenas_ibfk_2` FOREIGN KEY (`id_cliente`) REFERENCES `clientes` (`id_cliente`) ON DELETE CASCADE,
  ADD CONSTRAINT `resenas_ibfk_3` FOREIGN KEY (`id_abogado`) REFERENCES `abogados` (`id_abogado`) ON DELETE CASCADE;

--
-- Filtros para la tabla `ventas`
--
ALTER TABLE `ventas`
  ADD CONSTRAINT `ventas_ibfk_1` FOREIGN KEY (`id_cliente`) REFERENCES `clientes` (`id_cliente`),
  ADD CONSTRAINT `ventas_ibfk_2` FOREIGN KEY (`id_abogado`) REFERENCES `abogados` (`id_abogado`),
  ADD CONSTRAINT `ventas_ibfk_3` FOREIGN KEY (`id_metodo_pago`) REFERENCES `metodos_pago` (`id_metodo_pago`);

--
-- Filtros para la tabla `venta_detalle_producto`
--
ALTER TABLE `venta_detalle_producto`
  ADD CONSTRAINT `venta_detalle_producto_ibfk_1` FOREIGN KEY (`id_venta`) REFERENCES `ventas` (`id_venta`) ON DELETE CASCADE,
  ADD CONSTRAINT `venta_detalle_producto_ibfk_2` FOREIGN KEY (`id_producto`) REFERENCES `productos` (`id_producto`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
