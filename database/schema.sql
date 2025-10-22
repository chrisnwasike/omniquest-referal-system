-- OmniQuest Referral System Database Schema
-- MySQL 5.7+

-- Users table (authentication and basic profile)
CREATE TABLE IF NOT EXISTS `users` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `email` VARCHAR(255) NOT NULL UNIQUE,
  `password_hash` VARCHAR(255) NOT NULL,
  `name` VARCHAR(255) NOT NULL,
  `role` ENUM('user', 'affiliate', 'admin') DEFAULT 'user',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_email` (`email`),
  INDEX `idx_role` (`role`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Affiliates table (referral program participants)
CREATE TABLE IF NOT EXISTS `affiliates` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT UNSIGNED NOT NULL,
  `referral_code` VARCHAR(20) NOT NULL UNIQUE,
  `wallet_address` VARCHAR(42) NOT NULL,
  `status` ENUM('pending', 'active', 'suspended', 'banned') DEFAULT 'active',
  `total_clicks` INT UNSIGNED DEFAULT 0,
  `total_signups` INT UNSIGNED DEFAULT 0,
  `total_paid_signups` INT UNSIGNED DEFAULT 0,
  `total_earned_usd` DECIMAL(10, 2) DEFAULT 0.00,
  `total_earned_omni` DECIMAL(20, 6) DEFAULT 0.000000,
  `performance_bonus_eligible` BOOLEAN DEFAULT FALSE,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  INDEX `idx_referral_code` (`referral_code`),
  INDEX `idx_wallet_address` (`wallet_address`),
  INDEX `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Accounts table (customer organizations/subscriptions)
CREATE TABLE IF NOT EXISTS `accounts` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT UNSIGNED NOT NULL,
  `referred_by_affiliate_id` INT UNSIGNED NULL,
  `company_name` VARCHAR(255) NULL,
  `plan_type` ENUM('standard', 'premium', 'whitelabel') NOT NULL,
  `status` ENUM('trial', 'active', 'suspended', 'cancelled') DEFAULT 'trial',
  `subscription_start_date` TIMESTAMP NULL,
  `subscription_end_date` TIMESTAMP NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`referred_by_affiliate_id`) REFERENCES `affiliates`(`id`) ON DELETE SET NULL,
  INDEX `idx_referred_by` (`referred_by_affiliate_id`),
  INDEX `idx_plan_type` (`plan_type`),
  INDEX `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Orders table (one-time payments and subscriptions)
CREATE TABLE IF NOT EXISTS `orders` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `account_id` INT UNSIGNED NOT NULL,
  `affiliate_id` INT UNSIGNED NULL,
  `order_type` ENUM('setup', 'recurring') NOT NULL,
  `plan_type` ENUM('standard', 'premium', 'whitelabel') NOT NULL,
  `amount_usd` DECIMAL(10, 2) NOT NULL,
  `payment_status` ENUM('pending', 'processing', 'completed', 'failed', 'refunded') DEFAULT 'pending',
  `payment_provider` VARCHAR(50) DEFAULT 'cryptomus',
  `payment_id` VARCHAR(255) NULL,
  `payment_url` TEXT NULL,
  `commission_usd` DECIMAL(10, 2) DEFAULT 0.00,
  `commission_percentage` DECIMAL(5, 2) DEFAULT 0.00,
  `payout_status` ENUM('pending', 'processing', 'completed', 'failed') DEFAULT 'pending',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`account_id`) REFERENCES `accounts`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`affiliate_id`) REFERENCES `affiliates`(`id`) ON DELETE SET NULL,
  INDEX `idx_payment_status` (`payment_status`),
  INDEX `idx_payment_id` (`payment_id`),
  INDEX `idx_payout_status` (`payout_status`),
  INDEX `idx_affiliate_id` (`affiliate_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Payout rules table (commission percentages by plan)
