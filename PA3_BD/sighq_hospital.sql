-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Servidor: 127.0.0.1
-- Tiempo de generación: 28-09-2025 a las 03:28:27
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
-- Base de datos: `sighq_hospital`
--

DELIMITER $$
--
-- Procedimientos
--
CREATE DEFINER=`root`@`localhost` PROCEDURE `ObtenerCitasDelDia` (IN `p_fecha` DATE)   BEGIN
    SELECT
        *
    FROM
        vista_citas_completa
    WHERE
        fecha_cita = p_fecha
    ORDER BY
        hora_cita ;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `ObtenerEstadisticasRapidas` ()   BEGIN
    SELECT
        *
    FROM
        vista_estadisticas_dashboard ;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `VerificarDisponibilidadCita` (IN `p_doctor_id` INT, IN `p_fecha` DATE, IN `p_hora` TIME, IN `p_cita_id` INT)   BEGIN
    DECLARE
        v_count INT DEFAULT 0 ;
    SELECT
        COUNT(*)
    INTO v_count
FROM
    citas
WHERE
    doctor_id = p_doctor_id AND fecha_cita = p_fecha AND hora_cita = p_hora AND estado != 'Cancelada' AND(
        p_cita_id IS NULL OR id != p_cita_id
    ) ; IF v_count > 0 THEN
SELECT
    0 AS disponible,
    'El doctor ya tiene una cita programada en ese horario' AS mensaje ; ELSE
SELECT
    1 AS disponible,
    'Horario disponible' AS mensaje ;
END IF ;
            END$$

DELIMITER ;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `citas`
--

