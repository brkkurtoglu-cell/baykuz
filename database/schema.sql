-- Baykuş SaaS Platform - Database Schema
-- Version: 2.0
-- Date: April 2026

SET FOREIGN_KEY_CHECKS=0;
SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET time_zone = "+00:00";

-- ==========================================
-- COMPANIES TABLE
-- ==========================================
CREATE TABLE `companies` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(255) NOT NULL,
  `slug` VARCHAR(100) NOT NULL UNIQUE,
  `email` VARCHAR(255) NOT NULL,
  `phone` VARCHAR(20) DEFAULT NULL,
  `logo` VARCHAR(500) DEFAULT NULL,
  `plan` ENUM('yavru_baykus','kanatlanmis','ulu_baykus') DEFAULT 'yavru_baykus',
  `max_agents` INT DEFAULT 3,
  `max_conversations_monthly` INT DEFAULT 500,
  `ai_credits` INT DEFAULT 100,
  
  -- Meta API Credentials (encrypted)
  `meta_app_id` VARCHAR(255) DEFAULT NULL,
  `meta_app_secret` TEXT DEFAULT NULL,
  `meta_access_token` TEXT DEFAULT NULL,
  `whatsapp_phone_id` VARCHAR(100) DEFAULT NULL,
  `whatsapp_business_id` VARCHAR(100) DEFAULT NULL,
  `fb_page_id` VARCHAR(100) DEFAULT NULL,
  `ig_account_id` VARCHAR(100) DEFAULT NULL,
  
  -- Twitter API Credentials (encrypted)
  `twitter_api_key` TEXT DEFAULT NULL,
  `twitter_api_secret` TEXT DEFAULT NULL,
  `twitter_access_token` TEXT DEFAULT NULL,
  `twitter_access_secret` TEXT DEFAULT NULL,
  
  -- Widget Settings
  `widget_color` VARCHAR(7) DEFAULT '#00ff9d',
  `widget_position` ENUM('bottom-right','bottom-left') DEFAULT 'bottom-right',
  `widget_greeting` TEXT DEFAULT NULL,
  
  -- API & Webhook
  `api_key` VARCHAR(64) UNIQUE DEFAULT NULL,
  `webhook_url` VARCHAR(500) DEFAULT NULL,
  
  -- Subscription
  `subscription_status` ENUM('trial','active','suspended','cancelled') DEFAULT 'trial',
  `trial_ends_at` TIMESTAMP NULL DEFAULT NULL,
  `subscription_ends_at` TIMESTAMP NULL DEFAULT NULL,
  
  `timezone` VARCHAR(50) DEFAULT 'Europe/Istanbul',
  `is_active` TINYINT(1) DEFAULT 1,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_slug` (`slug`),
  KEY `idx_plan` (`plan`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ==========================================
-- USERS TABLE
-- ==========================================
CREATE TABLE `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `company_id` INT UNSIGNED DEFAULT NULL,
  `name` VARCHAR(255) NOT NULL,
  `email` VARCHAR(255) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `role` ENUM('super_admin','admin','agent') NOT NULL DEFAULT 'agent',
  `avatar` VARCHAR(500) DEFAULT NULL,
  `phone` VARCHAR(20) DEFAULT NULL,
  
  -- Agent Status
  `is_online` TINYINT(1) DEFAULT 0,
  `last_seen_at` TIMESTAMP NULL DEFAULT NULL,
  `max_concurrent_chats` INT DEFAULT 5,
  `active_chats_count` INT DEFAULT 0,
  `auto_assign` TINYINT(1) DEFAULT 1,
  
  -- OAuth
  `facebook_id` VARCHAR(100) DEFAULT NULL,
  `google_id` VARCHAR(100) DEFAULT NULL,
  `twitter_id` VARCHAR(100) DEFAULT NULL,
  
  -- Security
  `email_verified_at` TIMESTAMP NULL DEFAULT NULL,
  `remember_token` VARCHAR(100) DEFAULT NULL,
  `is_active` TINYINT(1) DEFAULT 1,
  
  -- AI Preferences
  `ai_persona` TEXT DEFAULT NULL,
  
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_email` (`email`),
  KEY `idx_company` (`company_id`),
  KEY `idx_role` (`role`),
  FOREIGN KEY (`company_id`) REFERENCES `companies`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ==========================================
-- CONTACTS TABLE
-- ==========================================
CREATE TABLE `contacts` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `company_id` INT UNSIGNED NOT NULL,
  `name` VARCHAR(255) DEFAULT NULL,
  `email` VARCHAR(255) DEFAULT NULL,
  `phone` VARCHAR(20) DEFAULT NULL,
  `avatar` VARCHAR(500) DEFAULT NULL,
  
  -- Platform IDs
  `whatsapp_id` VARCHAR(100) DEFAULT NULL UNIQUE,
  `facebook_id` VARCHAR(100) DEFAULT NULL UNIQUE,
  `instagram_id` VARCHAR(100) DEFAULT NULL UNIQUE,
  `twitter_id` VARCHAR(100) DEFAULT NULL UNIQUE,
  `widget_session_id` VARCHAR(100) DEFAULT NULL UNIQUE,
  
  -- Additional Data
  `tags` JSON DEFAULT NULL,
  `custom_fields` JSON DEFAULT NULL,
  `ai_personality_analysis` JSON DEFAULT NULL,
  `ai_company_analysis` JSON DEFAULT NULL,
  `notes` TEXT DEFAULT NULL,
  
  `is_blocked` TINYINT(1) DEFAULT 0,
  `last_message_at` TIMESTAMP NULL DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_company` (`company_id`),
  KEY `idx_whatsapp` (`whatsapp_id`),
  KEY `idx_email` (`email`),
  FOREIGN KEY (`company_id`) REFERENCES `companies`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ==========================================