CREATE TABLE IF NOT EXISTS `payout_rules` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `plan_type` ENUM('standard', 'premium', 'whitelabel') NOT NULL,
  `order_type` ENUM('setup', 'recurring') NOT NULL,
  `base_percentage` DECIMAL(5, 2) NOT NULL,
  `performance_bonus_percentage` DECIMAL(5, 2) DEFAULT 0.00,
  `recurring_months_limit` INT DEFAULT 6,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY `idx_plan_order_type` (`plan_type`, `order_type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert default payout rules
INSERT INTO `payout_rules` (`plan_type`, `order_type`, `base_percentage`, `performance_bonus_percentage`, `recurring_months_limit`) VALUES
('standard', 'setup', 20.00, 5.00, 6),
('standard', 'recurring', 10.00, 5.00, 6),
('premium', 'setup', 20.00, 5.00, 6),
('premium', 'recurring', 15.00, 5.00, 6),
('whitelabel', 'setup', 25.00, 5.00, 6),
('whitelabel', 'recurring', 15.00, 5.00, 6);

-- Payouts table (token minting transactions)
CREATE TABLE IF NOT EXISTS `payouts` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `order_id` INT UNSIGNED NOT NULL,
  `affiliate_id` INT UNSIGNED NOT NULL,
  `wallet_address` VARCHAR(42) NOT NULL,
  `amount_usd` DECIMAL(10, 2) NOT NULL,
  `omni_usd_rate` DECIMAL(10, 6) NOT NULL,
  `amount_omni` DECIMAL(20, 6) NOT NULL,
  `status` ENUM('pending', 'processing', 'completed', 'failed') DEFAULT 'pending',
  `tx_hash` VARCHAR(66) NULL,
  `signature` TEXT NULL,
  `error_message` TEXT NULL,
  `processed_at` TIMESTAMP NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`order_id`) REFERENCES `orders`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`affiliate_id`) REFERENCES `affiliates`(`id`) ON DELETE CASCADE,
  INDEX `idx_status` (`status`),
  INDEX `idx_wallet_address` (`wallet_address`),
  INDEX `idx_tx_hash` (`tx_hash`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Referral clicks table (tracking and analytics)
CREATE TABLE IF NOT EXISTS `referral_clicks` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `affiliate_id` INT UNSIGNED NOT NULL,
  `referral_code` VARCHAR(20) NOT NULL,
  `ip_address` VARCHAR(45) NOT NULL,
  `user_agent` TEXT NULL,
  `referer` TEXT NULL,
  `landing_page` VARCHAR(255) NULL,
  `device_type` VARCHAR(50) NULL,
  `browser` VARCHAR(100) NULL,
  `country` VARCHAR(2) NULL,
  `converted` BOOLEAN DEFAULT FALSE,
  `conversion_date` TIMESTAMP NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`affiliate_id`) REFERENCES `affiliates`(`id`) ON DELETE CASCADE,
  INDEX `idx_referral_code` (`referral_code`),
  INDEX `idx_ip_address` (`ip_address`),
  INDEX `idx_created_at` (`created_at`),
  INDEX `idx_converted` (`converted`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Referral sessions table (cookie and session tracking)
CREATE TABLE IF NOT EXISTS `referral_sessions` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `session_token` VARCHAR(64) NOT NULL UNIQUE,
  `affiliate_id` INT UNSIGNED NOT NULL,
  `referral_code` VARCHAR(20) NOT NULL,
  `user_id` INT UNSIGNED NULL,
  `ip_address` VARCHAR(45) NOT NULL,
  `expires_at` TIMESTAMP NOT NULL,
  `converted` BOOLEAN DEFAULT FALSE,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`affiliate_id`) REFERENCES `affiliates`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL,
  INDEX `idx_session_token` (`session_token`),
  INDEX `idx_affiliate_id` (`affiliate_id`),
  INDEX `idx_expires_at` (`expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- System settings table (global configuration)
CREATE TABLE IF NOT EXISTS `system_settings` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `setting_key` VARCHAR(100) NOT NULL UNIQUE,
  `setting_value` TEXT NOT NULL,
  `setting_type` ENUM('string', 'number', 'boolean', 'json') DEFAULT 'string',
  `description` VARCHAR(255) NULL,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_setting_key` (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert default system settings
INSERT INTO `system_settings` (`setting_key`, `setting_value`, `setting_type`, `description`) VALUES
('omni_usd_rate', '1.00', 'number', 'Current OMNI-1 to USD exchange rate'),
('referral_cookie_days', '60', 'number', 'Referral tracking cookie duration in days'),
('performance_bonus_threshold', '10', 'number', 'Paid signups required for performance bonus'),
('min_payout_usd', '10.00', 'number', 'Minimum payout amount in USD'),
('contract_address', '', 'string', 'ReferralManager smart contract address'),
('chain_id', '8453', 'number', 'EVM chain ID (Base = 8453)'),
('cryptomus_merchant_id', '', 'string', 'Cryptomus merchant ID'),
('cryptomus_api_key', '', 'string', 'Cryptomus API key (encrypted)');

-- Activity log table (audit trail)
CREATE TABLE IF NOT EXISTS `activity_logs` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT UNSIGNED NULL,
  `action` VARCHAR(100) NOT NULL,
  `entity_type` VARCHAR(50) NULL,
  `entity_id` INT UNSIGNED NULL,
  `ip_address` VARCHAR(45) NULL,
  `user_agent` TEXT NULL,
  `metadata` JSON NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL,
  INDEX `idx_user_id` (`user_id`),
  INDEX `idx_action` (`action`),
  INDEX `idx_created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
