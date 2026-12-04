-- ============================================================================
-- منصة الإصدار الآلي للوثائق الرسمية - مخطط قاعدة البيانات (MySQL 8 / InnoDB / utf8mb4)
-- ملاحظة: هذا المخطط يمثل البنية الأساسية المكافئة لترحيلات Laravel في database/migrations
-- ============================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE DATABASE IF NOT EXISTS `automated_document_issuance`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `automated_document_issuance`;

-- 1. جدول المستخدمين والحسابات
CREATE TABLE IF NOT EXISTS `users` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(255) NOT NULL,
  `username` VARCHAR(255) NULL UNIQUE,
  `email` VARCHAR(255) NOT NULL UNIQUE,
  `email_verified_at` TIMESTAMP NULL,
  `password` VARCHAR(255) NOT NULL,
  `role` VARCHAR(50) NOT NULL DEFAULT 'citizen',
  `phone` VARCHAR(30) NULL,
  `nationality` VARCHAR(100) NULL,
  `national_address` VARCHAR(255) NULL,
  `national_id` VARCHAR(50) NULL UNIQUE,
  `residency_number` VARCHAR(50) NULL,
  `birth_certificate_number` VARCHAR(80) NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `registration_status` VARCHAR(50) NULL,
  `account_activated_at` TIMESTAMP NULL,
  `identity_verified_at` TIMESTAMP NULL,
  `last_login_at` TIMESTAMP NULL,
  `remember_token` VARCHAR(100) NULL,
  `created_at` TIMESTAMP NULL,
  `updated_at` TIMESTAMP NULL,
  PRIMARY KEY (`id`),
  INDEX `idx_users_role_active` (`role`, `is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. جدول كتالوج الخدمات الحكومية
CREATE TABLE IF NOT EXISTS `government_services` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `code` VARCHAR(100) NOT NULL UNIQUE,
  `name` VARCHAR(255) NOT NULL,
  `document_type` VARCHAR(80) NOT NULL,
  `operation` VARCHAR(50) NOT NULL DEFAULT 'issue',
  `description` TEXT NULL,
  `conditions` JSON NULL,
  `required_documents` JSON NULL,
  `required_fields` JSON NULL,
  `application_fields` JSON NULL,
  `verification_rules` JSON NULL,
  `workflow_rules` JSON NULL,
  `issuance_rules` JSON NULL,
  `fee` DECIMAL(10,2) NULL,
  `currency` VARCHAR(30) NULL,
  `minimum_age` INT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `rules_approved` TINYINT(1) NOT NULL DEFAULT 0,
  `rules_version` INT UNSIGNED NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NULL,
  `updated_at` TIMESTAMP NULL,
  PRIMARY KEY (`id`),
  INDEX `idx_services_type_active` (`document_type`, `is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. جدول طلبات الخدمات والمعاملات
CREATE TABLE IF NOT EXISTS `citizen_service_requests` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `government_service_id` BIGINT UNSIGNED NOT NULL,
  `service_code` VARCHAR(100) NOT NULL,
  `service_name` VARCHAR(255) NOT NULL,
  `service_fee` DECIMAL(10,2) NULL,
  `service_currency` VARCHAR(30) NULL,
  `reference` VARCHAR(100) NOT NULL UNIQUE,
  `submission_token` CHAR(36) NULL UNIQUE,
  `status` VARCHAR(50) NOT NULL DEFAULT 'submitted',
  `request_data` JSON NULL,
  `service_snapshot` JSON NULL,
  `review_version` INT UNSIGNED NOT NULL DEFAULT 0,
  `submitted_at` TIMESTAMP NULL,
  `created_at` TIMESTAMP NULL,
  `updated_at` TIMESTAMP NULL,
  PRIMARY KEY (`id`),
  INDEX `idx_requests_user_status` (`user_id`, `status`),
  INDEX `idx_requests_service_code` (`service_code`),
  CONSTRAINT `fk_requests_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_requests_service` FOREIGN KEY (`government_service_id`) REFERENCES `government_services` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. جدول سجل قرارات المراجعة وتغيير الحالات
CREATE TABLE IF NOT EXISTS `review_decisions` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `citizen_service_request_id` BIGINT UNSIGNED NOT NULL,
  `actor_id` BIGINT UNSIGNED NOT NULL,
  `action` VARCHAR(50) NOT NULL,
  `from_status` VARCHAR(50) NULL,
  `to_status` VARCHAR(50) NOT NULL,
  `decision_token` CHAR(36) NOT NULL UNIQUE,
  `command_hash` CHAR(64) NOT NULL,
  `review_version` INT UNSIGNED NOT NULL DEFAULT 0,
  `public_reason` TEXT NULL,
  `decided_at` TIMESTAMP NOT NULL,
  `created_at` TIMESTAMP NULL,
  `updated_at` TIMESTAMP NULL,
  PRIMARY KEY (`id`),
  INDEX `idx_decisions_request` (`citizen_service_request_id`),
  CONSTRAINT `fk_decisions_request` FOREIGN KEY (`citizen_service_request_id`) REFERENCES `citizen_service_requests` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_decisions_actor` FOREIGN KEY (`actor_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. جدول الوثائق الصادرة والرقمية
CREATE TABLE IF NOT EXISTS `citizen_documents` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `citizen_service_request_id` BIGINT UNSIGNED NULL UNIQUE,
  `government_service_id` BIGINT UNSIGNED NULL,
  `previous_document_id` BIGINT UNSIGNED NULL,
  `document_type` VARCHAR(120) NOT NULL,
  `document_type_code` VARCHAR(80) NOT NULL,
  `document_number` VARCHAR(100) NOT NULL UNIQUE,
  `status` VARCHAR(40) NOT NULL DEFAULT 'active',
  `issued_at` DATE NULL,
  `expires_at` DATE NULL,
  `issued_by` BIGINT UNSIGNED NULL,
  `holder_snapshot` JSON NULL,
  `workflow_version` INT UNSIGNED NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NULL,
  `updated_at` TIMESTAMP NULL,
  PRIMARY KEY (`id`),
  INDEX `idx_docs_user_type_status` (`user_id`, `document_type_code`, `status`),
  INDEX `idx_docs_expires` (`expires_at`),
  CONSTRAINT `fk_docs_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_docs_request` FOREIGN KEY (`citizen_service_request_id`) REFERENCES `citizen_service_requests` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_docs_prev` FOREIGN KEY (`previous_document_id`) REFERENCES `citizen_documents` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. جدول الرسوم والفواتير والمدفوعات التجريبية
CREATE TABLE IF NOT EXISTS `request_charges` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `government_service_id` BIGINT UNSIGNED NOT NULL,
  `citizen_service_request_id` BIGINT UNSIGNED NOT NULL UNIQUE,
  `amount` DECIMAL(10,2) NOT NULL,
  `currency` VARCHAR(30) NOT NULL,
  `status` VARCHAR(30) NOT NULL DEFAULT 'due',
  `invoice_number` VARCHAR(50) NOT NULL UNIQUE,
  `created_at` TIMESTAMP NULL,
  `updated_at` TIMESTAMP NULL,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_charges_request` FOREIGN KEY (`citizen_service_request_id`) REFERENCES `citizen_service_requests` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `mock_wallet_payments` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `citizen_service_request_id` BIGINT UNSIGNED NOT NULL,
  `request_charge_id` BIGINT UNSIGNED NOT NULL,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `wallet_type` VARCHAR(30) NOT NULL,
  `transaction_reference` VARCHAR(80) NOT NULL UNIQUE,
  `payment_code` VARCHAR(20) NOT NULL,
  `amount` DECIMAL(10,2) NOT NULL,
  `currency` VARCHAR(30) NOT NULL,
  `status` VARCHAR(30) NOT NULL DEFAULT 'PENDING',
  `idempotency_key` CHAR(36) NOT NULL UNIQUE,
  `paid_at` TIMESTAMP NULL,
  `gateway_response` JSON NULL,
  `created_at` TIMESTAMP NULL,
  `updated_at` TIMESTAMP NULL,
  PRIMARY KEY (`id`),
  INDEX `idx_wallet_req_status` (`citizen_service_request_id`, `status`),
  CONSTRAINT `fk_wallet_charge` FOREIGN KEY (`request_charge_id`) REFERENCES `request_charges` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. جدول التابعين وأفراد الأسرة
CREATE TABLE IF NOT EXISTS `citizen_dependents` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `full_name` VARCHAR(150) NOT NULL,
  `relation` VARCHAR(60) NOT NULL,
  `identity_number` VARCHAR(50) NOT NULL,
  `birth_date` DATE NOT NULL,
  `nationality` VARCHAR(80) NOT NULL DEFAULT 'يمني',
  `document_type` VARCHAR(100) NOT NULL DEFAULT 'هوية تابع / شهادة ميلاد',
  `document_expiry` DATE NULL,
  `notes` VARCHAR(255) NULL,
  `created_at` TIMESTAMP NULL,
  `updated_at` TIMESTAMP NULL,
  PRIMARY KEY (`id`),
  INDEX `idx_dependents_user` (`user_id`),
  CONSTRAINT `fk_dependents_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. جدول المركبات والمخالفات المرورية
CREATE TABLE IF NOT EXISTS `citizen_vehicles` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `plate_number` VARCHAR(40) NOT NULL,
  `vehicle_type` VARCHAR(60) NOT NULL,
  `make_model` VARCHAR(120) NOT NULL,
  `year` SMALLINT UNSIGNED NULL,
  `color` VARCHAR(40) NULL,
  `chassis_number` VARCHAR(80) NULL,
  `registration_expiry` DATE NULL,
  `status` VARCHAR(30) NOT NULL DEFAULT 'active',
  `created_at` TIMESTAMP NULL,
  `updated_at` TIMESTAMP NULL,
  PRIMARY KEY (`id`),
  INDEX `idx_vehicles_user_plate` (`user_id`, `plate_number`),
  CONSTRAINT `fk_vehicles_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `traffic_violations` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `citizen_vehicle_id` BIGINT UNSIGNED NULL,
  `violation_number` VARCHAR(50) NOT NULL UNIQUE,
  `description` VARCHAR(255) NOT NULL,
  `amount` DECIMAL(10,2) NOT NULL,
  `currency` VARCHAR(30) NOT NULL DEFAULT 'ريال يمني',
  `violation_date` DATE NOT NULL,
  `location` VARCHAR(150) NULL,
  `status` VARCHAR(30) NOT NULL DEFAULT 'unpaid',
  `paid_at` TIMESTAMP NULL,
  `receipt_reference` VARCHAR(80) NULL,
  `created_at` TIMESTAMP NULL,
  `updated_at` TIMESTAMP NULL,
  PRIMARY KEY (`id`),
  INDEX `idx_violations_user_status` (`user_id`, `status`),
  CONSTRAINT `fk_violations_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_violations_vehicle` FOREIGN KEY (`citizen_vehicle_id`) REFERENCES `citizen_vehicles` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 9. جدول الإشعارات وسجل التدقيق
CREATE TABLE IF NOT EXISTS `notifications` (
  `id` CHAR(36) NOT NULL,
  `type` VARCHAR(255) NOT NULL,
  `notifiable_type` VARCHAR(255) NOT NULL,
  `notifiable_id` BIGINT UNSIGNED NOT NULL,
  `data` TEXT NOT NULL,
  `read_at` TIMESTAMP NULL,
  `created_at` TIMESTAMP NULL,
  `updated_at` TIMESTAMP NULL,
  PRIMARY KEY (`id`),
  INDEX `idx_notifications_notifiable` (`notifiable_type`, `notifiable_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `audit_events` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `trace_id` CHAR(36) NOT NULL,
  `event` VARCHAR(120) NOT NULL,
  `subject_type` VARCHAR(120) NOT NULL,
  `subject_id` VARCHAR(64) NULL,
  `actor_id` BIGINT UNSIGNED NULL,
  `result` VARCHAR(30) NOT NULL DEFAULT 'success',
  `changes` JSON NULL,
  `occurred_at` TIMESTAMP NOT NULL,
  `created_at` TIMESTAMP NULL,
  `updated_at` TIMESTAMP NULL,
  PRIMARY KEY (`id`),
  INDEX `idx_audit_event_subject` (`event`, `subject_type`, `subject_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;