-- CONVERSATIONS TABLE
-- ==========================================
CREATE TABLE `conversations` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `company_id` INT UNSIGNED NOT NULL,
  `contact_id` INT UNSIGNED NOT NULL,
  `assigned_agent_id` INT UNSIGNED DEFAULT NULL,
  `channel` ENUM('whatsapp','facebook','instagram','twitter','widget') NOT NULL,
  `status` ENUM('open','pending','resolved','closed') DEFAULT 'open',
  `priority` ENUM('low','medium','high','urgent') DEFAULT 'medium',
  `subject` VARCHAR(255) DEFAULT NULL,
  `last_message` TEXT DEFAULT NULL,
  `last_message_at` TIMESTAMP NULL DEFAULT NULL,
  `unread_count` INT DEFAULT 0,
  `is_ai_active` TINYINT(1) DEFAULT 0,
  `ai_summary` TEXT DEFAULT NULL,
  `tags` JSON DEFAULT NULL,
  `metadata` JSON DEFAULT NULL,
  `closed_at` TIMESTAMP NULL DEFAULT NULL,
  `first_response_at` TIMESTAMP NULL DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_company` (`company_id`),
  KEY `idx_contact` (`contact_id`),
  KEY `idx_agent` (`assigned_agent_id`),
  KEY `idx_status` (`status`),
  KEY `idx_channel` (`channel`),
  FOREIGN KEY (`company_id`) REFERENCES `companies`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`contact_id`) REFERENCES `contacts`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`assigned_agent_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ==========================================
-- MESSAGES TABLE
-- ==========================================
CREATE TABLE `messages` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `conversation_id` INT UNSIGNED NOT NULL,
  `sender_type` ENUM('contact','agent','bot','system') NOT NULL,
  `sender_id` INT UNSIGNED DEFAULT NULL,
  `message_type` ENUM('text','image','video','audio','file','location','sticker','contact_card','template','interactive','reaction') DEFAULT 'text',
  `content` TEXT DEFAULT NULL,
  `media_url` VARCHAR(500) DEFAULT NULL,
  `media_mime_type` VARCHAR(100) DEFAULT NULL,
  `media_size` INT DEFAULT NULL,
  `thumbnail_url` VARCHAR(500) DEFAULT NULL,
  `external_id` VARCHAR(255) DEFAULT NULL,
  `reply_to_id` BIGINT UNSIGNED DEFAULT NULL,
  `status` ENUM('sent','delivered','read','failed') DEFAULT 'sent',
  `error_message` TEXT DEFAULT NULL,
  `metadata` JSON DEFAULT NULL,
  `ai_suggested_reply` TEXT DEFAULT NULL,
  `ai_sentiment` ENUM('positive','neutral','negative') DEFAULT NULL,
  `is_internal_note` TINYINT(1) DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_conversation` (`conversation_id`),
  KEY `idx_external` (`external_id`),
  KEY `idx_created` (`created_at`),
  FOREIGN KEY (`conversation_id`) REFERENCES `conversations`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`reply_to_id`) REFERENCES `messages`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ==========================================
-- MESSAGE TEMPLATES (WhatsApp)
-- ==========================================
CREATE TABLE `message_templates` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `company_id` INT UNSIGNED NOT NULL,
  `name` VARCHAR(512) NOT NULL,
  `category` ENUM('MARKETING','UTILITY','AUTHENTICATION') NOT NULL,
  `language` VARCHAR(10) DEFAULT 'tr',
  `header_type` ENUM('NONE','TEXT','IMAGE','VIDEO','DOCUMENT') DEFAULT 'NONE',
  `header_content` JSON DEFAULT NULL,
  `body_text` TEXT NOT NULL,
  `footer_text` VARCHAR(60) DEFAULT NULL,
  `buttons` JSON DEFAULT NULL,
  `meta_template_id` VARCHAR(100) DEFAULT NULL,
  `status` ENUM('draft','pending','approved','rejected','paused','disabled') DEFAULT 'draft',
  `quality_score` ENUM('GREEN','YELLOW','RED','UNKNOWN') DEFAULT 'UNKNOWN',
  `rejection_reason` TEXT DEFAULT NULL,
  `example_values` JSON DEFAULT NULL,
  `created_by` INT UNSIGNED NOT NULL,
  `submitted_at` TIMESTAMP NULL DEFAULT NULL,
  `approved_at` TIMESTAMP NULL DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_template` (`company_id`, `name`, `language`),
  KEY `idx_status` (`status`),
  FOREIGN KEY (`company_id`) REFERENCES `companies`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`created_by`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ==========================================
