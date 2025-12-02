/*M!999999\- enable the sandbox mode */ 
-- MariaDB dump 10.19-12.1.2-MariaDB, for osx10.21 (arm64)
--
-- Host: localhost    Database: chichenitza
-- ------------------------------------------------------
-- Server version	12.1.2-MariaDB

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*M!100616 SET @OLD_NOTE_VERBOSITY=@@NOTE_VERBOSITY, NOTE_VERBOSITY=0 */;

--
-- Table structure for table `pasos_punto`
--

DROP TABLE IF EXISTS `pasos_punto`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `pasos_punto` (
  `id_paso` int(11) NOT NULL AUTO_INCREMENT,
  `id_punto` int(11) NOT NULL,
  `orden` int(11) NOT NULL,
  `titulo_paso` varchar(150) DEFAULT NULL,
  `texto_paso` text NOT NULL,
  `imagen_paso` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id_paso`),
  UNIQUE KEY `id_punto` (`id_punto`,`orden`),
  CONSTRAINT `fk_paso_punto` FOREIGN KEY (`id_punto`) REFERENCES `puntos_interes` (`id_punto`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pasos_punto`
--

LOCK TABLES `pasos_punto` WRITE;
/*!40000 ALTER TABLE `pasos_punto` DISABLE KEYS */;
set autocommit=0;
INSERT INTO `pasos_punto` VALUES
(1,1,1,'Introducción','El Templo de Kukulkán es la pirámide principal de Chichén Itzá y uno de los íconos de la cultura maya.',NULL),
(2,1,2,'Arquitectura','La pirámide tiene cuatro escalinatas y está alineada con fenómenos astronómicos como los equinoccios.',NULL),
(3,1,3,'Curiosidades','Durante los equinoccios, la luz y la sombra crean el efecto de una serpiente descendiendo por la escalinata.',NULL);
/*!40000 ALTER TABLE `pasos_punto` ENABLE KEYS */;
UNLOCK TABLES;
commit;

--
-- Table structure for table `progreso_punto_usuario`
--

DROP TABLE IF EXISTS `progreso_punto_usuario`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `progreso_punto_usuario` (
  `id_usuario` int(11) NOT NULL,
  `id_punto` int(11) NOT NULL,
  `paso_actual` int(11) NOT NULL,
  PRIMARY KEY (`id_usuario`,`id_punto`),
  KEY `fk_prog_punto` (`id_punto`),
  CONSTRAINT `fk_prog_punto` FOREIGN KEY (`id_punto`) REFERENCES `puntos_interes` (`id_punto`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_prog_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id_usuario`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `progreso_punto_usuario`
--

LOCK TABLES `progreso_punto_usuario` WRITE;
/*!40000 ALTER TABLE `progreso_punto_usuario` DISABLE KEYS */;
set autocommit=0;
/*!40000 ALTER TABLE `progreso_punto_usuario` ENABLE KEYS */;
UNLOCK TABLES;
commit;

--
-- Table structure for table `puntos_interes`
--

DROP TABLE IF EXISTS `puntos_interes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `puntos_interes` (
  `id_punto` int(11) NOT NULL AUTO_INCREMENT,
  `id_zona` int(11) NOT NULL,
  `nombre` varchar(120) NOT NULL,
  `descripcion_resumen` text NOT NULL,
  `imagen_principal` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id_punto`),
  UNIQUE KEY `id_zona` (`id_zona`,`nombre`),
  CONSTRAINT `fk_punto_zona` FOREIGN KEY (`id_zona`) REFERENCES `zonas_geograficas` (`id_zona`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `puntos_interes`
--

LOCK TABLES `puntos_interes` WRITE;
/*!40000 ALTER TABLE `puntos_interes` DISABLE KEYS */;
set autocommit=0;
INSERT INTO `puntos_interes` VALUES
(1,1,'Templo de Kukulkán','Pirámide principal y símbolo de Chichén Itzá.','kukulkan.jpg'),
(2,1,'Juego de Pelota','El campo de juego de pelota más grande de Mesoamérica.','juego_pelota.jpg'),
(3,1,'El Caracol','Antiguo observatorio astronómico.','caracol.jpg'),
(4,1,'Templo de los Guerreros y Mil Columnas','Conjunto arquitectónico con columnas y relieves de guerreros.','mil_columnas.jpg'),
(5,1,'Cenote Sagrado','Cenote utilizado con fines ceremoniales y rituales.','cenote_sagrado.jpg');
/*!40000 ALTER TABLE `puntos_interes` ENABLE KEYS */;
UNLOCK TABLES;
commit;

--
-- Table structure for table `usuarios`
--

DROP TABLE IF EXISTS `usuarios`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `usuarios` (
  `id_usuario` int(11) NOT NULL AUTO_INCREMENT,
  `nombre` varchar(100) NOT NULL,
  `email` varchar(150) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `rol` enum('turista','guia','admin') NOT NULL DEFAULT 'turista',
  `creado_en` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_usuario`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `usuarios`
--

LOCK TABLES `usuarios` WRITE;
/*!40000 ALTER TABLE `usuarios` DISABLE KEYS */;
set autocommit=0;
INSERT INTO `usuarios` VALUES
(1,'Admin Chichen','admin@chichenitza.com','admin123','admin','2025-11-28 23:23:34'),
(2,'Guía Principal','guia@chichenitza.com','guia123','guia','2025-11-28 23:23:34'),
(3,'Turista Demo','turista@chichenitza.com','turista123','turista','2025-11-28 23:23:34'),
(4,'Efrain Gomez','efrag234@gmail.com','$2y$12$J/jg9yF63WnNvOYm2WFkkuoxB7gH3/o2zujxdk7jB3ssRVUrAurcW','turista','2025-11-29 00:23:21');
/*!40000 ALTER TABLE `usuarios` ENABLE KEYS */;
UNLOCK TABLES;
commit;

--
-- Table structure for table `zonas_geograficas`
--

DROP TABLE IF EXISTS `zonas_geograficas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `zonas_geograficas` (
  `id_zona` int(11) NOT NULL AUTO_INCREMENT,
  `nombre` varchar(100) NOT NULL,
  `descripcion` text DEFAULT NULL,
  `id_guia` int(11) DEFAULT NULL,
  PRIMARY KEY (`id_zona`),
  UNIQUE KEY `nombre` (`nombre`),
  KEY `fk_zona_guia` (`id_guia`),
  CONSTRAINT `fk_zona_guia` FOREIGN KEY (`id_guia`) REFERENCES `usuarios` (`id_usuario`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `zonas_geograficas`
--

LOCK TABLES `zonas_geograficas` WRITE;
/*!40000 ALTER TABLE `zonas_geograficas` DISABLE KEYS */;
set autocommit=0;
INSERT INTO `zonas_geograficas` VALUES
(1,'Zona Principal','Área principal de los recorridos de Chichén Itzá.',2);
/*!40000 ALTER TABLE `zonas_geograficas` ENABLE KEYS */;
UNLOCK TABLES;
commit;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*M!100616 SET NOTE_VERBOSITY=@OLD_NOTE_VERBOSITY */;

-- Dump completed on 2025-11-29  0:45:24
