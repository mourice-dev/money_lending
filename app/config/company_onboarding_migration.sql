-- Run against an existing money_lending_db to enable company registration, public lender discovery,
-- and company-managed loan offers. CREATE TABLE IF NOT EXISTS alone does not upgrade an older
-- companies table, so the ALTER below is required even when companies already exists.
CREATE TABLE IF NOT EXISTS `companies` (
  `company_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `company_name` varchar(160) NOT NULL,
  `owner_user_id` int(10) UNSIGNED NOT NULL,
  `approval_status` enum('PENDING','APPROVED','REJECTED') NOT NULL DEFAULT 'PENDING',
  `reviewed_by` int(10) UNSIGNED DEFAULT NULL,
  `reviewed_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`company_id`),
  UNIQUE KEY `uq_company_owner` (`owner_user_id`),
  KEY `idx_company_approval` (`approval_status`),
  CONSTRAINT `fk_company_owner` FOREIGN KEY (`owner_user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_company_reviewer` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE companies
  ADD COLUMN IF NOT EXISTS registration_number varchar(60) DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS contact_email varchar(190) DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS contact_phone varchar(30) DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS physical_address varchar(255) DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS website varchar(190) DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS description text DEFAULT NULL;

-- registration_number is required by company registration and the borrower lender directory.
-- This explicit statement also repairs databases where the earlier partial migration stopped.
ALTER TABLE companies
  ADD COLUMN IF NOT EXISTS registration_number varchar(60) DEFAULT NULL;

ALTER TABLE loan_products
  ADD COLUMN IF NOT EXISTS company_id int(10) UNSIGNED DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS minimum_monthly_income_rwf decimal(14,2) NOT NULL DEFAULT 0,
  ADD COLUMN IF NOT EXISTS max_installment_income_pct decimal(5,2) NOT NULL DEFAULT 40.00,
  ADD COLUMN IF NOT EXISTS eligibility_criteria text DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS required_documents text DEFAULT NULL;
