-- Doeta 360 Workforce - 02 Data (Super Admin sumber tunggal, migrations)
-- Import setelah 01_schema.sql: mysql -u root -p nama_database < 02_data.sql
-- Login: SA-0001 / superadmin@workforce360.test / password
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS=0;


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!50503 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

LOCK TABLES `migrations` WRITE;
/*!40000 ALTER TABLE `migrations` DISABLE KEYS */;
INSERT INTO `migrations` VALUES (1,'0001_01_01_000000_create_users_table',1),(2,'0001_01_01_000001_create_cache_table',1),(3,'0001_01_01_000002_create_jobs_table',1),(4,'2026_12_19_074336_add_role_fields_to_users_table',1),(5,'2026_12_19_074337_create_employees_table',1),(6,'2026_12_19_082123_create_locations_table',1),(7,'2026_12_19_082124_create_divisions_table',1),(8,'2026_12_19_082125_create_manpower_requests_table',1),(9,'2026_12_19_082126_create_manpower_request_items_table',1),(10,'2026_12_19_082127_create_shift_slots_table',1),(11,'2026_12_19_082128_create_shift_assignments_table',1),(12,'2026_12_19_082129_create_shift_assignment_events_table',1),(13,'2026_12_19_082130_create_roster_revisions_table',1),(14,'2026_12_19_082622_add_roster_sent_at_to_manpower_requests_table',1),(15,'2026_12_19_082757_add_schedule_columns_to_shift_assignments_table',1),(16,'2026_12_19_085352_make_end_time_nullable_on_shift_tables',1),(17,'2026_12_19_092202_add_planned_duration_minutes_to_shift_tables',1),(18,'2026_12_20_100000_create_attendance_tokens_table',1),(19,'2026_12_20_100001_create_attendances_table',1),(20,'2026_12_20_100002_add_gps_columns_to_attendances_table',1),(21,'2026_12_21_100000_create_payrolls_table',1),(22,'2026_12_21_110000_create_payroll_batches_table',1),(23,'2026_12_21_110001_add_batch_fields_to_payrolls_table',1),(24,'2026_12_21_110002_create_attendance_revisions_table',1),(25,'2026_12_21_120000_add_rejection_fields_to_payroll_batches_table',1),(26,'2026_12_21_120001_add_soft_deletes_to_attendances_table',1),(27,'2026_12_21_120002_add_soft_deletes_to_payrolls_table',1),(28,'2026_12_27_100000_add_registration_fields_to_employees_table',1),(29,'2026_12_27_100001_add_token_permission_to_users_table',1),(30,'2026_12_27_100002_create_registration_tokens_table',1),(31,'2026_12_27_100003_create_app_settings_table',1),(32,'2026_12_27_100004_add_transfer_fee_snapshot_to_payroll_batches_table',1),(33,'2026_12_27_100005_create_audit_logs_table',1),(34,'2026_12_28_100000_create_pic_divisions_table',1),(35,'2026_12_28_100001_add_user_management_fields_to_users_table',1),(36,'2026_12_28_110000_add_login_id_to_users_table',1);
/*!40000 ALTER TABLE `migrations` ENABLE KEYS */;
UNLOCK TABLES;

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,'SA-0001','Super Admin','superadmin@workforce360.test',NULL,NULL,'$2y$12$5OUOPmOyDPIzxmI3214urO9e1J5A8WEQX5oqjbi049r0RgbA1hQbS','super_admin',NULL,1,0,NULL,NULL,NULL,'2026-12-27 09:56:38','2026-12-27 09:56:38',0);
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

