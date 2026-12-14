-- Medical appointment system - initial schema, v1
-- MySQL 8.0.16+ / MariaDB 10.4+ target; use a NEW empty database.
-- No DROP DATABASE, no seed patient data, no passwords.
-- UUIDs are supplied by Laravel (or UUID() in manual INSERT statements).
-- DATETIME values must be supplied in UTC; dates and template times are local business dates/times.
-- Status vocabularies not fully specified in the design are left as VARCHAR,
-- except statuses needed for integrity rules: see comments in this script.
-- Operational contract for Laravel (not implemented by this schema):
--   * Use a single DB transaction per use case, with READ COMMITTED or current locking reads.
--   * Serialize scheduling writes on doctor/room rows (consistent lock order).
--   * Serialize allocation writes on daily_capacities, capacity_pools, capacity_ownership,
--     and appointments, in a consistent order; check expiry, state and ownership again under lock.
--   * Serialize financial writes on appointment/obligation/payment/credit/cash-session rows.
--   * Set @app_server = 'LOCAL' or 'CLOUD' on each trusted application connection.
--     This is a consistency guard, NOT authentication or distributed fencing.
--   * Replica apply needs a separate trusted service and a reviewed replay protocol;
--     this script deliberately does not bypass triggers or implement distributed handover.
--   * Record audit/outbox events atomically with business changes in Laravel; no automatic
--     replication, timer, RBAC scope enforcement, or automatic approval is installed here.
-- Import once. If import stops midway, inspect errors before retrying.
CREATE DATABASE IF NOT EXISTS `medical_appointment_system`
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `medical_appointment_system`;
SET NAMES utf8mb4;
SET SESSION time_zone = '+00:00';


-- MOD-01: Identity and permissions

