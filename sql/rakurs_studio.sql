CREATE DATABASE IF NOT EXISTS rakurs_studio CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE rakurs_studio;

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `accounts` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `phone` varchar(16) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `recovery_hash` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `role` varchar(12) NOT NULL DEFAULT 'client',
  `auth_version` int(10) unsigned NOT NULL DEFAULT 1,
  `created_at_utc` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `phone` (`phone`),
  CONSTRAINT `chk_accounts_role` CHECK (`role` in ('client','admin'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `accounts` DISABLE KEYS */;
/*!40000 ALTER TABLE `accounts` ENABLE KEYS */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `booking_slots` (
  `room_id` int(10) unsigned NOT NULL,
  `slot_start` datetime NOT NULL,
  `booking_id` int(10) unsigned NOT NULL,
  PRIMARY KEY (`room_id`,`slot_start`),
  KEY `fk_slots_booking_room` (`booking_id`,`room_id`),
  CONSTRAINT `fk_slots_booking_room` FOREIGN KEY (`booking_id`, `room_id`) REFERENCES `bookings` (`id`, `room_id`) ON DELETE CASCADE,
  CONSTRAINT `chk_slots_on_hour` CHECK (cast(`slot_start` as time) >= '09:00:00' and cast(`slot_start` as time) < '21:00:00' and minute(`slot_start`) = 0 and second(`slot_start`) = 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `booking_slots` DISABLE KEYS */;
INSERT INTO `booking_slots` VALUES (1,'2026-12-20 13:00:00',1040),(2,'2026-12-20 12:00:00',1041),(1,'2026-12-20 14:00:00',1042),(1,'2026-12-20 15:00:00',1042);
/*!40000 ALTER TABLE `booking_slots` ENABLE KEYS */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `booking_statuses` (
  `code` varchar(20) NOT NULL,
  `name` varchar(100) NOT NULL,
  PRIMARY KEY (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `booking_statuses` DISABLE KEYS */;
INSERT INTO `booking_statuses` VALUES ('cancelled','Отменена'),('completed','Завершена'),('confirmed','Подтверждена'),('pending','На рассмотрении'),('rejected','Отклонена');
/*!40000 ALTER TABLE `booking_statuses` ENABLE KEYS */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `bookings` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `room_id` int(10) unsigned NOT NULL,
  `client_id` int(10) unsigned NOT NULL,
  `status_code` varchar(20) NOT NULL DEFAULT 'pending',
  `channel` varchar(12) NOT NULL DEFAULT 'website',
  `starts_at` datetime NOT NULL,
  `ends_at` datetime NOT NULL,
  `hourly_rate_snapshot` decimal(10,2) unsigned NOT NULL,
  `created_at_utc` timestamp NOT NULL DEFAULT current_timestamp(),
  `reviewed_by` int(10) unsigned DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_bookings_id_room` (`id`,`room_id`),
  KEY `ix_bookings_room_start` (`room_id`,`starts_at`),
  KEY `ix_bookings_status_start` (`status_code`,`starts_at`),
  KEY `fk_bookings_client` (`client_id`),
  KEY `fk_booking_reviewer` (`reviewed_by`),
  CONSTRAINT `fk_booking_reviewer` FOREIGN KEY (`reviewed_by`) REFERENCES `accounts` (`id`),
  CONSTRAINT `fk_bookings_client` FOREIGN KEY (`client_id`) REFERENCES `clients` (`id`),
  CONSTRAINT `fk_bookings_room` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`),
  CONSTRAINT `fk_bookings_status` FOREIGN KEY (`status_code`) REFERENCES `booking_statuses` (`code`),
  CONSTRAINT `chk_bookings_channel` CHECK (`channel` in ('website','phone')),
  CONSTRAINT `chk_bookings_interval` CHECK (`ends_at` > `starts_at` and cast(`starts_at` as date) = cast(`ends_at` as date) and cast(`starts_at` as time) >= '09:00:00' and cast(`ends_at` as time) <= '21:00:00' and minute(`starts_at`) = 0 and second(`starts_at`) = 0 and minute(`ends_at`) = 0 and second(`ends_at`) = 0),
  CONSTRAINT `chk_bookings_rate` CHECK (`hourly_rate_snapshot` > 0)
) ENGINE=InnoDB AUTO_INCREMENT=1044 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `bookings` DISABLE KEYS */;
INSERT INTO `bookings` VALUES (1040,1,3,'confirmed','website','2026-12-20 13:00:00','2026-12-20 14:00:00',2400.00,'2026-12-13 14:34:30',NULL),(1041,2,2,'confirmed','phone','2026-12-20 12:00:00','2026-12-20 13:00:00',2800.00,'2026-12-13 14:34:30',NULL),(1042,1,1,'pending','website','2026-12-20 14:00:00','2026-12-20 16:00:00',2400.00,'2026-12-13 14:34:30',NULL),(1043,3,2,'cancelled','phone','2026-12-19 10:00:00','2026-12-19 11:00:00',3200.00,'2026-12-13 14:34:30',NULL);
/*!40000 ALTER TABLE `bookings` ENABLE KEYS */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `clients` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `phone` varchar(16) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `phone` (`phone`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `clients` DISABLE KEYS */;
INSERT INTO `clients` VALUES (1,'Анна','+70000000001'),(2,'Илья','+70000000002'),(3,'Ольга','+70000000003');
/*!40000 ALTER TABLE `clients` ENABLE KEYS */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `room_photos` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `room_id` int(10) unsigned NOT NULL,
  `relative_path` varchar(255) NOT NULL,
  `alt_text` varchar(200) NOT NULL,
  `sort_order` smallint(5) unsigned NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_room_photos_order` (`room_id`,`sort_order`),
  CONSTRAINT `fk_room_photos_room` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `room_photos` DISABLE KEYS */;
INSERT INTO `room_photos` VALUES (1,1,'images/light.webp','Интерьер зала «Свет»',1),(2,2,'images/loft.webp','Интерьер зала «Лофт»',1),(3,3,'images/cyclo.webp','Интерьер зала «Циклорама»',1);
/*!40000 ALTER TABLE `room_photos` ENABLE KEYS */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `room_types` (
  `id` smallint(5) unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(32) NOT NULL,
  `name` varchar(100) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `code` (`code`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `room_types` DISABLE KEYS */;
INSERT INTO `room_types` VALUES (1,'daylight','Естественный свет'),(2,'interior','Интерьерный зал'),(3,'cyclorama','Циклорама');
/*!40000 ALTER TABLE `room_types` ENABLE KEYS */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `rooms` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `room_type_id` smallint(5) unsigned NOT NULL,
  `slug` varchar(64) NOT NULL,
  `name` varchar(100) NOT NULL,
  `description` text NOT NULL,
  `area_m2` decimal(6,2) unsigned NOT NULL,
  `capacity` smallint(5) unsigned NOT NULL,
  `hourly_rate` decimal(10,2) unsigned NOT NULL,
  `is_published` tinyint(3) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `slug` (`slug`),
  KEY `fk_rooms_type` (`room_type_id`),
  CONSTRAINT `fk_rooms_type` FOREIGN KEY (`room_type_id`) REFERENCES `room_types` (`id`),
  CONSTRAINT `chk_rooms_area` CHECK (`area_m2` > 0),
  CONSTRAINT `chk_rooms_capacity` CHECK (`capacity` > 0),
  CONSTRAINT `chk_rooms_rate` CHECK (`hourly_rate` > 0),
  CONSTRAINT `chk_rooms_published` CHECK (`is_published` in (0,1))
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `rooms` DISABLE KEYS */;
INSERT INTO `rooms` VALUES (1,1,'light','Свет','Панорамное окно, льняные шторы и импульсный свет.',48.00,8,2400.00,1),(2,2,'loft','Лофт','Тёмные фактуры, кожаная кушетка и направленный свет.',56.00,10,2800.00,1),(3,3,'cyclo','Циклорама','Белая циклорама и нейтральный пол.',64.00,10,3200.00,1);
/*!40000 ALTER TABLE `rooms` ENABLE KEYS */;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8;
/*!50001 CREATE VIEW `v_booking_summary` AS SELECT
 1 AS `id`,
  1 AS `room_name`,
  1 AS `client_name`,
  1 AS `channel`,
  1 AS `status_code`,
  1 AS `status_name`,
  1 AS `starts_at`,
  1 AS `ends_at`,
  1 AS `hourly_rate_snapshot`,
  1 AS `duration_hours`,
  1 AS `total_rub` */;
SET character_set_client = @saved_cs_client;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8;
/*!50001 CREATE VIEW `v_room_catalog` AS SELECT
 1 AS `id`,
  1 AS `slug`,
  1 AS `name`,
  1 AS `type_code`,
  1 AS `type_name`,
  1 AS `description`,
  1 AS `area_m2`,
  1 AS `capacity`,
  1 AS `hourly_rate`,
  1 AS `cover_path`,
  1 AS `cover_alt` */;
SET character_set_client = @saved_cs_client;
/*!50001 DROP VIEW IF EXISTS `v_booking_summary`*/;
/*!50001 SET @saved_cs_client          = @@character_set_client */;
/*!50001 SET @saved_cs_results         = @@character_set_results */;
/*!50001 SET @saved_col_connection     = @@collation_connection */;
/*!50001 SET character_set_client      = utf8mb4 */;
/*!50001 SET character_set_results     = utf8mb4 */;
/*!50001 SET collation_connection      = utf8mb4_general_ci */;
/*!50001 CREATE ALGORITHM=UNDEFINED */
/*!50013 SQL SECURITY INVOKER */
/*!50001 VIEW `v_booking_summary` AS select `b`.`id` AS `id`,`r`.`name` AS `room_name`,`c`.`name` AS `client_name`,`b`.`channel` AS `channel`,`b`.`status_code` AS `status_code`,`s`.`name` AS `status_name`,`b`.`starts_at` AS `starts_at`,`b`.`ends_at` AS `ends_at`,`b`.`hourly_rate_snapshot` AS `hourly_rate_snapshot`,timestampdiff(HOUR,`b`.`starts_at`,`b`.`ends_at`) AS `duration_hours`,timestampdiff(HOUR,`b`.`starts_at`,`b`.`ends_at`) * `b`.`hourly_rate_snapshot` AS `total_rub` from (((`bookings` `b` join `rooms` `r` on(`r`.`id` = `b`.`room_id`)) join `clients` `c` on(`c`.`id` = `b`.`client_id`)) join `booking_statuses` `s` on(`s`.`code` = `b`.`status_code`)) */;
/*!50001 SET character_set_client      = @saved_cs_client */;
/*!50001 SET character_set_results     = @saved_cs_results */;
/*!50001 SET collation_connection      = @saved_col_connection */;
/*!50001 DROP VIEW IF EXISTS `v_room_catalog`*/;
/*!50001 SET @saved_cs_client          = @@character_set_client */;
/*!50001 SET @saved_cs_results         = @@character_set_results */;
/*!50001 SET @saved_col_connection     = @@collation_connection */;
/*!50001 SET character_set_client      = utf8mb4 */;
/*!50001 SET character_set_results     = utf8mb4 */;
/*!50001 SET collation_connection      = utf8mb4_general_ci */;
/*!50001 CREATE ALGORITHM=UNDEFINED */
/*!50013 SQL SECURITY INVOKER */
/*!50001 VIEW `v_room_catalog` AS select `r`.`id` AS `id`,`r`.`slug` AS `slug`,`r`.`name` AS `name`,`t`.`code` AS `type_code`,`t`.`name` AS `type_name`,`r`.`description` AS `description`,`r`.`area_m2` AS `area_m2`,`r`.`capacity` AS `capacity`,`r`.`hourly_rate` AS `hourly_rate`,`p`.`relative_path` AS `cover_path`,`p`.`alt_text` AS `cover_alt` from ((`rooms` `r` join `room_types` `t` on(`t`.`id` = `r`.`room_type_id`)) left join `room_photos` `p` on(`p`.`room_id` = `r`.`id` and `p`.`sort_order` = 1)) where `r`.`is_published` = 1 */;
/*!50001 SET character_set_client      = @saved_cs_client */;
/*!50001 SET character_set_results     = @saved_cs_results */;
/*!50001 SET collation_connection      = @saved_col_connection */;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

