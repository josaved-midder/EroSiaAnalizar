-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Servidor: 127.0.0.1
-- Tiempo de generación: 15-10-2025 a las 17:29:48
-- Versión del servidor: 10.4.28-MariaDB
-- Versión de PHP: 8.2.4

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de datos: `erosia`
--

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `admin_respuestas`
--

CREATE TABLE `admin_respuestas` (
  `id` int(11) NOT NULL,
  `tipo` varchar(50) NOT NULL,
  `ref_id` int(11) DEFAULT NULL,
  `ref_key` varchar(255) DEFAULT NULL,
  `respuesta` text NOT NULL,
  `admin_id` int(11) NOT NULL,
  `creado_en` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `admin_respuestas`
--

INSERT INTO `admin_respuestas` (`id`, `tipo`, `ref_id`, `ref_key`, `respuesta`, `admin_id`, `creado_en`) VALUES
(1, 'sexualidad', 5, NULL, 'gfeiuhfiewhf', 8, '2025-10-15 13:12:50'),
(2, 'psicologia', 8, NULL, 'pagina', 8, '2025-10-15 15:25:51'),
(3, 'sexualidad', 6, NULL, 'respuesta', 8, '2025-10-15 15:26:03');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `contacto`
--

CREATE TABLE `contacto` (
  `nombre` varchar(100) NOT NULL,
  `correo` varchar(100) NOT NULL,
  `numero` varchar(20) NOT NULL,
  `asunto` varchar(150) NOT NULL,
  `mensaje` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `contacto`
--

INSERT INTO `contacto` (`nombre`, `correo`, `numero`, `asunto`, `mensaje`) VALUES
('jose', 'juantorresot@ietomascadavidrestrepo.edu.co', '3102297316', 'as', 'erefcff'),
('NIKOL', 'nikol061008@gmail.com', '3001752078', 'mejoras', 'pienso que la pagina es excelente'),
('NIKOL', 'nikol061008@gmail.com', '3001752078', 'mejoras', 'pienso que la pagina es excelente'),
('oscar', 'nikol061008@gmail.com1', '3156525500', 'mirar', 'frt5f7i34ytf5'),
('oscar', 'oscar@oscar.com', '3156525500', 'mirar', 'jose'),
('oscar', 'oscar@oscar.com', '+573156525500', 'como', 'saavedra');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `formulario`
--

CREATE TABLE `formulario` (
  `id` int(11) NOT NULL,
  `nombre` varchar(100) DEFAULT NULL,
  `pregunta` text NOT NULL,
  `fecha_creacion` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `formulario`
--

INSERT INTO `formulario` (`id`, `nombre`, `pregunta`, `fecha_creacion`) VALUES
(6, 'NIKOL', 'que es la psicologia', '2025-10-02 19:38:46'),
(7, 'NIKOL', 'que es la ansiedad', '2025-10-02 19:40:03'),
(8, 'oscar', 'pregunta sexualidad', '2025-10-15 15:24:36');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `formulario_ansiedad`
--

CREATE TABLE `formulario_ansiedad` (
  `id` int(11) NOT NULL,
  `q1` varchar(100) DEFAULT NULL,
  `q2` varchar(100) DEFAULT NULL,
  `q3` varchar(100) DEFAULT NULL,
  `q4` varchar(100) DEFAULT NULL,
  `q5` varchar(100) DEFAULT NULL,
  `q6` varchar(100) DEFAULT NULL,
  `descripcionFormPregunta` text DEFAULT NULL,
  `fecha_registro` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `formulario_ansiedad`
--

INSERT INTO `formulario_ansiedad` (`id`, `q1`, `q2`, `q3`, `q4`, `q5`, `q6`, `descripcionFormPregunta`, `fecha_registro`) VALUES
(1, '0', '0', '0', '0', '0', '0', NULL, '2025-09-26 14:12:36'),
(2, '0', '0', '0', '0', '0', '0', NULL, '2025-09-26 14:15:29'),
(3, '2', '0', '2', '0', '1', '2', NULL, '2025-09-26 14:16:07');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `formulario_sexualidad`
--

CREATE TABLE `formulario_sexualidad` (
  `id` int(11) NOT NULL,
  `nombre` varchar(100) DEFAULT NULL,
  `descripcion` text NOT NULL,
  `fecha_creacion` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `formulario_sexualidad`
--

INSERT INTO `formulario_sexualidad` (`id`, `nombre`, `descripcion`, `fecha_creacion`) VALUES
(5, 'nikol', 'QUE ES SEXUALIDAD', '2025-10-02 19:29:49'),
(6, 'oscar', 'que es la sexualidad', '2025-10-15 15:25:14');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `usuarios`
--

CREATE TABLE `usuarios` (
  `id` int(11) NOT NULL,
  `nombre` varchar(100) NOT NULL,
  `correo` varchar(100) NOT NULL,
  `contraseña` varchar(255) NOT NULL,
  `rol` enum('administrador','usuario') NOT NULL,
  `creado_en` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `usuarios`
--

INSERT INTO `usuarios` (`id`, `nombre`, `correo`, `contraseña`, `rol`, `creado_en`) VALUES
(1, 'Administrador Erosia', 'admin@erosia.com', 'nik.6567', 'administrador', '2025-08-28 18:56:31'),
(3, 'NIKOL', 'nikol061008@gmail.com', 'nikol6567', '', '2025-08-28 19:00:25'),
(7, 'nikol', 'xfesigcegfc4wegbdfujw@gmail.comnhh', '$2y$10$d1a3.nh7VK1FMtS6kBMmdOUqZeFBF8Y0Qk9XmHJQXjy8qknq0j7WW', '', '2025-10-02 20:14:02'),
(8, 'niko', 'nikol061008@gmail.com1', '$2y$10$Ih5wwz83Pxwf1tL4EOaRwuX.a4DSeMDBH9qHqCF8BQgpQVv6k8rVC', 'administrador', '2025-10-02 20:16:44'),
(9, 'salo', 'nikol061008@gmail.co', 'nikols', 'usuario', '2025-10-02 20:37:58'),
(10, 'dahiana', 'dahiana6567@gmail.com', '6567', 'usuario', '2025-10-02 20:58:10'),
(11, 'josue', 'josue6567@gmail.com', '$2y$10$SJRey3i87ex1FTM2NSxrl.WjInCymvch1xE3CdwHvGva1wsb/PCkS', 'usuario', '2025-10-02 21:00:09'),
(12, 'oscar', 'oscar@oscar.com', '$2y$10$BlAs9UCgECqu1SwU3t9PG.mhlYSab4UUvfzY8x2Qx39X853JHoRKi', 'usuario', '2025-10-15 14:22:16');

--
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `admin_respuestas`
--
ALTER TABLE `admin_respuestas`
  ADD PRIMARY KEY (`id`);

--
-- Indices de la tabla `formulario`
--
ALTER TABLE `formulario`
  ADD PRIMARY KEY (`id`);

--
-- Indices de la tabla `formulario_ansiedad`
--
ALTER TABLE `formulario_ansiedad`
  ADD PRIMARY KEY (`id`);

--
-- Indices de la tabla `formulario_sexualidad`
--
ALTER TABLE `formulario_sexualidad`
  ADD PRIMARY KEY (`id`);

--
-- Indices de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `correo` (`correo`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `admin_respuestas`
--
ALTER TABLE `admin_respuestas`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT de la tabla `formulario`
--
ALTER TABLE `formulario`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT de la tabla `formulario_ansiedad`
--
ALTER TABLE `formulario_ansiedad`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT de la tabla `formulario_sexualidad`
--
ALTER TABLE `formulario_sexualidad`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
