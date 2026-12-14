/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;
DROP TABLE IF EXISTS `academic_cycle_sections`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `academic_cycle_sections` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `school_id` bigint unsigned NOT NULL,
  `academic_year_id` bigint unsigned NOT NULL,
  `academic_level_id` bigint unsigned NOT NULL,
  `homeroom_teacher_id` bigint unsigned DEFAULT NULL,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `label` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `stream` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `shift` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `language` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `room` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `capacity` smallint unsigned DEFAULT NULL,
  `position` smallint unsigned NOT NULL DEFAULT '0',
  `status` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `academic_cycle_sections_identity_unique` (`school_id`,`academic_year_id`,`academic_level_id`,`name`),
  KEY `academic_cycle_sections_academic_year_id_foreign` (`academic_year_id`),
  KEY `academic_cycle_sections_academic_level_id_foreign` (`academic_level_id`),
  KEY `academic_cycle_sections_homeroom_teacher_id_foreign` (`homeroom_teacher_id`),
  KEY `academic_cycle_sections_listing_index` (`school_id`,`academic_year_id`,`status`,`position`),
  CONSTRAINT `academic_cycle_sections_academic_level_id_foreign` FOREIGN KEY (`academic_level_id`) REFERENCES `academic_levels` (`id`) ON DELETE CASCADE,
  CONSTRAINT `academic_cycle_sections_academic_year_id_foreign` FOREIGN KEY (`academic_year_id`) REFERENCES `academic_years` (`id`) ON DELETE CASCADE,
  CONSTRAINT `academic_cycle_sections_homeroom_teacher_id_foreign` FOREIGN KEY (`homeroom_teacher_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `academic_cycle_sections_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `academic_levels`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `academic_levels` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `school_id` bigint unsigned NOT NULL,
  `parent_id` bigint unsigned DEFAULT NULL,
  `is_group` tinyint(1) NOT NULL DEFAULT '0',
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `code` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `position` smallint unsigned NOT NULL DEFAULT '0',
  `status` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `academic_levels_school_id_name_unique` (`school_id`,`name`),
  UNIQUE KEY `academic_levels_school_id_code_unique` (`school_id`,`code`),
  KEY `academic_levels_parent_id_foreign` (`parent_id`),
  KEY `academic_levels_school_id_status_position_index` (`school_id`,`status`,`position`),
  CONSTRAINT `academic_levels_parent_id_foreign` FOREIGN KEY (`parent_id`) REFERENCES `academic_levels` (`id`) ON DELETE SET NULL,
  CONSTRAINT `academic_levels_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `academic_period_status_changes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `academic_period_status_changes` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `period_type` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `period_id` bigint unsigned NOT NULL,
  `from_status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `to_status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `changed_by` bigint unsigned DEFAULT NULL,
  `reason` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `checklist` json DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `academic_period_status_changes_period_type_period_id_index` (`period_type`,`period_id`),
  KEY `academic_period_status_changes_changed_by_foreign` (`changed_by`),
  CONSTRAINT `academic_period_status_changes_changed_by_foreign` FOREIGN KEY (`changed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `academic_periods`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `academic_periods` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `label` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `type` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'semester',
  `position` smallint unsigned NOT NULL DEFAULT '1',
  `starts_on` date DEFAULT NULL,
  `ends_on` date DEFAULT NULL,
  `academic_year_id` bigint unsigned DEFAULT NULL,
  `parent_id` bigint unsigned DEFAULT NULL,
  `school_id` bigint unsigned NOT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'open',
  `check_result` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `semesters_school_id_foreign` (`school_id`),
  KEY `semesters_status_index` (`status`),
  KEY `semesters_academic_year_id_position_index` (`academic_year_id`,`position`),
  KEY `academic_periods_parent_id_foreign` (`parent_id`),
  CONSTRAINT `academic_periods_parent_id_foreign` FOREIGN KEY (`parent_id`) REFERENCES `academic_periods` (`id`) ON DELETE CASCADE,
  CONSTRAINT `semesters_academic_year_id_foreign` FOREIGN KEY (`academic_year_id`) REFERENCES `academic_years` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `semesters_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `academic_year_student_record`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `academic_year_student_record` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `academic_year_id` bigint unsigned NOT NULL,
  `student_record_id` bigint unsigned NOT NULL,
  `academic_cycle_section_id` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `academic_year_student_record_academic_year_id_foreign` (`academic_year_id`),
  KEY `academic_year_student_record_student_record_id_foreign` (`student_record_id`),
  KEY `academic_year_student_record_academic_cycle_section_id_foreign` (`academic_cycle_section_id`),
  CONSTRAINT `academic_year_student_record_academic_cycle_section_id_foreign` FOREIGN KEY (`academic_cycle_section_id`) REFERENCES `academic_cycle_sections` (`id`) ON DELETE SET NULL,
  CONSTRAINT `academic_year_student_record_academic_year_id_foreign` FOREIGN KEY (`academic_year_id`) REFERENCES `academic_years` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `academic_year_student_record_student_record_id_foreign` FOREIGN KEY (`student_record_id`) REFERENCES `student_records` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `academic_years`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `academic_years` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `start_year` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `stop_year` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `starts_on` date DEFAULT NULL,
  `ends_on` date DEFAULT NULL,
  `school_id` bigint unsigned NOT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'open',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `academic_years_school_id_foreign` (`school_id`),
  KEY `academic_years_status_index` (`status`),
  CONSTRAINT `academic_years_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `account_invitations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `account_invitations` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL,
  `invited_by` bigint unsigned DEFAULT NULL,
  `token_hash` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `expires_at` timestamp NOT NULL,
  `accepted_at` timestamp NULL DEFAULT NULL,
  `revoked_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `account_invitations_token_hash_unique` (`token_hash`),
  KEY `account_invitations_invited_by_foreign` (`invited_by`),
  KEY `account_invitations_user_id_accepted_at_revoked_at_index` (`user_id`,`accepted_at`,`revoked_at`),
  CONSTRAINT `account_invitations_invited_by_foreign` FOREIGN KEY (`invited_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `account_invitations_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `admission_waitlist_entries`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `admission_waitlist_entries` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `school_id` bigint unsigned NOT NULL,
  `academic_year_id` bigint unsigned NOT NULL,
  `academic_cycle_section_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned NOT NULL,
  `created_by` bigint unsigned DEFAULT NULL,
  `offered_by` bigint unsigned DEFAULT NULL,
  `decided_by` bigint unsigned DEFAULT NULL,
  `status` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `priority` int unsigned NOT NULL DEFAULT '0',
  `position` int unsigned NOT NULL,
  `decision_reason` text COLLATE utf8mb4_unicode_ci,
  `offered_at` timestamp NULL DEFAULT NULL,
  `decided_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `admission_waitlist_entries_academic_year_id_foreign` (`academic_year_id`),
  KEY `admission_waitlist_entries_academic_cycle_section_id_foreign` (`academic_cycle_section_id`),
  KEY `admission_waitlist_entries_user_id_foreign` (`user_id`),
  KEY `admission_waitlist_entries_created_by_foreign` (`created_by`),
  KEY `admission_waitlist_entries_offered_by_foreign` (`offered_by`),
  KEY `admission_waitlist_entries_decided_by_foreign` (`decided_by`),
  KEY `admission_waitlist_queue_index` (`school_id`,`academic_cycle_section_id`,`status`,`priority`,`position`),
  KEY `admission_waitlist_person_index` (`school_id`,`user_id`,`status`),
  CONSTRAINT `admission_waitlist_entries_academic_cycle_section_id_foreign` FOREIGN KEY (`academic_cycle_section_id`) REFERENCES `academic_cycle_sections` (`id`) ON DELETE CASCADE,
  CONSTRAINT `admission_waitlist_entries_academic_year_id_foreign` FOREIGN KEY (`academic_year_id`) REFERENCES `academic_years` (`id`) ON DELETE CASCADE,
  CONSTRAINT `admission_waitlist_entries_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `admission_waitlist_entries_decided_by_foreign` FOREIGN KEY (`decided_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `admission_waitlist_entries_offered_by_foreign` FOREIGN KEY (`offered_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `admission_waitlist_entries_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE,
  CONSTRAINT `admission_waitlist_entries_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `assessment_template_applications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `assessment_template_applications` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `assessment_template_id` bigint unsigned NOT NULL,
  `course_offering_id` bigint unsigned NOT NULL,
  `applied_by` bigint unsigned DEFAULT NULL,
  `applied_at` timestamp NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `assessment_template_applications_assessment_template_id_foreign` (`assessment_template_id`),
  KEY `assessment_template_applications_applied_by_foreign` (`applied_by`),
  KEY `assessment_template_applications_offering_applied_index` (`course_offering_id`,`applied_at`),
  CONSTRAINT `assessment_template_applications_applied_by_foreign` FOREIGN KEY (`applied_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `assessment_template_applications_assessment_template_id_foreign` FOREIGN KEY (`assessment_template_id`) REFERENCES `assessment_templates` (`id`) ON DELETE CASCADE,
  CONSTRAINT `assessment_template_applications_course_offering_id_foreign` FOREIGN KEY (`course_offering_id`) REFERENCES `course_offerings` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `assessment_template_categories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `assessment_template_categories` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `assessment_template_id` bigint unsigned NOT NULL,
  `parent_id` bigint unsigned DEFAULT NULL,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `aggregation` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'weighted_mean',
  `weight` decimal(8,3) NOT NULL DEFAULT '1.000',
  `position` smallint unsigned NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `assessment_template_categories_parent_id_foreign` (`parent_id`),
  KEY `assessment_template_categories_template_position_index` (`assessment_template_id`,`position`),
  CONSTRAINT `assessment_template_categories_assessment_template_id_foreign` FOREIGN KEY (`assessment_template_id`) REFERENCES `assessment_templates` (`id`) ON DELETE CASCADE,
  CONSTRAINT `assessment_template_categories_parent_id_foreign` FOREIGN KEY (`parent_id`) REFERENCES `assessment_template_categories` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `assessment_template_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `assessment_template_items` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `assessment_template_id` bigint unsigned NOT NULL,
  `assessment_template_category_id` bigint unsigned DEFAULT NULL,
  `name` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `type` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'numeric',
  `grading_scale_id` bigint unsigned DEFAULT NULL,
  `max_points` decimal(8,2) DEFAULT NULL,
  `weight` decimal(8,3) NOT NULL DEFAULT '1.000',
  `position` smallint unsigned NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `assessment_template_items_grading_scale_id_foreign` (`grading_scale_id`),
  KEY `assessment_template_items_template_position_index` (`assessment_template_id`,`position`),
  KEY `assessment_template_items_category_foreign` (`assessment_template_category_id`),
  CONSTRAINT `assessment_template_items_assessment_template_id_foreign` FOREIGN KEY (`assessment_template_id`) REFERENCES `assessment_templates` (`id`) ON DELETE CASCADE,
  CONSTRAINT `assessment_template_items_category_foreign` FOREIGN KEY (`assessment_template_category_id`) REFERENCES `assessment_template_categories` (`id`) ON DELETE SET NULL,
  CONSTRAINT `assessment_template_items_grading_scale_id_foreign` FOREIGN KEY (`grading_scale_id`) REFERENCES `grading_scales` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `assessment_templates`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `assessment_templates` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `school_id` bigint unsigned NOT NULL,
  `name` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `assessment_templates_school_id_name_unique` (`school_id`,`name`),
  KEY `assessment_templates_created_by_foreign` (`created_by`),
  KEY `assessment_templates_school_id_is_active_index` (`school_id`,`is_active`),
  CONSTRAINT `assessment_templates_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `assessment_templates_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `attendance_changes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `attendance_changes` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `attendance_record_id` bigint unsigned NOT NULL,
  `from_status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `to_status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `reason` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `changed_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `attendance_changes_attendance_record_id_foreign` (`attendance_record_id`),
  KEY `attendance_changes_changed_by_foreign` (`changed_by`),
  CONSTRAINT `attendance_changes_attendance_record_id_foreign` FOREIGN KEY (`attendance_record_id`) REFERENCES `attendance_records` (`id`) ON DELETE CASCADE,
  CONSTRAINT `attendance_changes_changed_by_foreign` FOREIGN KEY (`changed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `attendance_records`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `attendance_records` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `school_id` bigint unsigned NOT NULL,
  `student_record_id` bigint unsigned NOT NULL,
  `academic_year_id` bigint unsigned NOT NULL,
  `academic_period_id` bigint unsigned DEFAULT NULL,
  `subject_id` bigint unsigned DEFAULT NULL,
  `course_offering_id` bigint unsigned DEFAULT NULL,
  `timetable_time_slot_id` bigint unsigned DEFAULT NULL,
  `kind` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'daily',
  `register_key` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `attended_on` date NOT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'not_recorded',
  `reason` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `source` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'teacher',
  `recorded_by` bigint unsigned DEFAULT NULL,
  `recorded_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `academic_cycle_section_id` bigint unsigned DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `attendance_one_record_per_register` (`student_record_id`,`attended_on`,`register_key`),
  KEY `attendance_records_academic_year_id_foreign` (`academic_year_id`),
  KEY `attendance_records_subject_id_foreign` (`subject_id`),
  KEY `attendance_records_recorded_by_foreign` (`recorded_by`),
  KEY `attendance_records_school_id_attended_on_index` (`school_id`,`attended_on`),
  KEY `attendance_records_academic_period_id_foreign` (`academic_period_id`),
  KEY `attendance_records_academic_cycle_section_id_attended_on_index` (`academic_cycle_section_id`,`attended_on`),
  KEY `attendance_records_timetable_time_slot_id_foreign` (`timetable_time_slot_id`),
  KEY `attendance_records_course_offering_id_attended_on_index` (`course_offering_id`,`attended_on`),
  CONSTRAINT `attendance_records_academic_cycle_section_id_foreign` FOREIGN KEY (`academic_cycle_section_id`) REFERENCES `academic_cycle_sections` (`id`) ON DELETE SET NULL,
  CONSTRAINT `attendance_records_academic_period_id_foreign` FOREIGN KEY (`academic_period_id`) REFERENCES `academic_periods` (`id`) ON DELETE SET NULL,
  CONSTRAINT `attendance_records_academic_year_id_foreign` FOREIGN KEY (`academic_year_id`) REFERENCES `academic_years` (`id`) ON DELETE CASCADE,
  CONSTRAINT `attendance_records_course_offering_id_foreign` FOREIGN KEY (`course_offering_id`) REFERENCES `course_offerings` (`id`) ON DELETE SET NULL,
  CONSTRAINT `attendance_records_recorded_by_foreign` FOREIGN KEY (`recorded_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `attendance_records_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE,
  CONSTRAINT `attendance_records_student_record_id_foreign` FOREIGN KEY (`student_record_id`) REFERENCES `student_records` (`id`) ON DELETE CASCADE,
  CONSTRAINT `attendance_records_subject_id_foreign` FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`id`) ON DELETE SET NULL,
  CONSTRAINT `attendance_records_timetable_time_slot_id_foreign` FOREIGN KEY (`timetable_time_slot_id`) REFERENCES `timetable_time_slots` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `audit_events`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `audit_events` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `school_id` bigint unsigned DEFAULT NULL,
  `actor_id` bigint unsigned DEFAULT NULL,
  `action` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `subject_type` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `subject_id` bigint unsigned DEFAULT NULL,
  `context` json DEFAULT NULL,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `audit_events_subject_type_subject_id_index` (`subject_type`,`subject_id`),
  KEY `audit_events_school_id_action_created_at_index` (`school_id`,`action`,`created_at`),
  KEY `audit_events_actor_id_created_at_index` (`actor_id`,`created_at`),
  CONSTRAINT `audit_events_actor_id_foreign` FOREIGN KEY (`actor_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `audit_events_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `billing_groups`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `billing_groups` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `organization_id` bigint unsigned NOT NULL,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `billing_groups_organization_id_name_unique` (`organization_id`,`name`),
  CONSTRAINT `billing_groups_organization_id_foreign` FOREIGN KEY (`organization_id`) REFERENCES `organizations` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `boarding_places`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `boarding_places` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `school_id` bigint unsigned NOT NULL,
  `student_record_id` bigint unsigned NOT NULL,
  `dormitory_bed_id` bigint unsigned DEFAULT NULL,
  `academic_year_id` bigint unsigned DEFAULT NULL,
  `effective_on` date NOT NULL,
  `reason` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `changed_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `boarding_places_school_id_foreign` (`school_id`),
  KEY `boarding_places_academic_year_id_foreign` (`academic_year_id`),
  KEY `boarding_places_changed_by_foreign` (`changed_by`),
  KEY `boarding_places_student_index` (`student_record_id`,`effective_on`),
  KEY `boarding_places_dormitory_bed_id_index` (`dormitory_bed_id`),
  CONSTRAINT `boarding_places_academic_year_id_foreign` FOREIGN KEY (`academic_year_id`) REFERENCES `academic_years` (`id`) ON DELETE SET NULL,
  CONSTRAINT `boarding_places_changed_by_foreign` FOREIGN KEY (`changed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `boarding_places_dormitory_bed_id_foreign` FOREIGN KEY (`dormitory_bed_id`) REFERENCES `dormitory_beds` (`id`) ON DELETE SET NULL,
  CONSTRAINT `boarding_places_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE,
  CONSTRAINT `boarding_places_student_record_id_foreign` FOREIGN KEY (`student_record_id`) REFERENCES `student_records` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `boarding_residence_school`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `boarding_residence_school` (
  `boarding_residence_id` bigint unsigned NOT NULL,
  `school_id` bigint unsigned NOT NULL,
  `linked_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  UNIQUE KEY `boarding_residence_school_boarding_residence_id_school_id_unique` (`boarding_residence_id`,`school_id`),
  KEY `boarding_residence_school_school_id_foreign` (`school_id`),
  KEY `boarding_residence_school_linked_by_foreign` (`linked_by`),
  CONSTRAINT `boarding_residence_school_boarding_residence_id_foreign` FOREIGN KEY (`boarding_residence_id`) REFERENCES `boarding_residences` (`id`) ON DELETE CASCADE,
  CONSTRAINT `boarding_residence_school_linked_by_foreign` FOREIGN KEY (`linked_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `boarding_residence_school_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `boarding_residences`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `boarding_residences` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `organization_id` bigint unsigned NOT NULL,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `boarding_residences_organization_id_name_unique` (`organization_id`,`name`),
  CONSTRAINT `boarding_residences_organization_id_foreign` FOREIGN KEY (`organization_id`) REFERENCES `organizations` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `boarding_roll_entries`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `boarding_roll_entries` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `school_id` bigint unsigned NOT NULL,
  `boarding_roll_id` bigint unsigned NOT NULL,
  `student_record_id` bigint unsigned NOT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'not_recorded',
  `location` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `note` varchar(1000) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `recorded_by` bigint unsigned DEFAULT NULL,
  `recorded_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `boarding_roll_entries_one_per_student` (`boarding_roll_id`,`student_record_id`),
  KEY `boarding_roll_entries_student_record_id_foreign` (`student_record_id`),
  KEY `boarding_roll_entries_recorded_by_foreign` (`recorded_by`),
  KEY `boarding_roll_entries_school_id_status_index` (`school_id`,`status`),
  CONSTRAINT `boarding_roll_entries_boarding_roll_id_foreign` FOREIGN KEY (`boarding_roll_id`) REFERENCES `boarding_rolls` (`id`) ON DELETE CASCADE,
  CONSTRAINT `boarding_roll_entries_recorded_by_foreign` FOREIGN KEY (`recorded_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `boarding_roll_entries_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE,
  CONSTRAINT `boarding_roll_entries_student_record_id_foreign` FOREIGN KEY (`student_record_id`) REFERENCES `student_records` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `boarding_rolls`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `boarding_rolls` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `school_id` bigint unsigned NOT NULL,
  `dormitory_id` bigint unsigned NOT NULL,
  `type` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `taken_on` date NOT NULL,
  `completed_at` timestamp NULL DEFAULT NULL,
  `started_by` bigint unsigned DEFAULT NULL,
  `completed_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `boarding_rolls_one_per_house_type_day` (`dormitory_id`,`type`,`taken_on`),
  KEY `boarding_rolls_started_by_foreign` (`started_by`),
  KEY `boarding_rolls_completed_by_foreign` (`completed_by`),
  KEY `boarding_rolls_school_id_taken_on_index` (`school_id`,`taken_on`),
  CONSTRAINT `boarding_rolls_completed_by_foreign` FOREIGN KEY (`completed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `boarding_rolls_dormitory_id_foreign` FOREIGN KEY (`dormitory_id`) REFERENCES `dormitories` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `boarding_rolls_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE,
  CONSTRAINT `boarding_rolls_started_by_foreign` FOREIGN KEY (`started_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `boarding_supervisions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `boarding_supervisions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `school_id` bigint unsigned NOT NULL,
  `dormitory_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned NOT NULL,
  `role` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `starts_on` date NOT NULL,
  `ends_on` date DEFAULT NULL,
  `assigned_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `boarding_supervisions_school_id_foreign` (`school_id`),
  KEY `boarding_supervisions_user_id_foreign` (`user_id`),
  KEY `boarding_supervisions_assigned_by_foreign` (`assigned_by`),
  KEY `boarding_supervisions_house_index` (`dormitory_id`,`starts_on`),
  CONSTRAINT `boarding_supervisions_assigned_by_foreign` FOREIGN KEY (`assigned_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `boarding_supervisions_dormitory_id_foreign` FOREIGN KEY (`dormitory_id`) REFERENCES `dormitories` (`id`) ON DELETE CASCADE,
  CONSTRAINT `boarding_supervisions_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE,
  CONSTRAINT `boarding_supervisions_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `budgets`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `budgets` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `school_id` bigint unsigned NOT NULL,
  `academic_year_id` bigint unsigned NOT NULL,
  `academic_period_id` bigint unsigned DEFAULT NULL,
  `ledger_account_id` bigint unsigned NOT NULL,
  `program_id` bigint unsigned DEFAULT NULL,
  `fund` varchar(60) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `amount` decimal(15,2) NOT NULL,
  `note` text COLLATE utf8mb4_unicode_ci,
  `scope_hash` char(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `set_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `budgets_school_id_scope_hash_unique` (`school_id`,`scope_hash`),
  KEY `budgets_academic_year_id_foreign` (`academic_year_id`),
  KEY `budgets_academic_period_id_foreign` (`academic_period_id`),
  KEY `budgets_ledger_account_id_foreign` (`ledger_account_id`),
  KEY `budgets_program_id_foreign` (`program_id`),
  KEY `budgets_set_by_foreign` (`set_by`),
  KEY `budgets_cycle_index` (`school_id`,`academic_year_id`),
  CONSTRAINT `budgets_academic_period_id_foreign` FOREIGN KEY (`academic_period_id`) REFERENCES `academic_periods` (`id`) ON DELETE CASCADE,
  CONSTRAINT `budgets_academic_year_id_foreign` FOREIGN KEY (`academic_year_id`) REFERENCES `academic_years` (`id`) ON DELETE CASCADE,
  CONSTRAINT `budgets_ledger_account_id_foreign` FOREIGN KEY (`ledger_account_id`) REFERENCES `ledger_accounts` (`id`) ON DELETE CASCADE,
  CONSTRAINT `budgets_program_id_foreign` FOREIGN KEY (`program_id`) REFERENCES `programs` (`id`) ON DELETE SET NULL,
  CONSTRAINT `budgets_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE,
  CONSTRAINT `budgets_set_by_foreign` FOREIGN KEY (`set_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `calendar_event_audiences`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `calendar_event_audiences` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `calendar_event_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `role` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `academic_cycle_section_id` bigint unsigned DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `calendar_event_audiences_calendar_event_id_foreign` (`calendar_event_id`),
  KEY `calendar_event_audiences_user_id_foreign` (`user_id`),
  KEY `calendar_event_audiences_academic_cycle_section_id_index` (`academic_cycle_section_id`),
  CONSTRAINT `calendar_event_audiences_academic_cycle_section_id_foreign` FOREIGN KEY (`academic_cycle_section_id`) REFERENCES `academic_cycle_sections` (`id`) ON DELETE SET NULL,
  CONSTRAINT `calendar_event_audiences_calendar_event_id_foreign` FOREIGN KEY (`calendar_event_id`) REFERENCES `calendar_events` (`id`) ON DELETE CASCADE,
  CONSTRAINT `calendar_event_audiences_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `calendar_events`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `calendar_events` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `school_id` bigint unsigned NOT NULL,
  `academic_year_id` bigint unsigned DEFAULT NULL,
  `academic_period_id` bigint unsigned DEFAULT NULL,
  `title` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `type` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'other',
  `location` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_all_day` tinyint(1) NOT NULL DEFAULT '1',
  `is_published` tinyint(1) NOT NULL DEFAULT '0',
  `starts_at` datetime NOT NULL,
  `ends_at` datetime NOT NULL,
  `created_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `calendar_events_academic_year_id_foreign` (`academic_year_id`),
  KEY `calendar_events_created_by_foreign` (`created_by`),
  KEY `calendar_events_school_id_starts_at_index` (`school_id`,`starts_at`),
  KEY `calendar_events_academic_period_id_foreign` (`academic_period_id`),
  CONSTRAINT `calendar_events_academic_period_id_foreign` FOREIGN KEY (`academic_period_id`) REFERENCES `academic_periods` (`id`) ON DELETE SET NULL,
  CONSTRAINT `calendar_events_academic_year_id_foreign` FOREIGN KEY (`academic_year_id`) REFERENCES `academic_years` (`id`) ON DELETE SET NULL,
  CONSTRAINT `calendar_events_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `calendar_events_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `calendar_template_periods`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `calendar_template_periods` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `calendar_template_id` bigint unsigned NOT NULL,
  `parent_id` bigint unsigned DEFAULT NULL,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `label` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `type` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `position` smallint unsigned NOT NULL DEFAULT '1',
  `start_offset_days` smallint unsigned NOT NULL DEFAULT '0',
  `length_days` smallint unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `calendar_template_periods_parent_id_foreign` (`parent_id`),
  KEY `calendar_template_periods_calendar_template_id_position_index` (`calendar_template_id`,`position`),
  CONSTRAINT `calendar_template_periods_calendar_template_id_foreign` FOREIGN KEY (`calendar_template_id`) REFERENCES `calendar_templates` (`id`) ON DELETE CASCADE,
  CONSTRAINT `calendar_template_periods_parent_id_foreign` FOREIGN KEY (`parent_id`) REFERENCES `calendar_template_periods` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `calendar_templates`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `calendar_templates` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `organization_id` bigint unsigned NOT NULL,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_default` tinyint(1) NOT NULL DEFAULT '0',
  `cycle_length_days` smallint unsigned NOT NULL DEFAULT '365',
  `auto_open` tinyint(1) NOT NULL DEFAULT '0',
  `generate_ahead_weeks` smallint unsigned NOT NULL DEFAULT '0',
  `remind_days_before` smallint unsigned NOT NULL DEFAULT '14',
  `created_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `calendar_templates_created_by_foreign` (`created_by`),
  KEY `calendar_templates_organization_id_is_default_index` (`organization_id`,`is_default`),
  CONSTRAINT `calendar_templates_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `calendar_templates_organization_id_foreign` FOREIGN KEY (`organization_id`) REFERENCES `organizations` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `campus_move_requests`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `campus_move_requests` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `student_record_id` bigint unsigned NOT NULL,
  `from_school_id` bigint unsigned NOT NULL,
  `to_school_id` bigint unsigned NOT NULL,
  `academic_cycle_section_id` bigint unsigned NOT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'requested',
  `reason` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `effective_on` date DEFAULT NULL,
  `requested_by` bigint unsigned DEFAULT NULL,
  `decided_by` bigint unsigned DEFAULT NULL,
  `decided_at` timestamp NULL DEFAULT NULL,
  `decision_note` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `campus_move_requests_from_school_id_foreign` (`from_school_id`),
  KEY `campus_move_requests_academic_cycle_section_id_foreign` (`academic_cycle_section_id`),
  KEY `campus_move_requests_requested_by_foreign` (`requested_by`),
  KEY `campus_move_requests_decided_by_foreign` (`decided_by`),
  KEY `campus_move_requests_to_school_id_status_index` (`to_school_id`,`status`),
  KEY `campus_move_requests_student_record_id_status_index` (`student_record_id`,`status`),
  CONSTRAINT `campus_move_requests_academic_cycle_section_id_foreign` FOREIGN KEY (`academic_cycle_section_id`) REFERENCES `academic_cycle_sections` (`id`) ON DELETE CASCADE,
  CONSTRAINT `campus_move_requests_decided_by_foreign` FOREIGN KEY (`decided_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `campus_move_requests_from_school_id_foreign` FOREIGN KEY (`from_school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE,
  CONSTRAINT `campus_move_requests_requested_by_foreign` FOREIGN KEY (`requested_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `campus_move_requests_student_record_id_foreign` FOREIGN KEY (`student_record_id`) REFERENCES `student_records` (`id`) ON DELETE CASCADE,
  CONSTRAINT `campus_move_requests_to_school_id_foreign` FOREIGN KEY (`to_school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `cash_deposits`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `cash_deposits` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `school_id` bigint unsigned NOT NULL,
  `financial_period_id` bigint unsigned NOT NULL,
  `ledger_transaction_id` bigint unsigned DEFAULT NULL,
  `amount` decimal(15,2) NOT NULL,
  `deposit_date` date NOT NULL,
  `bank_reference` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `note` text COLLATE utf8mb4_unicode_ci,
  `recorded_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `cash_deposits_financial_period_id_foreign` (`financial_period_id`),
  KEY `cash_deposits_ledger_transaction_id_foreign` (`ledger_transaction_id`),
  KEY `cash_deposits_recorded_by_foreign` (`recorded_by`),
  KEY `cash_deposits_school_id_financial_period_id_deposit_date_index` (`school_id`,`financial_period_id`,`deposit_date`),
  CONSTRAINT `cash_deposits_financial_period_id_foreign` FOREIGN KEY (`financial_period_id`) REFERENCES `financial_periods` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `cash_deposits_ledger_transaction_id_foreign` FOREIGN KEY (`ledger_transaction_id`) REFERENCES `ledger_transactions` (`id`) ON DELETE SET NULL,
  CONSTRAINT `cash_deposits_recorded_by_foreign` FOREIGN KEY (`recorded_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `cash_deposits_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `cities`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `cities` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `country_id` bigint unsigned NOT NULL,
  `state_id` bigint unsigned NOT NULL,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `country_code` varchar(3) COLLATE utf8mb4_unicode_ci NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `class_groups`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `class_groups` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `school_id` bigint unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `class_groups_school_id_name_unique` (`school_id`,`name`),
  CONSTRAINT `class_groups_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `cohort_members`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `cohort_members` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `cohort_id` bigint unsigned NOT NULL,
  `student_record_id` bigint unsigned DEFAULT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `joined_on` date DEFAULT NULL,
  `left_on` date DEFAULT NULL,
  `added_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `cohort_members_cohort_id_student_record_id_unique` (`cohort_id`,`student_record_id`),
  UNIQUE KEY `cohort_members_cohort_id_user_id_unique` (`cohort_id`,`user_id`),
  KEY `cohort_members_student_record_id_foreign` (`student_record_id`),
  KEY `cohort_members_user_id_foreign` (`user_id`),
  KEY `cohort_members_added_by_foreign` (`added_by`),
  CONSTRAINT `cohort_members_added_by_foreign` FOREIGN KEY (`added_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `cohort_members_cohort_id_foreign` FOREIGN KEY (`cohort_id`) REFERENCES `cohorts` (`id`) ON DELETE CASCADE,
  CONSTRAINT `cohort_members_student_record_id_foreign` FOREIGN KEY (`student_record_id`) REFERENCES `student_records` (`id`) ON DELETE CASCADE,
  CONSTRAINT `cohort_members_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `cohorts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `cohorts` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `school_id` bigint unsigned NOT NULL,
  `name` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `type` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'other',
  `description` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_restricted` tinyint(1) NOT NULL DEFAULT '0',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `academic_year_id` bigint unsigned DEFAULT NULL,
  `created_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `cohorts_school_id_name_unique` (`school_id`,`name`),
  KEY `cohorts_academic_year_id_foreign` (`academic_year_id`),
  KEY `cohorts_created_by_foreign` (`created_by`),
  CONSTRAINT `cohorts_academic_year_id_foreign` FOREIGN KEY (`academic_year_id`) REFERENCES `academic_years` (`id`) ON DELETE SET NULL,
  CONSTRAINT `cohorts_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `cohorts_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `countries`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `countries` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `iso2` varchar(2) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` tinyint NOT NULL DEFAULT '1',
  `phone_code` varchar(5) COLLATE utf8mb4_unicode_ci NOT NULL,
  `iso3` varchar(3) COLLATE utf8mb4_unicode_ci NOT NULL,
  `region` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `subregion` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `course_offering_cycle_sections`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `course_offering_cycle_sections` (
  `course_offering_id` bigint unsigned NOT NULL,
  `academic_cycle_section_id` bigint unsigned NOT NULL,
  PRIMARY KEY (`course_offering_id`,`academic_cycle_section_id`),
  KEY `course_offering_cycle_sections_academic_cycle_section_id_index` (`academic_cycle_section_id`),
  CONSTRAINT `course_offering_cycle_sections_academic_cycle_section_id_foreign` FOREIGN KEY (`academic_cycle_section_id`) REFERENCES `academic_cycle_sections` (`id`) ON DELETE CASCADE,
  CONSTRAINT `course_offering_cycle_sections_course_offering_id_foreign` FOREIGN KEY (`course_offering_id`) REFERENCES `course_offerings` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `course_offering_student_records`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `course_offering_student_records` (
  `course_offering_id` bigint unsigned NOT NULL,
  `student_record_id` bigint unsigned NOT NULL,
  PRIMARY KEY (`course_offering_id`,`student_record_id`),
  KEY `course_offering_student_records_student_record_id_index` (`student_record_id`),
  CONSTRAINT `course_offering_student_records_course_offering_id_foreign` FOREIGN KEY (`course_offering_id`) REFERENCES `course_offerings` (`id`) ON DELETE CASCADE,
  CONSTRAINT `course_offering_student_records_student_record_id_foreign` FOREIGN KEY (`student_record_id`) REFERENCES `student_records` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `course_offerings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `course_offerings` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `school_id` bigint unsigned NOT NULL,
  `academic_year_id` bigint unsigned NOT NULL,
  `academic_period_id` bigint unsigned NOT NULL,
  `subject_id` bigint unsigned NOT NULL,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `academic_level_id` bigint unsigned NOT NULL,
  `roster_mode` varchar(32) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'home_section',
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `planned_periods_per_week` tinyint unsigned DEFAULT NULL,
  `capacity` smallint unsigned DEFAULT NULL,
  `active_key` varchar(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `course_offerings_active_key_unique` (`active_key`),
  KEY `course_offerings_academic_period_id_foreign` (`academic_period_id`),
  KEY `course_offerings_subject_id_foreign` (`subject_id`),
  KEY `course_offerings_school_id_academic_period_id_status_index` (`school_id`,`academic_period_id`,`status`),
  KEY `course_offerings_academic_level_id_foreign` (`academic_level_id`),
  KEY `course_offerings_academic_year_id_academic_level_id_index` (`academic_year_id`,`academic_level_id`),
  CONSTRAINT `course_offerings_academic_level_id_foreign` FOREIGN KEY (`academic_level_id`) REFERENCES `academic_levels` (`id`) ON DELETE CASCADE,
  CONSTRAINT `course_offerings_academic_period_id_foreign` FOREIGN KEY (`academic_period_id`) REFERENCES `academic_periods` (`id`) ON DELETE CASCADE,
  CONSTRAINT `course_offerings_academic_year_id_foreign` FOREIGN KEY (`academic_year_id`) REFERENCES `academic_years` (`id`) ON DELETE CASCADE,
  CONSTRAINT `course_offerings_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE,
  CONSTRAINT `course_offerings_subject_id_foreign` FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `currencies`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `currencies` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `country_id` bigint unsigned NOT NULL,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `code` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `precision` tinyint NOT NULL DEFAULT '2',
  `symbol` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `symbol_native` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `symbol_first` tinyint NOT NULL DEFAULT '1',
  `decimal_mark` varchar(1) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '.',
  `thousands_separator` varchar(1) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT ',',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `curriculum_outline_topics`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `curriculum_outline_topics` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `curriculum_outline_id` bigint unsigned NOT NULL,
  `week` smallint unsigned DEFAULT NULL,
  `position` int unsigned NOT NULL DEFAULT '0',
  `title` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `objectives` text COLLATE utf8mb4_unicode_ci,
  `content` text COLLATE utf8mb4_unicode_ci,
  `resources` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `curriculum_outline_topics_curriculum_outline_id_foreign` (`curriculum_outline_id`),
  CONSTRAINT `curriculum_outline_topics_curriculum_outline_id_foreign` FOREIGN KEY (`curriculum_outline_id`) REFERENCES `curriculum_outlines` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `curriculum_outlines`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `curriculum_outlines` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `school_id` bigint unsigned NOT NULL,
  `subject_id` bigint unsigned NOT NULL,
  `academic_level_id` bigint unsigned DEFAULT NULL,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `created_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `curriculum_outlines_subject_id_foreign` (`subject_id`),
  KEY `curriculum_outlines_academic_level_id_foreign` (`academic_level_id`),
  KEY `curriculum_outlines_created_by_foreign` (`created_by`),
  KEY `curriculum_outlines_school_id_subject_id_index` (`school_id`,`subject_id`),
  CONSTRAINT `curriculum_outlines_academic_level_id_foreign` FOREIGN KEY (`academic_level_id`) REFERENCES `academic_levels` (`id`) ON DELETE SET NULL,
  CONSTRAINT `curriculum_outlines_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `curriculum_outlines_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE,
  CONSTRAINT `curriculum_outlines_subject_id_foreign` FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `custom_timetable_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `custom_timetable_items` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `school_id` bigint unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `custom_timetable_items_school_id_name_unique` (`school_id`,`name`),
  CONSTRAINT `custom_timetable_items_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `data_sharing_requests`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `data_sharing_requests` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `requesting_school_id` bigint unsigned NOT NULL,
  `holding_school_id` bigint unsigned NOT NULL,
  `student_record_id` bigint unsigned NOT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'requested',
  `categories` json NOT NULL,
  `purpose` varchar(500) COLLATE utf8mb4_unicode_ci NOT NULL,
  `expires_on` date DEFAULT NULL,
  `requested_by` bigint unsigned DEFAULT NULL,
  `decided_by` bigint unsigned DEFAULT NULL,
  `decided_at` timestamp NULL DEFAULT NULL,
  `decision_note` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `data_sharing_requests_requesting_school_id_foreign` (`requesting_school_id`),
  KEY `data_sharing_requests_student_record_id_foreign` (`student_record_id`),
  KEY `data_sharing_requests_requested_by_foreign` (`requested_by`),
  KEY `data_sharing_requests_decided_by_foreign` (`decided_by`),
  KEY `data_sharing_requests_holding_school_id_status_index` (`holding_school_id`,`status`),
  CONSTRAINT `data_sharing_requests_decided_by_foreign` FOREIGN KEY (`decided_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `data_sharing_requests_holding_school_id_foreign` FOREIGN KEY (`holding_school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE,
  CONSTRAINT `data_sharing_requests_requested_by_foreign` FOREIGN KEY (`requested_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `data_sharing_requests_requesting_school_id_foreign` FOREIGN KEY (`requesting_school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE,
  CONSTRAINT `data_sharing_requests_student_record_id_foreign` FOREIGN KEY (`student_record_id`) REFERENCES `student_records` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `dormitories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `dormitories` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `school_id` bigint unsigned NOT NULL,
  `boarding_residence_id` bigint unsigned DEFAULT NULL,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `label` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'House',
  `notes` text COLLATE utf8mb4_unicode_ci,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `dormitories_school_id_name_unique` (`school_id`,`name`),
  KEY `dormitories_boarding_residence_id_foreign` (`boarding_residence_id`),
  CONSTRAINT `dormitories_boarding_residence_id_foreign` FOREIGN KEY (`boarding_residence_id`) REFERENCES `boarding_residences` (`id`) ON DELETE SET NULL,
  CONSTRAINT `dormitories_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `dormitory_beds`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `dormitory_beds` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `school_id` bigint unsigned NOT NULL,
  `dormitory_room_id` bigint unsigned NOT NULL,
  `name` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'available',
  `status_reason` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `dormitory_beds_dormitory_room_id_name_unique` (`dormitory_room_id`,`name`),
  KEY `dormitory_beds_school_id_foreign` (`school_id`),
  CONSTRAINT `dormitory_beds_dormitory_room_id_foreign` FOREIGN KEY (`dormitory_room_id`) REFERENCES `dormitory_rooms` (`id`) ON DELETE CASCADE,
  CONSTRAINT `dormitory_beds_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `dormitory_rooms`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `dormitory_rooms` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `school_id` bigint unsigned NOT NULL,
  `dormitory_id` bigint unsigned NOT NULL,
  `name` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `floor` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `dormitory_rooms_dormitory_id_name_unique` (`dormitory_id`,`name`),
  KEY `dormitory_rooms_school_id_foreign` (`school_id`),
  CONSTRAINT `dormitory_rooms_dormitory_id_foreign` FOREIGN KEY (`dormitory_id`) REFERENCES `dormitories` (`id`) ON DELETE CASCADE,
  CONSTRAINT `dormitory_rooms_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `enrollment_placements`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `enrollment_placements` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `student_record_id` bigint unsigned NOT NULL,
  `academic_year_id` bigint unsigned NOT NULL,
  `academic_period_id` bigint unsigned DEFAULT NULL,
  `academic_cycle_section_id` bigint unsigned DEFAULT NULL,
  `effective_on` date NOT NULL,
  `changed_by` bigint unsigned DEFAULT NULL,
  `reason` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `enrollment_placements_changed_by_foreign` (`changed_by`),
  KEY `enrollment_placements_student_record_id_effective_on_index` (`student_record_id`,`effective_on`),
  KEY `enrollment_placements_academic_period_id_foreign` (`academic_period_id`),
  KEY `enrollment_placements_academic_cycle_section_id_foreign` (`academic_cycle_section_id`),
  KEY `enrollment_placements_cycle_section_lookup_index` (`student_record_id`,`academic_year_id`,`academic_cycle_section_id`),
  KEY `enrollment_placements_academic_year_id_foreign` (`academic_year_id`),
  CONSTRAINT `enrollment_placements_academic_cycle_section_id_foreign` FOREIGN KEY (`academic_cycle_section_id`) REFERENCES `academic_cycle_sections` (`id`) ON DELETE SET NULL,
  CONSTRAINT `enrollment_placements_academic_period_id_foreign` FOREIGN KEY (`academic_period_id`) REFERENCES `academic_periods` (`id`) ON DELETE SET NULL,
  CONSTRAINT `enrollment_placements_academic_year_id_foreign` FOREIGN KEY (`academic_year_id`) REFERENCES `academic_years` (`id`) ON DELETE CASCADE,
  CONSTRAINT `enrollment_placements_changed_by_foreign` FOREIGN KEY (`changed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `enrollment_placements_student_record_id_foreign` FOREIGN KEY (`student_record_id`) REFERENCES `student_records` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `enrollment_status_changes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `enrollment_status_changes` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `student_record_id` bigint unsigned NOT NULL,
  `from_status` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `to_status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `effective_on` date NOT NULL,
  `changed_by` bigint unsigned DEFAULT NULL,
  `reason` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `enrollment_status_changes_changed_by_foreign` (`changed_by`),
  KEY `enrollment_status_changes_student_record_id_effective_on_index` (`student_record_id`,`effective_on`),
  CONSTRAINT `enrollment_status_changes_changed_by_foreign` FOREIGN KEY (`changed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `enrollment_status_changes_student_record_id_foreign` FOREIGN KEY (`student_record_id`) REFERENCES `student_records` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `exams`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `exams` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` longtext COLLATE utf8mb4_unicode_ci,
  `academic_period_id` bigint unsigned NOT NULL,
  `start_date` date NOT NULL,
  `stop_date` date NOT NULL,
  `active` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `exams_academic_period_id_foreign` (`academic_period_id`),
  CONSTRAINT `exams_academic_period_id_foreign` FOREIGN KEY (`academic_period_id`) REFERENCES `academic_periods` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `expenses`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `expenses` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `school_id` bigint unsigned NOT NULL,
  `financial_period_id` bigint unsigned NOT NULL,
  `ledger_account_id` bigint unsigned NOT NULL,
  `ledger_transaction_id` bigint unsigned DEFAULT NULL,
  `amount` decimal(15,2) NOT NULL,
  `expense_date` date NOT NULL,
  `description` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `vendor` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `method` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `reference` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `note` text COLLATE utf8mb4_unicode_ci,
  `program_id` bigint unsigned DEFAULT NULL,
  `fund` varchar(60) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `recorded_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `expenses_financial_period_id_foreign` (`financial_period_id`),
  KEY `expenses_ledger_account_id_foreign` (`ledger_account_id`),
  KEY `expenses_ledger_transaction_id_foreign` (`ledger_transaction_id`),
  KEY `expenses_program_id_foreign` (`program_id`),
  KEY `expenses_recorded_by_foreign` (`recorded_by`),
  KEY `expenses_school_id_financial_period_id_expense_date_index` (`school_id`,`financial_period_id`,`expense_date`),
  CONSTRAINT `expenses_financial_period_id_foreign` FOREIGN KEY (`financial_period_id`) REFERENCES `financial_periods` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `expenses_ledger_account_id_foreign` FOREIGN KEY (`ledger_account_id`) REFERENCES `ledger_accounts` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `expenses_ledger_transaction_id_foreign` FOREIGN KEY (`ledger_transaction_id`) REFERENCES `ledger_transactions` (`id`) ON DELETE SET NULL,
  CONSTRAINT `expenses_program_id_foreign` FOREIGN KEY (`program_id`) REFERENCES `programs` (`id`) ON DELETE SET NULL,
  CONSTRAINT `expenses_recorded_by_foreign` FOREIGN KEY (`recorded_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `expenses_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `facilities`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `facilities` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `school_id` bigint unsigned NOT NULL,
  `name` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `kind` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `capacity` int unsigned DEFAULT NULL,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `facilities_school_id_name_unique` (`school_id`,`name`),
  CONSTRAINT `facilities_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `facility_bookings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `facility_bookings` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `school_id` bigint unsigned NOT NULL,
  `facility_id` bigint unsigned NOT NULL,
  `starts_at` datetime NOT NULL,
  `ends_at` datetime NOT NULL,
  `purpose` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `booked_by` bigint unsigned DEFAULT NULL,
  `cancelled_at` timestamp NULL DEFAULT NULL,
  `cancelled_by` bigint unsigned DEFAULT NULL,
  `cancelled_reason` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `facility_bookings_booked_by_foreign` (`booked_by`),
  KEY `facility_bookings_cancelled_by_foreign` (`cancelled_by`),
  KEY `facility_bookings_when_index` (`facility_id`,`starts_at`),
  KEY `facility_bookings_school_index` (`school_id`,`starts_at`),
  CONSTRAINT `facility_bookings_booked_by_foreign` FOREIGN KEY (`booked_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `facility_bookings_cancelled_by_foreign` FOREIGN KEY (`cancelled_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `facility_bookings_facility_id_foreign` FOREIGN KEY (`facility_id`) REFERENCES `facilities` (`id`) ON DELETE CASCADE,
  CONSTRAINT `facility_bookings_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `failed_jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `failed_jobs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `uuid` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `connection` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `queue` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `exception` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `feature_settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `feature_settings` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `school_id` bigint unsigned DEFAULT NULL,
  `feature` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `enabled` tinyint(1) NOT NULL DEFAULT '1',
  `config` json DEFAULT NULL,
  `updated_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `feature_settings_school_id_feature_unique` (`school_id`,`feature`),
  KEY `feature_settings_updated_by_foreign` (`updated_by`),
  CONSTRAINT `feature_settings_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE,
  CONSTRAINT `feature_settings_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `fee_categories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `fee_categories` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `school_id` bigint unsigned NOT NULL,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` longtext COLLATE utf8mb4_unicode_ci,
  `deleted_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `fee_categories_school_id_foreign` (`school_id`),
  CONSTRAINT `fee_categories_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `fee_invoice_batches`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `fee_invoice_batches` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `school_id` bigint unsigned NOT NULL,
  `idempotency_key` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `fee_invoice_batches_school_id_idempotency_key_unique` (`school_id`,`idempotency_key`),
  CONSTRAINT `fee_invoice_batches_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `fee_invoice_records`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `fee_invoice_records` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `fee_invoice_id` bigint unsigned NOT NULL,
  `fee_id` bigint unsigned NOT NULL,
  `amount` bigint NOT NULL,
  `waiver` bigint NOT NULL DEFAULT '0',
  `fine` bigint NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `fee_invoice_records_fee_invoice_id_foreign` (`fee_invoice_id`),
  KEY `fee_invoice_records_fee_id_foreign` (`fee_id`),
  CONSTRAINT `fee_invoice_records_fee_id_foreign` FOREIGN KEY (`fee_id`) REFERENCES `fees` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fee_invoice_records_fee_invoice_id_foreign` FOREIGN KEY (`fee_invoice_id`) REFERENCES `fee_invoices` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `fee_invoices`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `fee_invoices` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `school_id` bigint unsigned DEFAULT NULL,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` bigint unsigned NOT NULL,
  `student_record_id` bigint unsigned DEFAULT NULL,
  `financial_period_id` bigint unsigned DEFAULT NULL,
  `ledger_transaction_id` bigint unsigned DEFAULT NULL,
  `issue_date` date NOT NULL,
  `due_date` date NOT NULL,
  `note` longtext COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `fee_invoices_school_name_unique` (`school_id`,`name`),
  KEY `fee_invoices_user_id_foreign` (`user_id`),
  KEY `fee_invoices_financial_period_id_foreign` (`financial_period_id`),
  KEY `fee_invoices_ledger_transaction_id_foreign` (`ledger_transaction_id`),
  KEY `fee_invoices_school_id_financial_period_id_due_date_index` (`school_id`,`financial_period_id`,`due_date`),
  KEY `fee_invoices_student_record_id_due_date_index` (`student_record_id`,`due_date`),
  CONSTRAINT `fee_invoices_financial_period_id_foreign` FOREIGN KEY (`financial_period_id`) REFERENCES `financial_periods` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fee_invoices_ledger_transaction_id_foreign` FOREIGN KEY (`ledger_transaction_id`) REFERENCES `ledger_transactions` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fee_invoices_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fee_invoices_student_record_id_foreign` FOREIGN KEY (`student_record_id`) REFERENCES `student_records` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fee_invoices_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `fees`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `fees` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `fee_category_id` bigint unsigned NOT NULL,
  `name` varchar(1024) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` longtext COLLATE utf8mb4_unicode_ci,
  `deleted_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `fees_fee_category_id_foreign` (`fee_category_id`),
  CONSTRAINT `fees_fee_category_id_foreign` FOREIGN KEY (`fee_category_id`) REFERENCES `fee_categories` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `financial_periods`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `financial_periods` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `school_id` bigint unsigned NOT NULL,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `starts_on` date NOT NULL,
  `ends_on` date NOT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'open',
  `closed_at` timestamp NULL DEFAULT NULL,
  `closed_by` bigint unsigned DEFAULT NULL,
  `close_reason` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `financial_periods_school_id_name_unique` (`school_id`,`name`),
  KEY `financial_periods_closed_by_foreign` (`closed_by`),
  KEY `financial_periods_school_id_status_starts_on_ends_on_index` (`school_id`,`status`,`starts_on`,`ends_on`),
  CONSTRAINT `financial_periods_closed_by_foreign` FOREIGN KEY (`closed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `financial_periods_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `grade_categories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `grade_categories` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `school_id` bigint unsigned NOT NULL,
  `course_offering_id` bigint unsigned NOT NULL,
  `parent_id` bigint unsigned DEFAULT NULL,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `aggregation` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'weighted_mean',
  `weight` decimal(8,3) NOT NULL DEFAULT '1.000',
  `position` smallint unsigned NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `grade_categories_school_id_foreign` (`school_id`),
  KEY `grade_categories_parent_id_foreign` (`parent_id`),
  KEY `grade_categories_course_offering_id_foreign` (`course_offering_id`),
  CONSTRAINT `grade_categories_course_offering_id_foreign` FOREIGN KEY (`course_offering_id`) REFERENCES `course_offerings` (`id`) ON DELETE CASCADE,
  CONSTRAINT `grade_categories_parent_id_foreign` FOREIGN KEY (`parent_id`) REFERENCES `grade_categories` (`id`) ON DELETE CASCADE,
  CONSTRAINT `grade_categories_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `grade_entries`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `grade_entries` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `grade_item_id` bigint unsigned NOT NULL,
  `student_record_id` bigint unsigned NOT NULL,
  `state` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'graded',
  `points` decimal(8,2) DEFAULT NULL,
  `grading_scale_option_id` bigint unsigned DEFAULT NULL,
  `comment` text COLLATE utf8mb4_unicode_ci,
  `graded_by` bigint unsigned DEFAULT NULL,
  `graded_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `grade_entries_grade_item_id_student_record_id_unique` (`grade_item_id`,`student_record_id`),
  KEY `grade_entries_student_record_id_foreign` (`student_record_id`),
  KEY `grade_entries_graded_by_foreign` (`graded_by`),
  KEY `grade_entries_grading_scale_option_id_foreign` (`grading_scale_option_id`),
  CONSTRAINT `grade_entries_grade_item_id_foreign` FOREIGN KEY (`grade_item_id`) REFERENCES `grade_items` (`id`) ON DELETE CASCADE,
  CONSTRAINT `grade_entries_graded_by_foreign` FOREIGN KEY (`graded_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `grade_entries_grading_scale_option_id_foreign` FOREIGN KEY (`grading_scale_option_id`) REFERENCES `grading_scale_options` (`id`) ON DELETE SET NULL,
  CONSTRAINT `grade_entries_student_record_id_foreign` FOREIGN KEY (`student_record_id`) REFERENCES `student_records` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `grade_item_syllabus_topic`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `grade_item_syllabus_topic` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `grade_item_id` bigint unsigned NOT NULL,
  `syllabus_topic_id` bigint unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `grade_item_syllabus_topic_grade_item_id_syllabus_topic_id_unique` (`grade_item_id`,`syllabus_topic_id`),
  KEY `grade_item_syllabus_topic_syllabus_topic_id_foreign` (`syllabus_topic_id`),
  CONSTRAINT `grade_item_syllabus_topic_grade_item_id_foreign` FOREIGN KEY (`grade_item_id`) REFERENCES `grade_items` (`id`) ON DELETE CASCADE,
  CONSTRAINT `grade_item_syllabus_topic_syllabus_topic_id_foreign` FOREIGN KEY (`syllabus_topic_id`) REFERENCES `syllabus_topics` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `grade_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `grade_items` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `school_id` bigint unsigned NOT NULL,
  `course_offering_id` bigint unsigned NOT NULL,
  `grade_category_id` bigint unsigned DEFAULT NULL,
  `name` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `type` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'numeric',
  `grading_scale_id` bigint unsigned DEFAULT NULL,
  `max_points` decimal(8,2) DEFAULT NULL,
  `weight` decimal(8,3) NOT NULL DEFAULT '1.000',
  `due_on` date DEFAULT NULL,
  `position` smallint unsigned NOT NULL DEFAULT '1',
  `created_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `grade_items_school_id_foreign` (`school_id`),
  KEY `grade_items_grade_category_id_foreign` (`grade_category_id`),
  KEY `grade_items_created_by_foreign` (`created_by`),
  KEY `grade_items_course_offering_id_foreign` (`course_offering_id`),
  KEY `grade_items_grading_scale_id_foreign` (`grading_scale_id`),
  CONSTRAINT `grade_items_course_offering_id_foreign` FOREIGN KEY (`course_offering_id`) REFERENCES `course_offerings` (`id`) ON DELETE CASCADE,
  CONSTRAINT `grade_items_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `grade_items_grade_category_id_foreign` FOREIGN KEY (`grade_category_id`) REFERENCES `grade_categories` (`id`) ON DELETE SET NULL,
  CONSTRAINT `grade_items_grading_scale_id_foreign` FOREIGN KEY (`grading_scale_id`) REFERENCES `grading_scales` (`id`) ON DELETE SET NULL,
  CONSTRAINT `grade_items_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `grading_scale_options`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `grading_scale_options` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `grading_scale_id` bigint unsigned NOT NULL,
  `label` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `points` decimal(8,2) DEFAULT NULL,
  `position` smallint unsigned NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `grading_scale_options_grading_scale_id_label_unique` (`grading_scale_id`,`label`),
  KEY `grading_scale_options_grading_scale_id_position_index` (`grading_scale_id`,`position`),
  CONSTRAINT `grading_scale_options_grading_scale_id_foreign` FOREIGN KEY (`grading_scale_id`) REFERENCES `grading_scales` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `grading_scales`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `grading_scales` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `school_id` bigint unsigned NOT NULL,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `scale_type` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'percentage',
  `maximum_value` decimal(8,2) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `grading_scales_school_id_name_unique` (`school_id`,`name`),
  KEY `grading_scales_created_by_foreign` (`created_by`),
  KEY `grading_scales_school_id_is_active_index` (`school_id`,`is_active`),
  CONSTRAINT `grading_scales_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `grading_scales_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `graduation_exemptions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `graduation_exemptions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `graduation_requirement_id` bigint unsigned NOT NULL,
  `student_record_id` bigint unsigned NOT NULL,
  `reason` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `granted_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `graduation_exemption_unique` (`graduation_requirement_id`,`student_record_id`),
  KEY `graduation_exemptions_student_record_id_foreign` (`student_record_id`),
  KEY `graduation_exemptions_granted_by_foreign` (`granted_by`),
  CONSTRAINT `graduation_exemptions_graduation_requirement_id_foreign` FOREIGN KEY (`graduation_requirement_id`) REFERENCES `graduation_requirements` (`id`) ON DELETE CASCADE,
  CONSTRAINT `graduation_exemptions_granted_by_foreign` FOREIGN KEY (`granted_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `graduation_exemptions_student_record_id_foreign` FOREIGN KEY (`student_record_id`) REFERENCES `student_records` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `graduation_plans`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `graduation_plans` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `parent_id` bigint unsigned DEFAULT NULL,
  `school_id` bigint unsigned NOT NULL,
  `name` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `completion_operator` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `required_count` smallint unsigned DEFAULT NULL,
  `position` smallint unsigned NOT NULL DEFAULT '0',
  `is_negated` tinyint(1) NOT NULL DEFAULT '0',
  `uses_credits` tinyint(1) NOT NULL DEFAULT '0',
  `required_credits` smallint unsigned DEFAULT NULL,
  `cohort_id` bigint unsigned DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `graduation_plans_school_id_name_unique` (`school_id`,`name`),
  KEY `graduation_plans_cohort_id_foreign` (`cohort_id`),
  KEY `graduation_plans_parent_id_position_index` (`parent_id`,`position`),
  CONSTRAINT `graduation_plans_cohort_id_foreign` FOREIGN KEY (`cohort_id`) REFERENCES `cohorts` (`id`) ON DELETE SET NULL,
  CONSTRAINT `graduation_plans_parent_id_foreign` FOREIGN KEY (`parent_id`) REFERENCES `graduation_plans` (`id`) ON DELETE SET NULL,
  CONSTRAINT `graduation_plans_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `graduation_requirements`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `graduation_requirements` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `graduation_plan_id` bigint unsigned NOT NULL,
  `subject_id` bigint unsigned DEFAULT NULL,
  `description` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `credits` smallint unsigned NOT NULL DEFAULT '1',
  `pass_mark` decimal(5,2) NOT NULL DEFAULT '50.00',
  `is_required` tinyint(1) NOT NULL DEFAULT '1',
  `is_negated` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `graduation_requirements_graduation_plan_id_foreign` (`graduation_plan_id`),
  KEY `graduation_requirements_subject_id_foreign` (`subject_id`),
  CONSTRAINT `graduation_requirements_graduation_plan_id_foreign` FOREIGN KEY (`graduation_plan_id`) REFERENCES `graduation_plans` (`id`) ON DELETE CASCADE,
  CONSTRAINT `graduation_requirements_subject_id_foreign` FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `import_batches`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `import_batches` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `school_id` bigint unsigned NOT NULL,
  `type` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `source_name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `row_count` int unsigned NOT NULL DEFAULT '0',
  `valid_count` int unsigned NOT NULL DEFAULT '0',
  `invalid_count` int unsigned NOT NULL DEFAULT '0',
  `applied_count` int unsigned NOT NULL DEFAULT '0',
  `applied_at` timestamp NULL DEFAULT NULL,
  `created_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `import_batches_created_by_foreign` (`created_by`),
  KEY `import_batches_school_id_type_index` (`school_id`,`type`),
  CONSTRAINT `import_batches_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `import_batches_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `import_rows`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `import_rows` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `import_batch_id` bigint unsigned NOT NULL,
  `line_number` int unsigned NOT NULL,
  `source_id` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `payload` json NOT NULL,
  `state` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `errors` json DEFAULT NULL,
  `subject_type` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `subject_id` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `import_rows_subject_type_subject_id_index` (`subject_type`,`subject_id`),
  KEY `import_rows_import_batch_id_state_index` (`import_batch_id`,`state`),
  CONSTRAINT `import_rows_import_batch_id_foreign` FOREIGN KEY (`import_batch_id`) REFERENCES `import_batches` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `imported_records`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `imported_records` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `school_id` bigint unsigned NOT NULL,
  `type` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `source_id` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `subject_type` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `subject_id` bigint unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `imported_records_source_unique` (`school_id`,`type`,`source_id`),
  KEY `imported_records_subject_type_subject_id_index` (`subject_type`,`subject_id`),
  CONSTRAINT `imported_records_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `incident_actions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `incident_actions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `incident_id` bigint unsigned NOT NULL,
  `type` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` varchar(500) COLLATE utf8mb4_unicode_ci NOT NULL,
  `due_on` date DEFAULT NULL,
  `completed_at` timestamp NULL DEFAULT NULL,
  `assigned_to` bigint unsigned DEFAULT NULL,
  `created_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `incident_actions_incident_id_foreign` (`incident_id`),
  KEY `incident_actions_assigned_to_foreign` (`assigned_to`),
  KEY `incident_actions_created_by_foreign` (`created_by`),
  CONSTRAINT `incident_actions_assigned_to_foreign` FOREIGN KEY (`assigned_to`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `incident_actions_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `incident_actions_incident_id_foreign` FOREIGN KEY (`incident_id`) REFERENCES `incidents` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `incident_notes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `incident_notes` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `school_id` bigint unsigned NOT NULL,
  `incident_id` bigint unsigned NOT NULL,
  `body` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_restricted` tinyint(1) NOT NULL DEFAULT '1',
  `written_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `incident_notes_incident_id_foreign` (`incident_id`),
  KEY `incident_notes_written_by_foreign` (`written_by`),
  KEY `incident_notes_school_id_incident_id_id_index` (`school_id`,`incident_id`,`id`),
  CONSTRAINT `incident_notes_incident_id_foreign` FOREIGN KEY (`incident_id`) REFERENCES `incidents` (`id`) ON DELETE CASCADE,
  CONSTRAINT `incident_notes_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE,
  CONSTRAINT `incident_notes_written_by_foreign` FOREIGN KEY (`written_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `incident_participants`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `incident_participants` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `incident_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `student_record_id` bigint unsigned DEFAULT NULL,
  `role` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'subject',
  `note` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `incident_participants_incident_id_foreign` (`incident_id`),
  KEY `incident_participants_user_id_foreign` (`user_id`),
  KEY `incident_participants_student_record_id_foreign` (`student_record_id`),
  CONSTRAINT `incident_participants_incident_id_foreign` FOREIGN KEY (`incident_id`) REFERENCES `incidents` (`id`) ON DELETE CASCADE,
  CONSTRAINT `incident_participants_student_record_id_foreign` FOREIGN KEY (`student_record_id`) REFERENCES `student_records` (`id`) ON DELETE SET NULL,
  CONSTRAINT `incident_participants_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `incident_status_changes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `incident_status_changes` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `incident_id` bigint unsigned NOT NULL,
  `from_status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `to_status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `reason` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `changed_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `incident_status_changes_incident_id_foreign` (`incident_id`),
  KEY `incident_status_changes_changed_by_foreign` (`changed_by`),
  CONSTRAINT `incident_status_changes_changed_by_foreign` FOREIGN KEY (`changed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `incident_status_changes_incident_id_foreign` FOREIGN KEY (`incident_id`) REFERENCES `incidents` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `incidents`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `incidents` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `school_id` bigint unsigned NOT NULL,
  `reference` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `category` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'behaviour',
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'reported',
  `is_restricted` tinyint(1) NOT NULL DEFAULT '0',
  `summary` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `location` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `occurred_at` timestamp NOT NULL,
  `academic_year_id` bigint unsigned DEFAULT NULL,
  `academic_period_id` bigint unsigned DEFAULT NULL,
  `reported_by` bigint unsigned DEFAULT NULL,
  `assigned_to` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `incidents_school_id_reference_unique` (`school_id`,`reference`),
  KEY `incidents_academic_year_id_foreign` (`academic_year_id`),
  KEY `incidents_reported_by_foreign` (`reported_by`),
  KEY `incidents_assigned_to_foreign` (`assigned_to`),
  KEY `incidents_school_id_status_index` (`school_id`,`status`),
  KEY `incidents_academic_period_id_foreign` (`academic_period_id`),
  CONSTRAINT `incidents_academic_period_id_foreign` FOREIGN KEY (`academic_period_id`) REFERENCES `academic_periods` (`id`) ON DELETE SET NULL,
  CONSTRAINT `incidents_academic_year_id_foreign` FOREIGN KEY (`academic_year_id`) REFERENCES `academic_years` (`id`) ON DELETE SET NULL,
  CONSTRAINT `incidents_assigned_to_foreign` FOREIGN KEY (`assigned_to`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `incidents_reported_by_foreign` FOREIGN KEY (`reported_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `incidents_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `installations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `installations` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `lock_key` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'application',
  `installed_by` bigint unsigned NOT NULL,
  `organization_id` bigint unsigned DEFAULT NULL,
  `school_id` bigint unsigned DEFAULT NULL,
  `locale` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'en',
  `demo_data_loaded` tinyint(1) NOT NULL DEFAULT '0',
  `email_configured` tinyint(1) NOT NULL DEFAULT '0',
  `installed_at` timestamp NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `installations_lock_key_unique` (`lock_key`),
  KEY `installations_installed_by_foreign` (`installed_by`),
  KEY `installations_organization_id_foreign` (`organization_id`),
  KEY `installations_school_id_foreign` (`school_id`),
  CONSTRAINT `installations_installed_by_foreign` FOREIGN KEY (`installed_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `installations_organization_id_foreign` FOREIGN KEY (`organization_id`) REFERENCES `organizations` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `installations_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `instructional_model_exceptions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `instructional_model_exceptions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `school_id` bigint unsigned NOT NULL,
  `academic_year_id` bigint unsigned NOT NULL,
  `subject_id` bigint unsigned NOT NULL,
  `academic_level_id` bigint unsigned DEFAULT NULL,
  `roster_mode` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `reason` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `granted_by` bigint unsigned DEFAULT NULL,
  `revoked_at` timestamp NULL DEFAULT NULL,
  `revoked_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `instructional_model_exceptions_academic_year_id_foreign` (`academic_year_id`),
  KEY `instructional_model_exceptions_academic_level_id_foreign` (`academic_level_id`),
  KEY `instructional_model_exceptions_granted_by_foreign` (`granted_by`),
  KEY `instructional_model_exceptions_revoked_by_foreign` (`revoked_by`),
  KEY `imodel_exceptions_cycle_index` (`school_id`,`academic_year_id`),
  KEY `instructional_model_exceptions_subject_id_index` (`subject_id`),
  CONSTRAINT `instructional_model_exceptions_academic_level_id_foreign` FOREIGN KEY (`academic_level_id`) REFERENCES `academic_levels` (`id`) ON DELETE CASCADE,
  CONSTRAINT `instructional_model_exceptions_academic_year_id_foreign` FOREIGN KEY (`academic_year_id`) REFERENCES `academic_years` (`id`) ON DELETE CASCADE,
  CONSTRAINT `instructional_model_exceptions_granted_by_foreign` FOREIGN KEY (`granted_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `instructional_model_exceptions_revoked_by_foreign` FOREIGN KEY (`revoked_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `instructional_model_exceptions_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE,
  CONSTRAINT `instructional_model_exceptions_subject_id_foreign` FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `instructional_model_migrations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `instructional_model_migrations` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `school_id` bigint unsigned NOT NULL,
  `academic_year_id` bigint unsigned NOT NULL,
  `from_model` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `to_model` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `reason` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `impact` json DEFAULT NULL,
  `migrated_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `instructional_model_migrations_academic_year_id_foreign` (`academic_year_id`),
  KEY `instructional_model_migrations_migrated_by_foreign` (`migrated_by`),
  KEY `imodel_migrations_cycle_index` (`school_id`,`academic_year_id`),
  CONSTRAINT `instructional_model_migrations_academic_year_id_foreign` FOREIGN KEY (`academic_year_id`) REFERENCES `academic_years` (`id`) ON DELETE CASCADE,
  CONSTRAINT `instructional_model_migrations_migrated_by_foreign` FOREIGN KEY (`migrated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `instructional_model_migrations_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `instructional_model_settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `instructional_model_settings` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `school_id` bigint unsigned NOT NULL,
  `academic_year_id` bigint unsigned NOT NULL,
  `model` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `updated_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `instructional_model_settings_school_id_academic_year_id_unique` (`school_id`,`academic_year_id`),
  KEY `instructional_model_settings_academic_year_id_foreign` (`academic_year_id`),
  KEY `instructional_model_settings_updated_by_foreign` (`updated_by`),
  CONSTRAINT `instructional_model_settings_academic_year_id_foreign` FOREIGN KEY (`academic_year_id`) REFERENCES `academic_years` (`id`) ON DELETE CASCADE,
  CONSTRAINT `instructional_model_settings_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE,
  CONSTRAINT `instructional_model_settings_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `languages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `languages` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `code` char(2) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name_native` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `dir` char(3) COLLATE utf8mb4_unicode_ci NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `ledger_accounts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `ledger_accounts` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `school_id` bigint unsigned NOT NULL,
  `code` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `type` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `purpose` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `ledger_accounts_school_id_code_unique` (`school_id`,`code`),
  CONSTRAINT `ledger_accounts_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `ledger_lines`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `ledger_lines` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `ledger_transaction_id` bigint unsigned NOT NULL,
  `ledger_account_id` bigint unsigned NOT NULL,
  `debit` decimal(15,2) NOT NULL DEFAULT '0.00',
  `credit` decimal(15,2) NOT NULL DEFAULT '0.00',
  `memo` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `student_record_id` bigint unsigned DEFAULT NULL,
  `program_id` bigint unsigned DEFAULT NULL,
  `fund` varchar(60) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `ledger_lines_ledger_transaction_id_foreign` (`ledger_transaction_id`),
  KEY `ledger_lines_ledger_account_id_index` (`ledger_account_id`),
  KEY `ledger_lines_student_record_id_index` (`student_record_id`),
  KEY `ledger_lines_program_id_index` (`program_id`),
  KEY `ledger_lines_fund_index` (`fund`),
  CONSTRAINT `ledger_lines_ledger_account_id_foreign` FOREIGN KEY (`ledger_account_id`) REFERENCES `ledger_accounts` (`id`) ON DELETE CASCADE,
  CONSTRAINT `ledger_lines_ledger_transaction_id_foreign` FOREIGN KEY (`ledger_transaction_id`) REFERENCES `ledger_transactions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `ledger_lines_program_id_foreign` FOREIGN KEY (`program_id`) REFERENCES `programs` (`id`) ON DELETE SET NULL,
  CONSTRAINT `ledger_lines_student_record_id_foreign` FOREIGN KEY (`student_record_id`) REFERENCES `student_records` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `ledger_transactions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `ledger_transactions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `school_id` bigint unsigned NOT NULL,
  `financial_period_id` bigint unsigned DEFAULT NULL,
  `reference` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `description` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `transaction_date` date NOT NULL,
  `source_type` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `source_id` bigint unsigned DEFAULT NULL,
  `reversal_of_id` bigint unsigned DEFAULT NULL,
  `posted_at` timestamp NOT NULL,
  `posted_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `ledger_transactions_source_type_source_id_index` (`source_type`,`source_id`),
  KEY `ledger_transactions_reversal_of_id_foreign` (`reversal_of_id`),
  KEY `ledger_transactions_posted_by_foreign` (`posted_by`),
  KEY `ledger_transactions_school_id_transaction_date_index` (`school_id`,`transaction_date`),
  KEY `ledger_transactions_financial_period_id_foreign` (`financial_period_id`),
  KEY `ledger_period_date_index` (`school_id`,`financial_period_id`,`transaction_date`),
  CONSTRAINT `ledger_transactions_financial_period_id_foreign` FOREIGN KEY (`financial_period_id`) REFERENCES `financial_periods` (`id`) ON DELETE SET NULL,
  CONSTRAINT `ledger_transactions_posted_by_foreign` FOREIGN KEY (`posted_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `ledger_transactions_reversal_of_id_foreign` FOREIGN KEY (`reversal_of_id`) REFERENCES `ledger_transactions` (`id`) ON DELETE SET NULL,
  CONSTRAINT `ledger_transactions_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `lesson_notes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `lesson_notes` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `course_offering_id` bigint unsigned NOT NULL,
  `syllabus_topic_id` bigint unsigned DEFAULT NULL,
  `academic_cycle_section_id` bigint unsigned DEFAULT NULL,
  `user_id` bigint unsigned NOT NULL,
  `week` smallint unsigned NOT NULL,
  `objectives` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `activities` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `evaluation` text COLLATE utf8mb4_unicode_ci,
  `status` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `submitted_at` timestamp NULL DEFAULT NULL,
  `reviewed_by` bigint unsigned DEFAULT NULL,
  `reviewed_at` timestamp NULL DEFAULT NULL,
  `review_note` varchar(2000) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `lesson_notes_syllabus_topic_id_foreign` (`syllabus_topic_id`),
  KEY `lesson_notes_academic_cycle_section_id_foreign` (`academic_cycle_section_id`),
  KEY `lesson_notes_user_id_foreign` (`user_id`),
  KEY `lesson_notes_reviewed_by_foreign` (`reviewed_by`),
  KEY `lesson_notes_offering_section_week_index` (`course_offering_id`,`academic_cycle_section_id`,`week`),
  KEY `lesson_notes_status_index` (`status`),
  CONSTRAINT `lesson_notes_academic_cycle_section_id_foreign` FOREIGN KEY (`academic_cycle_section_id`) REFERENCES `academic_cycle_sections` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `lesson_notes_course_offering_id_foreign` FOREIGN KEY (`course_offering_id`) REFERENCES `course_offerings` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `lesson_notes_reviewed_by_foreign` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `lesson_notes_syllabus_topic_id_foreign` FOREIGN KEY (`syllabus_topic_id`) REFERENCES `syllabus_topics` (`id`) ON DELETE SET NULL,
  CONSTRAINT `lesson_notes_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `library_copies`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `library_copies` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `school_id` bigint unsigned NOT NULL,
  `library_title_id` bigint unsigned NOT NULL,
  `barcode` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'on_shelf',
  `shelf_mark` varchar(60) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `note` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `library_copies_school_id_barcode_unique` (`school_id`,`barcode`),
  KEY `library_copies_library_title_id_index` (`library_title_id`),
  CONSTRAINT `library_copies_library_title_id_foreign` FOREIGN KEY (`library_title_id`) REFERENCES `library_titles` (`id`) ON DELETE CASCADE,
  CONSTRAINT `library_copies_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `library_lending_rules`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `library_lending_rules` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `school_id` bigint unsigned NOT NULL,
  `loan_days` smallint unsigned NOT NULL DEFAULT '14',
  `learner_limit` smallint unsigned NOT NULL DEFAULT '3',
  `staff_limit` smallint unsigned NOT NULL DEFAULT '10',
  `renewals_allowed` smallint unsigned NOT NULL DEFAULT '1',
  `hold_days` smallint unsigned NOT NULL DEFAULT '3',
  `fine_per_day` bigint unsigned NOT NULL DEFAULT '0',
  `fine_cap` bigint unsigned DEFAULT NULL,
  `updated_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `library_lending_rules_school_id_unique` (`school_id`),
  KEY `library_lending_rules_updated_by_foreign` (`updated_by`),
  CONSTRAINT `library_lending_rules_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE,
  CONSTRAINT `library_lending_rules_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `library_loans`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `library_loans` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `school_id` bigint unsigned NOT NULL,
  `library_copy_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned NOT NULL,
  `issued_on` date NOT NULL,
  `due_on` date NOT NULL,
  `renewals` smallint unsigned NOT NULL DEFAULT '0',
  `returned_on` date DEFAULT NULL,
  `fine_charged` bigint unsigned NOT NULL DEFAULT '0',
  `issued_by` bigint unsigned DEFAULT NULL,
  `received_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `library_loans_issued_by_foreign` (`issued_by`),
  KEY `library_loans_received_by_foreign` (`received_by`),
  KEY `library_loans_open_index` (`school_id`,`returned_on`),
  KEY `library_loans_user_id_index` (`user_id`),
  KEY `library_loans_library_copy_id_index` (`library_copy_id`),
  CONSTRAINT `library_loans_issued_by_foreign` FOREIGN KEY (`issued_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `library_loans_library_copy_id_foreign` FOREIGN KEY (`library_copy_id`) REFERENCES `library_copies` (`id`) ON DELETE CASCADE,
  CONSTRAINT `library_loans_received_by_foreign` FOREIGN KEY (`received_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `library_loans_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE,
  CONSTRAINT `library_loans_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `library_reservations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `library_reservations` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `school_id` bigint unsigned NOT NULL,
  `library_title_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned NOT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'waiting',
  `reserved_on` date NOT NULL,
  `library_copy_id` bigint unsigned DEFAULT NULL,
  `ready_on` date DEFAULT NULL,
  `holds_until` date DEFAULT NULL,
  `closed_on` date DEFAULT NULL,
  `created_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `library_reservations_library_title_id_foreign` (`library_title_id`),
  KEY `library_reservations_user_id_foreign` (`user_id`),
  KEY `library_reservations_library_copy_id_foreign` (`library_copy_id`),
  KEY `library_reservations_created_by_foreign` (`created_by`),
  KEY `library_reservations_school_id_library_title_id_status_index` (`school_id`,`library_title_id`,`status`),
  KEY `library_reservations_school_id_user_id_status_index` (`school_id`,`user_id`,`status`),
  CONSTRAINT `library_reservations_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `library_reservations_library_copy_id_foreign` FOREIGN KEY (`library_copy_id`) REFERENCES `library_copies` (`id`) ON DELETE SET NULL,
  CONSTRAINT `library_reservations_library_title_id_foreign` FOREIGN KEY (`library_title_id`) REFERENCES `library_titles` (`id`) ON DELETE CASCADE,
  CONSTRAINT `library_reservations_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE,
  CONSTRAINT `library_reservations_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `library_titles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `library_titles` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `organization_id` bigint unsigned DEFAULT NULL,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `authors` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `isbn` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `category` varchar(80) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `published_year` year DEFAULT NULL,
  `summary` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `library_titles_name_index` (`organization_id`,`title`),
  KEY `library_titles_isbn_index` (`isbn`),
  CONSTRAINT `library_titles_organization_id_foreign` FOREIGN KEY (`organization_id`) REFERENCES `organizations` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `migrations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `migrations` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `batch` int NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `model_has_permissions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `model_has_permissions` (
  `permission_id` bigint unsigned NOT NULL,
  `model_type` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `model_id` bigint unsigned NOT NULL,
  `school_id` bigint unsigned NOT NULL,
  PRIMARY KEY (`school_id`,`permission_id`,`model_id`,`model_type`),
  KEY `model_has_permissions_model_id_model_type_index` (`model_id`,`model_type`),
  KEY `model_has_permissions_permission_id_foreign` (`permission_id`),
  KEY `model_has_permissions_team_foreign_key_index` (`school_id`),
  CONSTRAINT `model_has_permissions_permission_id_foreign` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `model_has_roles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `model_has_roles` (
  `role_id` bigint unsigned NOT NULL,
  `model_type` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `model_id` bigint unsigned NOT NULL,
  `school_id` bigint unsigned NOT NULL,
  PRIMARY KEY (`school_id`,`role_id`,`model_id`,`model_type`),
  KEY `model_has_roles_model_id_model_type_index` (`model_id`,`model_type`),
  KEY `model_has_roles_role_id_foreign` (`role_id`),
  KEY `model_has_roles_team_foreign_key_index` (`school_id`),
  CONSTRAINT `model_has_roles_role_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `my_classes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `my_classes` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `class_group_id` bigint unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `my_classes_class_group_id_name_unique` (`class_group_id`,`name`),
  CONSTRAINT `my_classes_class_group_id_foreign` FOREIGN KEY (`class_group_id`) REFERENCES `class_groups` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `notice_notification_preferences`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `notice_notification_preferences` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL,
  `school_id` bigint unsigned NOT NULL,
  `email_enabled` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `notice_notification_preferences_user_id_school_id_unique` (`user_id`,`school_id`),
  KEY `notice_notification_preferences_school_id_foreign` (`school_id`),
  CONSTRAINT `notice_notification_preferences_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE,
  CONSTRAINT `notice_notification_preferences_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `notice_recipients`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `notice_recipients` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `notice_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned NOT NULL,
  `state` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `delivered_at` timestamp NULL DEFAULT NULL,
  `read_at` timestamp NULL DEFAULT NULL,
  `dismissed_at` timestamp NULL DEFAULT NULL,
  `failure_reason` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `notice_recipients_notice_id_user_id_unique` (`notice_id`,`user_id`),
  KEY `notice_recipients_user_id_foreign` (`user_id`),
  CONSTRAINT `notice_recipients_notice_id_foreign` FOREIGN KEY (`notice_id`) REFERENCES `notices` (`id`) ON DELETE CASCADE,
  CONSTRAINT `notice_recipients_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `notices`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `notices` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `content` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `audience` json DEFAULT NULL,
  `send_email` tinyint(1) NOT NULL DEFAULT '0',
  `scheduled_for` timestamp NULL DEFAULT NULL,
  `published_at` timestamp NULL DEFAULT NULL,
  `published_by` bigint unsigned DEFAULT NULL,
  `revision` smallint unsigned NOT NULL DEFAULT '1',
  `revision_of_id` bigint unsigned DEFAULT NULL,
  `attachment` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `attachment_disk` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `attachment_name` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `attachment_mime_type` varchar(127) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `attachment_size` int unsigned DEFAULT NULL,
  `start_date` date NOT NULL,
  `stop_date` date NOT NULL,
  `active` tinyint(1) NOT NULL DEFAULT '1',
  `school_id` bigint unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `notices_school_id_foreign` (`school_id`),
  KEY `notices_published_by_foreign` (`published_by`),
  KEY `notices_revision_of_id_foreign` (`revision_of_id`),
  CONSTRAINT `notices_published_by_foreign` FOREIGN KEY (`published_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `notices_revision_of_id_foreign` FOREIGN KEY (`revision_of_id`) REFERENCES `notices` (`id`) ON DELETE SET NULL,
  CONSTRAINT `notices_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `operating_entities`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `operating_entities` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `organization_id` bigint unsigned NOT NULL,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `code` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `gstin` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `timezone` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Asia/Kolkata',
  `subscription_payer` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'brand',
  `status` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `bank_meta` json DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `operating_entities_organization_id_code_unique` (`organization_id`,`code`),
  KEY `operating_entities_organization_id_status_index` (`organization_id`,`status`),
  CONSTRAINT `operating_entities_organization_id_foreign` FOREIGN KEY (`organization_id`) REFERENCES `organizations` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `organization_memberships`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `organization_memberships` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `organization_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned NOT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `permissions` json DEFAULT NULL,
  `joined_at` timestamp NULL DEFAULT NULL,
  `ended_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `organization_memberships_organization_id_user_id_unique` (`organization_id`,`user_id`),
  KEY `organization_memberships_user_id_status_index` (`user_id`,`status`),
  CONSTRAINT `organization_memberships_organization_id_foreign` FOREIGN KEY (`organization_id`) REFERENCES `organizations` (`id`) ON DELETE CASCADE,
  CONSTRAINT `organization_memberships_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `organization_subscription_events`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `organization_subscription_events` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `organization_id` bigint unsigned NOT NULL,
  `from_status` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `to_status` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `plan_code` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `actor_id` bigint unsigned DEFAULT NULL,
  `reason` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `context` json DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `organization_subscription_events_actor_id_foreign` (`actor_id`),
  KEY `org_sub_events_org_created_idx` (`organization_id`,`created_at`),
  CONSTRAINT `organization_subscription_events_actor_id_foreign` FOREIGN KEY (`actor_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `organization_subscription_events_organization_id_foreign` FOREIGN KEY (`organization_id`) REFERENCES `organizations` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `organizations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `organizations` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `code` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `address` varchar(1000) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `phone` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `app_branding` json DEFAULT NULL,
  `subscription_status` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `trial_ends_at` datetime DEFAULT NULL,
  `plan_code` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `max_campuses` int unsigned DEFAULT NULL,
  `max_children` int unsigned DEFAULT NULL,
  `timezone` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Asia/Kolkata',
  `gstin` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `organizations_code_unique` (`code`),
  UNIQUE KEY `organizations_slug_unique` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `overnight_leaves`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `overnight_leaves` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `school_id` bigint unsigned NOT NULL,
  `student_record_id` bigint unsigned NOT NULL,
  `leaves_on` date NOT NULL,
  `returns_on` date NOT NULL,
  `destination` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `contact` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `reason` text COLLATE utf8mb4_unicode_ci,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'requested',
  `requested_by` bigint unsigned DEFAULT NULL,
  `decided_by` bigint unsigned DEFAULT NULL,
  `decided_at` timestamp NULL DEFAULT NULL,
  `returned_at` timestamp NULL DEFAULT NULL,
  `decision_note` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `overnight_leaves_requested_by_foreign` (`requested_by`),
  KEY `overnight_leaves_decided_by_foreign` (`decided_by`),
  KEY `overnight_leaves_tonight_index` (`school_id`,`status`,`leaves_on`),
  KEY `overnight_leaves_student_record_id_index` (`student_record_id`),
  CONSTRAINT `overnight_leaves_decided_by_foreign` FOREIGN KEY (`decided_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `overnight_leaves_requested_by_foreign` FOREIGN KEY (`requested_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `overnight_leaves_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE,
  CONSTRAINT `overnight_leaves_student_record_id_foreign` FOREIGN KEY (`student_record_id`) REFERENCES `student_records` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `parent_record_user`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `parent_record_user` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `parent_record_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `parent_record_user_parent_record_id_user_id_unique` (`parent_record_id`,`user_id`),
  KEY `parent_record_user_user_id_foreign` (`user_id`),
  CONSTRAINT `parent_record_user_parent_record_id_foreign` FOREIGN KEY (`parent_record_id`) REFERENCES `parent_records` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `parent_record_user_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `parent_records`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `parent_records` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `parent_records_user_id_foreign` (`user_id`),
  CONSTRAINT `parent_records_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `password_resets`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `password_resets` (
  `email` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `token` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  KEY `password_resets_email_index` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `payment_allocations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `payment_allocations` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `student_payment_id` bigint unsigned NOT NULL,
  `fee_invoice_id` bigint unsigned NOT NULL,
  `fee_invoice_record_id` bigint unsigned NOT NULL,
  `amount` bigint NOT NULL,
  `reversal_of_id` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `payment_allocations_student_payment_id_foreign` (`student_payment_id`),
  KEY `payment_allocations_reversal_of_id_foreign` (`reversal_of_id`),
  KEY `payment_allocations_fee_invoice_id_index` (`fee_invoice_id`),
  KEY `payment_allocations_fee_invoice_record_id_index` (`fee_invoice_record_id`),
  CONSTRAINT `payment_allocations_fee_invoice_id_foreign` FOREIGN KEY (`fee_invoice_id`) REFERENCES `fee_invoices` (`id`) ON DELETE CASCADE,
  CONSTRAINT `payment_allocations_fee_invoice_record_id_foreign` FOREIGN KEY (`fee_invoice_record_id`) REFERENCES `fee_invoice_records` (`id`) ON DELETE CASCADE,
  CONSTRAINT `payment_allocations_reversal_of_id_foreign` FOREIGN KEY (`reversal_of_id`) REFERENCES `payment_allocations` (`id`) ON DELETE SET NULL,
  CONSTRAINT `payment_allocations_student_payment_id_foreign` FOREIGN KEY (`student_payment_id`) REFERENCES `student_payments` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `permissions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `permissions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `guard_name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `permissions_name_guard_name_unique` (`name`,`guard_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `personal_access_tokens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `personal_access_tokens` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tokenable_type` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tokenable_id` bigint unsigned NOT NULL,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `token` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `abilities` text COLLATE utf8mb4_unicode_ci,
  `last_used_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `personal_access_tokens_token_unique` (`token`),
  KEY `personal_access_tokens_tokenable_type_tokenable_id_index` (`tokenable_type`,`tokenable_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `portal_requests`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `portal_requests` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `school_id` bigint unsigned NOT NULL,
  `student_record_id` bigint unsigned NOT NULL,
  `requested_by` bigint unsigned NOT NULL,
  `type` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'document',
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'submitted',
  `subject` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `message` text COLLATE utf8mb4_unicode_ci,
  `response` text COLLATE utf8mb4_unicode_ci,
  `answered_by` bigint unsigned DEFAULT NULL,
  `answered_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `portal_requests_student_record_id_foreign` (`student_record_id`),
  KEY `portal_requests_requested_by_foreign` (`requested_by`),
  KEY `portal_requests_answered_by_foreign` (`answered_by`),
  KEY `portal_requests_school_id_status_index` (`school_id`,`status`),
  CONSTRAINT `portal_requests_answered_by_foreign` FOREIGN KEY (`answered_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `portal_requests_requested_by_foreign` FOREIGN KEY (`requested_by`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `portal_requests_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE,
  CONSTRAINT `portal_requests_student_record_id_foreign` FOREIGN KEY (`student_record_id`) REFERENCES `student_records` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `program_participations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `program_participations` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `school_id` bigint unsigned NOT NULL,
  `program_id` bigint unsigned NOT NULL,
  `student_record_id` bigint unsigned NOT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'requested',
  `starts_on` date DEFAULT NULL,
  `ends_on` date DEFAULT NULL,
  `schedule` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `note` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `staff_id` bigint unsigned DEFAULT NULL,
  `academic_year_id` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `program_participations_program_id_foreign` (`program_id`),
  KEY `program_participations_student_record_id_foreign` (`student_record_id`),
  KEY `program_participations_staff_id_foreign` (`staff_id`),
  KEY `program_participations_academic_year_id_foreign` (`academic_year_id`),
  KEY `program_participations_school_id_status_index` (`school_id`,`status`),
  CONSTRAINT `program_participations_academic_year_id_foreign` FOREIGN KEY (`academic_year_id`) REFERENCES `academic_years` (`id`) ON DELETE SET NULL,
  CONSTRAINT `program_participations_program_id_foreign` FOREIGN KEY (`program_id`) REFERENCES `programs` (`id`) ON DELETE CASCADE,
  CONSTRAINT `program_participations_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE,
  CONSTRAINT `program_participations_staff_id_foreign` FOREIGN KEY (`staff_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `program_participations_student_record_id_foreign` FOREIGN KEY (`student_record_id`) REFERENCES `student_records` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `programs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `programs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `school_id` bigint unsigned NOT NULL,
  `name` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `type` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'club',
  `description` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `programs_school_id_name_unique` (`school_id`,`name`),
  CONSTRAINT `programs_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `promotions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `promotions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `academic_year_id` bigint unsigned NOT NULL,
  `students` json NOT NULL,
  `school_id` bigint unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `source_academic_cycle_section_id` bigint unsigned NOT NULL,
  `destination_academic_cycle_section_id` bigint unsigned NOT NULL,
  PRIMARY KEY (`id`),
  KEY `promotions_academic_year_id_foreign` (`academic_year_id`),
  KEY `promotions_school_id_foreign` (`school_id`),
  KEY `promotions_source_academic_cycle_section_id_foreign` (`source_academic_cycle_section_id`),
  KEY `promotions_destination_academic_cycle_section_id_foreign` (`destination_academic_cycle_section_id`),
  CONSTRAINT `promotions_academic_year_id_foreign` FOREIGN KEY (`academic_year_id`) REFERENCES `academic_years` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `promotions_destination_academic_cycle_section_id_foreign` FOREIGN KEY (`destination_academic_cycle_section_id`) REFERENCES `academic_cycle_sections` (`id`) ON DELETE CASCADE,
  CONSTRAINT `promotions_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `promotions_source_academic_cycle_section_id_foreign` FOREIGN KEY (`source_academic_cycle_section_id`) REFERENCES `academic_cycle_sections` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `report_card_snapshots`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `report_card_snapshots` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `school_id` bigint unsigned NOT NULL,
  `student_record_id` bigint unsigned NOT NULL,
  `academic_year_id` bigint unsigned NOT NULL,
  `academic_period_id` bigint unsigned NOT NULL,
  `revision` smallint unsigned NOT NULL DEFAULT '1',
  `average_percentage` decimal(6,2) DEFAULT NULL,
  `payload` json NOT NULL,
  `reason` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `published_at` timestamp NOT NULL,
  `published_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `report_cards_student_period_revision_unique` (`student_record_id`,`academic_period_id`,`revision`),
  KEY `report_card_snapshots_academic_year_id_foreign` (`academic_year_id`),
  KEY `report_card_snapshots_academic_period_id_foreign` (`academic_period_id`),
  KEY `report_card_snapshots_published_by_foreign` (`published_by`),
  KEY `report_cards_school_period_student_index` (`school_id`,`academic_period_id`,`student_record_id`),
  CONSTRAINT `report_card_snapshots_academic_period_id_foreign` FOREIGN KEY (`academic_period_id`) REFERENCES `academic_periods` (`id`) ON DELETE CASCADE,
  CONSTRAINT `report_card_snapshots_academic_year_id_foreign` FOREIGN KEY (`academic_year_id`) REFERENCES `academic_years` (`id`) ON DELETE CASCADE,
  CONSTRAINT `report_card_snapshots_published_by_foreign` FOREIGN KEY (`published_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `report_card_snapshots_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE,
  CONSTRAINT `report_card_snapshots_student_record_id_foreign` FOREIGN KEY (`student_record_id`) REFERENCES `student_records` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `report_runs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `report_runs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `school_id` bigint unsigned NOT NULL,
  `type` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `format` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'csv',
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'queued',
  `parameters` json DEFAULT NULL,
  `academic_year_id` bigint unsigned DEFAULT NULL,
  `academic_period_id` bigint unsigned DEFAULT NULL,
  `financial_period_id` bigint unsigned DEFAULT NULL,
  `file_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `row_count` int unsigned DEFAULT NULL,
  `error` text COLLATE utf8mb4_unicode_ci,
  `requested_by` bigint unsigned DEFAULT NULL,
  `started_at` timestamp NULL DEFAULT NULL,
  `completed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `report_runs_academic_year_id_foreign` (`academic_year_id`),
  KEY `report_runs_requested_by_foreign` (`requested_by`),
  KEY `report_runs_school_id_type_status_index` (`school_id`,`type`,`status`),
  KEY `report_runs_academic_period_id_foreign` (`academic_period_id`),
  KEY `report_runs_financial_period_id_foreign` (`financial_period_id`),
  KEY `report_runs_school_id_financial_period_id_index` (`school_id`,`financial_period_id`),
  CONSTRAINT `report_runs_academic_period_id_foreign` FOREIGN KEY (`academic_period_id`) REFERENCES `academic_periods` (`id`) ON DELETE SET NULL,
  CONSTRAINT `report_runs_academic_year_id_foreign` FOREIGN KEY (`academic_year_id`) REFERENCES `academic_years` (`id`) ON DELETE SET NULL,
  CONSTRAINT `report_runs_financial_period_id_foreign` FOREIGN KEY (`financial_period_id`) REFERENCES `financial_periods` (`id`) ON DELETE SET NULL,
  CONSTRAINT `report_runs_requested_by_foreign` FOREIGN KEY (`requested_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `report_runs_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `result_snapshots`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `result_snapshots` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `school_id` bigint unsigned NOT NULL,
  `course_offering_id` bigint unsigned NOT NULL,
  `student_record_id` bigint unsigned NOT NULL,
  `revision` smallint unsigned NOT NULL DEFAULT '1',
  `percentage` decimal(6,2) DEFAULT NULL,
  `payload` json NOT NULL,
  `reason` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `published_at` timestamp NOT NULL,
  `published_by` bigint unsigned DEFAULT NULL,
  `approval_status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'approved',
  `approved_at` timestamp NULL DEFAULT NULL,
  `approved_by` bigint unsigned DEFAULT NULL,
  `approval_reason` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `result_snapshots_published_by_foreign` (`published_by`),
  KEY `result_snapshots_student_record_id_academic_year_id_index` (`student_record_id`),
  KEY `result_snapshots_course_offering_id_foreign` (`course_offering_id`),
  KEY `result_snapshots_approved_by_foreign` (`approved_by`),
  KEY `result_approval_lookup_index` (`school_id`,`approval_status`,`course_offering_id`,`student_record_id`),
  CONSTRAINT `result_snapshots_approved_by_foreign` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `result_snapshots_course_offering_id_foreign` FOREIGN KEY (`course_offering_id`) REFERENCES `course_offerings` (`id`) ON DELETE CASCADE,
  CONSTRAINT `result_snapshots_published_by_foreign` FOREIGN KEY (`published_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `result_snapshots_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE,
  CONSTRAINT `result_snapshots_student_record_id_foreign` FOREIGN KEY (`student_record_id`) REFERENCES `student_records` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `role_has_permissions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `role_has_permissions` (
  `permission_id` bigint unsigned NOT NULL,
  `role_id` bigint unsigned NOT NULL,
  PRIMARY KEY (`permission_id`,`role_id`),
  KEY `role_has_permissions_role_id_foreign` (`role_id`),
  CONSTRAINT `role_has_permissions_permission_id_foreign` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `role_has_permissions_role_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `roles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `roles` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `school_id` bigint unsigned DEFAULT NULL,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `guard_name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `archived_at` timestamp NULL DEFAULT NULL,
  `description` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `roles_school_id_name_guard_name_unique` (`school_id`,`name`,`guard_name`),
  KEY `roles_team_foreign_key_index` (`school_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `school_domains`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `school_domains` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `organization_id` bigint unsigned NOT NULL,
  `school_id` bigint unsigned DEFAULT NULL,
  `host` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_primary` tinyint(1) NOT NULL DEFAULT '0',
  `verification_token` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `verified_at` timestamp NULL DEFAULT NULL,
  `created_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `verified_host` varchar(100) COLLATE utf8mb4_unicode_ci GENERATED ALWAYS AS (if((`verified_at` is null),NULL,`host`)) STORED,
  PRIMARY KEY (`id`),
  UNIQUE KEY `school_domains_organization_id_host_unique` (`organization_id`,`host`),
  UNIQUE KEY `school_domains_verified_host_unique` (`verified_host`),
  KEY `school_domains_school_id_foreign` (`school_id`),
  KEY `school_domains_created_by_foreign` (`created_by`),
  KEY `school_domains_organization_id_is_primary_index` (`organization_id`,`is_primary`),
  CONSTRAINT `school_domains_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `school_domains_organization_id_foreign` FOREIGN KEY (`organization_id`) REFERENCES `organizations` (`id`) ON DELETE CASCADE,
  CONSTRAINT `school_domains_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `school_memberships`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `school_memberships` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL,
  `school_id` bigint unsigned NOT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `is_primary` tinyint(1) NOT NULL DEFAULT '0',
  `joined_at` timestamp NULL DEFAULT NULL,
  `ended_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `school_memberships_user_id_school_id_unique` (`user_id`,`school_id`),
  KEY `school_memberships_school_id_status_index` (`school_id`,`status`),
  CONSTRAINT `school_memberships_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE,
  CONSTRAINT `school_memberships_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `school_operating_profiles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `school_operating_profiles` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `school_id` bigint unsigned NOT NULL,
  `preset` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'home_sections',
  `labels` json NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `setup_completed_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `school_operating_profiles_school_id_unique` (`school_id`),
  CONSTRAINT `school_operating_profiles_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `school_setup_phases`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `school_setup_phases` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `school_id` bigint unsigned NOT NULL,
  `academic_year_id` bigint unsigned DEFAULT NULL,
  `phase_key` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'in_progress',
  `completed_at` timestamp NULL DEFAULT NULL,
  `acknowledged_at` timestamp NULL DEFAULT NULL,
  `acknowledged_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `school_setup_phases_school_id_phase_key_unique` (`school_id`,`phase_key`),
  KEY `school_setup_phases_academic_year_id_foreign` (`academic_year_id`),
  KEY `school_setup_phases_acknowledged_by_foreign` (`acknowledged_by`),
  KEY `school_setup_phases_school_id_status_index` (`school_id`,`status`),
  CONSTRAINT `school_setup_phases_academic_year_id_foreign` FOREIGN KEY (`academic_year_id`) REFERENCES `academic_years` (`id`) ON DELETE SET NULL,
  CONSTRAINT `school_setup_phases_acknowledged_by_foreign` FOREIGN KEY (`acknowledged_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `school_setup_phases_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `schools`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `schools` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `initials` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `address` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `country` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `state` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `city` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `postal_code` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `timezone` varchar(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `phone` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `code` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `setup_details_completed_at` timestamp NULL DEFAULT NULL,
  `academic_year_id` bigint unsigned DEFAULT NULL,
  `academic_period_id` bigint unsigned DEFAULT NULL,
  `calendar_template_id` bigint unsigned DEFAULT NULL,
  `logo_path` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `organization_id` bigint unsigned NOT NULL,
  `operating_entity_id` bigint unsigned DEFAULT NULL,
  `billing_group_id` bigint unsigned DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `schools_academic_year_id_foreign` (`academic_year_id`),
  KEY `schools_organization_id_foreign` (`organization_id`),
  KEY `schools_academic_period_id_foreign` (`academic_period_id`),
  KEY `schools_calendar_template_id_foreign` (`calendar_template_id`),
  KEY `schools_billing_group_id_foreign` (`billing_group_id`),
  KEY `schools_operating_entity_id_foreign` (`operating_entity_id`),
  CONSTRAINT `schools_academic_period_id_foreign` FOREIGN KEY (`academic_period_id`) REFERENCES `academic_periods` (`id`) ON DELETE SET NULL ON UPDATE SET NULL,
  CONSTRAINT `schools_academic_year_id_foreign` FOREIGN KEY (`academic_year_id`) REFERENCES `academic_years` (`id`) ON DELETE SET NULL ON UPDATE SET NULL,
  CONSTRAINT `schools_billing_group_id_foreign` FOREIGN KEY (`billing_group_id`) REFERENCES `billing_groups` (`id`) ON DELETE SET NULL,
  CONSTRAINT `schools_calendar_template_id_foreign` FOREIGN KEY (`calendar_template_id`) REFERENCES `calendar_templates` (`id`) ON DELETE SET NULL,
  CONSTRAINT `schools_operating_entity_id_foreign` FOREIGN KEY (`operating_entity_id`) REFERENCES `operating_entities` (`id`) ON DELETE SET NULL,
  CONSTRAINT `schools_organization_id_foreign` FOREIGN KEY (`organization_id`) REFERENCES `organizations` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `sections`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sections` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `my_class_id` bigint unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `sections_name_my_class_id_unique` (`name`,`my_class_id`),
  KEY `sections_my_class_id_foreign` (`my_class_id`),
  CONSTRAINT `sections_my_class_id_foreign` FOREIGN KEY (`my_class_id`) REFERENCES `my_classes` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `sessions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sessions` (
  `id` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` text COLLATE utf8mb4_unicode_ci,
  `payload` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `last_activity` int NOT NULL,
  PRIMARY KEY (`id`),
  KEY `sessions_user_id_index` (`user_id`),
  KEY `sessions_last_activity_index` (`last_activity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `staff_availabilities`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `staff_availabilities` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `staff_profile_id` bigint unsigned NOT NULL,
  `day_of_week` tinyint unsigned NOT NULL,
  `starts_at` time NOT NULL,
  `ends_at` time NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `staff_availabilities_staff_profile_id_day_of_week_index` (`staff_profile_id`,`day_of_week`),
  CONSTRAINT `staff_availabilities_staff_profile_id_foreign` FOREIGN KEY (`staff_profile_id`) REFERENCES `staff_profiles` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `staff_credentials`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `staff_credentials` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `staff_profile_id` bigint unsigned NOT NULL,
  `type` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(200) COLLATE utf8mb4_unicode_ci NOT NULL,
  `issuer` varchar(200) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `reference` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `issued_on` date DEFAULT NULL,
  `expires_on` date DEFAULT NULL,
  `verified_at` timestamp NULL DEFAULT NULL,
  `verified_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `staff_credentials_staff_profile_id_foreign` (`staff_profile_id`),
  KEY `staff_credentials_verified_by_foreign` (`verified_by`),
  CONSTRAINT `staff_credentials_staff_profile_id_foreign` FOREIGN KEY (`staff_profile_id`) REFERENCES `staff_profiles` (`id`) ON DELETE CASCADE,
  CONSTRAINT `staff_credentials_verified_by_foreign` FOREIGN KEY (`verified_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `staff_leave_requests`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `staff_leave_requests` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `school_id` bigint unsigned NOT NULL,
  `staff_profile_id` bigint unsigned NOT NULL,
  `type` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'annual',
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'requested',
  `starts_on` date NOT NULL,
  `ends_on` date NOT NULL,
  `reason` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `requested_by` bigint unsigned DEFAULT NULL,
  `decided_by` bigint unsigned DEFAULT NULL,
  `decided_at` timestamp NULL DEFAULT NULL,
  `decision_note` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `staff_leave_requests_staff_profile_id_foreign` (`staff_profile_id`),
  KEY `staff_leave_requests_requested_by_foreign` (`requested_by`),
  KEY `staff_leave_requests_decided_by_foreign` (`decided_by`),
  KEY `staff_leave_requests_school_id_status_index` (`school_id`,`status`),
  CONSTRAINT `staff_leave_requests_decided_by_foreign` FOREIGN KEY (`decided_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `staff_leave_requests_requested_by_foreign` FOREIGN KEY (`requested_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `staff_leave_requests_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE,
  CONSTRAINT `staff_leave_requests_staff_profile_id_foreign` FOREIGN KEY (`staff_profile_id`) REFERENCES `staff_profiles` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `staff_leave_status_changes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `staff_leave_status_changes` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `staff_leave_request_id` bigint unsigned NOT NULL,
  `from_status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `to_status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `reason` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `changed_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `staff_leave_status_changes_staff_leave_request_id_foreign` (`staff_leave_request_id`),
  KEY `staff_leave_status_changes_changed_by_foreign` (`changed_by`),
  CONSTRAINT `staff_leave_status_changes_changed_by_foreign` FOREIGN KEY (`changed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `staff_leave_status_changes_staff_leave_request_id_foreign` FOREIGN KEY (`staff_leave_request_id`) REFERENCES `staff_leave_requests` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `staff_profiles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `staff_profiles` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `school_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned NOT NULL,
  `staff_number` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `job_title` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `department` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `employment_type` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'full_time',
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `joined_on` date DEFAULT NULL,
  `left_on` date DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `staff_profiles_school_id_user_id_unique` (`school_id`,`user_id`),
  UNIQUE KEY `staff_profiles_school_id_staff_number_unique` (`school_id`,`staff_number`),
  KEY `staff_profiles_user_id_foreign` (`user_id`),
  CONSTRAINT `staff_profiles_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE,
  CONSTRAINT `staff_profiles_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `states`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `states` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `country_id` bigint unsigned NOT NULL,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `country_code` varchar(3) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `statuses`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `statuses` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `reason` text COLLATE utf8mb4_unicode_ci,
  `model_type` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `model_id` bigint unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `statuses_model_type_model_id_index` (`model_type`,`model_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `student_health_records`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `student_health_records` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `school_id` bigint unsigned NOT NULL,
  `student_record_id` bigint unsigned NOT NULL,
  `blood_group` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `conditions` text COLLATE utf8mb4_unicode_ci,
  `allergies` text COLLATE utf8mb4_unicode_ci,
  `medications` text COLLATE utf8mb4_unicode_ci,
  `dietary_needs` text COLLATE utf8mb4_unicode_ci,
  `emergency_contact_name` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `emergency_contact_phone` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `emergency_contact_relationship` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `updated_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `student_health_records_student_record_id_unique` (`student_record_id`),
  KEY `student_health_records_school_id_foreign` (`school_id`),
  KEY `student_health_records_updated_by_foreign` (`updated_by`),
  CONSTRAINT `student_health_records_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE,
  CONSTRAINT `student_health_records_student_record_id_foreign` FOREIGN KEY (`student_record_id`) REFERENCES `student_records` (`id`) ON DELETE CASCADE,
  CONSTRAINT `student_health_records_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `student_payments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `student_payments` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `school_id` bigint unsigned NOT NULL,
  `student_record_id` bigint unsigned NOT NULL,
  `financial_period_id` bigint unsigned DEFAULT NULL,
  `amount` bigint NOT NULL,
  `method` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `reference` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `received_on` date NOT NULL,
  `note` text COLLATE utf8mb4_unicode_ci,
  `ledger_transaction_id` bigint unsigned DEFAULT NULL,
  `reversal_of_id` bigint unsigned DEFAULT NULL,
  `recorded_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `student_payments_ledger_transaction_id_foreign` (`ledger_transaction_id`),
  KEY `student_payments_reversal_of_id_foreign` (`reversal_of_id`),
  KEY `student_payments_recorded_by_foreign` (`recorded_by`),
  KEY `student_payments_school_id_received_on_index` (`school_id`,`received_on`),
  KEY `student_payments_student_record_id_index` (`student_record_id`),
  KEY `student_payments_financial_period_id_foreign` (`financial_period_id`),
  KEY `payments_period_date_index` (`school_id`,`financial_period_id`,`received_on`),
  CONSTRAINT `student_payments_financial_period_id_foreign` FOREIGN KEY (`financial_period_id`) REFERENCES `financial_periods` (`id`) ON DELETE SET NULL,
  CONSTRAINT `student_payments_ledger_transaction_id_foreign` FOREIGN KEY (`ledger_transaction_id`) REFERENCES `ledger_transactions` (`id`) ON DELETE SET NULL,
  CONSTRAINT `student_payments_recorded_by_foreign` FOREIGN KEY (`recorded_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `student_payments_reversal_of_id_foreign` FOREIGN KEY (`reversal_of_id`) REFERENCES `student_payments` (`id`) ON DELETE SET NULL,
  CONSTRAINT `student_payments_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE,
  CONSTRAINT `student_payments_student_record_id_foreign` FOREIGN KEY (`student_record_id`) REFERENCES `student_records` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `student_records`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `student_records` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned DEFAULT NULL,
  `school_id` bigint unsigned DEFAULT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `is_primary` tinyint(1) NOT NULL DEFAULT '1',
  `transferred_from_id` bigint unsigned DEFAULT NULL,
  `admission_number` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `admission_date` date NOT NULL,
  `academic_cycle_section_id` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `student_records_school_id_admission_number_unique` (`school_id`,`admission_number`),
  KEY `student_records_user_id_foreign` (`user_id`),
  KEY `student_records_status_index` (`status`),
  KEY `student_records_transferred_from_id_foreign` (`transferred_from_id`),
  KEY `student_records_school_id_status_index` (`school_id`,`status`),
  KEY `student_records_academic_cycle_section_id_foreign` (`academic_cycle_section_id`),
  CONSTRAINT `student_records_academic_cycle_section_id_foreign` FOREIGN KEY (`academic_cycle_section_id`) REFERENCES `academic_cycle_sections` (`id`) ON DELETE SET NULL,
  CONSTRAINT `student_records_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE,
  CONSTRAINT `student_records_transferred_from_id_foreign` FOREIGN KEY (`transferred_from_id`) REFERENCES `student_records` (`id`) ON DELETE SET NULL,
  CONSTRAINT `student_records_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `subjects`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `subjects` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `short_name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `school_id` bigint unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `subjects_school_id_name_unique` (`school_id`,`name`),
  CONSTRAINT `subjects_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `support_plan_actions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `support_plan_actions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `support_plan_id` bigint unsigned NOT NULL,
  `description` varchar(500) COLLATE utf8mb4_unicode_ci NOT NULL,
  `due_on` date DEFAULT NULL,
  `completed_at` timestamp NULL DEFAULT NULL,
  `assigned_to` bigint unsigned DEFAULT NULL,
  `completed_by` bigint unsigned DEFAULT NULL,
  `created_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `support_plan_actions_support_plan_id_foreign` (`support_plan_id`),
  KEY `support_plan_actions_assigned_to_foreign` (`assigned_to`),
  KEY `support_plan_actions_completed_by_foreign` (`completed_by`),
  KEY `support_plan_actions_created_by_foreign` (`created_by`),
  CONSTRAINT `support_plan_actions_assigned_to_foreign` FOREIGN KEY (`assigned_to`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `support_plan_actions_completed_by_foreign` FOREIGN KEY (`completed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `support_plan_actions_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `support_plan_actions_support_plan_id_foreign` FOREIGN KEY (`support_plan_id`) REFERENCES `support_plans` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `support_plan_notes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `support_plan_notes` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `support_plan_id` bigint unsigned NOT NULL,
  `body` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `written_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `support_plan_notes_support_plan_id_foreign` (`support_plan_id`),
  KEY `support_plan_notes_written_by_foreign` (`written_by`),
  CONSTRAINT `support_plan_notes_support_plan_id_foreign` FOREIGN KEY (`support_plan_id`) REFERENCES `support_plans` (`id`) ON DELETE CASCADE,
  CONSTRAINT `support_plan_notes_written_by_foreign` FOREIGN KEY (`written_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `support_plan_status_changes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `support_plan_status_changes` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `support_plan_id` bigint unsigned NOT NULL,
  `from_status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `to_status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `reason` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `changed_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `support_plan_status_changes_support_plan_id_foreign` (`support_plan_id`),
  KEY `support_plan_status_changes_changed_by_foreign` (`changed_by`),
  CONSTRAINT `support_plan_status_changes_changed_by_foreign` FOREIGN KEY (`changed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `support_plan_status_changes_support_plan_id_foreign` FOREIGN KEY (`support_plan_id`) REFERENCES `support_plans` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `support_plans`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `support_plans` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `school_id` bigint unsigned NOT NULL,
  `student_record_id` bigint unsigned NOT NULL,
  `category` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'intervention',
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `is_confidential` tinyint(1) NOT NULL DEFAULT '0',
  `title` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `summary` text COLLATE utf8mb4_unicode_ci,
  `starts_on` date DEFAULT NULL,
  `review_on` date DEFAULT NULL,
  `ends_on` date DEFAULT NULL,
  `academic_year_id` bigint unsigned DEFAULT NULL,
  `created_by` bigint unsigned DEFAULT NULL,
  `assigned_to` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `support_plans_student_record_id_foreign` (`student_record_id`),
  KEY `support_plans_academic_year_id_foreign` (`academic_year_id`),
  KEY `support_plans_created_by_foreign` (`created_by`),
  KEY `support_plans_assigned_to_foreign` (`assigned_to`),
  KEY `support_plans_school_id_status_index` (`school_id`,`status`),
  CONSTRAINT `support_plans_academic_year_id_foreign` FOREIGN KEY (`academic_year_id`) REFERENCES `academic_years` (`id`) ON DELETE SET NULL,
  CONSTRAINT `support_plans_assigned_to_foreign` FOREIGN KEY (`assigned_to`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `support_plans_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `support_plans_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE,
  CONSTRAINT `support_plans_student_record_id_foreign` FOREIGN KEY (`student_record_id`) REFERENCES `student_records` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `syllabi`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `syllabi` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` longtext COLLATE utf8mb4_unicode_ci,
  `file` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `revision` int unsigned NOT NULL DEFAULT '1',
  `revision_of_id` bigint unsigned DEFAULT NULL,
  `change_note` text COLLATE utf8mb4_unicode_ci,
  `submitted_at` timestamp NULL DEFAULT NULL,
  `submitted_by` bigint unsigned DEFAULT NULL,
  `review_note` text COLLATE utf8mb4_unicode_ci,
  `published_at` timestamp NULL DEFAULT NULL,
  `published_by` bigint unsigned DEFAULT NULL,
  `course_offering_id` bigint unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `syllabi_course_offering_id_foreign` (`course_offering_id`),
  KEY `syllabi_revision_of_id_foreign` (`revision_of_id`),
  KEY `syllabi_published_by_foreign` (`published_by`),
  KEY `syllabi_submitted_by_foreign` (`submitted_by`),
  CONSTRAINT `syllabi_course_offering_id_foreign` FOREIGN KEY (`course_offering_id`) REFERENCES `course_offerings` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `syllabi_published_by_foreign` FOREIGN KEY (`published_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `syllabi_revision_of_id_foreign` FOREIGN KEY (`revision_of_id`) REFERENCES `syllabi` (`id`) ON DELETE SET NULL,
  CONSTRAINT `syllabi_submitted_by_foreign` FOREIGN KEY (`submitted_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `syllabus_topic_coverages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `syllabus_topic_coverages` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `syllabus_topic_id` bigint unsigned NOT NULL,
  `academic_cycle_section_id` bigint unsigned DEFAULT NULL,
  `status` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `covered_on` date DEFAULT NULL,
  `note` varchar(1000) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `recorded_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `syllabus_topic_coverages_topic_section_unique` (`syllabus_topic_id`,`academic_cycle_section_id`),
  KEY `syllabus_topic_coverages_academic_cycle_section_id_foreign` (`academic_cycle_section_id`),
  KEY `syllabus_topic_coverages_recorded_by_foreign` (`recorded_by`),
  CONSTRAINT `syllabus_topic_coverages_academic_cycle_section_id_foreign` FOREIGN KEY (`academic_cycle_section_id`) REFERENCES `academic_cycle_sections` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `syllabus_topic_coverages_recorded_by_foreign` FOREIGN KEY (`recorded_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `syllabus_topic_coverages_syllabus_topic_id_foreign` FOREIGN KEY (`syllabus_topic_id`) REFERENCES `syllabus_topics` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `syllabus_topics`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `syllabus_topics` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `syllabus_id` bigint unsigned NOT NULL,
  `copied_from_id` bigint unsigned DEFAULT NULL,
  `week` smallint unsigned DEFAULT NULL,
  `position` int unsigned NOT NULL DEFAULT '0',
  `title` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `objectives` text COLLATE utf8mb4_unicode_ci,
  `content` text COLLATE utf8mb4_unicode_ci,
  `resources` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `syllabus_topics_syllabus_id_week_position_index` (`syllabus_id`,`week`,`position`),
  KEY `syllabus_topics_copied_from_id_foreign` (`copied_from_id`),
  CONSTRAINT `syllabus_topics_copied_from_id_foreign` FOREIGN KEY (`copied_from_id`) REFERENCES `syllabus_topics` (`id`) ON DELETE SET NULL,
  CONSTRAINT `syllabus_topics_syllabus_id_foreign` FOREIGN KEY (`syllabus_id`) REFERENCES `syllabi` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `teacher_records`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `teacher_records` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `teacher_records_user_id_foreign` (`user_id`),
  CONSTRAINT `teacher_records_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `teaching_assignments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `teaching_assignments` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `school_id` bigint unsigned NOT NULL,
  `subject_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned NOT NULL,
  `academic_year_id` bigint unsigned NOT NULL,
  `academic_period_id` bigint unsigned DEFAULT NULL,
  `course_offering_id` bigint unsigned NOT NULL,
  `role` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'lead',
  `starts_on` date NOT NULL,
  `ends_on` date DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `academic_cycle_section_id` bigint unsigned DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `teaching_assignments_subject_id_foreign` (`subject_id`),
  KEY `teaching_assignments_academic_year_id_foreign` (`academic_year_id`),
  KEY `teaching_assignments_school_id_subject_id_academic_year_id_index` (`school_id`,`subject_id`,`academic_year_id`),
  KEY `teaching_assignments_user_id_academic_year_id_index` (`user_id`,`academic_year_id`),
  KEY `teaching_assignments_academic_period_id_foreign` (`academic_period_id`),
  KEY `teaching_assignments_academic_cycle_section_id_index` (`academic_cycle_section_id`),
  KEY `teaching_assignments_course_offering_id_foreign` (`course_offering_id`),
  CONSTRAINT `teaching_assignments_academic_cycle_section_id_foreign` FOREIGN KEY (`academic_cycle_section_id`) REFERENCES `academic_cycle_sections` (`id`) ON DELETE SET NULL,
  CONSTRAINT `teaching_assignments_academic_period_id_foreign` FOREIGN KEY (`academic_period_id`) REFERENCES `academic_periods` (`id`) ON DELETE SET NULL,
  CONSTRAINT `teaching_assignments_academic_year_id_foreign` FOREIGN KEY (`academic_year_id`) REFERENCES `academic_years` (`id`) ON DELETE CASCADE,
  CONSTRAINT `teaching_assignments_course_offering_id_foreign` FOREIGN KEY (`course_offering_id`) REFERENCES `course_offerings` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `teaching_assignments_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE,
  CONSTRAINT `teaching_assignments_subject_id_foreign` FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`id`) ON DELETE CASCADE,
  CONSTRAINT `teaching_assignments_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `timetable_substitutions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `timetable_substitutions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `timetable_id` bigint unsigned NOT NULL,
  `timetable_time_slot_id` bigint unsigned NOT NULL,
  `weekday_id` bigint unsigned NOT NULL,
  `replacement_teacher_id` bigint unsigned NOT NULL,
  `substituted_on` date NOT NULL,
  `reason` varchar(1000) COLLATE utf8mb4_unicode_ci NOT NULL,
  `approved_by` bigint unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `timetable_substitutions_slot_day_unique` (`timetable_time_slot_id`,`weekday_id`,`substituted_on`),
  KEY `timetable_substitutions_timetable_id_foreign` (`timetable_id`),
  KEY `timetable_substitutions_weekday_id_foreign` (`weekday_id`),
  KEY `timetable_substitutions_replacement_teacher_id_foreign` (`replacement_teacher_id`),
  KEY `timetable_substitutions_approved_by_foreign` (`approved_by`),
  CONSTRAINT `timetable_substitutions_approved_by_foreign` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `timetable_substitutions_replacement_teacher_id_foreign` FOREIGN KEY (`replacement_teacher_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `timetable_substitutions_timetable_id_foreign` FOREIGN KEY (`timetable_id`) REFERENCES `timetables` (`id`) ON DELETE CASCADE,
  CONSTRAINT `timetable_substitutions_timetable_time_slot_id_foreign` FOREIGN KEY (`timetable_time_slot_id`) REFERENCES `timetable_time_slots` (`id`) ON DELETE CASCADE,
  CONSTRAINT `timetable_substitutions_weekday_id_foreign` FOREIGN KEY (`weekday_id`) REFERENCES `weekdays` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `timetable_time_slot_weekday`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `timetable_time_slot_weekday` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `timetable_time_slot_id` bigint unsigned NOT NULL,
  `weekday_id` bigint unsigned NOT NULL,
  `facility_id` bigint unsigned DEFAULT NULL,
  `timetable_time_slot_weekdayable_id` bigint unsigned NOT NULL,
  `timetable_time_slot_weekdayable_type` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `audience_role` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `time_slot_weekday` (`weekday_id`,`timetable_time_slot_id`),
  KEY `timetable_time_slot_weekday_timetable_time_slot_id_foreign` (`timetable_time_slot_id`),
  KEY `timetable_time_slot_weekday_subject_id_foreign` (`timetable_time_slot_weekdayable_id`),
  KEY `timetable_time_slot_weekday_facility_id_foreign` (`facility_id`),
  CONSTRAINT `timetable_time_slot_weekday_facility_id_foreign` FOREIGN KEY (`facility_id`) REFERENCES `facilities` (`id`) ON DELETE SET NULL,
  CONSTRAINT `timetable_time_slot_weekday_timetable_time_slot_id_foreign` FOREIGN KEY (`timetable_time_slot_id`) REFERENCES `timetable_time_slots` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `timetable_time_slot_weekday_weekday_id_foreign` FOREIGN KEY (`weekday_id`) REFERENCES `weekdays` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `timetable_time_slots`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `timetable_time_slots` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `timetable_id` bigint unsigned NOT NULL,
  `start_time` time NOT NULL,
  `stop_time` time NOT NULL,
  `recurrence` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'weekly',
  `occurs_on` date DEFAULT NULL,
  `starts_on` date DEFAULT NULL,
  `recurrence_interval` tinyint unsigned NOT NULL DEFAULT '1',
  `recurrence_weekdays` json DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `timetable_time_slots_timetable_id_foreign` (`timetable_id`),
  CONSTRAINT `timetable_time_slots_timetable_id_foreign` FOREIGN KEY (`timetable_id`) REFERENCES `timetables` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `timetables`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `timetables` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` longtext COLLATE utf8mb4_unicode_ci,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `revision` smallint unsigned NOT NULL DEFAULT '1',
  `academic_period_id` bigint unsigned NOT NULL,
  `effective_from` date DEFAULT NULL,
  `effective_to` date DEFAULT NULL,
  `published_at` timestamp NULL DEFAULT NULL,
  `published_by` bigint unsigned DEFAULT NULL,
  `revision_of_id` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `academic_cycle_section_id` bigint unsigned DEFAULT NULL,
  `course_offering_id` bigint unsigned DEFAULT NULL,
  `template_timetable_id` bigint unsigned DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `timetables_published_by_foreign` (`published_by`),
  KEY `timetables_revision_of_id_foreign` (`revision_of_id`),
  KEY `timetables_status_index` (`status`),
  KEY `timetables_academic_period_id_academic_cycle_section_id_index` (`academic_period_id`,`academic_cycle_section_id`),
  KEY `timetables_template_timetable_id_foreign` (`template_timetable_id`),
  KEY `timetables_academic_cycle_section_id_foreign` (`academic_cycle_section_id`),
  KEY `timetables_course_offering_id_foreign` (`course_offering_id`),
  CONSTRAINT `timetables_academic_cycle_section_id_foreign` FOREIGN KEY (`academic_cycle_section_id`) REFERENCES `academic_cycle_sections` (`id`) ON DELETE SET NULL,
  CONSTRAINT `timetables_academic_period_id_foreign` FOREIGN KEY (`academic_period_id`) REFERENCES `academic_periods` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `timetables_course_offering_id_foreign` FOREIGN KEY (`course_offering_id`) REFERENCES `course_offerings` (`id`) ON DELETE CASCADE,
  CONSTRAINT `timetables_published_by_foreign` FOREIGN KEY (`published_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `timetables_revision_of_id_foreign` FOREIGN KEY (`revision_of_id`) REFERENCES `timetables` (`id`) ON DELETE SET NULL,
  CONSTRAINT `timetables_template_timetable_id_foreign` FOREIGN KEY (`template_timetable_id`) REFERENCES `timetables` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `timezones`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `timezones` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `country_id` bigint unsigned NOT NULL,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `transcript_snapshots`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `transcript_snapshots` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `school_id` bigint unsigned NOT NULL,
  `student_record_id` bigint unsigned NOT NULL,
  `revision` smallint unsigned NOT NULL DEFAULT '1',
  `payload` json NOT NULL,
  `reason` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `issued_at` timestamp NOT NULL,
  `issued_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `transcripts_student_revision_unique` (`student_record_id`,`revision`),
  KEY `transcript_snapshots_issued_by_foreign` (`issued_by`),
  KEY `transcripts_school_student_issued_index` (`school_id`,`student_record_id`,`issued_at`),
  CONSTRAINT `transcript_snapshots_issued_by_foreign` FOREIGN KEY (`issued_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `transcript_snapshots_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE,
  CONSTRAINT `transcript_snapshots_student_record_id_foreign` FOREIGN KEY (`student_record_id`) REFERENCES `student_records` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `transfer_packages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `transfer_packages` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `data_sharing_request_id` bigint unsigned DEFAULT NULL,
  `source_school_id` bigint unsigned NOT NULL,
  `destination_school_id` bigint unsigned NOT NULL,
  `student_record_id` bigint unsigned NOT NULL,
  `categories` json NOT NULL,
  `payload` json NOT NULL,
  `built_by` bigint unsigned DEFAULT NULL,
  `received_at` timestamp NULL DEFAULT NULL,
  `received_by` bigint unsigned DEFAULT NULL,
  `received_student_record_id` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `transfer_packages_data_sharing_request_id_foreign` (`data_sharing_request_id`),
  KEY `transfer_packages_source_school_id_foreign` (`source_school_id`),
  KEY `transfer_packages_student_record_id_foreign` (`student_record_id`),
  KEY `transfer_packages_built_by_foreign` (`built_by`),
  KEY `transfer_packages_received_by_foreign` (`received_by`),
  KEY `transfer_packages_received_student_record_id_foreign` (`received_student_record_id`),
  KEY `transfer_packages_destination_school_id_received_at_index` (`destination_school_id`,`received_at`),
  CONSTRAINT `transfer_packages_built_by_foreign` FOREIGN KEY (`built_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `transfer_packages_data_sharing_request_id_foreign` FOREIGN KEY (`data_sharing_request_id`) REFERENCES `data_sharing_requests` (`id`) ON DELETE SET NULL,
  CONSTRAINT `transfer_packages_destination_school_id_foreign` FOREIGN KEY (`destination_school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE,
  CONSTRAINT `transfer_packages_received_by_foreign` FOREIGN KEY (`received_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `transfer_packages_received_student_record_id_foreign` FOREIGN KEY (`received_student_record_id`) REFERENCES `student_records` (`id`) ON DELETE SET NULL,
  CONSTRAINT `transfer_packages_source_school_id_foreign` FOREIGN KEY (`source_school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE,
  CONSTRAINT `transfer_packages_student_record_id_foreign` FOREIGN KEY (`student_record_id`) REFERENCES `student_records` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `user_academic_period_preferences`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `user_academic_period_preferences` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL,
  `school_id` bigint unsigned NOT NULL,
  `academic_year_id` bigint unsigned NOT NULL,
  `academic_period_id` bigint unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `user_school_year_working_period_unique` (`user_id`,`school_id`,`academic_year_id`),
  KEY `user_academic_period_preferences_academic_year_id_foreign` (`academic_year_id`),
  KEY `user_academic_period_preferences_academic_period_id_foreign` (`academic_period_id`),
  KEY `working_period_lookup_index` (`school_id`,`academic_year_id`,`academic_period_id`),
  CONSTRAINT `user_academic_period_preferences_academic_period_id_foreign` FOREIGN KEY (`academic_period_id`) REFERENCES `academic_periods` (`id`) ON DELETE CASCADE,
  CONSTRAINT `user_academic_period_preferences_academic_year_id_foreign` FOREIGN KEY (`academic_year_id`) REFERENCES `academic_years` (`id`) ON DELETE CASCADE,
  CONSTRAINT `user_academic_period_preferences_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE,
  CONSTRAINT `user_academic_period_preferences_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `users` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `password_change_required_at` timestamp NULL DEFAULT NULL,
  `account_status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `two_factor_secret` text COLLATE utf8mb4_unicode_ci,
  `two_factor_recovery_codes` text COLLATE utf8mb4_unicode_ci,
  `remember_token` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `current_team_id` bigint unsigned DEFAULT NULL,
  `profile_photo_path` varchar(2048) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `gender` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `birthday` date DEFAULT NULL,
  `nationality` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `country` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `state` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `city` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `postal_code` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `phone` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `address` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `address_line_2` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`),
  UNIQUE KEY `users_phone_unique` (`phone`),
  KEY `users_account_status_index` (`account_status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `weekdays`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `weekdays` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (1,'2014_10_12_000000_create_users_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (2,'2014_10_12_100000_create_password_resets_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (3,'2014_10_12_200000_add_two_factor_columns_to_users_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (4,'2019_08_19_000000_create_failed_jobs_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (5,'2019_12_14_000001_create_personal_access_tokens_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (6,'2020_07_07_055656_create_countries_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (7,'2020_07_07_055725_create_cities_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (8,'2020_07_07_055746_create_timezones_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (9,'2021_10_19_071730_create_states_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (10,'2021_10_23_082414_create_currencies_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (11,'2021_11_04_183411_create_sessions_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (12,'2021_11_04_201030_create_schools_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (13,'2021_11_04_210323_create_permission_tables',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (14,'2021_11_05_185142_add_fields_to_users_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (15,'2021_11_06_152551_create_class_groups_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (16,'2021_11_11_191639_create_my_classes_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (17,'2021_12_03_143438_create_sections_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (18,'2021_12_27_093512_create_student_records_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (19,'2022_01_02_155324_create_academic_years_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (20,'2022_01_03_101855_create_teacher_records_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (21,'2022_01_11_194118_create_subjects_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (22,'2022_01_11_222345_add_academic_year_id_to_schools_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (23,'2022_01_20_193649_create_subject_user_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (24,'2022_01_22_034939_create_languages_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (25,'2022_02_12_001925_create_promotions_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (26,'2022_03_04_184650_create_semester_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (27,'2022_03_08_091612_add_semester_id_to_schools_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (28,'2022_03_12_125021_create_syllabi_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (29,'2022_03_26_233935_create_timetable_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (30,'2022_03_30_122253_create_timetable_time_slots_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (31,'2022_03_31_213839_create_weekdays_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (32,'2022_03_31_225139_create_timetable_time_slot_weekday',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (33,'2022_04_26_033729_create_exams_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (34,'2022_04_30_020211_create_grade_systems_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (35,'2022_05_02_224958_create_exam_slots_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (36,'2022_05_13_133106_create_exam_records_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (37,'2022_05_28_205955_create_notices_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (38,'2022_06_22_191157_create_parent_records_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (39,'2022_07_08_131950_create_parent_record_user_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (40,'2022_09_02_141457_correct_unique_key_in_subjects_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (41,'2022_09_06_172335_add_unique_key_to_my_classes_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (42,'2022_09_26_202726_create_academic_year_student_record_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (43,'2022_11_03_043455_create_account_applications_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (44,'2022_11_05_200953_create_statuses_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (45,'2022_12_22_171618_create_custom_timetable_items_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (46,'2022_12_22_205601_add_polymorphic_fields_to_timetable_time_slot_weekday_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (47,'2023_01_09_171340_make_description_nullable_on_sylabii_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (48,'2023_02_18_142106_create_fee_categories_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (49,'2023_02_20_152803_create_fees_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (50,'2023_02_22_115139_create_fee_invoices_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (51,'2023_02_23_002107_create_fee_invoice_records_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (52,'2023_03_10_192432_add_soft_deletes_to_users_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (53,'2023_03_18_192014_add_soft_deleted_columns_to_subjects_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (54,'2023_03_19_160800_add_soft_deletes_to_my_classes_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (55,'2023_03_31_184347_add_soft_deletes_to_fee_invoices_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (56,'2023_04_01_210647_add_locked_to_users_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (57,'2023_05_13_200250_add_logo_to_schools_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (58,'2023_08_25_235915_revert_using_custom_morph_names_on_timetable_time_slot_weekday_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (59,'2026_08_21_013116_add_account_status_to_users_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (60,'2026_08_21_013117_create_account_invitations_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (61,'2026_08_21_013118_drop_account_applications_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (62,'2026_08_21_020225_create_school_memberships_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (63,'2026_08_21_020226_add_platform_admin_to_users_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (64,'2026_08_21_020227_add_school_scope_to_permission_tables',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (65,'2026_08_21_020228_drop_school_id_from_users_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (66,'2026_08_21_090000_add_status_to_student_records_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (67,'2026_08_21_090001_create_enrollment_status_changes_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (68,'2026_08_21_100000_add_status_to_academic_periods',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (69,'2026_08_21_100001_create_academic_period_status_changes_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (70,'2026_08_21_110000_create_audit_events_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (71,'2026_08_21_120000_add_school_and_primary_to_student_records_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (72,'2026_08_21_120001_create_enrollment_placements_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (73,'2026_08_21_130000_add_calendar_to_academic_periods',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (74,'2026_08_21_140000_create_teaching_assignments_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (75,'2026_08_21_150000_add_revisions_to_timetables_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (76,'2026_08_21_160000_create_gradebook_tables',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (77,'2026_08_21_160001_create_result_snapshots_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (78,'2026_08_21_170000_create_ledger_tables',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (79,'2026_08_21_180000_add_publication_to_notices_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (80,'2026_08_21_190000_create_report_runs_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (81,'2026_08_21_194009_create_organizations_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (82,'2026_08_21_194024_add_organization_id_to_schools_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (83,'2026_08_21_194039_create_organization_memberships_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (84,'2026_08_21_194053_backfill_organizations_for_existing_schools',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (85,'2026_08_21_194107_require_organization_for_schools',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (86,'2026_08_21_200000_create_attendance_tables',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (87,'2026_08_21_201341_migrate_platform_and_organization_administration_to_spatie_roles',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (88,'2026_08_21_201355_drop_is_platform_admin_from_users_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (89,'2026_08_21_203127_drop_role_from_organization_memberships_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (90,'2026_08_21_210000_create_feature_settings_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (91,'2026_08_21_214016_add_permissions_to_organization_memberships_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (92,'2026_08_21_220000_create_incident_tables',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (93,'2026_08_21_230000_create_calendar_tables',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (94,'2026_08_21_240000_create_support_tables',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (95,'2026_08_21_250000_create_staff_tables',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (96,'2026_08_21_260000_create_import_tables',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (97,'2026_08_21_270000_create_cohort_and_program_tables',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (98,'2026_08_21_280000_create_portal_requests_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (99,'2026_08_21_290000_create_data_sharing_tables',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (100,'2026_08_21_300000_remove_religion_and_blood_group_from_users_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (101,'2026_08_21_310000_rename_semesters_to_academic_periods',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (102,'2026_08_21_310001_add_hierarchy_to_academic_periods',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (103,'2026_08_21_310002_create_calendar_template_tables',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (104,'2026_08_21_310003_add_checklist_to_academic_period_status_changes',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (105,'2026_08_21_310004_rename_semester_permissions',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (106,'2026_08_21_310005_add_automation_policy_to_calendar_templates',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (107,'2026_08_22_031909_create_course_offerings_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (108,'2026_08_22_031913_create_course_offering_sections_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (109,'2026_08_22_031914_add_course_offering_id_to_teaching_assignments_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (110,'2026_08_22_032052_create_instructional_model_settings_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (111,'2026_08_22_033032_create_course_offering_student_records_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (112,'2026_08_22_034422_create_academic_levels_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (113,'2026_08_22_034423_create_academic_cycle_sections_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (114,'2026_08_22_034424_backfill_academic_levels_from_legacy_classes',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (115,'2026_08_22_034425_add_academic_cycle_section_id_to_student_records_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (116,'2026_08_22_034426_add_academic_cycle_section_id_to_enrollment_placements_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (117,'2026_08_22_034427_add_academic_cycle_section_id_to_academic_year_student_record_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (118,'2026_08_22_034428_remove_legacy_bridges_from_academic_structures',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (119,'2026_08_22_034429_discard_legacy_course_offering_data',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (120,'2026_08_22_034430_replace_course_offering_class_and_section_links',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (121,'2026_08_22_054724_create_school_operating_profiles_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (122,'2026_08_22_062418_remove_legacy_class_and_section_from_enrollment_placements',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (123,'2026_08_22_062957_replace_legacy_promotion_placements_with_cycle_sections',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (124,'2026_08_22_063812_replace_attendance_class_and_section_with_cycle_section',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (125,'2026_08_22_064738_replace_calendar_event_audience_class_and_section_with_cycle_section',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (126,'2026_08_22_065607_replace_timetable_class_and_section_with_cycle_section',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (127,'2026_08_22_070707_remove_legacy_class_from_subjects',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (128,'2026_08_22_070832_replace_teaching_assignment_section_with_cycle_section',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (129,'2026_08_22_071325_replace_syllabus_subject_and_period_with_course_offering',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (130,'2026_08_22_073653_replace_gradebook_subject_scope_with_course_offering',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (131,'2026_08_22_074259_discard_legacy_gradebook_records_without_course_offerings',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (132,'2026_08_22_075616_add_gradebook_permissions',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (133,'2026_08_22_081330_discard_legacy_exam_record_data',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (134,'2026_08_22_081331_remove_legacy_exam_record_schema',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (135,'2026_08_22_082753_create_grading_scales_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (136,'2026_08_22_082754_create_grading_scale_options_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (137,'2026_08_22_082755_add_grading_scale_links_to_gradebooks',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (138,'2026_08_22_083047_discard_legacy_grade_system_data',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (139,'2026_08_22_083048_remove_legacy_grade_system_schema',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (140,'2026_08_22_084726_create_assessment_templates_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (141,'2026_08_22_084727_create_assessment_template_categories_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (142,'2026_08_22_084728_create_assessment_template_items_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (143,'2026_08_22_084907_create_assessment_template_applications_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (144,'2026_08_22_090854_create_report_card_snapshots_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (145,'2026_08_22_091915_create_transcript_snapshots_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (146,'2026_08_22_092555_add_attendance_permissions',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (147,'2026_08_22_094453_add_managed_attachment_metadata_to_notices_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (148,'2026_08_22_100853_create_notice_notification_preferences_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (149,'2026_08_22_101555_drop_subject_user_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (150,'2026_08_22_102034_require_course_offering_for_teaching_assignments',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (151,'2026_08_22_103420_add_revisions_to_syllabi_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (152,'2026_08_22_104032_add_template_timetable_to_timetables_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (153,'2026_08_22_104406_create_timetable_substitutions_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (154,'2026_08_22_171125_create_campus_move_requests_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (155,'2026_08_23_004702_create_instructional_model_migrations_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (156,'2026_08_23_100000_create_student_payment_tables',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (157,'2026_08_23_120000_create_budgets_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (158,'2026_08_23_140000_create_boarding_tables',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (159,'2026_08_23_160000_create_library_tables',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (160,'2026_08_23_180000_create_instructional_model_exceptions_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (161,'2026_08_23_200000_create_facility_tables',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (162,'2026_08_23_220000_create_school_domains_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (163,'2026_08_23_230000_create_billing_groups_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (164,'2026_08_23_235000_add_archived_at_to_roles_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (165,'2026_08_24_000000_create_library_reservations_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (166,'2026_08_24_010000_create_incident_notes_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (167,'2026_08_24_020000_add_billing_address_fields_to_users_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (168,'2026_08_24_191708_create_admission_waitlist_entries_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (169,'2026_08_24_193940_add_approval_state_to_result_snapshots_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (170,'2026_08_25_002710_create_installations_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (171,'2026_08_25_072337_add_billing_address_fields_to_schools_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (172,'2026_08_25_182353_drop_address_line_2_from_schools_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (173,'2026_08_25_184651_add_exam_slot_id_to_grade_items_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (174,'2026_08_25_192537_add_locale_to_installations_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (175,'2026_08_27_231350_drop_label_from_academic_levels_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (176,'2026_08_28_030639_add_is_group_to_academic_levels_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (177,'2026_08_28_031610_add_setup_completion_timestamps_to_schools_and_operating_profiles',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (178,'2026_08_28_065649_create_user_academic_period_preferences_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (179,'2026_08_28_091243_add_finance_scope_to_invoices_payments_and_transactions',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (180,'2026_08_28_092352_create_expenses_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (181,'2026_08_28_093553_add_financial_period_to_report_runs_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (182,'2026_08_28_094052_create_cash_deposits_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (183,'2026_08_28_120000_add_scale_type_to_grading_scales_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (184,'2026_08_31_120000_add_calendar_creation_fields_to_timetables',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (185,'2026_08_31_121000_add_recurrence_to_timetables_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (186,'2026_08_31_122000_add_schoolwide_timetable_permission',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (187,'2026_08_31_200620_move_recurrence_to_timetable_time_slots',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (188,'2026_08_31_224846_add_recurrence_rules_to_timetable_time_slots_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (189,'2026_09_01_224224_add_progression_rules_to_graduation_plans_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (190,'2026_09_01_224225_add_negation_to_graduation_requirements_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (191,'2026_09_01_232148_add_required_count_to_graduation_plans_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (192,'2026_09_02_003327_widen_graduation_plan_completion_operator',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (193,'2026_09_02_014655_create_school_setup_phases_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (194,'2026_09_03_120000_add_bed_management_fields',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (195,'2026_09_03_190920_add_password_change_required_at_to_users_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (196,'2026_09_03_202208_create_fee_invoice_batches_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (197,'2026_09_03_221420_create_boarding_rolls_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (198,'2026_09_03_221421_create_boarding_roll_entries_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (199,'2026_09_03_230627_create_boarding_residences_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (200,'2026_09_03_230628_create_boarding_residence_school_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (201,'2026_09_03_230629_add_boarding_residence_id_to_dormitories_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (202,'2026_09_27_063051_create_syllabus_topics_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (203,'2026_09_27_063052_make_syllabus_file_optional_and_add_change_note',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (204,'2026_09_27_065050_create_syllabus_topic_coverages_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (205,'2026_09_27_072646_add_review_to_syllabi_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (206,'2026_09_27_072647_add_approve_syllabus_permission',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (207,'2026_09_27_074218_backfill_permissions_added_after_install',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (208,'2026_09_27_074226_create_lesson_notes_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (209,'2026_09_27_075808_grant_librarian_and_accountant_their_work',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (210,'2026_09_27_080047_create_grade_item_syllabus_topic_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (211,'2026_09_27_081223_create_curriculum_outlines_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (212,'2026_09_28_120640_let_organizations_claim_the_same_unproved_host',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (213,'2026_09_28_140954_place_enrollments_the_upgrade_left_without_a_campus',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (214,'2026_09_28_143624_widen_fee_invoice_line_amounts',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (215,'2026_09_28_193030_cap_library_fines',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (216,'2026_10_02_070920_give_each_school_a_time_zone',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (217,'2026_10_02_161244_remove_exam_slots',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (218,'2026_10_05_025807_let_the_accountant_build_reports',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (219,'2026_10_16_184100_grant_record_sharing_to_school_administrators',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (220,'2026_10_23_074212_add_names_and_timetables_to_course_offerings',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (221,'2026_10_23_082154_add_lesson_registers_to_attendance_records',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (222,'2026_11_23_120000_add_subscription_status_to_organizations_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (223,'2026_11_23_120100_make_installation_organization_optional',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (224,'2026_11_23_180000_add_saas_fields_to_organizations_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (225,'2026_11_23_180100_create_organization_subscription_events_table',2);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (226,'2026_11_23_180200_make_user_email_nullable_and_phone_unique',2);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (227,'2026_11_24_060000_create_operating_entities_table',2);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (228,'2026_12_14_001000_change_organizations_trial_ends_at_to_datetime',3);