-- TEMPLATE VARIABLES
-- ==========================================
CREATE TABLE `template_variables` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `template_id` INT UNSIGNED NOT NULL,
  `component` ENUM('HEADER','BODY','BUTTON') NOT NULL,
  `position` INT NOT NULL,
  `label` VARCHAR(100) NOT NULL,
  `field_mapping` VARCHAR(100) DEFAULT NULL,
  `example_value` VARCHAR(255) NOT NULL,
  `fallback_value` VARCHAR(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_template` (`template_id`),
  FOREIGN KEY (`template_id`) REFERENCES `message_templates`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ==========================================
-- CANNED RESPONSES
-- ==========================================
CREATE TABLE `canned_responses` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `company_id` INT UNSIGNED NOT NULL,
  `user_id` INT UNSIGNED DEFAULT NULL,
  `shortcut` VARCHAR(50) NOT NULL,
  `title` VARCHAR(255) NOT NULL,
  `content` TEXT NOT NULL,
  `category` VARCHAR(100) DEFAULT NULL,
  `is_active` TINYINT(1) DEFAULT 1,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_company` (`company_id`),
  KEY `idx_shortcut` (`shortcut`),
  FOREIGN KEY (`company_id`) REFERENCES `companies`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ==========================================
-- TAGS
-- ==========================================
CREATE TABLE `tags` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `company_id` INT UNSIGNED NOT NULL,
  `name` VARCHAR(100) NOT NULL,
  `color` VARCHAR(7) DEFAULT '#00ff9d',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_tag` (`company_id`, `name`),
  FOREIGN KEY (`company_id`) REFERENCES `companies`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ==========================================
-- AI LOGS
-- ==========================================
CREATE TABLE `ai_logs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `company_id` INT UNSIGNED NOT NULL,
  `conversation_id` INT UNSIGNED DEFAULT NULL,
  `action_type` ENUM('reply_suggest','personality','company_analysis','summary','auto_reply','sentiment','translation') NOT NULL,
  `input_text` TEXT DEFAULT NULL,
  `output_text` TEXT DEFAULT NULL,
  `model_used` VARCHAR(100) DEFAULT NULL,
  `tokens_used` INT DEFAULT 0,
  `cost` DECIMAL(10,6) DEFAULT 0.000000,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_company` (`company_id`),
  KEY `idx_conversation` (`conversation_id`),
  KEY `idx_created` (`created_at`),
  FOREIGN KEY (`company_id`) REFERENCES `companies`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`conversation_id`) REFERENCES `conversations`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ==========================================
-- NOTIFICATIONS
-- ==========================================
CREATE TABLE `notifications` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `type` VARCHAR(50) NOT NULL,
  `title` VARCHAR(255) NOT NULL,
  `body` TEXT DEFAULT NULL,
  `data` JSON DEFAULT NULL,
  `is_read` TINYINT(1) DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_user` (`user_id`),
  KEY `idx_read` (`is_read`),
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ==========================================
-- WEBHOOK LOGS
-- ==========================================
CREATE TABLE `webhook_logs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `company_id` INT UNSIGNED DEFAULT NULL,
  `platform` ENUM('meta','twitter','custom') NOT NULL,
  `event_type` VARCHAR(100) NOT NULL,
  `payload` LONGTEXT NOT NULL,
  `response` TEXT DEFAULT NULL,
  `status` ENUM('success','failed','pending') DEFAULT 'pending',
  `error_message` TEXT DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_platform` (`platform`),
  KEY `idx_status` (`status`),
  KEY `idx_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ==========================================
-- SUBSCRIPTION PLANS
-- ==========================================
CREATE TABLE `subscription_plans` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `slug` VARCHAR(50) NOT NULL UNIQUE,
  `name` VARCHAR(100) NOT NULL,
  `description` TEXT DEFAULT NULL,
  `price_monthly` DECIMAL(10,2) NOT NULL,
  `price_yearly` DECIMAL(10,2) DEFAULT NULL,
  `max_agents` INT NOT NULL,
  `max_conversations` INT NOT NULL,
  `ai_credits` INT NOT NULL,
  `features` JSON DEFAULT NULL,
  `is_active` TINYINT(1) DEFAULT 1,
  `sort_order` INT DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert default plans
INSERT INTO `subscription_plans` (`slug`, `name`, `description`, `price_monthly`, `price_yearly`, `max_agents`, `max_conversations`, `ai_credits`, `features`, `sort_order`) VALUES
('yavru_baykus', 'Yavru Baykuş', 'Yeni başlayanlar için ideal', 299.00, 2990.00, 3, 500, 100, '["WhatsApp Business API","Web Chat Widget","3 Agent","500 Konuşma/Ay","Temel AI Önerileri"]', 1),
('kanatlanmis', 'Kanatlanmış', 'Büyüyen işletmeler için', 799.00, 7990.00, 10, 2000, 500, '["Tüm Yavru Baykuş Özellikleri","10 Agent","2000 Konuşma/Ay","Gelişmiş AI Analizi","Facebook + Instagram DM","Chatbot Builder","Öncelikli Destek"]', 2),
('ulu_baykus', 'Ulu Baykuş', 'Kurumsal çözümler', 1999.00, 19990.00, 50, 10000, 2000, '["Tüm Kanatlanmış Özellikleri","50 Agent","10000 Konuşma/Ay","Sınırsız AI","Twitter DM","Özel Entegrasyon","7/24 Destek","Özel Eğitim"]', 3);

-- ==========================================
-- INVOICES
-- ==========================================
CREATE TABLE `invoices` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `company_id` INT UNSIGNED NOT NULL,
  `invoice_number` VARCHAR(50) NOT NULL UNIQUE,
  `amount` DECIMAL(10,2) NOT NULL,
  `tax_amount` DECIMAL(10,2) DEFAULT 0.00,
  `total_amount` DECIMAL(10,2) NOT NULL,
  `status` ENUM('pending','paid','failed','refunded') DEFAULT 'pending',
  `payment_method` VARCHAR(50) DEFAULT NULL,
  `payment_reference` VARCHAR(255) DEFAULT NULL,
  `billing_period_start` DATE DEFAULT NULL,
  `billing_period_end` DATE DEFAULT NULL,
  `due_date` DATE DEFAULT NULL,
  `paid_at` TIMESTAMP NULL DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_company` (`company_id`),
  KEY `idx_status` (`status`),
  FOREIGN KEY (`company_id`) REFERENCES `companies`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ==========================================
-- CHATBOT FLOWS (No-Code Builder)
-- ==========================================
CREATE TABLE `chatbot_flows` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `company_id` INT UNSIGNED NOT NULL,
  `name` VARCHAR(255) NOT NULL,
  `description` TEXT DEFAULT NULL,
  `trigger_keywords` JSON DEFAULT NULL,
  `flow_data` LONGTEXT NOT NULL,
  `is_active` TINYINT(1) DEFAULT 1,
  `priority` INT DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_company` (`company_id`),
  FOREIGN KEY (`company_id`) REFERENCES `companies`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ==========================================
-- GDPR/KVKK CONSENT
-- ==========================================
CREATE TABLE `consent_records` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `contact_id` INT UNSIGNED NOT NULL,
  `consent_type` ENUM('marketing','data_processing','third_party') NOT NULL,
  `status` ENUM('given','withdrawn') NOT NULL,
  `method` VARCHAR(100) DEFAULT NULL,
  `ip_address` VARCHAR(45) DEFAULT NULL,
  `user_agent` TEXT DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_contact` (`contact_id`),
  FOREIGN KEY (`contact_id`) REFERENCES `contacts`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ==========================================
-- QUEUE JOBS (Cron-based)
-- ==========================================
CREATE TABLE `queue_jobs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `queue` VARCHAR(50) NOT NULL DEFAULT 'default',
  `payload` LONGTEXT NOT NULL,
  `attempts` INT DEFAULT 0,
  `reserved_at` TIMESTAMP NULL DEFAULT NULL,
  `available_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_queue` (`queue`),
  KEY `idx_reserved` (`reserved_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS=1;