CREATE TABLE `citas` (
  `id` int(11) NOT NULL,
  `paciente_id` int(11) NOT NULL,
  `doctor_id` int(11) NOT NULL,
  `especialidad_id` int(11) NOT NULL,
  `fecha_cita` date NOT NULL,
  `hora_cita` time NOT NULL,
  `motivo_consulta` text DEFAULT NULL,
  `observaciones` text DEFAULT NULL,
  `estado` enum('Programada','En_Curso','Completada','Cancelada','No_Asistio') DEFAULT 'Programada',
  `tipo_cita` enum('primera_vez','control','emergencia') DEFAULT 'primera_vez',
  `duracion_estimada` int(11) DEFAULT 30,
  `fecha_creacion` timestamp NOT NULL DEFAULT current_timestamp(),
  `fecha_modificacion` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `usuario_creacion` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_spanish_ci;

--
-- Volcado de datos para la tabla `citas`
--

INSERT INTO `citas` (`id`, `paciente_id`, `doctor_id`, `especialidad_id`, `fecha_cita`, `hora_cita`, `motivo_consulta`, `observaciones`, `estado`, `tipo_cita`, `duracion_estimada`, `fecha_creacion`, `fecha_modificacion`, `usuario_creacion`) VALUES
(1, 1, 1, 1, '2024-12-15', '09:00:00', 'Control médico general', NULL, 'Cancelada', 'control', 30, '2025-09-27 15:19:56', '2025-09-27 23:20:41', NULL),
(2, 2, 2, 2, '2024-12-15', '10:00:00', 'Dolor en el pecho', NULL, 'Programada', 'primera_vez', 30, '2025-09-27 15:19:56', '2025-09-27 15:19:56', NULL),
(3, 3, 3, 5, '2024-12-16', '08:30:00', 'Dolor en rodilla izquierda', NULL, 'Cancelada', 'primera_vez', 30, '2025-09-27 15:19:56', '2025-09-27 23:20:39', NULL),
(4, 4, 1, 1, '2024-12-16', '11:00:00', 'Revisión de análisis', NULL, 'Cancelada', 'control', 30, '2025-09-27 15:19:56', '2025-09-27 23:20:37', NULL),
(5, 5, 2, 2, '2024-12-17', '09:30:00', 'Control cardiológico', NULL, 'Completada', 'control', 30, '2025-09-27 15:19:56', '2025-09-27 23:20:34', NULL),
(6, 1, 1, 1, '2024-12-10', '09:00:00', 'Consulta por gripe', '', 'Completada', 'primera_vez', 30, '2025-09-27 15:19:56', '2025-09-27 23:20:48', NULL),
(7, 2, 1, 1, '2024-12-11', '10:30:00', 'Control post tratamiento', NULL, 'Completada', 'control', 30, '2025-09-27 15:19:56', '2025-09-27 15:19:56', NULL),
(8, 7, 1, 1, '2025-09-30', '12:50:00', 'Malestar general', 'Malestar general', 'Completada', 'primera_vez', 30, '2025-09-27 19:12:21', '2025-09-27 23:20:28', 1),
(9, 8, 2, 2, '2025-09-27', '14:20:00', 'revisación interconsulta ', 'revisación interconsulta ', 'Completada', 'primera_vez', 30, '2025-09-27 19:18:12', '2025-09-27 23:20:33', 1),
(10, 6, 3, 5, '2025-09-27', '15:44:00', 'dolor de hueso', 'dolor de hueso', 'Completada', 'primera_vez', 30, '2025-09-27 19:44:07', '2025-09-27 23:20:31', 1),
(11, 9, 1, 1, '2025-09-27', '18:23:00', 'cueva ', 'cueva ', 'Programada', 'primera_vez', 30, '2025-09-27 23:22:59', '2025-09-27 23:22:59', 1);

--
-- Disparadores `citas`
--
DELIMITER $$
CREATE TRIGGER `actualizar_ultima_visita` AFTER UPDATE ON `citas` FOR EACH ROW BEGIN
        IF NEW.estado = 'Completada' AND OLD.estado != 'Completada' THEN
    UPDATE
        pacientes
    SET
        ultima_visita = CURRENT_TIMESTAMP
    WHERE
        id = NEW.paciente_id ;
    END IF ;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `configuracion`
--

CREATE TABLE `configuracion` (
  `id` int(11) NOT NULL,
  `clave` varchar(100) NOT NULL,
  `valor` text DEFAULT NULL,
  `descripcion` varchar(255) DEFAULT NULL,
  `tipo` enum('texto','numero','booleano','json') DEFAULT 'texto',
  `fecha_modificacion` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_spanish_ci;

--
-- Volcado de datos para la tabla `configuracion`
--

INSERT INTO `configuracion` (`id`, `clave`, `valor`, `descripcion`, `tipo`, `fecha_modificacion`) VALUES
(1, 'hospital_nombre', 'Hospital de Quillabamba', 'Nombre oficial del hospital', 'texto', '2025-09-27 15:19:56'),
(2, 'hospital_direccion', 'Av. Hospital S/N, Quillabamba, Cusco', 'Dirección del hospital', 'texto', '2025-09-27 15:19:56'),
(3, 'hospital_telefono', '084-281234', 'Teléfono principal del hospital', 'texto', '2025-09-27 15:19:56'),
(4, 'citas_duracion_default', '30', 'Duración por defecto de las citas en minutos', 'numero', '2025-09-27 15:19:56'),
(5, 'citas_anticipacion_maxima', '90', 'Días máximos de anticipación para agendar citas', 'numero', '2025-09-27 15:19:56'),
(6, 'sistema_version', '1.0.0', 'Versión actual del sistema SIGH-Q', 'texto', '2025-09-27 15:19:56');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `doctores`
--

CREATE TABLE `doctores` (
  `id` int(11) NOT NULL,
  `usuario_id` int(11) NOT NULL,
  `especialidad_id` int(11) NOT NULL,
  `numero_colegiatura` varchar(20) DEFAULT NULL,
  `telefono` varchar(15) DEFAULT NULL,
  `horario_inicio` time DEFAULT '08:00:00',
  `horario_fin` time DEFAULT '18:00:00',
  `dias_atencion` set('lunes','martes','miercoles','jueves','viernes','sabado','domingo') DEFAULT 'lunes,martes,miercoles,jueves,viernes',
  `estado` enum('activo','inactivo','vacaciones') DEFAULT 'activo',
  `fecha_creacion` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_spanish_ci;

--
-- Volcado de datos para la tabla `doctores`
--

INSERT INTO `doctores` (`id`, `usuario_id`, `especialidad_id`, `numero_colegiatura`, `telefono`, `horario_inicio`, `horario_fin`, `dias_atencion`, `estado`, `fecha_creacion`) VALUES
(1, 2, 1, 'CMP12345', '984123456', '08:00:00', '16:00:00', 'lunes,martes,miercoles,jueves,viernes', 'activo', '2025-09-27 15:19:56'),
(2, 3, 2, 'CMP12346', '984123457', '09:00:00', '17:00:00', 'lunes,martes,miercoles,jueves,viernes', 'activo', '2025-09-27 15:19:56'),
(3, 4, 5, 'CMP12347', '984123458', '08:30:00', '16:30:00', 'lunes,martes,miercoles,jueves,viernes', 'activo', '2025-09-27 15:19:56'),
(4, 2, 1, 'CMP12345', '984123456', '08:00:00', '18:00:00', 'lunes,martes,miercoles,jueves,viernes', 'activo', '2025-09-27 18:55:10'),
(5, 3, 2, 'CMP12346', '984123457', '08:00:00', '18:00:00', 'lunes,martes,miercoles,jueves,viernes', 'activo', '2025-09-27 18:55:10'),
(6, 4, 5, 'CMP12347', '984123458', '08:00:00', '18:00:00', 'lunes,martes,miercoles,jueves,viernes', 'activo', '2025-09-27 18:55:10');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `especialidades`
--

CREATE TABLE `especialidades` (
  `id` int(11) NOT NULL,
  `nombre` varchar(100) NOT NULL,
  `descripcion` text DEFAULT NULL,
  `estado` enum('activa','inactiva') DEFAULT 'activa',
  `fecha_creacion` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_spanish_ci;

--
-- Volcado de datos para la tabla `especialidades`
--

INSERT INTO `especialidades` (`id`, `nombre`, `descripcion`, `estado`, `fecha_creacion`) VALUES
(1, 'Medicina General', 'Atención médica general y consultas básicas', 'activa', '2025-09-27 15:19:55'),
(2, 'Cardiología', 'Especialidad en enfermedades del corazón y sistema cardiovascular', 'activa', '2025-09-27 15:19:55'),
(3, 'Pediatría', 'Atención médica especializada en niños y adolescentes', 'activa', '2025-09-27 15:19:55'),
(4, 'Ginecología', 'Especialidad en salud femenina y reproductiva', 'activa', '2025-09-27 15:19:55'),
(5, 'Traumatología', 'Especialidad en lesiones del sistema musculoesquelético', 'activa', '2025-09-27 15:19:55'),
(6, 'Neurología', 'Especialidad en enfermedades del sistema nervioso', 'activa', '2025-09-27 15:19:55'),
(7, 'Dermatología', 'Especialidad en enfermedades de la piel', 'activa', '2025-09-27 15:19:55'),
(8, 'Oftalmología', 'Especialidad en enfermedades de los ojos', 'activa', '2025-09-27 15:19:55');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `historiales_medicos`
--

CREATE TABLE `historiales_medicos` (
  `id` int(11) NOT NULL,
  `paciente_id` int(11) NOT NULL,
  `cita_id` int(11) DEFAULT NULL,
  `doctor_id` int(11) NOT NULL,
  `fecha_consulta` date NOT NULL,
  `diagnostico` text NOT NULL,
  `tratamiento` text DEFAULT NULL,
  `medicamentos_recetados` text DEFAULT NULL,
  `examenes_solicitados` text DEFAULT NULL,
  `observaciones` text DEFAULT NULL,
  `proxima_cita` date DEFAULT NULL,
  `archivo_adjunto` varchar(255) DEFAULT NULL,
  `fecha_creacion` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_spanish_ci;

--
-- Volcado de datos para la tabla `historiales_medicos`
--

INSERT INTO `historiales_medicos` (`id`, `paciente_id`, `cita_id`, `doctor_id`, `fecha_consulta`, `diagnostico`, `tratamiento`, `medicamentos_recetados`, `examenes_solicitados`, `observaciones`, `proxima_cita`, `archivo_adjunto`, `fecha_creacion`) VALUES
(1, 1, 6, 1, '2024-12-10', 'Resfriado común', 'Reposo, abundantes líquidos', 'Paracetamol 500mg cada 8 horas por 5 días', NULL, NULL, NULL, NULL, '2025-09-27 15:19:56'),
(2, 2, 7, 1, '2024-12-11', 'Hipertensión arterial leve', 'Control dietético, ejercicio moderado', 'Enalapril 5mg una vez al día', NULL, NULL, NULL, NULL, '2025-09-27 15:19:56');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `logs_sistema`
--

CREATE TABLE `logs_sistema` (
  `id` int(11) NOT NULL,
  `usuario_id` int(11) DEFAULT NULL,
  `accion` varchar(100) NOT NULL,
  `tabla_afectada` varchar(50) DEFAULT NULL,
  `registro_id` int(11) DEFAULT NULL,
  `datos_anteriores` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`datos_anteriores`)),
  `datos_nuevos` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`datos_nuevos`)),
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `fecha_accion` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_spanish_ci;

--
-- Volcado de datos para la tabla `logs_sistema`
--

INSERT INTO `logs_sistema` (`id`, `usuario_id`, `accion`, `tabla_afectada`, `registro_id`, `datos_anteriores`, `datos_nuevos`, `ip_address`, `user_agent`, `fecha_accion`) VALUES
(1, NULL, 'UPDATE', 'pacientes', 7, '{\"nombre\": \"Claudia Perez Rojas\", \"dni\": \"48639520\", \"telefono\": \"911 655 352\"}', '{\"nombre\": \"Claudia Perez Rojas\", \"dni\": \"48639520\", \"telefono\": \"911 655 352\"}', NULL, NULL, '2025-09-27 23:15:36'),
(2, NULL, 'UPDATE', 'pacientes', 2, '{\"nombre\": \"Ana Sánchez López\", \"dni\": \"87654321\", \"telefono\": \"984222222\"}', '{\"nombre\": \"Ana Sánchez López\", \"dni\": \"87654321\", \"telefono\": \"984222222\"}', NULL, NULL, '2025-09-27 23:15:52'),
(3, NULL, 'UPDATE', 'pacientes', 7, '{\"nombre\": \"Claudia Perez Rojas\", \"dni\": \"48639520\", \"telefono\": \"911 655 352\"}', '{\"nombre\": \"Claudia Perez Rojas\", \"dni\": \"48639520\", \"telefono\": \"911 655 352\"}', NULL, NULL, '2025-09-27 23:20:28'),
(4, NULL, 'UPDATE', 'pacientes', 6, '{\"nombre\": \"Miguel Quiroz Gracia\", \"dni\": \"47886796\", \"telefono\": \"999 333 666\"}', '{\"nombre\": \"Miguel Quiroz Gracia\", \"dni\": \"47886796\", \"telefono\": \"999 333 666\"}', NULL, NULL, '2025-09-27 23:20:31'),
(5, NULL, 'UPDATE', 'pacientes', 8, '{\"nombre\": \"Jorge Moran Ascarza\", \"dni\": \"49458568\", \"telefono\": \"995 685 652\"}', '{\"nombre\": \"Jorge Moran Ascarza\", \"dni\": \"49458568\", \"telefono\": \"995 685 652\"}', NULL, NULL, '2025-09-27 23:20:33'),
(6, NULL, 'UPDATE', 'pacientes', 5, '{\"nombre\": \"Luis Condori Apaza\", \"dni\": \"55667788\", \"telefono\": \"984555555\"}', '{\"nombre\": \"Luis Condori Apaza\", \"dni\": \"55667788\", \"telefono\": \"984555555\"}', NULL, NULL, '2025-09-27 23:20:34'),
(7, NULL, 'UPDATE', 'pacientes', 7, '{\"nombre\": \"Claudia Perez Rojas\", \"dni\": \"48639520\", \"telefono\": \"911 655 352\"}', '{\"nombre\": \"Claudia Perez Rojas\", \"dni\": \"48639520\", \"telefono\": \"999 999 999\"}', NULL, NULL, '2025-09-27 23:21:01'),
(8, NULL, 'UPDATE', 'pacientes', 4, '{\"nombre\": \"Carmen Flores Vargas\", \"dni\": \"44332211\", \"telefono\": \"984444444\"}', '{\"nombre\": \"Carmen Flores Vargas\", \"dni\": \"44332211\", \"telefono\": \"984444444\"}', NULL, NULL, '2025-09-27 23:21:10'),
(9, NULL, 'UPDATE', 'pacientes', 6, '{\"nombre\": \"Miguel Quiroz Gracia\", \"dni\": \"47886796\", \"telefono\": \"999 333 666\"}', '{\"nombre\": \"Miguel Quiroz Gracia\", \"dni\": \"47886796\", \"telefono\": \"999 333 666\"}', NULL, NULL, '2025-09-27 23:21:18'),
(10, NULL, 'UPDATE', 'pacientes', 7, '{\"nombre\": \"Claudia Perez Rojas\", \"dni\": \"48639520\", \"telefono\": \"999 999 999\"}', '{\"nombre\": \"Claudia Perez Rojas\", \"dni\": \"48639520\", \"telefono\": \"999 999 998\"}', NULL, NULL, '2025-09-27 23:31:14');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `pacientes`
--

CREATE TABLE `pacientes` (
  `id` int(11) NOT NULL,
  `nombre_completo` varchar(200) NOT NULL,
  `dni` varchar(8) NOT NULL,
  `fecha_nacimiento` date NOT NULL,
  `genero` enum('Masculino','Femenino') NOT NULL,
  `telefono` varchar(15) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `direccion` text DEFAULT NULL,
  `contacto_emergencia` varchar(200) DEFAULT NULL,
  `telefono_emergencia` varchar(15) DEFAULT NULL,
  `tipo_sangre` enum('A+','A-','B+','B-','AB+','AB-','O+','O-') DEFAULT NULL,
  `alergias` text DEFAULT NULL,
  `enfermedades_cronicas` text DEFAULT NULL,
  `estado` enum('activo','inactivo') DEFAULT 'activo',
  `fecha_registro` timestamp NOT NULL DEFAULT current_timestamp(),
  `ultima_visita` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_spanish_ci;

--
-- Volcado de datos para la tabla `pacientes`
--

INSERT INTO `pacientes` (`id`, `nombre_completo`, `dni`, `fecha_nacimiento`, `genero`, `telefono`, `email`, `direccion`, `contacto_emergencia`, `telefono_emergencia`, `tipo_sangre`, `alergias`, `enfermedades_cronicas`, `estado`, `fecha_registro`, `ultima_visita`) VALUES
(1, 'Juan Pérez García', '12345678', '1985-03-15', 'Masculino', '984111111', 'juan.perez@email.com', 'Av. Los Incas 123, Quillabamba', 'María Pérez (esposa)', '984111112', NULL, NULL, NULL, 'activo', '2025-09-27 15:19:56', NULL),
(2, 'Ana Sánchez López', '87654321', '1992-07-22', 'Femenino', '984222222', 'ana.sanchez@email.com', 'Jr. Cusco 456, Quillabamba', 'Carlos Sánchez (padre)', '984222223', NULL, NULL, NULL, 'inactivo', '2025-09-27 15:19:56', NULL),
(3, 'Pedro Mamani Quispe', '11223344', '1978-11-08', 'Masculino', '984333333', 'pedro.mamani@email.com', 'Av. Machu Picchu 789, Quillabamba', 'Rosa Mamani (madre)', '984333334', NULL, NULL, NULL, 'activo', '2025-09-27 15:19:56', NULL),
(4, 'Carmen Flores Vargas', '44332211', '1989-05-12', 'Femenino', '984444444', 'carmen.flores@email.com', 'Calle Real 321, Quillabamba', 'José Flores (hermano)', '984444445', NULL, NULL, NULL, 'inactivo', '2025-09-27 15:19:56', NULL),
(5, 'Luis Condori Apaza', '55667788', '1995-09-30', 'Masculino', '984555555', 'luis.condori@email.com', 'Jr. Bolognesi 654, Quillabamba', 'Elena Condori (madre)', '984555556', NULL, NULL, NULL, 'activo', '2025-09-27 15:19:56', '2025-09-27 23:20:34'),
(6, 'Miguel Quiroz Gracia', '47886796', '1995-01-01', 'Masculino', '999 333 666', 'Miguel_21@gmail.com', 'Av. Tupac Amaru N° 255 - Los Incas', NULL, NULL, NULL, NULL, NULL, 'inactivo', '2025-09-27 15:25:34', '2025-09-27 23:20:31'),
(7, 'Claudia Perez Rojas', '48639520', '1992-12-24', 'Femenino', '999 999 998', 'Claudia_92@gmail.com', 'Av. El Sol Naciente - Cusco', NULL, NULL, NULL, NULL, NULL, 'activo', '2025-09-27 15:29:42', '2025-09-27 23:20:28'),
(8, 'Jorge Moran Ascarza', '49458568', '2000-08-04', 'Masculino', '995 685 652', 'Jorge_Moran@gmail.com', 'Psj. los Olvidados - Quillabamba', NULL, NULL, NULL, NULL, NULL, 'activo', '2025-09-27 15:50:12', '2025-09-27 23:20:33'),
(9, 'Pamela Franco Viera', '47243540', '1990-05-12', 'Femenino', '994 789 109', 'palmela@gmail.com', 'dolor de cueva ', NULL, NULL, NULL, NULL, NULL, 'activo', '2025-09-27 23:22:27', NULL);

--
-- Disparadores `pacientes`
--
DELIMITER $$
CREATE TRIGGER `log_pacientes_cambios` AFTER UPDATE ON `pacientes` FOR EACH ROW BEGIN
    INSERT INTO logs_sistema(
        accion,
        tabla_afectada,
        registro_id,
        datos_anteriores,
        datos_nuevos
    )
VALUES(
    'UPDATE',
    'pacientes',
    NEW.id,
    JSON_OBJECT(
        'nombre',
        OLD.nombre_completo,
        'dni',
        OLD.dni,
        'telefono',
        OLD.telefono
    ),
    JSON_OBJECT(
        'nombre',
        NEW.nombre_completo,
        'dni',
        NEW.dni,
        'telefono',
        NEW.telefono
    )
) ;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `usuarios`
--

CREATE TABLE `usuarios` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `PASSWORD` varchar(255) NOT NULL,
  `nombre_completo` varchar(200) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `rol` enum('admin','doctor','enfermera','recepcionista') NOT NULL,
  `estado` enum('activo','inactivo') DEFAULT 'activo',
  `fecha_creacion` timestamp NOT NULL DEFAULT current_timestamp(),
  `ultima_conexion` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_spanish_ci;

--
-- Volcado de datos para la tabla `usuarios`
--

INSERT INTO `usuarios` (`id`, `username`, `PASSWORD`, `nombre_completo`, `email`, `rol`, `estado`, `fecha_creacion`, `ultima_conexion`) VALUES
(1, 'admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Administrador Principal', 'admin@hospitalquillabamba.pe', 'admin', 'activo', '2025-09-27 15:19:56', '2025-09-27 23:39:27'),
(2, 'dr.garcia', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Dr. García', 'c.garcia@hospitalquillabamba.pe', 'doctor', 'activo', '2025-09-27 15:19:56', '2025-09-27 20:14:22'),
(3, 'dra.lopez', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Dra. López', 'm.lopez@hospitalquillabamba.pe', 'doctor', 'activo', '2025-09-27 15:19:56', NULL),
(4, 'dr.martinez', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Dr. Martínez', 'j.martinez@hospitalquillabamba.pe', 'doctor', 'activo', '2025-09-27 15:19:56', NULL),
(5, 'recepcion1', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Ana Recepcionista', 'recepcion@hospitalquillabamba.pe', 'recepcionista', 'activo', '2025-09-27 15:19:56', NULL);

-- --------------------------------------------------------

--
-- Estructura Stand-in para la vista `vista_citas_completa`
-- (Véase abajo para la vista actual)
--
CREATE TABLE `vista_citas_completa` (
`id` int(11)
,`fecha_cita` date
,`hora_cita` time
,`paciente` varchar(200)
,`paciente_dni` varchar(8)
,`paciente_telefono` varchar(15)
,`doctor` varchar(200)
,`especialidad` varchar(100)
,`estado` enum('Programada','En_Curso','Completada','Cancelada','No_Asistio')
,`motivo_consulta` text
,`observaciones` text
,`tipo_cita` enum('primera_vez','control','emergencia')
,`fecha_creacion` timestamp
);

-- --------------------------------------------------------

--
-- Estructura Stand-in para la vista `vista_estadisticas_dashboard`
-- (Véase abajo para la vista actual)
--
CREATE TABLE `vista_estadisticas_dashboard` (
`total_pacientes` bigint(21)
,`citas_hoy` bigint(21)
,`citas_pendientes` bigint(21)
,`doctores_activos` bigint(21)
,`citas_mes_actual` bigint(21)
);

-- --------------------------------------------------------

--
-- Estructura Stand-in para la vista `vista_pacientes_resumen`
-- (Véase abajo para la vista actual)
--
CREATE TABLE `vista_pacientes_resumen` (
`id` int(11)
,`nombre_completo` varchar(200)
,`dni` varchar(8)
,`fecha_nacimiento` date
,`edad` bigint(21)
,`genero` enum('Masculino','Femenino')
,`telefono` varchar(15)
,`email` varchar(100)
,`estado` enum('activo','inactivo')
,`fecha_registro` timestamp
,`total_citas` bigint(21)
,`ultima_cita` date
);

-- --------------------------------------------------------

--
-- Estructura para la vista `vista_citas_completa`
--
DROP TABLE IF EXISTS `vista_citas_completa`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `vista_citas_completa`  AS SELECT `c`.`id` AS `id`, `c`.`fecha_cita` AS `fecha_cita`, `c`.`hora_cita` AS `hora_cita`, `p`.`nombre_completo` AS `paciente`, `p`.`dni` AS `paciente_dni`, `p`.`telefono` AS `paciente_telefono`, concat(`u`.`nombre_completo`) AS `doctor`, `e`.`nombre` AS `especialidad`, `c`.`estado` AS `estado`, `c`.`motivo_consulta` AS `motivo_consulta`, `c`.`observaciones` AS `observaciones`, `c`.`tipo_cita` AS `tipo_cita`, `c`.`fecha_creacion` AS `fecha_creacion` FROM ((((`citas` `c` join `pacientes` `p` on(`c`.`paciente_id` = `p`.`id`)) join `doctores` `d` on(`c`.`doctor_id` = `d`.`id`)) join `usuarios` `u` on(`d`.`usuario_id` = `u`.`id`)) join `especialidades` `e` on(`c`.`especialidad_id` = `e`.`id`)) ORDER BY `c`.`fecha_cita` DESC, `c`.`hora_cita` DESC ;

-- --------------------------------------------------------

--
-- Estructura para la vista `vista_estadisticas_dashboard`
--
DROP TABLE IF EXISTS `vista_estadisticas_dashboard`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `vista_estadisticas_dashboard`  AS SELECT (select count(0) from `pacientes` where `pacientes`.`estado` = 'activo') AS `total_pacientes`, (select count(0) from `citas` where cast(`citas`.`fecha_cita` as date) = curdate()) AS `citas_hoy`, (select count(0) from `citas` where `citas`.`estado` = 'Programada' and `citas`.`fecha_cita` >= curdate()) AS `citas_pendientes`, (select count(0) from `doctores` where `doctores`.`estado` = 'activo') AS `doctores_activos`, (select count(0) from `citas` where month(`citas`.`fecha_cita`) = month(curdate()) and year(`citas`.`fecha_cita`) = year(curdate())) AS `citas_mes_actual` ;

-- --------------------------------------------------------

--
-- Estructura para la vista `vista_pacientes_resumen`
--
DROP TABLE IF EXISTS `vista_pacientes_resumen`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `vista_pacientes_resumen`  AS SELECT `p`.`id` AS `id`, `p`.`nombre_completo` AS `nombre_completo`, `p`.`dni` AS `dni`, `p`.`fecha_nacimiento` AS `fecha_nacimiento`, timestampdiff(YEAR,`p`.`fecha_nacimiento`,curdate()) AS `edad`, `p`.`genero` AS `genero`, `p`.`telefono` AS `telefono`, `p`.`email` AS `email`, `p`.`estado` AS `estado`, `p`.`fecha_registro` AS `fecha_registro`, (select count(0) from `citas` where `citas`.`paciente_id` = `p`.`id`) AS `total_citas`, (select max(`citas`.`fecha_cita`) from `citas` where `citas`.`paciente_id` = `p`.`id`) AS `ultima_cita` FROM `pacientes` AS `p` ORDER BY `p`.`nombre_completo` ASC ;

--
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `citas`
--
ALTER TABLE `citas`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_doctor_datetime` (`doctor_id`,`fecha_cita`,`hora_cita`),
  ADD KEY `especialidad_id` (`especialidad_id`),
  ADD KEY `usuario_creacion` (`usuario_creacion`),
  ADD KEY `idx_fecha_cita` (`fecha_cita`,`hora_cita`),
  ADD KEY `idx_paciente` (`paciente_id`),
  ADD KEY `idx_doctor` (`doctor_id`),
  ADD KEY `idx_estado` (`estado`),
  ADD KEY `idx_citas_fecha_estado` (`fecha_cita`,`estado`);

--
-- Indices de la tabla `configuracion`
--
ALTER TABLE `configuracion`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `clave` (`clave`);

--
-- Indices de la tabla `doctores`
--
ALTER TABLE `doctores`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_especialidad` (`especialidad_id`),
  ADD KEY `idx_usuario` (`usuario_id`);

--
-- Indices de la tabla `especialidades`
--
ALTER TABLE `especialidades`
  ADD PRIMARY KEY (`id`);

--
-- Indices de la tabla `historiales_medicos`
--
ALTER TABLE `historiales_medicos`
  ADD PRIMARY KEY (`id`),
  ADD KEY `doctor_id` (`doctor_id`),
  ADD KEY `idx_paciente_fecha` (`paciente_id`,`fecha_consulta`),
  ADD KEY `idx_cita` (`cita_id`),
  ADD KEY `idx_historiales_paciente_fecha` (`paciente_id`,`fecha_consulta`);

--
-- Indices de la tabla `logs_sistema`
--
ALTER TABLE `logs_sistema`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_usuario_fecha` (`usuario_id`,`fecha_accion`),
  ADD KEY `idx_tabla_accion` (`tabla_afectada`,`accion`);

--
-- Indices de la tabla `pacientes`
--
ALTER TABLE `pacientes`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `dni` (`dni`),
  ADD KEY `idx_dni` (`dni`),
  ADD KEY `idx_nombre` (`nombre_completo`),
  ADD KEY `idx_fecha_nacimiento` (`fecha_nacimiento`),
  ADD KEY `idx_pacientes_nombre_dni` (`nombre_completo`,`dni`);

--
-- Indices de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD KEY `idx_username` (`username`),
  ADD KEY `idx_rol` (`rol`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `citas`
--
ALTER TABLE `citas`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT de la tabla `configuracion`
--
ALTER TABLE `configuracion`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT de la tabla `doctores`
--
ALTER TABLE `doctores`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT de la tabla `especialidades`
--
ALTER TABLE `especialidades`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT de la tabla `historiales_medicos`
--
ALTER TABLE `historiales_medicos`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT de la tabla `logs_sistema`
--
ALTER TABLE `logs_sistema`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT de la tabla `pacientes`
--
ALTER TABLE `pacientes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- Restricciones para tablas volcadas
--

--
-- Filtros para la tabla `citas`
--
ALTER TABLE `citas`
  ADD CONSTRAINT `citas_ibfk_1` FOREIGN KEY (`paciente_id`) REFERENCES `pacientes` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `citas_ibfk_2` FOREIGN KEY (`doctor_id`) REFERENCES `doctores` (`id`),
  ADD CONSTRAINT `citas_ibfk_3` FOREIGN KEY (`especialidad_id`) REFERENCES `especialidades` (`id`),
  ADD CONSTRAINT `citas_ibfk_4` FOREIGN KEY (`usuario_creacion`) REFERENCES `usuarios` (`id`);

--
-- Filtros para la tabla `doctores`
--
ALTER TABLE `doctores`
  ADD CONSTRAINT `doctores_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `doctores_ibfk_2` FOREIGN KEY (`especialidad_id`) REFERENCES `especialidades` (`id`);

--
-- Filtros para la tabla `historiales_medicos`
--
ALTER TABLE `historiales_medicos`
  ADD CONSTRAINT `historiales_medicos_ibfk_1` FOREIGN KEY (`paciente_id`) REFERENCES `pacientes` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `historiales_medicos_ibfk_2` FOREIGN KEY (`cita_id`) REFERENCES `citas` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `historiales_medicos_ibfk_3` FOREIGN KEY (`doctor_id`) REFERENCES `doctores` (`id`);

--
-- Filtros para la tabla `logs_sistema`
--
ALTER TABLE `logs_sistema`
  ADD CONSTRAINT `logs_sistema_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