CREATE TABLE `users` (
  `id` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `full_name` VARCHAR(150) NOT NULL,
  `phone` VARCHAR(20) NOT NULL,
  `username` VARCHAR(50) NULL,
  `email` VARCHAR(150) NULL,
  `password` VARCHAR(255) NOT NULL,
  `pin_hash` VARCHAR(255) NULL,
  `account_type` VARCHAR(20) NOT NULL,
  `is_active` BOOLEAN NOT NULL DEFAULT 1,
  `last_login_at` DATETIME NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_1` (`phone`),
  UNIQUE KEY `uq_users_2` (`username`),
  UNIQUE KEY `uq_users_3` (`email`),
  CONSTRAINT `ck_users_1` CHECK (is_active IN (0,1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `roles` (
  `id` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `name` VARCHAR(50) NOT NULL,
  `description` VARCHAR(255) NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_roles_1` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `permissions` (
  `id` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `name` VARCHAR(100) NOT NULL,
  `description` VARCHAR(255) NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_permissions_1` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `user_roles` (
  `user_id` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `role_id` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  PRIMARY KEY (`user_id`, `role_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `role_permissions` (
  `role_id` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `permission_id` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  PRIMARY KEY (`role_id`, `permission_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- MOD-02: Patients and beneficiaries

CREATE TABLE `patients` (
  `id` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `patient_number` VARCHAR(30) NOT NULL,
  `full_name` VARCHAR(150) NOT NULL,
  `gender` VARCHAR(10) NULL,
  `birth_date` DATE NULL,
  `phone` VARCHAR(20) NULL,
  `address` VARCHAR(255) NULL,
  `is_active` BOOLEAN NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_patients_1` (`patient_number`),
  KEY `ix_patients_2` (`phone`),
  KEY `ix_patients_3` (`full_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `patient_accounts` (
  `id` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `user_id` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `patient_id` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `relationship` VARCHAR(30) NOT NULL,
  `authorization_status` VARCHAR(20) NOT NULL,
  `is_primary` BOOLEAN NOT NULL DEFAULT 0,
  `primary_user_id` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin GENERATED ALWAYS AS (CASE WHEN is_primary=1 THEN user_id ELSE NULL END) STORED,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_patient_accounts_1` (`user_id`, `patient_id`),
  UNIQUE KEY `uq_patient_accounts_2` (`primary_user_id`),
  CONSTRAINT `ck_patient_accounts_1` CHECK (is_primary IN (0,1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- MOD-03: Doctors, specialties, services

CREATE TABLE `doctors` (
  `id` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `employee_id` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `room_id` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NULL,
  `title` VARCHAR(100) NULL,
  `biography` TEXT NULL,
  `image_path` VARCHAR(255) NULL,
  `is_active` BOOLEAN NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_doctors_1` (`employee_id`),
  UNIQUE KEY `uq_doctors_2` (`room_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `specialties` (
  `id` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `name` VARCHAR(100) NOT NULL,
  `description` TEXT NULL,
  `is_active` BOOLEAN NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_specialties_1` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `doctor_specialties` (
  `doctor_id` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `specialty_id` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  PRIMARY KEY (`doctor_id`, `specialty_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `doctor_departments` (
  `doctor_id` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `department_id` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  PRIMARY KEY (`doctor_id`, `department_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `services` (
  `id` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `name` VARCHAR(150) NOT NULL,
  `description` TEXT NULL,
  `default_duration` SMALLINT UNSIGNED NOT NULL,
  `is_active` BOOLEAN NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  CONSTRAINT `ck_services_1` CHECK (default_duration > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `doctor_services` (
  `id` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `doctor_id` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `service_id` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `duration_minutes` SMALLINT UNSIGNED NOT NULL,
  `is_active` BOOLEAN NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_doctor_services_1` (`doctor_id`, `service_id`),
  CONSTRAINT `ck_doctor_services_1` CHECK (duration_minutes > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `service_prices` (
  `id` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `doctor_service_id` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `price` DECIMAL(12,2) NOT NULL,
  `effective_from` DATETIME NOT NULL,
  `effective_to` DATETIME NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_service_prices_1` (`doctor_service_id`, `effective_from`),
  CONSTRAINT `ck_service_prices_1` CHECK (price >= 0),
  CONSTRAINT `ck_service_prices_2` CHECK (effective_to IS NULL OR effective_to > effective_from)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- MOD-04: Scheduling

CREATE TABLE `schedule_templates` (
  `id` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `doctor_id` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `department_id` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `day_of_week` TINYINT UNSIGNED NOT NULL,
  `start_time` TIME NOT NULL,
  `end_time` TIME NOT NULL,
  `scheduling_type` VARCHAR(20) NOT NULL,
  `capacity_limit` SMALLINT UNSIGNED NULL,
  `is_active` BOOLEAN NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `ix_schedule_templates_1` (`doctor_id`, `day_of_week`, `start_time`),
  CONSTRAINT `ck_schedule_templates_1` CHECK (day_of_week BETWEEN 1 AND 7),
  CONSTRAINT `ck_schedule_templates_2` CHECK (start_time >= '00:00:00' AND end_time <= '24:00:00' AND end_time > start_time),
  CONSTRAINT `ck_schedule_templates_3` CHECK (scheduling_type IN ('TIME_SLOTS','DAILY_CAP','TIME_BLOCKS')),
  CONSTRAINT `ck_schedule_templates_4` CHECK (capacity_limit IS NULL OR capacity_limit > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `shifts` (
  `id` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `template_id` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NULL,
  `doctor_id` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `department_id` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `room_id` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `shift_date` DATE NOT NULL,
  `starts_at` DATETIME NOT NULL,
  `ends_at` DATETIME NOT NULL,
  `scheduling_type` VARCHAR(20) NOT NULL,
  `administrative_status` VARCHAR(20) NOT NULL,
  `operational_status` VARCHAR(20) NOT NULL,
  `booking_status` VARCHAR(20) NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `ix_shifts_1` (`doctor_id`, `shift_date`),
  KEY `ix_shifts_2` (`doctor_id`, `starts_at`, `ends_at`),
  KEY `ix_shifts_3` (`room_id`, `starts_at`, `ends_at`),
  CONSTRAINT `ck_shifts_1` CHECK (ends_at > starts_at),
  CONSTRAINT `ck_shifts_2` CHECK (scheduling_type IN ('TIME_SLOTS','DAILY_CAP','TIME_BLOCKS'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `shift_breaks` (
  `id` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `shift_id` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `starts_at` DATETIME NOT NULL,
  `ends_at` DATETIME NOT NULL,
  `break_type` VARCHAR(20) NOT NULL,
  `reason` VARCHAR(255) NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `ix_shift_breaks_1` (`shift_id`, `starts_at`, `ends_at`),
  CONSTRAINT `ck_shift_breaks_1` CHECK (ends_at > starts_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `schedule_exceptions` (
  `id` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `doctor_id` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NULL,
  `department_id` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NULL,
  `exception_type` VARCHAR(30) NOT NULL,
  `starts_at` DATETIME NOT NULL,
  `ends_at` DATETIME NOT NULL,
  `reason` VARCHAR(255) NOT NULL,
  `approved_by` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `ix_schedule_exceptions_1` (`doctor_id`, `starts_at`, `ends_at`),
  KEY `ix_schedule_exceptions_2` (`department_id`, `starts_at`, `ends_at`),
  CONSTRAINT `ck_schedule_exceptions_1` CHECK (ends_at > starts_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `financial_review_schedules` (
  `id` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `reviewer_id` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `starts_at` DATETIME NOT NULL,
  `ends_at` DATETIME NOT NULL,
  `review_type` VARCHAR(20) NOT NULL,
  `status` VARCHAR(20) NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `ix_financial_review_schedules_1` (`reviewer_id`, `starts_at`, `ends_at`),
  CONSTRAINT `ck_financial_review_schedules_1` CHECK (ends_at > starts_at),
  CONSTRAINT `ck_financial_review_schedules_2` CHECK (review_type IN ('ONSITE','REMOTE'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- MOD-05: Capacity; active = HELD, PENDING_VERIFICATION, CONFIRMED, CONSUMED; RELEASED, EXPIRED are inactive.

CREATE TABLE `daily_capacities` (
  `id` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `doctor_id` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `capacity_date` DATE NOT NULL,
  `maximum_capacity` SMALLINT UNSIGNED NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_daily_capacities_1` (`doctor_id`, `capacity_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `capacity_pools` (
  `id` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `daily_capacity_id` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `shift_id` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `starts_at` DATETIME NOT NULL,
  `ends_at` DATETIME NOT NULL,
  `total_capacity` SMALLINT UNSIGNED NOT NULL,
  `status` VARCHAR(20) NOT NULL,
  `version` BIGINT UNSIGNED NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `ix_capacity_pools_1` (`daily_capacity_id`, `shift_id`),
  KEY `ix_capacity_pools_2` (`shift_id`, `starts_at`, `ends_at`),
  CONSTRAINT `ck_capacity_pools_1` CHECK (ends_at > starts_at),
  CONSTRAINT `ck_capacity_pools_2` CHECK (version > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `capacity_allocations` (
  `id` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `pool_id` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `appointment_id` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `allocated_start` DATETIME NULL,
  `allocated_end` DATETIME NULL,
  `allocation_status` VARCHAR(30) NOT NULL,
  `expires_at` DATETIME NULL,
  `released_at` DATETIME NULL,
  `ownership_version` BIGINT UNSIGNED NOT NULL,
  `active_appointment_id` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin GENERATED ALWAYS AS (CASE WHEN allocation_status IN ('HELD','PENDING_VERIFICATION','CONFIRMED','CONSUMED') THEN appointment_id ELSE NULL END) STORED,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_capacity_allocations_1` (`active_appointment_id`),
  KEY `ix_capacity_allocations_2` (`pool_id`, `allocation_status`),
  KEY `ix_capacity_allocations_3` (`allocation_status`, `expires_at`),
  KEY `ix_capacity_allocations_4` (`pool_id`, `allocated_start`, `allocated_end`),
  CONSTRAINT `ck_capacity_allocations_1` CHECK (allocation_status IN ('HELD','PENDING_VERIFICATION','CONFIRMED','CONSUMED','RELEASED','EXPIRED')),
  CONSTRAINT `ck_capacity_allocations_2` CHECK ((allocated_start IS NULL AND allocated_end IS NULL) OR (allocated_start IS NOT NULL AND allocated_end IS NOT NULL AND allocated_end > allocated_start)),
  CONSTRAINT `ck_capacity_allocations_3` CHECK (allocation_status <> 'HELD' OR expires_at IS NOT NULL),
  CONSTRAINT `ck_capacity_allocations_4` CHECK (ownership_version > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- MOD-06: Appointments

CREATE TABLE `appointments` (
  `id` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `booking_code` VARCHAR(30) NOT NULL,
  `patient_id` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `booked_by` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `doctor_service_id` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `shift_id` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `service_price_id` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `booking_channel` VARCHAR(20) NOT NULL,
  `appointment_date` DATE NOT NULL,
  `scheduled_at` DATETIME NULL,
  `agreed_price` DECIMAL(12,2) NOT NULL,
  `appointment_status` VARCHAR(30) NOT NULL,
  `policy_version_id` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `confirmed_at` DATETIME NULL,
  `qr_token_hash` VARCHAR(255) NULL,
  `version` BIGINT UNSIGNED NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_appointments_1` (`booking_code`),
  UNIQUE KEY `uq_appointments_2` (`qr_token_hash`),
  KEY `ix_appointments_3` (`patient_id`, `appointment_date`),
  KEY `ix_appointments_4` (`shift_id`, `appointment_status`),
  KEY `ix_appointments_5` (`appointment_date`, `appointment_status`),
  CONSTRAINT `ck_appointments_1` CHECK (agreed_price >= 0),
  CONSTRAINT `ck_appointments_2` CHECK (booking_channel IN ('ONLINE','WALK_IN')),
  CONSTRAINT `ck_appointments_3` CHECK (appointment_status IN ('PENDING_PAYMENT','PENDING_VERIFICATION','PENDING_CORRECTION','CONFIRMED','COMPLETED','CANCELLED','EXPIRED','NO_SHOW')),
  CONSTRAINT `ck_appointments_4` CHECK (version > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `appointment_changes` (
  `id` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `appointment_id` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `change_type` VARCHAR(30) NOT NULL,
  `old_allocation_id` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NULL,
  `new_allocation_id` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NULL,
  `old_price` DECIMAL(12,2) NULL,
  `new_price` DECIMAL(12,2) NULL,
  `reason` VARCHAR(255) NOT NULL,
  `changed_by` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `changed_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `ix_appointment_changes_1` (`appointment_id`, `changed_at`),
  CONSTRAINT `ck_appointment_changes_1` CHECK (old_price IS NULL OR old_price >= 0),
  CONSTRAINT `ck_appointment_changes_2` CHECK (new_price IS NULL OR new_price >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- MOD-07: Finance. Verified payments = VERIFIED; refunds reserving funds = APPROVED, REFUNDED; cash session open = OPEN.

CREATE TABLE `financial_obligations` (
  `id` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `appointment_id` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `obligation_type` VARCHAR(30) NOT NULL,
  `amount` DECIMAL(12,2) NOT NULL,
  `status` VARCHAR(20) NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `ix_financial_obligations_1` (`appointment_id`, `status`),
  CONSTRAINT `ck_financial_obligations_1` CHECK (amount >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `payments` (
  `id` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `obligation_id` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NULL,
  `patient_id` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `payment_method_id` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `collection_account_id` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NULL,
  `cash_session_id` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NULL,
  `amount` DECIMAL(12,2) NOT NULL,
  `reference_number` VARCHAR(100) NULL,
  `provider_code` VARCHAR(30) NULL,
  `transaction_status` VARCHAR(20) NOT NULL,
  `received_at` DATETIME NULL,
  `verified_by` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NULL,
  `verified_at` DATETIME NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_payments_1` (`provider_code`, `reference_number`),
  KEY `ix_payments_2` (`obligation_id`, `transaction_status`),
  KEY `ix_payments_3` (`patient_id`, `received_at`),
  KEY `ix_payments_4` (`cash_session_id`, `transaction_status`),
  CONSTRAINT `ck_payments_1` CHECK (amount > 0),
  CONSTRAINT `ck_payments_2` CHECK (transaction_status <> 'VERIFIED' OR (verified_by IS NOT NULL AND verified_at IS NOT NULL AND received_at IS NOT NULL))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `payment_receipts` (
  `id` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `payment_id` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `image_path` VARCHAR(255) NOT NULL,
  `attempt_number` TINYINT UNSIGNED NOT NULL,
  `uploaded_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `receipt_status` VARCHAR(20) NOT NULL,
  `rejection_reason` VARCHAR(255) NULL,
  `reviewed_by` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NULL,
  `reviewed_at` DATETIME NULL,
  `correction_expires_at` DATETIME NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_payment_receipts_1` (`payment_id`, `attempt_number`),
  KEY `ix_payment_receipts_2` (`receipt_status`, `uploaded_at`),
  CONSTRAINT `ck_payment_receipts_1` CHECK (attempt_number > 0),
  CONSTRAINT `ck_payment_receipts_2` CHECK (receipt_status <> 'REJECTED' OR (rejection_reason IS NOT NULL AND reviewed_by IS NOT NULL AND reviewed_at IS NOT NULL)),
  CONSTRAINT `ck_payment_receipts_3` CHECK (receipt_status <> 'VERIFIED' OR (reviewed_by IS NOT NULL AND reviewed_at IS NOT NULL))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `refunds` (
  `id` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `payment_id` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `cash_session_id` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NULL,
  `amount` DECIMAL(12,2) NOT NULL,
  `reason` VARCHAR(255) NOT NULL,
  `refund_status` VARCHAR(20) NOT NULL,
  `approved_by` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NULL,
  `reference_number` VARCHAR(100) NULL,
  `refunded_at` DATETIME NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `ix_refunds_1` (`payment_id`, `refund_status`),
  CONSTRAINT `ck_refunds_1` CHECK (amount > 0),
  CONSTRAINT `ck_refunds_2` CHECK (refund_status NOT IN ('APPROVED','REFUNDED') OR approved_by IS NOT NULL),
  CONSTRAINT `ck_refunds_3` CHECK (refund_status <> 'REFUNDED' OR refunded_at IS NOT NULL)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `patient_credits` (
  `id` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `patient_id` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `source_payment_id` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `amount` DECIMAL(12,2) NOT NULL,
  `remaining_amount` DECIMAL(12,2) NOT NULL,
  `status` VARCHAR(20) NOT NULL,
  `reason` VARCHAR(255) NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_patient_credits_1` (`source_payment_id`),
  KEY `ix_patient_credits_2` (`patient_id`, `status`),
  CONSTRAINT `ck_patient_credits_1` CHECK (amount > 0),
  CONSTRAINT `ck_patient_credits_2` CHECK (remaining_amount BETWEEN 0 AND amount)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `credit_allocations` (
  `id` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `credit_id` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `obligation_id` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NULL,
  `refund_id` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NULL,
  `amount` DECIMAL(12,2) NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `ix_credit_allocations_1` (`credit_id`, `obligation_id`),
  CONSTRAINT `ck_credit_allocations_1` CHECK (amount > 0),
  CONSTRAINT `ck_credit_allocations_2` CHECK ((obligation_id IS NOT NULL AND refund_id IS NULL) OR (obligation_id IS NULL AND refund_id IS NOT NULL))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `cash_drawers` (
  `id` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `name` VARCHAR(100) NOT NULL,
  `drawer_code` VARCHAR(20) NOT NULL,
  `is_active` BOOLEAN NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_cash_drawers_1` (`drawer_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `cash_sessions` (
  `id` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `drawer_id` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `employee_id` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `opening_balance` DECIMAL(12,2) NOT NULL,
  `counted_balance` DECIMAL(12,2) NULL,
  `opened_at` DATETIME NOT NULL,
  `closed_at` DATETIME NULL,
  `status` VARCHAR(25) NOT NULL,
  `closed_by` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NULL,
  `settled_by` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NULL,
  `open_drawer_id` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin GENERATED ALWAYS AS (CASE WHEN closed_at IS NULL THEN drawer_id ELSE NULL END) STORED,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_cash_sessions_1` (`open_drawer_id`),
  KEY `ix_cash_sessions_2` (`drawer_id`, `status`),
  CONSTRAINT `ck_cash_sessions_1` CHECK (opening_balance >= 0),
  CONSTRAINT `ck_cash_sessions_2` CHECK (counted_balance IS NULL OR counted_balance >= 0),
  CONSTRAINT `ck_cash_sessions_3` CHECK (closed_at IS NULL OR closed_at >= opened_at),
  CONSTRAINT `ck_cash_sessions_4` CHECK ((closed_at IS NULL AND closed_by IS NULL) OR (closed_at IS NOT NULL AND closed_by IS NOT NULL AND counted_balance IS NOT NULL)),
  CONSTRAINT `ck_cash_sessions_5` CHECK (status <> 'OPEN' OR closed_at IS NULL)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `financial_entries` (
  `id` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `payment_id` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NULL,
  `refund_id` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NULL,
  `credit_allocation_id` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NULL,
  `cash_session_id` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NULL,
  `entry_type` VARCHAR(30) NOT NULL,
  `amount` DECIMAL(12,2) NOT NULL,
  `direction` VARCHAR(10) NOT NULL,
  `description` VARCHAR(255) NULL,
  `recorded_by` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `recorded_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `ix_financial_entries_1` (`cash_session_id`, `recorded_at`),
  KEY `ix_financial_entries_2` (`entry_type`, `recorded_at`),
  CONSTRAINT `ck_financial_entries_1` CHECK (amount > 0),
  CONSTRAINT `ck_financial_entries_2` CHECK (direction IN ('IN','OUT')),
  CONSTRAINT `ck_financial_entries_3` CHECK ((payment_id IS NOT NULL)+(refund_id IS NOT NULL)+(credit_allocation_id IS NOT NULL) <= 1)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- MOD-08: Attendance

CREATE TABLE `attendance_records` (
  `id` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `appointment_id` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `checked_in_at` DATETIME NULL,
  `check_in_method` VARCHAR(20) NULL,
  `attendance_status` VARCHAR(25) NOT NULL,
  `readiness_status` VARCHAR(20) NOT NULL,
  `punctuality_status` VARCHAR(20) NULL,
  `checked_in_by` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NULL,
  `no_show_approved_by` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_attendance_records_1` (`appointment_id`),
  KEY `ix_attendance_records_2` (`attendance_status`, `readiness_status`),
  CONSTRAINT `ck_attendance_records_1` CHECK (attendance_status <> 'CHECKED_IN' OR (checked_in_at IS NOT NULL AND checked_in_by IS NOT NULL AND check_in_method IS NOT NULL))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- MOD-09: Queues; active = WAITING, READY, CALLED, IN_SERVICE, SUSPENDED, SKIPPED

CREATE TABLE `queues` (
  `id` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `shift_id` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `queue_status` VARCHAR(20) NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_queues_1` (`shift_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `queue_entries` (
  `id` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `queue_id` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `attendance_id` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `ticket_number` VARCHAR(20) NOT NULL,
  `priority` TINYINT UNSIGNED NOT NULL,
  `entry_type` VARCHAR(20) NOT NULL,
  `queue_status` VARCHAR(20) NOT NULL,
  `joined_at` DATETIME NOT NULL,
  `called_at` DATETIME NULL,
  `requeue_count` TINYINT UNSIGNED NOT NULL DEFAULT 0,
  `priority_reason` VARCHAR(255) NULL,
  `active_attendance_id` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin GENERATED ALWAYS AS (CASE WHEN queue_status IN ('WAITING','READY','CALLED','IN_SERVICE','SUSPENDED','SKIPPED') THEN attendance_id ELSE NULL END) STORED,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_queue_entries_1` (`active_attendance_id`),
  UNIQUE KEY `uq_queue_entries_2` (`queue_id`, `ticket_number`),
  KEY `ix_queue_entries_3` (`queue_id`, `queue_status`, `priority`, `joined_at`),
  CONSTRAINT `ck_queue_entries_1` CHECK (priority BETWEEN 0 AND 3),
  CONSTRAINT `ck_queue_entries_2` CHECK (queue_status IN ('WAITING','READY','CALLED','IN_SERVICE','SUSPENDED','SKIPPED','COMPLETED','CANCELLED')),
  CONSTRAINT `ck_queue_entries_3` CHECK (called_at IS NULL OR called_at >= joined_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `call_attempts` (
  `id` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `queue_entry_id` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `attempt_number` TINYINT UNSIGNED NOT NULL,
  `called_at` DATETIME NOT NULL,
  `response_status` VARCHAR(20) NOT NULL,
  `called_by` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_call_attempts_1` (`queue_entry_id`, `attempt_number`),
  CONSTRAINT `ck_call_attempts_1` CHECK (attempt_number BETWEEN 1 AND 3)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- MOD-10: Visits

CREATE TABLE `visits` (
  `id` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `appointment_id` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `parent_visit_id` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NULL,
  `visit_status` VARCHAR(25) NOT NULL,
  `started_at` DATETIME NULL,
  `completed_at` DATETIME NULL,
  `operational_notes` TEXT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_visits_1` (`appointment_id`),
  CONSTRAINT `ck_visits_1` CHECK (parent_visit_id IS NULL OR parent_visit_id <> id),
  CONSTRAINT `ck_visits_2` CHECK (completed_at IS NULL OR (started_at IS NOT NULL AND completed_at >= started_at))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `visit_events` (
  `id` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `visit_id` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `event_type` VARCHAR(25) NOT NULL,
  `reason` VARCHAR(255) NULL,
  `performed_by` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `occurred_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `ix_visit_events_1` (`visit_id`, `occurred_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- MOD-11: Notifications

CREATE TABLE `notifications` (
  `id` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `user_id` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `appointment_id` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NULL,
  `notification_type` VARCHAR(40) NOT NULL,
  `title` VARCHAR(150) NOT NULL,
  `message` TEXT NOT NULL,
  `priority` TINYINT UNSIGNED NOT NULL,
  `delivery_status` VARCHAR(20) NOT NULL,
  `scheduled_at` DATETIME NULL,
  `expires_at` DATETIME NULL,
  `sent_at` DATETIME NULL,
  `read_at` DATETIME NULL,
  `retry_count` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `ix_notifications_1` (`user_id`, `read_at`),
  KEY `ix_notifications_2` (`delivery_status`, `scheduled_at`),
  CONSTRAINT `ck_notifications_1` CHECK (priority BETWEEN 1 AND 4),
  CONSTRAINT `ck_notifications_2` CHECK (expires_at IS NULL OR scheduled_at IS NULL OR expires_at > scheduled_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `device_tokens` (
  `id` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `user_id` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `token` VARCHAR(512) NOT NULL,
  `platform` VARCHAR(20) NOT NULL,
  `is_active` BOOLEAN NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_device_tokens_1` (`token`),
  KEY `ix_device_tokens_2` (`user_id`, `is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- MOD-12: Reporting views defined after foreign keys and triggers


-- MOD-13: Sync and ownership

CREATE TABLE `capacity_ownership` (
  `id` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `pool_id` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `owner_server` VARCHAR(10) NOT NULL,
  `ownership_version` BIGINT UNSIGNED NOT NULL,
  `ownership_status` VARCHAR(25) NOT NULL,
  `transferred_at` DATETIME NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_capacity_ownership_1` (`pool_id`),
  CONSTRAINT `ck_capacity_ownership_1` CHECK (owner_server IN ('LOCAL','CLOUD')),
  CONSTRAINT `ck_capacity_ownership_2` CHECK (ownership_version > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `ownership_transfers` (
  `id` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `source_server` VARCHAR(10) NOT NULL,
  `target_server` VARCHAR(10) NOT NULL,
  `transfer_status` VARCHAR(25) NOT NULL,
  `started_at` DATETIME NOT NULL,
  `completed_at` DATETIME NULL,
  `checkpoint` VARCHAR(100) NULL,
  `transfer_details` JSON NULL,
  `failure_reason` TEXT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `ix_ownership_transfers_1` (`transfer_status`, `started_at`),
  CONSTRAINT `ck_ownership_transfers_1` CHECK (source_server IN ('LOCAL','CLOUD') AND target_server IN ('LOCAL','CLOUD') AND source_server <> target_server),
  CONSTRAINT `ck_ownership_transfers_2` CHECK (completed_at IS NULL OR completed_at >= started_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `sync_events` (
  `id` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `source_server` VARCHAR(10) NOT NULL,
  `entity_type` VARCHAR(50) NOT NULL,
  `entity_id` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `event_type` VARCHAR(50) NOT NULL,
  `entity_version` BIGINT UNSIGNED NOT NULL,
  `payload` JSON NOT NULL,
  `sync_status` VARCHAR(20) NOT NULL,
  `retry_count` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  `occurred_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `processed_at` DATETIME NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_sync_events_1` (`source_server`, `entity_type`, `entity_id`, `entity_version`, `event_type`),
  KEY `ix_sync_events_2` (`sync_status`, `occurred_at`),
  CONSTRAINT `ck_sync_events_1` CHECK (source_server IN ('LOCAL','CLOUD')),
  CONSTRAINT `ck_sync_events_2` CHECK (entity_version > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `sync_conflicts` (
  `id` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `event_id` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `conflict_type` VARCHAR(40) NOT NULL,
  `conflict_details` JSON NOT NULL,
  `resolution_status` VARCHAR(20) NOT NULL,
  `resolved_by` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NULL,
  `resolved_at` DATETIME NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `ix_sync_conflicts_1` (`resolution_status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- MOD-14: Policies

CREATE TABLE `policies` (
  `id` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `policy_key` VARCHAR(100) NOT NULL,
  `name` VARCHAR(150) NOT NULL,
  `description` TEXT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_policies_1` (`policy_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `policy_versions` (
  `id` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `policy_id` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `version_number` INT UNSIGNED NOT NULL,
  `configuration` JSON NOT NULL,
  `scope_type` VARCHAR(20) NOT NULL,
  `scope_id` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NULL,
  `effective_from` DATETIME NOT NULL,
  `effective_to` DATETIME NULL,
  `approved_by` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `is_locked` BOOLEAN NOT NULL DEFAULT 0,
  `scope_key` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin GENERATED ALWAYS AS (COALESCE(scope_id,'00000000-0000-0000-0000-000000000000')) STORED,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_policy_versions_1` (`policy_id`, `scope_type`, `scope_key`, `version_number`),
  KEY `ix_policy_versions_2` (`policy_id`, `scope_type`, `scope_key`, `effective_from`),
  CONSTRAINT `ck_policy_versions_1` CHECK (version_number > 0),
  CONSTRAINT `ck_policy_versions_2` CHECK (effective_to IS NULL OR effective_to > effective_from),
  CONSTRAINT `ck_policy_versions_3` CHECK (scope_type IN ('SYSTEM','CENTER','DEPARTMENT','DOCTOR','SHIFT')),
  CONSTRAINT `ck_policy_versions_4` CHECK ((scope_type = 'SYSTEM' AND scope_id IS NULL) OR (scope_type <> 'SYSTEM' AND scope_id IS NOT NULL))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- MOD-15: Append-only audit

CREATE TABLE `audit_logs` (
  `id` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `user_id` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NULL,
  `action` VARCHAR(100) NOT NULL,
  `entity_type` VARCHAR(50) NOT NULL,
  `entity_id` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `old_values` JSON NULL,
  `new_values` JSON NULL,
  `source_server` VARCHAR(10) NOT NULL,
  `ip_address` VARCHAR(45) NULL,
  `occurred_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `ix_audit_logs_1` (`entity_type`, `entity_id`),
  KEY `ix_audit_logs_2` (`user_id`, `occurred_at`),
  KEY `ix_audit_logs_3` (`occurred_at`),
  CONSTRAINT `ck_audit_logs_1` CHECK (source_server IN ('LOCAL','CLOUD'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- MOD-16: Master data

CREATE TABLE `medical_centers` (
  `id` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `name` VARCHAR(150) NOT NULL,
  `address` VARCHAR(255) NULL,
  `phone` VARCHAR(20) NULL,
  `timezone` VARCHAR(50) NOT NULL,
  `currency` CHAR(3) NOT NULL,
  `is_active` BOOLEAN NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `departments` (
  `id` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `center_id` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `name` VARCHAR(100) NOT NULL,
  `is_active` BOOLEAN NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_departments_1` (`center_id`, `name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `rooms` (
  `id` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `center_id` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `room_number` VARCHAR(20) NOT NULL,
  `name` VARCHAR(100) NULL,
  `is_active` BOOLEAN NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_rooms_1` (`center_id`, `room_number`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `employees` (
  `id` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `user_id` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `center_id` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `department_id` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NULL,
  `employee_number` VARCHAR(30) NOT NULL,
  `job_title` VARCHAR(100) NOT NULL,
  `employment_status` VARCHAR(20) NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_employees_1` (`user_id`),
  UNIQUE KEY `uq_employees_2` (`employee_number`),
  KEY `ix_employees_3` (`center_id`, `department_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `payment_methods` (
  `id` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `name` VARCHAR(100) NOT NULL,
  `method_type` VARCHAR(20) NOT NULL,
  `provider_code` VARCHAR(30) NULL,
  `is_active` BOOLEAN NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  CONSTRAINT `ck_payment_methods_1` CHECK (method_type IN ('CASH','WALLET')),
  CONSTRAINT `ck_payment_methods_2` CHECK ((method_type = 'WALLET' AND provider_code IS NOT NULL AND CHAR_LENGTH(TRIM(provider_code)) > 0) OR (method_type = 'CASH' AND provider_code IS NULL))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `collection_accounts` (
  `id` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `payment_method_id` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `account_name` VARCHAR(150) NOT NULL,
  `account_number` VARCHAR(100) NOT NULL,
  `is_active` BOOLEAN NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_collection_accounts_1` (`payment_method_id`, `account_number`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `reference_values` (
  `id` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `category` VARCHAR(50) NOT NULL,
  `code` VARCHAR(50) NOT NULL,
  `label` VARCHAR(150) NOT NULL,
  `is_active` BOOLEAN NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_reference_values_1` (`category`, `code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- Foreign keys (deferred until all 55 tables exist; RESTRICT default)

ALTER TABLE `user_roles` ADD CONSTRAINT `fk_user_roles_user_id` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);
ALTER TABLE `user_roles` ADD CONSTRAINT `fk_user_roles_role_id` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`);
ALTER TABLE `role_permissions` ADD CONSTRAINT `fk_role_permissions_role_id` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`);
ALTER TABLE `role_permissions` ADD CONSTRAINT `fk_role_permissions_permission_id` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`);
ALTER TABLE `patient_accounts` ADD CONSTRAINT `fk_patient_accounts_user_id` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);
ALTER TABLE `patient_accounts` ADD CONSTRAINT `fk_patient_accounts_patient_id` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`);
ALTER TABLE `doctors` ADD CONSTRAINT `fk_doctors_employee_id` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`);
ALTER TABLE `doctors` ADD CONSTRAINT `fk_doctors_room_id` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`);
ALTER TABLE `doctor_specialties` ADD CONSTRAINT `fk_doctor_specialties_doctor_id` FOREIGN KEY (`doctor_id`) REFERENCES `doctors` (`id`);
ALTER TABLE `doctor_specialties` ADD CONSTRAINT `fk_doctor_specialties_specialty_id` FOREIGN KEY (`specialty_id`) REFERENCES `specialties` (`id`);
ALTER TABLE `doctor_departments` ADD CONSTRAINT `fk_doctor_departments_doctor_id` FOREIGN KEY (`doctor_id`) REFERENCES `doctors` (`id`);
ALTER TABLE `doctor_departments` ADD CONSTRAINT `fk_doctor_departments_department_id` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`);
ALTER TABLE `doctor_services` ADD CONSTRAINT `fk_doctor_services_doctor_id` FOREIGN KEY (`doctor_id`) REFERENCES `doctors` (`id`);
ALTER TABLE `doctor_services` ADD CONSTRAINT `fk_doctor_services_service_id` FOREIGN KEY (`service_id`) REFERENCES `services` (`id`);
ALTER TABLE `service_prices` ADD CONSTRAINT `fk_service_prices_doctor_service_id` FOREIGN KEY (`doctor_service_id`) REFERENCES `doctor_services` (`id`);
ALTER TABLE `schedule_templates` ADD CONSTRAINT `fk_schedule_templates_doctor_id` FOREIGN KEY (`doctor_id`) REFERENCES `doctors` (`id`);
ALTER TABLE `schedule_templates` ADD CONSTRAINT `fk_schedule_templates_department_id` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`);
ALTER TABLE `shifts` ADD CONSTRAINT `fk_shifts_template_id` FOREIGN KEY (`template_id`) REFERENCES `schedule_templates` (`id`);
ALTER TABLE `shifts` ADD CONSTRAINT `fk_shifts_doctor_id` FOREIGN KEY (`doctor_id`) REFERENCES `doctors` (`id`);
ALTER TABLE `shifts` ADD CONSTRAINT `fk_shifts_department_id` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`);
ALTER TABLE `shifts` ADD CONSTRAINT `fk_shifts_room_id` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`);
ALTER TABLE `shift_breaks` ADD CONSTRAINT `fk_shift_breaks_shift_id` FOREIGN KEY (`shift_id`) REFERENCES `shifts` (`id`);
ALTER TABLE `schedule_exceptions` ADD CONSTRAINT `fk_schedule_exceptions_doctor_id` FOREIGN KEY (`doctor_id`) REFERENCES `doctors` (`id`);
ALTER TABLE `schedule_exceptions` ADD CONSTRAINT `fk_schedule_exceptions_department_id` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`);
ALTER TABLE `schedule_exceptions` ADD CONSTRAINT `fk_schedule_exceptions_approved_by` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`);
ALTER TABLE `financial_review_schedules` ADD CONSTRAINT `fk_financial_review_schedules_reviewer_id` FOREIGN KEY (`reviewer_id`) REFERENCES `employees` (`id`);
ALTER TABLE `daily_capacities` ADD CONSTRAINT `fk_daily_capacities_doctor_id` FOREIGN KEY (`doctor_id`) REFERENCES `doctors` (`id`);
ALTER TABLE `capacity_pools` ADD CONSTRAINT `fk_capacity_pools_daily_capacity_id` FOREIGN KEY (`daily_capacity_id`) REFERENCES `daily_capacities` (`id`);
ALTER TABLE `capacity_pools` ADD CONSTRAINT `fk_capacity_pools_shift_id` FOREIGN KEY (`shift_id`) REFERENCES `shifts` (`id`);
ALTER TABLE `capacity_allocations` ADD CONSTRAINT `fk_capacity_allocations_pool_id` FOREIGN KEY (`pool_id`) REFERENCES `capacity_pools` (`id`);
ALTER TABLE `capacity_allocations` ADD CONSTRAINT `fk_capacity_allocations_appointment_id` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`id`);
ALTER TABLE `appointments` ADD CONSTRAINT `fk_appointments_patient_id` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`);
ALTER TABLE `appointments` ADD CONSTRAINT `fk_appointments_booked_by` FOREIGN KEY (`booked_by`) REFERENCES `users` (`id`);
ALTER TABLE `appointments` ADD CONSTRAINT `fk_appointments_doctor_service_id` FOREIGN KEY (`doctor_service_id`) REFERENCES `doctor_services` (`id`);
ALTER TABLE `appointments` ADD CONSTRAINT `fk_appointments_shift_id` FOREIGN KEY (`shift_id`) REFERENCES `shifts` (`id`);
ALTER TABLE `appointments` ADD CONSTRAINT `fk_appointments_service_price_id` FOREIGN KEY (`service_price_id`) REFERENCES `service_prices` (`id`);
ALTER TABLE `appointments` ADD CONSTRAINT `fk_appointments_policy_version_id` FOREIGN KEY (`policy_version_id`) REFERENCES `policy_versions` (`id`);
ALTER TABLE `appointment_changes` ADD CONSTRAINT `fk_appointment_changes_appointment_id` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`id`);
ALTER TABLE `appointment_changes` ADD CONSTRAINT `fk_appointment_changes_old_allocation_id` FOREIGN KEY (`old_allocation_id`) REFERENCES `capacity_allocations` (`id`);
ALTER TABLE `appointment_changes` ADD CONSTRAINT `fk_appointment_changes_new_allocation_id` FOREIGN KEY (`new_allocation_id`) REFERENCES `capacity_allocations` (`id`);
ALTER TABLE `appointment_changes` ADD CONSTRAINT `fk_appointment_changes_changed_by` FOREIGN KEY (`changed_by`) REFERENCES `users` (`id`);
ALTER TABLE `financial_obligations` ADD CONSTRAINT `fk_financial_obligations_appointment_id` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`id`);
ALTER TABLE `payments` ADD CONSTRAINT `fk_payments_obligation_id` FOREIGN KEY (`obligation_id`) REFERENCES `financial_obligations` (`id`);
ALTER TABLE `payments` ADD CONSTRAINT `fk_payments_patient_id` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`);
ALTER TABLE `payments` ADD CONSTRAINT `fk_payments_payment_method_id` FOREIGN KEY (`payment_method_id`) REFERENCES `payment_methods` (`id`);
ALTER TABLE `payments` ADD CONSTRAINT `fk_payments_collection_account_id` FOREIGN KEY (`collection_account_id`) REFERENCES `collection_accounts` (`id`);
ALTER TABLE `payments` ADD CONSTRAINT `fk_payments_cash_session_id` FOREIGN KEY (`cash_session_id`) REFERENCES `cash_sessions` (`id`);
ALTER TABLE `payments` ADD CONSTRAINT `fk_payments_verified_by` FOREIGN KEY (`verified_by`) REFERENCES `users` (`id`);
ALTER TABLE `payment_receipts` ADD CONSTRAINT `fk_payment_receipts_payment_id` FOREIGN KEY (`payment_id`) REFERENCES `payments` (`id`);
ALTER TABLE `payment_receipts` ADD CONSTRAINT `fk_payment_receipts_reviewed_by` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`);
ALTER TABLE `refunds` ADD CONSTRAINT `fk_refunds_payment_id` FOREIGN KEY (`payment_id`) REFERENCES `payments` (`id`);
ALTER TABLE `refunds` ADD CONSTRAINT `fk_refunds_cash_session_id` FOREIGN KEY (`cash_session_id`) REFERENCES `cash_sessions` (`id`);
ALTER TABLE `refunds` ADD CONSTRAINT `fk_refunds_approved_by` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`);
ALTER TABLE `patient_credits` ADD CONSTRAINT `fk_patient_credits_patient_id` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`);
ALTER TABLE `patient_credits` ADD CONSTRAINT `fk_patient_credits_source_payment_id` FOREIGN KEY (`source_payment_id`) REFERENCES `payments` (`id`);
ALTER TABLE `credit_allocations` ADD CONSTRAINT `fk_credit_allocations_credit_id` FOREIGN KEY (`credit_id`) REFERENCES `patient_credits` (`id`);
ALTER TABLE `credit_allocations` ADD CONSTRAINT `fk_credit_allocations_obligation_id` FOREIGN KEY (`obligation_id`) REFERENCES `financial_obligations` (`id`);
ALTER TABLE `credit_allocations` ADD CONSTRAINT `fk_credit_allocations_refund_id` FOREIGN KEY (`refund_id`) REFERENCES `refunds` (`id`);
ALTER TABLE `cash_sessions` ADD CONSTRAINT `fk_cash_sessions_drawer_id` FOREIGN KEY (`drawer_id`) REFERENCES `cash_drawers` (`id`);
ALTER TABLE `cash_sessions` ADD CONSTRAINT `fk_cash_sessions_employee_id` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`);
ALTER TABLE `cash_sessions` ADD CONSTRAINT `fk_cash_sessions_closed_by` FOREIGN KEY (`closed_by`) REFERENCES `users` (`id`);
ALTER TABLE `cash_sessions` ADD CONSTRAINT `fk_cash_sessions_settled_by` FOREIGN KEY (`settled_by`) REFERENCES `users` (`id`);
ALTER TABLE `financial_entries` ADD CONSTRAINT `fk_financial_entries_payment_id` FOREIGN KEY (`payment_id`) REFERENCES `payments` (`id`);
ALTER TABLE `financial_entries` ADD CONSTRAINT `fk_financial_entries_refund_id` FOREIGN KEY (`refund_id`) REFERENCES `refunds` (`id`);
ALTER TABLE `financial_entries` ADD CONSTRAINT `fk_financial_entries_credit_allocation_id` FOREIGN KEY (`credit_allocation_id`) REFERENCES `credit_allocations` (`id`);
ALTER TABLE `financial_entries` ADD CONSTRAINT `fk_financial_entries_cash_session_id` FOREIGN KEY (`cash_session_id`) REFERENCES `cash_sessions` (`id`);
ALTER TABLE `financial_entries` ADD CONSTRAINT `fk_financial_entries_recorded_by` FOREIGN KEY (`recorded_by`) REFERENCES `users` (`id`);
ALTER TABLE `attendance_records` ADD CONSTRAINT `fk_attendance_records_appointment_id` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`id`);
ALTER TABLE `attendance_records` ADD CONSTRAINT `fk_attendance_records_checked_in_by` FOREIGN KEY (`checked_in_by`) REFERENCES `users` (`id`);
ALTER TABLE `attendance_records` ADD CONSTRAINT `fk_attendance_records_no_show_approved_by` FOREIGN KEY (`no_show_approved_by`) REFERENCES `users` (`id`);
ALTER TABLE `queues` ADD CONSTRAINT `fk_queues_shift_id` FOREIGN KEY (`shift_id`) REFERENCES `shifts` (`id`);
ALTER TABLE `queue_entries` ADD CONSTRAINT `fk_queue_entries_queue_id` FOREIGN KEY (`queue_id`) REFERENCES `queues` (`id`);
ALTER TABLE `queue_entries` ADD CONSTRAINT `fk_queue_entries_attendance_id` FOREIGN KEY (`attendance_id`) REFERENCES `attendance_records` (`id`);
ALTER TABLE `call_attempts` ADD CONSTRAINT `fk_call_attempts_queue_entry_id` FOREIGN KEY (`queue_entry_id`) REFERENCES `queue_entries` (`id`);
ALTER TABLE `call_attempts` ADD CONSTRAINT `fk_call_attempts_called_by` FOREIGN KEY (`called_by`) REFERENCES `users` (`id`);
ALTER TABLE `visits` ADD CONSTRAINT `fk_visits_appointment_id` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`id`);
ALTER TABLE `visits` ADD CONSTRAINT `fk_visits_parent_visit_id` FOREIGN KEY (`parent_visit_id`) REFERENCES `visits` (`id`);
ALTER TABLE `visit_events` ADD CONSTRAINT `fk_visit_events_visit_id` FOREIGN KEY (`visit_id`) REFERENCES `visits` (`id`);
ALTER TABLE `visit_events` ADD CONSTRAINT `fk_visit_events_performed_by` FOREIGN KEY (`performed_by`) REFERENCES `users` (`id`);
ALTER TABLE `notifications` ADD CONSTRAINT `fk_notifications_user_id` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);
ALTER TABLE `notifications` ADD CONSTRAINT `fk_notifications_appointment_id` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`id`);
ALTER TABLE `device_tokens` ADD CONSTRAINT `fk_device_tokens_user_id` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);
ALTER TABLE `capacity_ownership` ADD CONSTRAINT `fk_capacity_ownership_pool_id` FOREIGN KEY (`pool_id`) REFERENCES `capacity_pools` (`id`);
ALTER TABLE `sync_conflicts` ADD CONSTRAINT `fk_sync_conflicts_event_id` FOREIGN KEY (`event_id`) REFERENCES `sync_events` (`id`);
ALTER TABLE `sync_conflicts` ADD CONSTRAINT `fk_sync_conflicts_resolved_by` FOREIGN KEY (`resolved_by`) REFERENCES `users` (`id`);
ALTER TABLE `policy_versions` ADD CONSTRAINT `fk_policy_versions_policy_id` FOREIGN KEY (`policy_id`) REFERENCES `policies` (`id`);
ALTER TABLE `policy_versions` ADD CONSTRAINT `fk_policy_versions_approved_by` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`);
ALTER TABLE `audit_logs` ADD CONSTRAINT `fk_audit_logs_user_id` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);
ALTER TABLE `departments` ADD CONSTRAINT `fk_departments_center_id` FOREIGN KEY (`center_id`) REFERENCES `medical_centers` (`id`);
ALTER TABLE `rooms` ADD CONSTRAINT `fk_rooms_center_id` FOREIGN KEY (`center_id`) REFERENCES `medical_centers` (`id`);
ALTER TABLE `employees` ADD CONSTRAINT `fk_employees_user_id` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);
ALTER TABLE `employees` ADD CONSTRAINT `fk_employees_center_id` FOREIGN KEY (`center_id`) REFERENCES `medical_centers` (`id`);
ALTER TABLE `employees` ADD CONSTRAINT `fk_employees_department_id` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`);
ALTER TABLE `collection_accounts` ADD CONSTRAINT `fk_collection_accounts_payment_method_id` FOREIGN KEY (`payment_method_id`) REFERENCES `payment_methods` (`id`);

-- Triggers: row integrity checks and cross-table guardrails. Application transactions remain REQUIRED for concurrent aggregate checks.

DELIMITER $$
CREATE TRIGGER `trg_employees_bi` BEFORE INSERT ON `employees`
FOR EACH ROW
BEGIN
IF NEW.department_id IS NOT NULL AND NOT EXISTS (SELECT 1 FROM departments WHERE id=NEW.department_id AND center_id=NEW.center_id) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Employee department must belong to center';
  END IF;
END$$

CREATE TRIGGER `trg_employees_bu` BEFORE UPDATE ON `employees`
FOR EACH ROW
BEGIN
IF NEW.department_id IS NOT NULL AND NOT EXISTS (SELECT 1 FROM departments WHERE id=NEW.department_id AND center_id=NEW.center_id) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Employee department must belong to center';
  END IF;
END$$

CREATE TRIGGER `trg_doctors_bi` BEFORE INSERT ON `doctors`
FOR EACH ROW
BEGIN
IF NEW.room_id IS NOT NULL AND NOT EXISTS (SELECT 1 FROM rooms r JOIN employees e ON e.center_id=r.center_id WHERE r.id=NEW.room_id AND e.id=NEW.employee_id) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Doctor room must belong to employee center';
  END IF;
END$$

CREATE TRIGGER `trg_doctors_bu` BEFORE UPDATE ON `doctors`
FOR EACH ROW
BEGIN
IF NEW.room_id IS NOT NULL AND NOT EXISTS (SELECT 1 FROM rooms r JOIN employees e ON e.center_id=r.center_id WHERE r.id=NEW.room_id AND e.id=NEW.employee_id) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Doctor room must belong to employee center';
  END IF;
END$$

CREATE TRIGGER `trg_doctor_departments_bi` BEFORE INSERT ON `doctor_departments`
FOR EACH ROW
BEGIN
IF NOT EXISTS (SELECT 1 FROM doctors d JOIN employees e ON e.id=d.employee_id JOIN departments p ON p.center_id=e.center_id WHERE d.id=NEW.doctor_id AND p.id=NEW.department_id) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Doctor department must belong to employee center';
  END IF;
END$$

CREATE TRIGGER `trg_doctor_departments_bu` BEFORE UPDATE ON `doctor_departments`
FOR EACH ROW
BEGIN
IF NOT EXISTS (SELECT 1 FROM doctors d JOIN employees e ON e.id=d.employee_id JOIN departments p ON p.center_id=e.center_id WHERE d.id=NEW.doctor_id AND p.id=NEW.department_id) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Doctor department must belong to employee center';
  END IF;
END$$

CREATE TRIGGER `trg_schedule_templates_bi` BEFORE INSERT ON `schedule_templates`
FOR EACH ROW
BEGIN
IF NOT EXISTS (SELECT 1 FROM doctor_departments WHERE doctor_id=NEW.doctor_id AND department_id=NEW.department_id) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Doctor is not assigned to template department';
  END IF;
  IF NEW.is_active=1 AND EXISTS (SELECT 1 FROM schedule_templates WHERE doctor_id=NEW.doctor_id AND day_of_week=NEW.day_of_week AND is_active=1 AND start_time<NEW.end_time AND end_time>NEW.start_time ) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Overlapping active weekly templates';
  END IF;
END$$

CREATE TRIGGER `trg_schedule_templates_bu` BEFORE UPDATE ON `schedule_templates`
FOR EACH ROW
BEGIN
IF NOT EXISTS (SELECT 1 FROM doctor_departments WHERE doctor_id=NEW.doctor_id AND department_id=NEW.department_id) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Doctor is not assigned to template department';
  END IF;
  IF NEW.is_active=1 AND EXISTS (SELECT 1 FROM schedule_templates WHERE doctor_id=NEW.doctor_id AND day_of_week=NEW.day_of_week AND is_active=1 AND start_time<NEW.end_time AND end_time>NEW.start_time AND id <> OLD.id) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Overlapping active weekly templates';
  END IF;
END$$

CREATE TRIGGER `trg_shifts_bi` BEFORE INSERT ON `shifts`
FOR EACH ROW
BEGIN
IF NOT EXISTS (SELECT 1 FROM doctor_departments dd JOIN departments dp ON dp.id=dd.department_id JOIN rooms r ON r.center_id=dp.center_id WHERE dd.doctor_id=NEW.doctor_id AND dd.department_id=NEW.department_id AND r.id=NEW.room_id) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Shift doctor, department or room mismatch';
  END IF;
  IF NEW.template_id IS NOT NULL AND NOT EXISTS (SELECT 1 FROM schedule_templates WHERE id=NEW.template_id AND doctor_id=NEW.doctor_id AND department_id=NEW.department_id) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Shift template mismatch';
  END IF;
  IF NEW.administrative_status <> 'CANCELLED' AND EXISTS (SELECT 1 FROM shifts WHERE (doctor_id=NEW.doctor_id OR room_id=NEW.room_id) AND administrative_status <> 'CANCELLED' AND starts_at<NEW.ends_at AND ends_at>NEW.starts_at ) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Doctor or room shift overlaps';
  END IF;
  IF NEW.administrative_status <> 'CANCELLED' AND EXISTS (SELECT 1 FROM schedule_exceptions WHERE exception_type IN ('LEAVE','CLOSURE','UNAVAILABLE') AND (doctor_id IS NULL OR doctor_id=NEW.doctor_id) AND (department_id IS NULL OR department_id=NEW.department_id) AND starts_at<NEW.ends_at AND ends_at>NEW.starts_at) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Shift conflicts with blocking exception';
  END IF;
END$$

CREATE TRIGGER `trg_shifts_bu` BEFORE UPDATE ON `shifts`
FOR EACH ROW
BEGIN
IF EXISTS (SELECT 1 FROM shift_breaks WHERE shift_id=OLD.id AND (starts_at<NEW.starts_at OR ends_at>NEW.ends_at)) OR EXISTS (SELECT 1 FROM capacity_pools WHERE shift_id=OLD.id AND (starts_at<NEW.starts_at OR ends_at>NEW.ends_at)) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Shift change invalidates breaks or pools';
  END IF;
  IF EXISTS (SELECT 1 FROM capacity_pools WHERE shift_id=OLD.id) AND (NEW.doctor_id<>OLD.doctor_id OR NEW.shift_date<>OLD.shift_date OR NEW.scheduling_type<>OLD.scheduling_type) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Cannot change shift capacity context';
  END IF;
  IF NOT EXISTS (SELECT 1 FROM doctor_departments dd JOIN departments dp ON dp.id=dd.department_id JOIN rooms r ON r.center_id=dp.center_id WHERE dd.doctor_id=NEW.doctor_id AND dd.department_id=NEW.department_id AND r.id=NEW.room_id) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Shift doctor, department or room mismatch';
  END IF;
  IF NEW.template_id IS NOT NULL AND NOT EXISTS (SELECT 1 FROM schedule_templates WHERE id=NEW.template_id AND doctor_id=NEW.doctor_id AND department_id=NEW.department_id) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Shift template mismatch';
  END IF;
  IF NEW.administrative_status <> 'CANCELLED' AND EXISTS (SELECT 1 FROM shifts WHERE (doctor_id=NEW.doctor_id OR room_id=NEW.room_id) AND administrative_status <> 'CANCELLED' AND starts_at<NEW.ends_at AND ends_at>NEW.starts_at AND id <> OLD.id) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Doctor or room shift overlaps';
  END IF;
  IF NEW.administrative_status <> 'CANCELLED' AND EXISTS (SELECT 1 FROM schedule_exceptions WHERE exception_type IN ('LEAVE','CLOSURE','UNAVAILABLE') AND (doctor_id IS NULL OR doctor_id=NEW.doctor_id) AND (department_id IS NULL OR department_id=NEW.department_id) AND starts_at<NEW.ends_at AND ends_at>NEW.starts_at) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Shift conflicts with blocking exception';
  END IF;
END$$

CREATE TRIGGER `trg_shift_breaks_bi` BEFORE INSERT ON `shift_breaks`
FOR EACH ROW
BEGIN
IF NOT EXISTS (SELECT 1 FROM shifts WHERE id=NEW.shift_id AND starts_at<=NEW.starts_at AND ends_at>=NEW.ends_at) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Break must be inside shift';
  END IF;
  IF EXISTS (SELECT 1 FROM shift_breaks WHERE shift_id=NEW.shift_id AND starts_at<NEW.ends_at AND ends_at>NEW.starts_at ) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Shift breaks overlap';
  END IF;
  IF EXISTS (SELECT 1 FROM capacity_allocations a JOIN capacity_pools p ON p.id=a.pool_id WHERE p.shift_id=NEW.shift_id AND a.allocation_status IN ('HELD','PENDING_VERIFICATION','CONFIRMED','CONSUMED') AND a.allocated_start<NEW.ends_at AND a.allocated_end>NEW.starts_at) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Break overlaps active allocated appointment';
  END IF;
END$$

CREATE TRIGGER `trg_shift_breaks_bu` BEFORE UPDATE ON `shift_breaks`
FOR EACH ROW
BEGIN
IF NOT EXISTS (SELECT 1 FROM shifts WHERE id=NEW.shift_id AND starts_at<=NEW.starts_at AND ends_at>=NEW.ends_at) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Break must be inside shift';
  END IF;
  IF EXISTS (SELECT 1 FROM shift_breaks WHERE shift_id=NEW.shift_id AND starts_at<NEW.ends_at AND ends_at>NEW.starts_at AND id <> OLD.id) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Shift breaks overlap';
  END IF;
  IF EXISTS (SELECT 1 FROM capacity_allocations a JOIN capacity_pools p ON p.id=a.pool_id WHERE p.shift_id=NEW.shift_id AND a.allocation_status IN ('HELD','PENDING_VERIFICATION','CONFIRMED','CONSUMED') AND a.allocated_start<NEW.ends_at AND a.allocated_end>NEW.starts_at) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Break overlaps active allocated appointment';
  END IF;
END$$

CREATE TRIGGER `trg_service_prices_bi` BEFORE INSERT ON `service_prices`
FOR EACH ROW
BEGIN
IF EXISTS (SELECT 1 FROM service_prices WHERE doctor_service_id=NEW.doctor_service_id AND (NEW.effective_to IS NULL OR effective_from<NEW.effective_to) AND (effective_to IS NULL OR effective_to>NEW.effective_from) ) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Overlapping effective service prices';
  END IF;
END$$

CREATE TRIGGER `trg_service_prices_bu` BEFORE UPDATE ON `service_prices`
FOR EACH ROW
BEGIN
IF EXISTS (SELECT 1 FROM appointments WHERE service_price_id=OLD.id) AND (NEW.price<>OLD.price OR NEW.doctor_service_id<>OLD.doctor_service_id OR NEW.effective_from<>OLD.effective_from) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Referenced service price is immutable';
  END IF;
  IF EXISTS (SELECT 1 FROM service_prices WHERE doctor_service_id=NEW.doctor_service_id AND (NEW.effective_to IS NULL OR effective_from<NEW.effective_to) AND (effective_to IS NULL OR effective_to>NEW.effective_from) AND id <> OLD.id) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Overlapping effective service prices';
  END IF;
END$$

CREATE TRIGGER `trg_financial_review_schedules_bi` BEFORE INSERT ON `financial_review_schedules`
FOR EACH ROW
BEGIN
IF NEW.status <> 'CANCELLED' AND EXISTS (SELECT 1 FROM financial_review_schedules WHERE reviewer_id=NEW.reviewer_id AND status <> 'CANCELLED' AND starts_at<NEW.ends_at AND ends_at>NEW.starts_at ) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Financial review shifts overlap';
  END IF;
END$$

CREATE TRIGGER `trg_financial_review_schedules_bu` BEFORE UPDATE ON `financial_review_schedules`
FOR EACH ROW
BEGIN
IF NEW.status <> 'CANCELLED' AND EXISTS (SELECT 1 FROM financial_review_schedules WHERE reviewer_id=NEW.reviewer_id AND status <> 'CANCELLED' AND starts_at<NEW.ends_at AND ends_at>NEW.starts_at AND id <> OLD.id) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Financial review shifts overlap';
  END IF;
END$$

CREATE TRIGGER `trg_capacity_pools_bi` BEFORE INSERT ON `capacity_pools`
FOR EACH ROW
BEGIN
IF NOT EXISTS (SELECT 1 FROM daily_capacities d JOIN shifts s ON s.doctor_id=d.doctor_id AND s.shift_date=d.capacity_date WHERE d.id=NEW.daily_capacity_id AND s.id=NEW.shift_id AND s.starts_at<=NEW.starts_at AND s.ends_at>=NEW.ends_at AND NEW.total_capacity<=d.maximum_capacity) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Pool must match daily capacity and shift interval';
  END IF;
  IF EXISTS (SELECT 1 FROM capacity_pools WHERE shift_id=NEW.shift_id AND starts_at<NEW.ends_at AND ends_at>NEW.starts_at ) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Capacity pool intervals overlap';
  END IF;
END$$

CREATE TRIGGER `trg_capacity_pools_bu` BEFORE UPDATE ON `capacity_pools`
FOR EACH ROW
BEGIN
IF (SELECT COUNT(*) FROM capacity_allocations WHERE pool_id=OLD.id AND allocation_status IN ('HELD','PENDING_VERIFICATION','CONFIRMED','CONSUMED'))>NEW.total_capacity THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Pool capacity below active allocations';
  END IF;
  IF EXISTS (SELECT 1 FROM capacity_allocations WHERE pool_id=OLD.id AND (allocated_start<NEW.starts_at OR allocated_end>NEW.ends_at)) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Pool interval invalidates allocations';
  END IF;
  IF EXISTS (SELECT 1 FROM capacity_allocations WHERE pool_id=OLD.id) AND (NEW.shift_id<>OLD.shift_id OR NEW.daily_capacity_id<>OLD.daily_capacity_id) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Pool context cannot change after allocation';
  END IF;
  IF NOT EXISTS (SELECT 1 FROM daily_capacities d JOIN shifts s ON s.doctor_id=d.doctor_id AND s.shift_date=d.capacity_date WHERE d.id=NEW.daily_capacity_id AND s.id=NEW.shift_id AND s.starts_at<=NEW.starts_at AND s.ends_at>=NEW.ends_at AND NEW.total_capacity<=d.maximum_capacity) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Pool must match daily capacity and shift interval';
  END IF;
  IF EXISTS (SELECT 1 FROM capacity_pools WHERE shift_id=NEW.shift_id AND starts_at<NEW.ends_at AND ends_at>NEW.starts_at AND id <> OLD.id) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Capacity pool intervals overlap';
  END IF;
END$$

CREATE TRIGGER `trg_daily_capacities_bu` BEFORE UPDATE ON `daily_capacities`
FOR EACH ROW
BEGIN
IF (SELECT COUNT(*) FROM capacity_allocations a JOIN capacity_pools p ON p.id=a.pool_id WHERE p.daily_capacity_id=OLD.id AND a.allocation_status IN ('HELD','PENDING_VERIFICATION','CONFIRMED','CONSUMED'))>NEW.maximum_capacity THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Daily capacity below active allocations';
  END IF;
  IF EXISTS (SELECT 1 FROM capacity_pools WHERE daily_capacity_id=OLD.id AND total_capacity>NEW.maximum_capacity) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Daily capacity below individual pool capacity';
  END IF;
  IF EXISTS (SELECT 1 FROM capacity_pools WHERE daily_capacity_id=OLD.id) AND (NEW.doctor_id<>OLD.doctor_id OR NEW.capacity_date<>OLD.capacity_date) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Daily capacity context cannot change after pools exist';
  END IF;
END$$

CREATE TRIGGER `trg_capacity_allocations_bi` BEFORE INSERT ON `capacity_allocations`
FOR EACH ROW
BEGIN
IF NOT EXISTS (SELECT 1 FROM appointments a JOIN capacity_pools p ON p.shift_id=a.shift_id WHERE a.id=NEW.appointment_id AND p.id=NEW.pool_id) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Allocation pool must belong to appointment shift';
  END IF;
  IF NEW.allocation_status IN ('HELD','PENDING_VERIFICATION','CONFIRMED','CONSUMED') THEN
  IF NOT EXISTS (SELECT 1 FROM capacity_ownership o WHERE o.pool_id=NEW.pool_id AND o.ownership_version=NEW.ownership_version AND o.ownership_status='ACTIVE') THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Allocation ownership version is invalid';
  END IF;
  IF @app_server IS NULL OR NOT EXISTS (SELECT 1 FROM capacity_ownership o WHERE o.pool_id=NEW.pool_id AND o.owner_server=@app_server) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Set app_server to the current capacity owner';
  END IF;
  IF (SELECT COUNT(*) FROM capacity_allocations a WHERE a.pool_id=NEW.pool_id AND a.allocation_status IN ('HELD','PENDING_VERIFICATION','CONFIRMED','CONSUMED')) >= (SELECT total_capacity FROM capacity_pools WHERE id=NEW.pool_id) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Pool capacity exceeded';
  END IF;
  IF (SELECT COUNT(*) FROM capacity_allocations a JOIN capacity_pools p ON p.id=a.pool_id WHERE p.daily_capacity_id=(SELECT daily_capacity_id FROM capacity_pools WHERE id=NEW.pool_id) AND a.allocation_status IN ('HELD','PENDING_VERIFICATION','CONFIRMED','CONSUMED')) >= (SELECT d.maximum_capacity FROM daily_capacities d JOIN capacity_pools p ON p.daily_capacity_id=d.id WHERE p.id=NEW.pool_id) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Daily capacity exceeded';
  END IF;
  IF EXISTS (SELECT 1 FROM capacity_pools p JOIN shifts s ON s.id=p.shift_id WHERE p.id=NEW.pool_id AND s.scheduling_type='TIME_SLOTS') AND (NEW.allocated_start IS NULL OR NEW.allocated_end IS NULL) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Time slot requires start and end';
  END IF;
  IF NEW.allocated_start IS NOT NULL AND NOT EXISTS (SELECT 1 FROM capacity_pools WHERE id=NEW.pool_id AND starts_at<=NEW.allocated_start AND ends_at>=NEW.allocated_end) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Allocation outside pool interval';
  END IF;
  IF NEW.allocated_start IS NOT NULL AND EXISTS (SELECT 1 FROM capacity_pools p JOIN shifts s ON s.id=p.shift_id JOIN shift_breaks b ON b.shift_id=s.id WHERE p.id=NEW.pool_id AND b.starts_at<NEW.allocated_end AND b.ends_at>NEW.allocated_start) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Allocation overlaps shift break';
  END IF;
  IF NEW.allocated_start IS NOT NULL AND EXISTS (SELECT 1 FROM capacity_pools p JOIN shifts s ON s.id=p.shift_id WHERE p.id=NEW.pool_id AND s.scheduling_type='TIME_SLOTS') AND EXISTS (SELECT 1 FROM capacity_allocations a JOIN capacity_pools p ON p.id=a.pool_id WHERE p.shift_id=(SELECT shift_id FROM capacity_pools WHERE id=NEW.pool_id) AND a.allocation_status IN ('HELD','PENDING_VERIFICATION','CONFIRMED','CONSUMED') AND a.allocated_start<NEW.allocated_end AND a.allocated_end>NEW.allocated_start) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Time slot already allocated';
  END IF;
  END IF;
END$$

CREATE TRIGGER `trg_capacity_allocations_bu` BEFORE UPDATE ON `capacity_allocations`
FOR EACH ROW
BEGIN
IF NEW.pool_id<>OLD.pool_id OR NEW.appointment_id<>OLD.appointment_id THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Create a new allocation instead of moving historical record';
  END IF;
  IF OLD.allocation_status IN ('RELEASED','EXPIRED','CONSUMED') AND NEW.allocation_status<>OLD.allocation_status THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Terminal allocation cannot be reactivated';
  END IF;
  IF NEW.allocation_status<>OLD.allocation_status AND (@app_server IS NULL OR NOT EXISTS (SELECT 1 FROM capacity_ownership WHERE pool_id=NEW.pool_id AND owner_server=@app_server AND ownership_status='ACTIVE' AND ownership_version=NEW.ownership_version)) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Only current capacity owner may change allocation status';
  END IF;
  IF NOT EXISTS (SELECT 1 FROM appointments a JOIN capacity_pools p ON p.shift_id=a.shift_id WHERE a.id=NEW.appointment_id AND p.id=NEW.pool_id) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Allocation pool must belong to appointment shift';
  END IF;
  IF NEW.allocation_status IN ('HELD','PENDING_VERIFICATION','CONFIRMED','CONSUMED') THEN
  IF NOT EXISTS (SELECT 1 FROM capacity_ownership o WHERE o.pool_id=NEW.pool_id AND o.ownership_version=NEW.ownership_version AND o.ownership_status='ACTIVE') THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Allocation ownership version is invalid';
  END IF;
  IF @app_server IS NULL OR NOT EXISTS (SELECT 1 FROM capacity_ownership o WHERE o.pool_id=NEW.pool_id AND o.owner_server=@app_server) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Set app_server to the current capacity owner';
  END IF;
  IF (SELECT COUNT(*) FROM capacity_allocations a WHERE a.pool_id=NEW.pool_id AND a.allocation_status IN ('HELD','PENDING_VERIFICATION','CONFIRMED','CONSUMED') AND a.id<>OLD.id) >= (SELECT total_capacity FROM capacity_pools WHERE id=NEW.pool_id) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Pool capacity exceeded';
  END IF;
  IF (SELECT COUNT(*) FROM capacity_allocations a JOIN capacity_pools p ON p.id=a.pool_id WHERE p.daily_capacity_id=(SELECT daily_capacity_id FROM capacity_pools WHERE id=NEW.pool_id) AND a.allocation_status IN ('HELD','PENDING_VERIFICATION','CONFIRMED','CONSUMED') AND a.id<>OLD.id) >= (SELECT d.maximum_capacity FROM daily_capacities d JOIN capacity_pools p ON p.daily_capacity_id=d.id WHERE p.id=NEW.pool_id) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Daily capacity exceeded';
  END IF;
  IF EXISTS (SELECT 1 FROM capacity_pools p JOIN shifts s ON s.id=p.shift_id WHERE p.id=NEW.pool_id AND s.scheduling_type='TIME_SLOTS') AND (NEW.allocated_start IS NULL OR NEW.allocated_end IS NULL) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Time slot requires start and end';
  END IF;
  IF NEW.allocated_start IS NOT NULL AND NOT EXISTS (SELECT 1 FROM capacity_pools WHERE id=NEW.pool_id AND starts_at<=NEW.allocated_start AND ends_at>=NEW.allocated_end) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Allocation outside pool interval';
  END IF;
  IF NEW.allocated_start IS NOT NULL AND EXISTS (SELECT 1 FROM capacity_pools p JOIN shifts s ON s.id=p.shift_id JOIN shift_breaks b ON b.shift_id=s.id WHERE p.id=NEW.pool_id AND b.starts_at<NEW.allocated_end AND b.ends_at>NEW.allocated_start) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Allocation overlaps shift break';
  END IF;
  IF NEW.allocated_start IS NOT NULL AND EXISTS (SELECT 1 FROM capacity_pools p JOIN shifts s ON s.id=p.shift_id WHERE p.id=NEW.pool_id AND s.scheduling_type='TIME_SLOTS') AND EXISTS (SELECT 1 FROM capacity_allocations a JOIN capacity_pools p ON p.id=a.pool_id WHERE p.shift_id=(SELECT shift_id FROM capacity_pools WHERE id=NEW.pool_id) AND a.allocation_status IN ('HELD','PENDING_VERIFICATION','CONFIRMED','CONSUMED') AND a.allocated_start<NEW.allocated_end AND a.allocated_end>NEW.allocated_start AND a.id<>OLD.id) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Time slot already allocated';
  END IF;
  END IF;
END$$

CREATE TRIGGER `trg_capacity_ownership_bu` BEFORE UPDATE ON `capacity_ownership`
FOR EACH ROW
BEGIN
IF NEW.pool_id<>OLD.pool_id THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Ownership pool is immutable';
  END IF;
  IF NEW.ownership_version<OLD.ownership_version OR (NEW.owner_server<>OLD.owner_server AND NEW.ownership_version<=OLD.ownership_version) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Ownership version must increase on transfer';
  END IF;
END$$

CREATE TRIGGER `trg_appointments_bi` BEFORE INSERT ON `appointments`
FOR EACH ROW
BEGIN
IF NOT EXISTS (SELECT 1 FROM doctor_services ds JOIN shifts s ON s.doctor_id=ds.doctor_id WHERE ds.id=NEW.doctor_service_id AND s.id=NEW.shift_id AND s.shift_date=NEW.appointment_date) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Appointment doctor, shift or date mismatch';
  END IF;
  IF NOT EXISTS (SELECT 1 FROM service_prices WHERE id=NEW.service_price_id AND doctor_service_id=NEW.doctor_service_id) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Appointment price belongs to another service';
  END IF;
  IF NEW.scheduled_at IS NOT NULL AND NOT EXISTS (SELECT 1 FROM shifts WHERE id=NEW.shift_id AND starts_at<=NEW.scheduled_at AND ends_at>NEW.scheduled_at) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Scheduled time outside shift';
  END IF;
  IF NEW.appointment_status NOT IN ('PENDING_PAYMENT','PENDING_VERIFICATION','PENDING_CORRECTION') THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Insert pending appointment before confirming';
  END IF;
  IF NOT EXISTS (SELECT 1 FROM service_prices WHERE id=NEW.service_price_id AND price=NEW.agreed_price AND effective_from<=UTC_TIMESTAMP() AND (effective_to IS NULL OR effective_to>UTC_TIMESTAMP())) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Agreed price must match current price version';
  END IF;
END$$

CREATE TRIGGER `trg_appointments_bu` BEFORE UPDATE ON `appointments`
FOR EACH ROW
BEGIN
IF NOT EXISTS (SELECT 1 FROM doctor_services ds JOIN shifts s ON s.doctor_id=ds.doctor_id WHERE ds.id=NEW.doctor_service_id AND s.id=NEW.shift_id AND s.shift_date=NEW.appointment_date) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Appointment doctor, shift or date mismatch';
  END IF;
  IF NOT EXISTS (SELECT 1 FROM service_prices WHERE id=NEW.service_price_id AND doctor_service_id=NEW.doctor_service_id) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Appointment price belongs to another service';
  END IF;
  IF NEW.scheduled_at IS NOT NULL AND NOT EXISTS (SELECT 1 FROM shifts WHERE id=NEW.shift_id AND starts_at<=NEW.scheduled_at AND ends_at>NEW.scheduled_at) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Scheduled time outside shift';
  END IF;
  IF NEW.version<OLD.version THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Appointment version cannot decrease';
  END IF;
  IF OLD.appointment_status IN ('COMPLETED','CANCELLED','EXPIRED','NO_SHOW') AND NEW.appointment_status<>OLD.appointment_status THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Terminal appointment cannot change status';
  END IF;
  IF NEW.patient_id<>OLD.patient_id AND EXISTS (SELECT 1 FROM financial_obligations WHERE appointment_id=OLD.id) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Patient cannot change after financial obligation';
  END IF;
  IF NEW.shift_id<>OLD.shift_id AND EXISTS (SELECT 1 FROM capacity_allocations WHERE appointment_id=OLD.id AND allocation_status IN ('HELD','PENDING_VERIFICATION','CONFIRMED','CONSUMED')) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Release old allocation before rescheduling';
  END IF;
  IF NEW.agreed_price<>OLD.agreed_price AND NOT EXISTS (SELECT 1 FROM service_prices WHERE id=NEW.service_price_id AND price=NEW.agreed_price) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Agreed price does not match price version';
  END IF;
  IF NEW.appointment_status='CONFIRMED' AND OLD.appointment_status='CONFIRMED'
    AND (NEW.shift_id<>OLD.shift_id OR NEW.doctor_service_id<>OLD.doctor_service_id
      OR NEW.agreed_price<>OLD.agreed_price OR NEW.service_price_id<>OLD.service_price_id
      OR NEW.appointment_date<>OLD.appointment_date OR NOT (NEW.scheduled_at<=>OLD.scheduled_at)) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Return appointment to pending before changing confirmed booking';
  END IF;
  IF NEW.appointment_status='CONFIRMED' AND OLD.appointment_status<>'CONFIRMED' THEN
  IF NOT EXISTS (SELECT 1 FROM capacity_allocations WHERE appointment_id=NEW.id AND allocation_status='CONFIRMED' AND (NEW.scheduled_at IS NULL OR allocated_start=NEW.scheduled_at)) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Appointment requires confirmed capacity';
  END IF;
  IF (SELECT COUNT(*) FROM financial_obligations WHERE appointment_id=NEW.id AND status<>'CANCELLED')=0 OR (SELECT COALESCE(SUM(amount),0) FROM financial_obligations WHERE appointment_id=NEW.id AND status<>'CANCELLED')<NEW.agreed_price THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Appointment obligations do not cover agreed price';
  END IF;
  IF EXISTS (SELECT 1 FROM financial_obligations o WHERE o.appointment_id=NEW.id AND o.status<>'CANCELLED' AND o.amount > (SELECT COALESCE(SUM(p.amount - (SELECT COALESCE(SUM(r.amount),0) FROM refunds r WHERE r.payment_id=p.id AND r.refund_status IN ('APPROVED','REFUNDED'))),0) FROM payments p WHERE p.obligation_id=o.id AND p.transaction_status='VERIFIED') + (SELECT COALESCE(SUM(c.amount),0) FROM credit_allocations c WHERE c.obligation_id=o.id)) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Appointment has unsettled financial obligations';
  END IF;
    IF NEW.confirmed_at IS NULL THEN SET NEW.confirmed_at=UTC_TIMESTAMP(); END IF;
  END IF;
END$$

CREATE TRIGGER `trg_appointment_changes_bi` BEFORE INSERT ON `appointment_changes`
FOR EACH ROW
BEGIN
IF NEW.old_allocation_id IS NOT NULL AND NOT EXISTS (SELECT 1 FROM capacity_allocations WHERE id=NEW.old_allocation_id AND appointment_id=NEW.appointment_id) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Old allocation belongs to another appointment';
  END IF;
  IF NEW.new_allocation_id IS NOT NULL AND NOT EXISTS (SELECT 1 FROM capacity_allocations WHERE id=NEW.new_allocation_id AND appointment_id=NEW.appointment_id) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'New allocation belongs to another appointment';
  END IF;
END$$

CREATE TRIGGER `trg_appointment_changes_bu` BEFORE UPDATE ON `appointment_changes`
FOR EACH ROW
BEGIN
IF NEW.old_allocation_id IS NOT NULL AND NOT EXISTS (SELECT 1 FROM capacity_allocations WHERE id=NEW.old_allocation_id AND appointment_id=NEW.appointment_id) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Old allocation belongs to another appointment';
  END IF;
  IF NEW.new_allocation_id IS NOT NULL AND NOT EXISTS (SELECT 1 FROM capacity_allocations WHERE id=NEW.new_allocation_id AND appointment_id=NEW.appointment_id) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'New allocation belongs to another appointment';
  END IF;
END$$

CREATE TRIGGER `trg_payments_bi` BEFORE INSERT ON `payments`
FOR EACH ROW
BEGIN
IF NOT EXISTS (SELECT 1 FROM payment_methods WHERE id=NEW.payment_method_id) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Unknown payment method';
  END IF;
  IF NEW.obligation_id IS NOT NULL AND NOT EXISTS (SELECT 1 FROM financial_obligations o JOIN appointments a ON a.id=o.appointment_id WHERE o.id=NEW.obligation_id AND a.patient_id=NEW.patient_id) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Payment patient does not match obligation';
  END IF;
  IF NEW.collection_account_id IS NOT NULL AND NOT EXISTS (SELECT 1 FROM collection_accounts WHERE id=NEW.collection_account_id AND payment_method_id=NEW.payment_method_id) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Collection account and payment method mismatch';
  END IF;
  IF EXISTS (SELECT 1 FROM payment_methods WHERE id=NEW.payment_method_id AND method_type='WALLET') THEN
    SET NEW.provider_code=(SELECT provider_code FROM payment_methods WHERE id=NEW.payment_method_id);
  IF NEW.reference_number IS NULL OR CHAR_LENGTH(TRIM(NEW.reference_number))=0 OR NEW.collection_account_id IS NULL THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Wallet requires reference and collection account';
  END IF;
  IF NEW.cash_session_id IS NOT NULL THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Wallet payment cannot use cash session';
  END IF;
  ELSE
    SET NEW.provider_code=NULL;
  IF NEW.cash_session_id IS NULL OR NEW.collection_account_id IS NOT NULL OR NEW.reference_number IS NOT NULL THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Cash payment requires cash session only';
  END IF;
  IF NEW.transaction_status='VERIFIED' AND NOT EXISTS (SELECT 1 FROM cash_sessions WHERE id=NEW.cash_session_id AND status='OPEN' AND closed_at IS NULL) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Cash session must be open';
  END IF;
  END IF;
  IF NEW.transaction_status='VERIFIED' AND NEW.provider_code IS NOT NULL THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Create wallet payment pending and verify receipt first';
  END IF;
END$$

CREATE TRIGGER `trg_payments_bu` BEFORE UPDATE ON `payments`
FOR EACH ROW
BEGIN
IF OLD.transaction_status='VERIFIED' AND (NEW.transaction_status<>OLD.transaction_status OR NEW.amount<>OLD.amount OR NOT (NEW.obligation_id<=>OLD.obligation_id) OR NEW.patient_id<>OLD.patient_id OR NEW.payment_method_id<>OLD.payment_method_id OR NOT (NEW.reference_number<=>OLD.reference_number) OR NOT (NEW.collection_account_id<=>OLD.collection_account_id) OR NOT (NEW.cash_session_id<=>OLD.cash_session_id) OR NOT (NEW.provider_code<=>OLD.provider_code) OR NOT (NEW.received_at<=>OLD.received_at) OR NOT (NEW.verified_by<=>OLD.verified_by) OR NOT (NEW.verified_at<=>OLD.verified_at)) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Verified payment cannot be changed; use refund or adjustment';
  END IF;
  IF NOT EXISTS (SELECT 1 FROM payment_methods WHERE id=NEW.payment_method_id) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Unknown payment method';
  END IF;
  IF NEW.obligation_id IS NOT NULL AND NOT EXISTS (SELECT 1 FROM financial_obligations o JOIN appointments a ON a.id=o.appointment_id WHERE o.id=NEW.obligation_id AND a.patient_id=NEW.patient_id) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Payment patient does not match obligation';
  END IF;
  IF NEW.collection_account_id IS NOT NULL AND NOT EXISTS (SELECT 1 FROM collection_accounts WHERE id=NEW.collection_account_id AND payment_method_id=NEW.payment_method_id) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Collection account and payment method mismatch';
  END IF;
  IF EXISTS (SELECT 1 FROM payment_methods WHERE id=NEW.payment_method_id AND method_type='WALLET') THEN
    SET NEW.provider_code=(SELECT provider_code FROM payment_methods WHERE id=NEW.payment_method_id);
  IF NEW.reference_number IS NULL OR CHAR_LENGTH(TRIM(NEW.reference_number))=0 OR NEW.collection_account_id IS NULL THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Wallet requires reference and collection account';
  END IF;
  IF NEW.cash_session_id IS NOT NULL THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Wallet payment cannot use cash session';
  END IF;
  ELSE
    SET NEW.provider_code=NULL;
  IF NEW.cash_session_id IS NULL OR NEW.collection_account_id IS NOT NULL OR NEW.reference_number IS NOT NULL THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Cash payment requires cash session only';
  END IF;
  IF NEW.transaction_status='VERIFIED' AND OLD.transaction_status<>'VERIFIED' AND NOT EXISTS (SELECT 1 FROM cash_sessions WHERE id=NEW.cash_session_id AND status='OPEN' AND closed_at IS NULL) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Cash session must be open';
  END IF;
  END IF;
  IF NEW.transaction_status='VERIFIED' AND OLD.transaction_status<>'VERIFIED' AND NEW.provider_code IS NOT NULL AND NOT EXISTS (SELECT 1 FROM payment_receipts WHERE payment_id=NEW.id AND receipt_status='VERIFIED') THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Wallet payment requires verified receipt';
  END IF;
END$$

CREATE TRIGGER `trg_payment_methods_bu` BEFORE UPDATE ON `payment_methods`
FOR EACH ROW
BEGIN
IF EXISTS (SELECT 1 FROM payments WHERE payment_method_id=OLD.id) AND (NEW.method_type<>OLD.method_type OR NOT (NEW.provider_code<=>OLD.provider_code)) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Payment method provider and type are immutable after use';
  END IF;
END$$

CREATE TRIGGER `trg_refunds_bi` BEFORE INSERT ON `refunds`
FOR EACH ROW
BEGIN
IF NEW.refund_status IN ('APPROVED','REFUNDED') AND NOT EXISTS (SELECT 1 FROM payments WHERE id=NEW.payment_id AND transaction_status='VERIFIED') THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Refund requires verified payment';
  END IF;
  IF NEW.refund_status IN ('APPROVED','REFUNDED') AND NEW.amount+(SELECT COALESCE(SUM(amount),0) FROM refunds WHERE payment_id=NEW.payment_id AND refund_status IN ('APPROVED','REFUNDED'))+(SELECT COALESCE(SUM(ca.amount),0) FROM credit_allocations ca JOIN patient_credits pc ON pc.id=ca.credit_id WHERE pc.source_payment_id=NEW.payment_id AND ca.obligation_id IS NOT NULL)>(SELECT amount FROM payments WHERE id=NEW.payment_id) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Refund exceeds available payment amount';
  END IF;
END$$

CREATE TRIGGER `trg_refunds_bu` BEFORE UPDATE ON `refunds`
FOR EACH ROW
BEGIN
IF OLD.refund_status='REFUNDED' AND (NEW.refund_status<>OLD.refund_status OR NEW.amount<>OLD.amount OR NEW.payment_id<>OLD.payment_id OR NOT (NEW.cash_session_id<=>OLD.cash_session_id) OR NOT (NEW.refunded_at<=>OLD.refunded_at)) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Completed refund is immutable';
  END IF;
  IF NEW.refund_status IN ('APPROVED','REFUNDED') AND NOT EXISTS (SELECT 1 FROM payments WHERE id=NEW.payment_id AND transaction_status='VERIFIED') THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Refund requires verified payment';
  END IF;
  IF NEW.refund_status IN ('APPROVED','REFUNDED') AND NEW.amount+(SELECT COALESCE(SUM(amount),0) FROM refunds WHERE payment_id=NEW.payment_id AND refund_status IN ('APPROVED','REFUNDED') AND id<>OLD.id)+(SELECT COALESCE(SUM(ca.amount),0) FROM credit_allocations ca JOIN patient_credits pc ON pc.id=ca.credit_id WHERE pc.source_payment_id=NEW.payment_id AND ca.obligation_id IS NOT NULL)>(SELECT amount FROM payments WHERE id=NEW.payment_id) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Refund exceeds available payment amount';
  END IF;
END$$

CREATE TRIGGER `trg_patient_credits_bi` BEFORE INSERT ON `patient_credits`
FOR EACH ROW
BEGIN
IF NOT EXISTS (SELECT 1 FROM payments WHERE id=NEW.source_payment_id AND patient_id=NEW.patient_id AND transaction_status='VERIFIED' AND obligation_id IS NULL AND amount>=NEW.amount) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Credit requires unapplied verified payment of same patient';
  END IF;
END$$

CREATE TRIGGER `trg_patient_credits_bu` BEFORE UPDATE ON `patient_credits`
FOR EACH ROW
BEGIN
IF NEW.source_payment_id<>OLD.source_payment_id OR NEW.patient_id<>OLD.patient_id OR NEW.amount<>OLD.amount THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Credit source and original amount are immutable';
  END IF;
  IF NOT EXISTS (SELECT 1 FROM payments WHERE id=NEW.source_payment_id AND patient_id=NEW.patient_id AND transaction_status='VERIFIED' AND obligation_id IS NULL AND amount>=NEW.amount) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Credit requires unapplied verified payment of same patient';
  END IF;
END$$

CREATE TRIGGER `trg_credit_allocations_bi` BEFORE INSERT ON `credit_allocations`
FOR EACH ROW
BEGIN
IF NEW.obligation_id IS NOT NULL AND NOT EXISTS (SELECT 1 FROM patient_credits c JOIN financial_obligations o ON o.id=NEW.obligation_id JOIN appointments a ON a.id=o.appointment_id AND a.patient_id=c.patient_id WHERE c.id=NEW.credit_id) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Credit obligation patient mismatch';
  END IF;
  IF NEW.refund_id IS NOT NULL AND NOT EXISTS (SELECT 1 FROM patient_credits c JOIN refunds r ON r.payment_id=c.source_payment_id WHERE c.id=NEW.credit_id AND r.id=NEW.refund_id) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Credit refund source mismatch';
  END IF;
  IF NEW.obligation_id IS NOT NULL AND NEW.amount
    + (SELECT COALESCE(SUM(amount),0) FROM credit_allocations WHERE credit_id=NEW.credit_id AND obligation_id IS NOT NULL)
    + (SELECT COALESCE(SUM(r.amount),0) FROM refunds r JOIN patient_credits c ON c.source_payment_id=r.payment_id WHERE c.id=NEW.credit_id AND r.refund_status IN ('APPROVED','REFUNDED'))
    > (SELECT p.amount FROM payments p JOIN patient_credits c ON c.source_payment_id=p.id WHERE c.id=NEW.credit_id) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Credit and refunds exceed source payment';
  END IF;
  IF NEW.refund_id IS NOT NULL AND (NOT EXISTS (SELECT 1 FROM refunds WHERE id=NEW.refund_id AND refund_status IN ('APPROVED','REFUNDED') AND amount=NEW.amount) OR EXISTS (SELECT 1 FROM credit_allocations WHERE refund_id=NEW.refund_id)) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Credit refund must match one approved refund';
  END IF;
  UPDATE patient_credits SET remaining_amount=remaining_amount-NEW.amount WHERE id=NEW.credit_id AND remaining_amount>=NEW.amount;
  IF ROW_COUNT()=0 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Insufficient credit balance'; END IF;
END$$

CREATE TRIGGER `trg_credit_allocations_bu` BEFORE UPDATE ON `credit_allocations`
FOR EACH ROW
BEGIN
SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Append-only record: update or delete prohibited';
END$$

CREATE TRIGGER `trg_credit_allocations_bd` BEFORE DELETE ON `credit_allocations`
FOR EACH ROW
BEGIN
SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Append-only record: update or delete prohibited';
END$$

CREATE TRIGGER `trg_financial_entries_bu` BEFORE UPDATE ON `financial_entries`
FOR EACH ROW
BEGIN
SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Append-only record: update or delete prohibited';
END$$

CREATE TRIGGER `trg_financial_entries_bd` BEFORE DELETE ON `financial_entries`
FOR EACH ROW
BEGIN
SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Append-only record: update or delete prohibited';
END$$

CREATE TRIGGER `trg_audit_logs_bu` BEFORE UPDATE ON `audit_logs`
FOR EACH ROW
BEGIN
SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Append-only record: update or delete prohibited';
END$$

CREATE TRIGGER `trg_audit_logs_bd` BEFORE DELETE ON `audit_logs`
FOR EACH ROW
BEGIN
SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Append-only record: update or delete prohibited';
END$$

CREATE TRIGGER `trg_financial_entries_bi` BEFORE INSERT ON `financial_entries`
FOR EACH ROW
BEGIN
IF NEW.payment_id IS NOT NULL AND NOT EXISTS (SELECT 1 FROM payments WHERE id=NEW.payment_id AND transaction_status='VERIFIED' AND amount=NEW.amount AND (cash_session_id<=>NEW.cash_session_id) AND NEW.direction='IN') THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Financial entry must match verified payment';
  END IF;
  IF NEW.refund_id IS NOT NULL AND NOT EXISTS (SELECT 1 FROM refunds WHERE id=NEW.refund_id AND refund_status='REFUNDED' AND amount=NEW.amount AND (cash_session_id<=>NEW.cash_session_id) AND NEW.direction='OUT') THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Financial entry must match completed refund';
  END IF;
  IF NEW.cash_session_id IS NOT NULL AND NOT EXISTS (SELECT 1 FROM cash_sessions WHERE id=NEW.cash_session_id AND status='OPEN' AND closed_at IS NULL) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Ledger cash session must be open';
  END IF;
  IF NEW.payment_id IS NOT NULL AND EXISTS (SELECT 1 FROM financial_entries WHERE payment_id=NEW.payment_id) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Payment already posted';
  END IF;
  IF NEW.refund_id IS NOT NULL AND EXISTS (SELECT 1 FROM financial_entries WHERE refund_id=NEW.refund_id) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Refund already posted';
  END IF;
END$$

CREATE TRIGGER `trg_attendance_records_bi` BEFORE INSERT ON `attendance_records`
FOR EACH ROW
BEGIN
IF NEW.attendance_status='CHECKED_IN' AND NOT EXISTS (SELECT 1 FROM appointments WHERE id=NEW.appointment_id AND appointment_status IN ('CONFIRMED','COMPLETED')) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Check-in requires confirmed appointment';
  END IF;
END$$

CREATE TRIGGER `trg_attendance_records_bu` BEFORE UPDATE ON `attendance_records`
FOR EACH ROW
BEGIN
IF OLD.checked_in_at IS NOT NULL AND (NOT (NEW.checked_in_at<=>OLD.checked_in_at) OR NEW.appointment_id<>OLD.appointment_id) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Check-in cannot be duplicated or changed';
  END IF;
  IF NEW.attendance_status='CHECKED_IN' AND NOT EXISTS (SELECT 1 FROM appointments WHERE id=NEW.appointment_id AND appointment_status IN ('CONFIRMED','COMPLETED')) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Check-in requires confirmed appointment';
  END IF;
END$$

CREATE TRIGGER `trg_queue_entries_bi` BEFORE INSERT ON `queue_entries`
FOR EACH ROW
BEGIN
IF NOT EXISTS (SELECT 1 FROM attendance_records ar JOIN appointments a ON a.id=ar.appointment_id JOIN queues q ON q.shift_id=a.shift_id WHERE ar.id=NEW.attendance_id AND q.id=NEW.queue_id AND ar.checked_in_at IS NOT NULL) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Queue requires matching checked-in appointment';
  END IF;
  IF NEW.queue_status IN ('READY','CALLED','IN_SERVICE') AND NOT EXISTS (SELECT 1 FROM attendance_records WHERE id=NEW.attendance_id AND readiness_status='READY') THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Active call requires ready patient';
  END IF;
END$$

CREATE TRIGGER `trg_queue_entries_bu` BEFORE UPDATE ON `queue_entries`
FOR EACH ROW
BEGIN
IF NOT EXISTS (SELECT 1 FROM attendance_records ar JOIN appointments a ON a.id=ar.appointment_id JOIN queues q ON q.shift_id=a.shift_id WHERE ar.id=NEW.attendance_id AND q.id=NEW.queue_id AND ar.checked_in_at IS NOT NULL) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Queue requires matching checked-in appointment';
  END IF;
  IF NEW.queue_status IN ('READY','CALLED','IN_SERVICE') AND NOT EXISTS (SELECT 1 FROM attendance_records WHERE id=NEW.attendance_id AND readiness_status='READY') THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Active call requires ready patient';
  END IF;
END$$

CREATE TRIGGER `trg_visits_bi` BEFORE INSERT ON `visits`
FOR EACH ROW
BEGIN
IF NEW.parent_visit_id IS NOT NULL AND NOT EXISTS (SELECT 1 FROM visits v JOIN appointments a1 ON a1.id=v.appointment_id JOIN appointments a2 ON a2.patient_id=a1.patient_id WHERE v.id=NEW.parent_visit_id AND a2.id=NEW.appointment_id) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Follow-up visit patient mismatch';
  END IF;
END$$

CREATE TRIGGER `trg_visits_bu` BEFORE UPDATE ON `visits`
FOR EACH ROW
BEGIN
IF NEW.parent_visit_id IS NOT NULL AND NOT EXISTS (SELECT 1 FROM visits v JOIN appointments a1 ON a1.id=v.appointment_id JOIN appointments a2 ON a2.patient_id=a1.patient_id WHERE v.id=NEW.parent_visit_id AND a2.id=NEW.appointment_id) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Follow-up visit patient mismatch';
  END IF;
END$$

CREATE TRIGGER `trg_policy_versions_bi` BEFORE INSERT ON `policy_versions`
FOR EACH ROW
BEGIN
IF EXISTS (SELECT 1 FROM policy_versions WHERE policy_id=NEW.policy_id AND scope_type=NEW.scope_type AND (scope_id<=>NEW.scope_id) AND (NEW.effective_to IS NULL OR effective_from<NEW.effective_to) AND (effective_to IS NULL OR effective_to>NEW.effective_from) ) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Policy effective periods overlap';
  END IF;
END$$

CREATE TRIGGER `trg_policy_versions_bu` BEFORE UPDATE ON `policy_versions`
FOR EACH ROW
BEGIN
IF EXISTS (SELECT 1 FROM appointments WHERE policy_version_id=OLD.id) AND (NEW.policy_id<>OLD.policy_id OR NEW.version_number<>OLD.version_number OR NOT (NEW.configuration<=>OLD.configuration) OR NEW.scope_type<>OLD.scope_type OR NOT (NEW.scope_id<=>OLD.scope_id) OR NEW.effective_from<>OLD.effective_from OR NEW.approved_by<>OLD.approved_by) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Referenced policy version is immutable';
  END IF;
  IF EXISTS (SELECT 1 FROM policy_versions WHERE policy_id=NEW.policy_id AND scope_type=NEW.scope_type AND (scope_id<=>NEW.scope_id) AND (NEW.effective_to IS NULL OR effective_from<NEW.effective_to) AND (effective_to IS NULL OR effective_to>NEW.effective_from) AND id <> OLD.id) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Policy effective periods overlap';
  END IF;
END$$

DELIMITER ;

ALTER TABLE credit_allocations ADD UNIQUE KEY uq_credit_refund (refund_id);
ALTER TABLE financial_entries ADD UNIQUE KEY uq_ledger_payment (payment_id), ADD UNIQUE KEY uq_ledger_refund (refund_id), ADD UNIQUE KEY uq_ledger_credit (credit_allocation_id);


-- MOD-12: Reporting views. Group by the UTC date unless using appointment_date (local business day).

CREATE VIEW `v_daily_appointments` AS
SELECT appointment_date, shift_id, appointment_status, COUNT(*) AS appointment_count
FROM appointments GROUP BY appointment_date, shift_id, appointment_status;

CREATE VIEW `v_daily_financial_entries` AS
SELECT DATE(recorded_at) AS `utc_date`, entry_type, direction, SUM(amount) AS total_amount, COUNT(*) AS entry_count
FROM financial_entries GROUP BY DATE(recorded_at), entry_type, direction;

CREATE VIEW `v_daily_refunds` AS
SELECT DATE(refunded_at) AS `utc_date`, COUNT(*) AS refund_count, SUM(amount) AS total_refunded
FROM refunds WHERE refund_status='REFUNDED' GROUP BY DATE(refunded_at);

CREATE VIEW `v_waiting_times` AS
SELECT q.shift_id, a.id AS appointment_id, ar.checked_in_at, qe.joined_at, qe.called_at,
TIMESTAMPDIFF(MINUTE, ar.checked_in_at, qe.called_at) AS wait_minutes
FROM queue_entries qe JOIN queues q ON q.id=qe.queue_id
JOIN attendance_records ar ON ar.id=qe.attendance_id JOIN appointments a ON a.id=ar.appointment_id;

CREATE VIEW `v_doctor_operations` AS
SELECT s.id AS shift_id,s.doctor_id,s.shift_date,COUNT(v.id) AS visit_count,
SUM(CASE WHEN v.completed_at IS NOT NULL THEN 1 ELSE 0 END) AS completed_count
FROM shifts s LEFT JOIN appointments a ON a.shift_id=s.id LEFT JOIN visits v ON v.appointment_id=a.id
GROUP BY s.id,s.doctor_id,s.shift_date;

CREATE VIEW `v_capacity_utilization` AS
SELECT p.id AS pool_id,p.shift_id,p.total_capacity,
SUM(CASE WHEN a.allocation_status IN ('HELD','PENDING_VERIFICATION','CONFIRMED','CONSUMED') THEN 1 ELSE 0 END) AS used_capacity,
CAST(p.total_capacity AS SIGNED)-SUM(CASE WHEN a.allocation_status IN ('HELD','PENDING_VERIFICATION','CONFIRMED','CONSUMED') THEN 1 ELSE 0 END) AS available_capacity
FROM capacity_pools p LEFT JOIN capacity_allocations a ON a.pool_id=p.id GROUP BY p.id,p.shift_id,p.total_capacity;

CREATE VIEW `v_cash_session_balances` AS
SELECT s.id AS cash_session_id,s.drawer_id,s.opening_balance,s.counted_balance,s.status,
s.opening_balance+COALESCE(SUM(CASE WHEN e.direction='IN' THEN e.amount WHEN e.direction='OUT' THEN -e.amount ELSE 0 END),0) AS expected_balance,
s.counted_balance-(s.opening_balance+COALESCE(SUM(CASE WHEN e.direction='IN' THEN e.amount WHEN e.direction='OUT' THEN -e.amount ELSE 0 END),0)) AS balance_difference
FROM cash_sessions s LEFT JOIN financial_entries e ON e.cash_session_id=s.id
GROUP BY s.id,s.drawer_id,s.opening_balance,s.counted_balance,s.status;


-- Post-import checks

SELECT 'BASE TABLES' AS object_type, COUNT(*) AS total FROM information_schema.tables WHERE table_schema=DATABASE() AND table_type='BASE TABLE'
UNION ALL SELECT 'VIEWS',COUNT(*) FROM information_schema.views WHERE table_schema=DATABASE()
UNION ALL SELECT 'TRIGGERS',COUNT(*) FROM information_schema.triggers WHERE trigger_schema=DATABASE()
UNION ALL SELECT 'FOREIGN KEYS',COUNT(*) FROM information_schema.referential_constraints WHERE constraint_schema=DATABASE();
