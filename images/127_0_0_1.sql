-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Servidor: 127.0.0.1
-- Tiempo de generación: 17-05-2025 a las 17:29:06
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
-- Base de datos: `user`
--
CREATE DATABASE IF NOT EXISTS `user` DEFAULT CHARACTER SET utf8 COLLATE utf8_general_ci;
USE `user`;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `estudiantes`
--

CREATE TABLE `estudiantes` (
  `id` int(11) NOT NULL,
  `nombre_usuario` varchar(100) DEFAULT NULL,
  `rude_usuarios` varchar(50) DEFAULT NULL,
  `numero_carnet_usuario` varchar(20) DEFAULT NULL,
  `contrasena` varchar(100) DEFAULT NULL,
  `fecha_registro_usuario` date DEFAULT NULL,
  `direccion_usuario` varchar(150) DEFAULT NULL,
  `rol_usuario` varchar(50) DEFAULT NULL,
  `telefono` varchar(20) DEFAULT NULL,
  `correo` varchar(100) DEFAULT NULL,
  `fecha_nacimiento` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;

--
-- Volcado de datos para la tabla `estudiantes`
--

INSERT INTO `estudiantes` (`id`, `nombre_usuario`, `rude_usuarios`, `numero_carnet_usuario`, `contrasena`, `fecha_registro_usuario`, `direccion_usuario`, `rol_usuario`, `telefono`, `correo`, `fecha_nacimiento`) VALUES
(1, 'carlos claros', '123', '123', '123', '2025-05-22', 'Av.Madreselvas', 'Estudiante', '68813638', 'clarossaraviajorge@pedropoveda.edu.bo', '2025-05-09'),
(2, 'carlos claros', '123', '123', '123', '2025-05-22', 'Av.Madreselvas', 'Estudiante', '68813638', 'clarossaraviajorge@pedropoveda.edu.bo', '2025-05-09');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `usuario`
--

CREATE TABLE `usuario` (
  `idestudiantes` int(100) NOT NULL,
  `rol_usuario` varchar(45) DEFAULT NULL,
  `nombre_usuario` varchar(255) DEFAULT NULL,
  `rude_usuarios` int(50) DEFAULT NULL,
  `numero_carnet_usuario` int(50) DEFAULT NULL,
  `contrasena` varchar(255) DEFAULT NULL,
  `fecha_registro_usuario` date DEFAULT NULL,
  `direccion_usuario` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;

--
-- Volcado de datos para la tabla `usuario`
--

INSERT INTO `usuario` (`idestudiantes`, `rol_usuario`, `nombre_usuario`, `rude_usuarios`, `numero_carnet_usuario`, `contrasena`, `fecha_registro_usuario`, `direccion_usuario`) VALUES
(2, 'Estudiante', 'Vegetta', 123, 123, '123', '2025-05-22', 'Goku@gmail.com'),
(3, 'Estudiante', 'Victor Manuel', 123, 123, '123', '2025-05-22', 'Goku@gmail.com'),
(4, 'Jodero', 'Manuel Ovando', 123, 456, '123', '2025-05-22', 'Goku@gmail.com'),
(5, 'Doctor', 'Carmen Jorge', 123456, 123, '123', '2025-05-30', 'perrito@gmail.com'),
(6, 'Estudiante', 'Valentina ', 456, 456456, '123', '2025-05-30', 'Manuel@gmail.com'),
(7, 'Estudiante', 'Nicolas Vaca', 456, 456456, '123', '2025-05-30', 'Manuel@gmail.com'),
(8, 'Estudiante', 'Tilin Sonso', 123, 123, '123', '2025-05-31', 'Goku@gmail.com'),
(9, 'Masista', 'Carmen Guzman', 123, 123, '123', '2025-05-30', '123'),
(10, 'Estudiante', 'Lia Fernandez', 123, 123, '456', '2025-05-28', 'Av.Madreselvas'),
(11, '123', 'Gus Guzman', 123, 123, '123', '2025-05-12', '123');

--
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `estudiantes`
--
ALTER TABLE `estudiantes`
  ADD PRIMARY KEY (`id`);

--
-- Indices de la tabla `usuario`
--
ALTER TABLE `usuario`
  ADD PRIMARY KEY (`idestudiantes`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `estudiantes`
--
ALTER TABLE `estudiantes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT de la tabla `usuario`
--
ALTER TABLE `usuario`
  MODIFY `idestudiantes` int(100) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
