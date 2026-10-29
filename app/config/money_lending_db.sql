-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Oct 15, 2026 at 10:56 AM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.0.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `money_lending_db`
--


-- --------------------------------------------------------

--
-- Table structure for table `audit_logs`
--

CREATE TABLE `audit_logs` (
  `audit_id` bigint(20) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED DEFAULT NULL,
  `action_performed` varchar(80) NOT NULL,
  `entity_table` varchar(64) DEFAULT NULL,
  `entity_id` int(10) UNSIGNED DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `details` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `collaterals`
--

CREATE TABLE `collaterals` (
  `collateral_id` int(10) UNSIGNED NOT NULL,
  `application_id` int(10) UNSIGNED NOT NULL,
  `collateral_type` varchar(80) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `estimated_value_rwf` decimal(14,2) NOT NULL,
  `ownership_document` varchar(255) DEFAULT NULL,
  `is_verified` tinyint(1) NOT NULL DEFAULT 0,
  `verified_by` int(10) UNSIGNED DEFAULT NULL,
  `verified_at` datetime DEFAULT NULL
) ;

-- --------------------------------------------------------

--
-- Table structure for table `customers`
--

CREATE TABLE `customers` (
  `customer_id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED DEFAULT NULL,
  `national_id_number` char(16) NOT NULL,
  `full_name` varchar(120) NOT NULL,
  `phone_number` varchar(20) NOT NULL,
  `email` varchar(190) DEFAULT NULL,
  `physical_address` varchar(255) NOT NULL,
  `monthly_income_rwf` decimal(14,2) NOT NULL,
  `kyc_status` enum('PENDING','VERIFIED','REJECTED') NOT NULL DEFAULT 'PENDING',
  `registered_by` int(10) UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ;

-- --------------------------------------------------------

--
-- Table structure for table `customer_documents`
--

CREATE TABLE `customer_documents` (
  `document_id` int(10) UNSIGNED NOT NULL,
  `customer_id` int(10) UNSIGNED NOT NULL,
  `document_type` enum('NATIONAL_ID','PROOF_OF_INCOME','OTHER') NOT NULL,
  `file_path` varchar(255) NOT NULL,
  `mime_type` enum('application/pdf','image/jpeg','image/png') NOT NULL,
  `file_size_bytes` int(10) UNSIGNED NOT NULL,
  `uploaded_by` int(10) UNSIGNED DEFAULT NULL,
  `uploaded_at` datetime NOT NULL DEFAULT current_timestamp()
) ;

-- --------------------------------------------------------

--
-- Table structure for table `disbursements`
--

CREATE TABLE `disbursements` (
  `disbursement_id` int(10) UNSIGNED NOT NULL,
  `loan_id` int(10) UNSIGNED NOT NULL,
  `amount_rwf` decimal(14,2) NOT NULL,
  `disbursement_date` date NOT NULL,
  `payment_method` enum('CASH','BANK_TRANSFER','MOBILE_MONEY') NOT NULL,
  `external_reference` varchar(80) NOT NULL,
  `disbursed_by` int(10) UNSIGNED NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ;

-- --------------------------------------------------------

--
-- Table structure for table `loans`
--

CREATE TABLE `loans` (
  `loan_id` int(10) UNSIGNED NOT NULL,
  `application_id` int(10) UNSIGNED NOT NULL,
  `customer_id` int(10) UNSIGNED NOT NULL,
  `principal_amount_rwf` decimal(14,2) NOT NULL,
  `interest_rate_pct` decimal(5,2) NOT NULL,
  `interest_amount_rwf` decimal(14,2) NOT NULL,
  `total_payable_rwf` decimal(14,2) NOT NULL,
  `outstanding_balance_rwf` decimal(14,2) NOT NULL,
  `term_months` tinyint(3) UNSIGNED NOT NULL,
  `status` enum('APPROVED','DISBURSED','ACTIVE','OVERDUE','COMPLETED','DEFAULTED','WRITTEN_OFF') NOT NULL DEFAULT 'APPROVED',
  `disbursement_date` date DEFAULT NULL,
  `maturity_date` date DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ;

-- --------------------------------------------------------

--
-- Table structure for table `loan_applications`
--

CREATE TABLE `loan_applications` (
  `application_id` int(10) UNSIGNED NOT NULL,
  `customer_id` int(10) UNSIGNED NOT NULL,
  `product_id` smallint(5) UNSIGNED NOT NULL,
  `amount_requested_rwf` decimal(14,2) NOT NULL,
  `term_months` tinyint(3) UNSIGNED NOT NULL,
  `purpose` varchar(255) DEFAULT NULL,
  `status` enum('SUBMITTED','UNDER_REVIEW','APPROVED','REJECTED','CANCELLED') NOT NULL DEFAULT 'SUBMITTED',
  `submitted_by` int(10) UNSIGNED DEFAULT NULL,
  `submission_date` datetime NOT NULL DEFAULT current_timestamp(),
  `reviewed_by` int(10) UNSIGNED DEFAULT NULL,
  `decision_date` datetime DEFAULT NULL,
  `approved_amount_rwf` decimal(14,2) DEFAULT NULL,
  `manager_notes` text DEFAULT NULL,
  `rejection_reason` text DEFAULT NULL
) ;

-- --------------------------------------------------------

--
-- Table structure for table `loan_products`
--

CREATE TABLE `loan_products` (
  `product_id` smallint(5) UNSIGNED NOT NULL,
  `company_id` int(10) UNSIGNED DEFAULT NULL,
  `minimum_monthly_income_rwf` decimal(14,2) NOT NULL DEFAULT 0.00,
  `max_installment_income_pct` decimal(5,2) NOT NULL DEFAULT 40.00,
  `eligibility_criteria` text DEFAULT NULL,
  `required_documents` text DEFAULT NULL,
  `product_name` varchar(80) NOT NULL,
  `description` text DEFAULT NULL,
  `min_amount_rwf` decimal(14,2) NOT NULL,
  `max_amount_rwf` decimal(14,2) NOT NULL,
  `interest_rate_pct` decimal(5,2) NOT NULL,
  `penalty_rate_pct` decimal(5,2) NOT NULL DEFAULT 0.00,
  `default_term_months` tinyint(3) UNSIGNED NOT NULL,
  `max_term_months` tinyint(3) UNSIGNED NOT NULL,
  `requires_collateral` tinyint(1) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ;

--
-- Dumping data for table `loan_products`
--

INSERT INTO `loan_products` (`product_id`, `product_name`, `description`, `min_amount_rwf`, `max_amount_rwf`, `interest_rate_pct`, `penalty_rate_pct`, `default_term_months`, `max_term_months`, `requires_collateral`, `is_active`, `created_at`) VALUES
(1, 'Business Loan', 'Working capital for registered small traders.', 100000.00, 5000000.00, 15.00, 2.00, 6, 24, 1, 1, '2026-09-23 14:39:59'),
(2, 'Salary Advance', 'Short-term advance against verified monthly income.', 50000.00, 500000.00, 10.00, 2.00, 3, 6, 0, 1, '2026-09-23 14:39:59'),
(3, 'Agriculture Loan', 'Seasonal input financing, repaid after harvest.', 200000.00, 3000000.00, 12.00, 1.50, 12, 18, 1, 1, '2026-09-23 14:39:59');

-- --------------------------------------------------------

--
-- Table structure for table `loan_status_history`
--

CREATE TABLE `loan_status_history` (
  `history_id` int(10) UNSIGNED NOT NULL,
  `loan_id` int(10) UNSIGNED NOT NULL,
  `old_status` varchar(20) DEFAULT NULL,
  `new_status` varchar(20) NOT NULL,
  `changed_by` int(10) UNSIGNED DEFAULT NULL,
  `reason` varchar(255) DEFAULT NULL,
  `changed_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `payments`
--

CREATE TABLE `payments` (
  `payment_id` int(10) UNSIGNED NOT NULL,
  `receipt_number` varchar(30) NOT NULL,
  `loan_id` int(10) UNSIGNED NOT NULL,
  `amount_paid_rwf` decimal(14,2) NOT NULL,
  `payment_date` date NOT NULL,
  `payment_method` enum('CASH','BANK_TRANSFER','MOBILE_MONEY') NOT NULL,
  `reference_code` varchar(80) DEFAULT NULL,
  `balance_after_rwf` decimal(14,2) NOT NULL,
  `received_by_user_id` int(10) UNSIGNED NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ;

-- --------------------------------------------------------

--
-- Table structure for table `payment_allocations`
--

CREATE TABLE `payment_allocations` (
  `allocation_id` int(10) UNSIGNED NOT NULL,
  `payment_id` int(10) UNSIGNED NOT NULL,
  `schedule_id` int(10) UNSIGNED DEFAULT NULL,
  `allocated_to` enum('PENALTY','INTEREST','PRINCIPAL') NOT NULL,
  `amount_rwf` decimal(14,2) NOT NULL
) ;

-- --------------------------------------------------------

--
-- Table structure for table `penalties`
--

CREATE TABLE `penalties` (
  `penalty_id` int(10) UNSIGNED NOT NULL,
  `loan_id` int(10) UNSIGNED NOT NULL,
  `schedule_id` int(10) UNSIGNED DEFAULT NULL,
  `amount_rwf` decimal(14,2) NOT NULL,
  `days_overdue` smallint(5) UNSIGNED NOT NULL DEFAULT 0,
  `reason` varchar(255) DEFAULT NULL,
  `status` enum('UNPAID','PARTIALLY_PAID','PAID','WAIVED') NOT NULL DEFAULT 'UNPAID',
  `accrued_on` date NOT NULL,
  `waived_by` int(10) UNSIGNED DEFAULT NULL
) ;

-- --------------------------------------------------------

--
-- Table structure for table `recovery_logs`
--

CREATE TABLE `recovery_logs` (
  `log_id` int(10) UNSIGNED NOT NULL,
  `loan_id` int(10) UNSIGNED NOT NULL,
  `officer_user_id` int(10) UNSIGNED NOT NULL,
  `contact_type` enum('PHONE_CALL','PHYSICAL_VISIT','SMS','WARNING_LETTER') NOT NULL,
  `summary_notes` text NOT NULL,
  `promised_payment_date` date DEFAULT NULL,
  `next_followup_date` date DEFAULT NULL,
  `logged_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `repayment_schedules`
--

CREATE TABLE `repayment_schedules` (
  `schedule_id` int(10) UNSIGNED NOT NULL,
  `loan_id` int(10) UNSIGNED NOT NULL,
  `installment_number` tinyint(3) UNSIGNED NOT NULL,
  `due_date` date NOT NULL,
  `principal_due_rwf` decimal(14,2) NOT NULL,
  `interest_due_rwf` decimal(14,2) NOT NULL,
  `penalty_due_rwf` decimal(14,2) NOT NULL DEFAULT 0.00,
  `amount_paid_rwf` decimal(14,2) NOT NULL DEFAULT 0.00,
  `status` enum('PENDING','PARTIALLY_PAID','PAID','OVERDUE') NOT NULL DEFAULT 'PENDING'
) ;

-- --------------------------------------------------------

--
-- Table structure for table `roles`
--

CREATE TABLE `roles` (
  `role_id` tinyint(3) UNSIGNED NOT NULL,
  `role_name` varchar(30) NOT NULL,
  `description` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `roles`
--

INSERT INTO `roles` (`role_id`, `role_name`, `description`) VALUES
(1, 'SUPER_ADMIN', 'Full system access; manages user accounts and reads audit logs.'),
(2, 'MANAGER', 'Reviews and approves or rejects loan applications; reads reports.'),
(3, 'ACCOUNTANT', 'Records disbursements and posts repayments.'),
(4, 'RECOVERY_OFFICER', 'Works the overdue queue and logs borrower contact.'),
(5, 'CUSTOMER', 'Borrower; views own profile, applications, schedule and receipts.');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `user_id` int(10) UNSIGNED NOT NULL,
  `role_id` tinyint(3) UNSIGNED NOT NULL,
  `full_name` varchar(120) NOT NULL,
  `email` varchar(190) NOT NULL,
  `phone_number` varchar(20) DEFAULT NULL,
  `password_hash` varchar(255) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `failed_attempts` tinyint(3) UNSIGNED NOT NULL DEFAULT 0,
  `locked_until` datetime DEFAULT NULL,
  `last_login_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Company onboarding and approval workflow
CREATE TABLE IF NOT EXISTS `companies` (
  `company_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `company_name` varchar(160) NOT NULL,
  `registration_number` varchar(60) DEFAULT NULL,
  `contact_email` varchar(190) DEFAULT NULL,
  `contact_phone` varchar(30) DEFAULT NULL,
  `physical_address` varchar(255) DEFAULT NULL,
  `website` varchar(190) DEFAULT NULL,
  `description` text DEFAULT NULL,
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

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`user_id`, `role_id`, `full_name`, `email`, `phone_number`, `password_hash`, `is_active`, `failed_attempts`, `locked_until`, `last_login_at`, `created_at`, `updated_at`) VALUES
(1, 1, 'Michael Anderson', 'michael@example.com', '0781234567', 'password123', 1, 0, NULL, NULL, '2026-09-23 15:21:15', '2026-09-23 15:21:15'),
(2, 2, 'Olivia Martinez', 'olivia@example.com', '0729876543', 'mypassword', 1, 0, NULL, NULL, '2026-09-23 15:21:15', '2026-09-23 15:21:15');

-- --------------------------------------------------------

--
-- Stand-in structure for view `v_daily_collections`
-- (See below for the actual view)
--
CREATE TABLE `v_daily_collections` (
`payment_date` date
,`payment_method` enum('CASH','BANK_TRANSFER','MOBILE_MONEY')
,`transaction_count` bigint(21)
,`total_collected_rwf` decimal(36,2)
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `v_portfolio_aging`
-- (See below for the actual view)
--
CREATE TABLE `v_portfolio_aging` (
`loan_id` int(10) unsigned
,`customer_id` int(10) unsigned
,`full_name` varchar(120)
,`outstanding_balance_rwf` decimal(14,2)
,`status` enum('APPROVED','DISBURSED','ACTIVE','OVERDUE','COMPLETED','DEFAULTED','WRITTEN_OFF')
,`days_past_due` bigint(7)
,`aging_bucket` varchar(10)
);

-- --------------------------------------------------------

--
-- Structure for view `v_daily_collections`
--
DROP TABLE IF EXISTS `v_daily_collections`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_daily_collections`  AS SELECT `p`.`payment_date` AS `payment_date`, `p`.`payment_method` AS `payment_method`, count(0) AS `transaction_count`, sum(`p`.`amount_paid_rwf`) AS `total_collected_rwf` FROM `payments` AS `p` GROUP BY `p`.`payment_date`, `p`.`payment_method` ;

-- --------------------------------------------------------

--
-- Structure for view `v_portfolio_aging`
--
DROP TABLE IF EXISTS `v_portfolio_aging`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_portfolio_aging`  AS SELECT `l`.`loan_id` AS `loan_id`, `c`.`customer_id` AS `customer_id`, `c`.`full_name` AS `full_name`, `l`.`outstanding_balance_rwf` AS `outstanding_balance_rwf`, `l`.`status` AS `status`, coalesce(max(to_days(curdate()) - to_days(`s`.`due_date`)),0) AS `days_past_due`, CASE WHEN coalesce(max(to_days(curdate()) - to_days(`s`.`due_date`)),0) <= 0 THEN 'Current' WHEN max(to_days(curdate()) - to_days(`s`.`due_date`)) <= 30 THEN '1-30 days' WHEN max(to_days(curdate()) - to_days(`s`.`due_date`)) <= 60 THEN '31-60 days' WHEN max(to_days(curdate()) - to_days(`s`.`due_date`)) <= 90 THEN '61-90 days' ELSE '90+ days' END AS `aging_bucket` FROM ((`loans` `l` join `customers` `c` on(`c`.`customer_id` = `l`.`customer_id`)) left join `repayment_schedules` `s` on(`s`.`loan_id` = `l`.`loan_id` and `s`.`status` in ('PENDING','PARTIALLY_PAID','OVERDUE'))) WHERE `l`.`status` in ('ACTIVE','OVERDUE','DISBURSED') GROUP BY `l`.`loan_id`, `c`.`customer_id`, `c`.`full_name`, `l`.`outstanding_balance_rwf`, `l`.`status` ;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `audit_logs`
--
ALTER TABLE `audit_logs`
  ADD PRIMARY KEY (`audit_id`),
  ADD KEY `idx_audit_user` (`user_id`),
  ADD KEY `idx_audit_action_time` (`action_performed`,`created_at`);

--
-- Indexes for table `collaterals`
--
ALTER TABLE `collaterals`
  ADD PRIMARY KEY (`collateral_id`),
  ADD KEY `idx_collateral_app` (`application_id`),
  ADD KEY `fk_collateral_verifier` (`verified_by`);

--
-- Indexes for table `customers`
--
ALTER TABLE `customers`
  ADD PRIMARY KEY (`customer_id`),
  ADD UNIQUE KEY `uq_customers_nid` (`national_id_number`),
  ADD UNIQUE KEY `uq_customers_user` (`user_id`),
  ADD KEY `idx_customers_name` (`full_name`),
  ADD KEY `idx_customers_phone` (`phone_number`),
  ADD KEY `fk_customers_registered_by` (`registered_by`);

--
-- Indexes for table `customer_documents`
--
ALTER TABLE `customer_documents`
  ADD PRIMARY KEY (`document_id`),
  ADD KEY `idx_doc_customer` (`customer_id`),
  ADD KEY `fk_doc_uploaded_by` (`uploaded_by`);

--
-- Indexes for table `disbursements`
--
ALTER TABLE `disbursements`
  ADD PRIMARY KEY (`disbursement_id`),
  ADD UNIQUE KEY `uq_disb_loan` (`loan_id`),
  ADD UNIQUE KEY `uq_disb_reference` (`external_reference`),
  ADD KEY `idx_disb_user` (`disbursed_by`);

--
-- Indexes for table `loans`
--
ALTER TABLE `loans`
  ADD PRIMARY KEY (`loan_id`),
  ADD UNIQUE KEY `uq_loan_application` (`application_id`),
  ADD KEY `idx_loan_customer` (`customer_id`),
  ADD KEY `idx_loan_status` (`status`);

--
-- Indexes for table `loan_applications`
--
ALTER TABLE `loan_applications`
  ADD PRIMARY KEY (`application_id`),
  ADD KEY `idx_app_customer` (`customer_id`),
  ADD KEY `idx_app_product` (`product_id`),
  ADD KEY `idx_app_status` (`status`),
  ADD KEY `idx_app_reviewer` (`reviewed_by`),
  ADD KEY `fk_app_submitted_by` (`submitted_by`);

--
-- Indexes for table `loan_products`
--
ALTER TABLE `loan_products`
  ADD PRIMARY KEY (`product_id`),
  ADD UNIQUE KEY `uq_product_name` (`product_name`);

--
-- Indexes for table `loan_status_history`
--
ALTER TABLE `loan_status_history`
  ADD PRIMARY KEY (`history_id`),
  ADD KEY `idx_status_hist_loan` (`loan_id`),
  ADD KEY `fk_status_hist_user` (`changed_by`);

--
-- Indexes for table `payments`
--
ALTER TABLE `payments`
  ADD PRIMARY KEY (`payment_id`),
  ADD UNIQUE KEY `uq_receipt_number` (`receipt_number`),
  ADD KEY `idx_payment_loan` (`loan_id`),
  ADD KEY `idx_payment_date_method` (`payment_date`,`payment_method`),
  ADD KEY `fk_payment_user` (`received_by_user_id`);

--
-- Indexes for table `payment_allocations`
--
ALTER TABLE `payment_allocations`
  ADD PRIMARY KEY (`allocation_id`),
  ADD KEY `idx_alloc_payment` (`payment_id`),
  ADD KEY `idx_alloc_schedule` (`schedule_id`);

--
-- Indexes for table `penalties`
--
ALTER TABLE `penalties`
  ADD PRIMARY KEY (`penalty_id`),
  ADD KEY `idx_penalty_loan` (`loan_id`),
  ADD KEY `idx_penalty_status` (`status`),
  ADD KEY `fk_penalty_schedule` (`schedule_id`),
  ADD KEY `fk_penalty_waiver` (`waived_by`);

--
-- Indexes for table `recovery_logs`
--
ALTER TABLE `recovery_logs`
  ADD PRIMARY KEY (`log_id`),
  ADD KEY `idx_recovery_loan` (`loan_id`),
  ADD KEY `idx_recovery_followup` (`next_followup_date`),
  ADD KEY `fk_recovery_officer` (`officer_user_id`);

--
-- Indexes for table `repayment_schedules`
--
ALTER TABLE `repayment_schedules`
  ADD PRIMARY KEY (`schedule_id`),
  ADD UNIQUE KEY `uq_loan_installment` (`loan_id`,`installment_number`),
  ADD KEY `idx_schedule_due` (`due_date`,`status`);

--
-- Indexes for table `roles`
--
ALTER TABLE `roles`
  ADD PRIMARY KEY (`role_id`),
  ADD UNIQUE KEY `uq_role_name` (`role_name`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `uq_users_email` (`email`),
  ADD KEY `idx_users_role` (`role_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `audit_logs`
--
ALTER TABLE `audit_logs`
  MODIFY `audit_id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `collaterals`
--
ALTER TABLE `collaterals`
  MODIFY `collateral_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `customers`
--
ALTER TABLE `customers`
  MODIFY `customer_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `customer_documents`
--
ALTER TABLE `customer_documents`
  MODIFY `document_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `disbursements`
--
ALTER TABLE `disbursements`
  MODIFY `disbursement_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `loans`
--
ALTER TABLE `loans`
  MODIFY `loan_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `loan_applications`
--
ALTER TABLE `loan_applications`
  MODIFY `application_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `loan_products`
--
ALTER TABLE `loan_products`
  MODIFY `product_id` smallint(5) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `loan_status_history`
--
ALTER TABLE `loan_status_history`
  MODIFY `history_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `payments`
--
ALTER TABLE `payments`
  MODIFY `payment_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `payment_allocations`
--
ALTER TABLE `payment_allocations`
  MODIFY `allocation_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `penalties`
--
ALTER TABLE `penalties`
  MODIFY `penalty_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `recovery_logs`
--
ALTER TABLE `recovery_logs`
  MODIFY `log_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `repayment_schedules`
--
ALTER TABLE `repayment_schedules`
  MODIFY `schedule_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `roles`
--
ALTER TABLE `roles`
  MODIFY `role_id` tinyint(3) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `user_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `audit_logs`
--
ALTER TABLE `audit_logs`
  ADD CONSTRAINT `fk_audit_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE SET NULL;

--
-- Constraints for table `collaterals`
--
ALTER TABLE `collaterals`
  ADD CONSTRAINT `fk_collateral_app` FOREIGN KEY (`application_id`) REFERENCES `loan_applications` (`application_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_collateral_verifier` FOREIGN KEY (`verified_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL;

--
-- Constraints for table `customers`
--
ALTER TABLE `customers`
  ADD CONSTRAINT `fk_customers_registered_by` FOREIGN KEY (`registered_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_customers_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE SET NULL;

--
-- Constraints for table `customer_documents`
--
ALTER TABLE `customer_documents`
  ADD CONSTRAINT `fk_doc_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`customer_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_doc_uploaded_by` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL;

--
-- Constraints for table `disbursements`
--
ALTER TABLE `disbursements`
  ADD CONSTRAINT `fk_disb_loan` FOREIGN KEY (`loan_id`) REFERENCES `loans` (`loan_id`),
  ADD CONSTRAINT `fk_disb_user` FOREIGN KEY (`disbursed_by`) REFERENCES `users` (`user_id`);

--
-- Constraints for table `loans`
--
ALTER TABLE `loans`
  ADD CONSTRAINT `fk_loan_application` FOREIGN KEY (`application_id`) REFERENCES `loan_applications` (`application_id`),
  ADD CONSTRAINT `fk_loan_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`customer_id`);

--
-- Constraints for table `loan_applications`
--
ALTER TABLE `loan_applications`
  ADD CONSTRAINT `fk_app_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`customer_id`),
  ADD CONSTRAINT `fk_app_product` FOREIGN KEY (`product_id`) REFERENCES `loan_products` (`product_id`),
  ADD CONSTRAINT `fk_app_reviewed_by` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_app_submitted_by` FOREIGN KEY (`submitted_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL;

--
-- Constraints for table `loan_status_history`
--
ALTER TABLE `loan_status_history`
  ADD CONSTRAINT `fk_status_hist_loan` FOREIGN KEY (`loan_id`) REFERENCES `loans` (`loan_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_status_hist_user` FOREIGN KEY (`changed_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL;

--
-- Constraints for table `payments`
--
ALTER TABLE `payments`
  ADD CONSTRAINT `fk_payment_loan` FOREIGN KEY (`loan_id`) REFERENCES `loans` (`loan_id`),
  ADD CONSTRAINT `fk_payment_user` FOREIGN KEY (`received_by_user_id`) REFERENCES `users` (`user_id`);

--
-- Constraints for table `payment_allocations`
--
ALTER TABLE `payment_allocations`
  ADD CONSTRAINT `fk_alloc_payment` FOREIGN KEY (`payment_id`) REFERENCES `payments` (`payment_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_alloc_schedule` FOREIGN KEY (`schedule_id`) REFERENCES `repayment_schedules` (`schedule_id`) ON DELETE SET NULL;

--
-- Constraints for table `penalties`
--
ALTER TABLE `penalties`
  ADD CONSTRAINT `fk_penalty_loan` FOREIGN KEY (`loan_id`) REFERENCES `loans` (`loan_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_penalty_schedule` FOREIGN KEY (`schedule_id`) REFERENCES `repayment_schedules` (`schedule_id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_penalty_waiver` FOREIGN KEY (`waived_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL;

--
-- Constraints for table `recovery_logs`
--
ALTER TABLE `recovery_logs`
  ADD CONSTRAINT `fk_recovery_loan` FOREIGN KEY (`loan_id`) REFERENCES `loans` (`loan_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_recovery_officer` FOREIGN KEY (`officer_user_id`) REFERENCES `users` (`user_id`);

--
-- Constraints for table `repayment_schedules`
--
ALTER TABLE `repayment_schedules`
  ADD CONSTRAINT `fk_schedule_loan` FOREIGN KEY (`loan_id`) REFERENCES `loans` (`loan_id`) ON DELETE CASCADE;

--
-- Constraints for table `users`
--
ALTER TABLE `users`
  ADD CONSTRAINT `fk_users_role` FOREIGN KEY (`role_id`) REFERENCES `roles` (`role_id`) ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
