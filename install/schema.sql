-- ============================================================
-- BookMe Landing Page Platform — Database Schema
-- ============================================================
-- Install via: yourdomain.com/install (automatic)
-- Or manually: import this file via phpMyAdmin
-- ============================================================

SET FOREIGN_KEY_CHECKS = 0;

-- ── Admins ────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `admins` (
  `id` varchar(32) PRIMARY KEY,
  `email` varchar(255) UNIQUE NOT NULL,
  `password` varchar(255) NOT NULL,
  `name` varchar(255) DEFAULT '',
  `role` enum('super_admin','admin','editor','viewer') DEFAULT 'admin',
  `avatar` varchar(500) DEFAULT '',
  `plan` varchar(50) DEFAULT 'free',
  `reset_token` varchar(255) DEFAULT NULL,
  `reset_expires` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── Settings ──────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `settings` (
  `id` int AUTO_INCREMENT PRIMARY KEY,
  `admin_id` varchar(32) DEFAULT NULL,
  `key_name` varchar(100) NOT NULL,
  `value` text DEFAULT '',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── Pages ─────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `pages` (
  `id` varchar(32) PRIMARY KEY,
  `admin_id` varchar(32) NOT NULL,
  `title` varchar(255) NOT NULL,
  `slug` varchar(255) UNIQUE NOT NULL,
  `description` text DEFAULT '',
  `content` longtext DEFAULT '{}',
  `settings` longtext DEFAULT '{}',
  `theme` longtext DEFAULT '{}',
  `seo` longtext DEFAULT '{}',
  `custom_css` text DEFAULT '',
  `is_published` tinyint DEFAULT 0,
  `published_at` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` datetime DEFAULT NULL,
  INDEX `idx_admin` (`admin_id`),
  INDEX `idx_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── Admin-Pages (multi-page access) ───────────────────────
CREATE TABLE IF NOT EXISTS `admin_pages` (
  `id` int AUTO_INCREMENT PRIMARY KEY,
  `admin_id` varchar(32) NOT NULL,
  `page_id` varchar(32) NOT NULL,
  INDEX `idx_admin` (`admin_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── Services ──────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `services` (
  `id` varchar(32) PRIMARY KEY,
  `admin_id` varchar(32) NOT NULL,
  `name` varchar(255) NOT NULL,
  `description` text DEFAULT '',
  `duration` int DEFAULT 30,
  `price` decimal(10,2) DEFAULT 0.00,
  `currency` varchar(3) DEFAULT 'USD',
  `color` varchar(7) DEFAULT '#3b82f6',
  `icon` varchar(255) DEFAULT '',
  `image` varchar(500) DEFAULT '',
  `is_active` tinyint DEFAULT 1,
  `max_attendees` int DEFAULT 1,
  `buffer_time` int DEFAULT 0,
  `settings` longtext DEFAULT '{}',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_admin` (`admin_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── Staff ─────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `staff` (
  `id` varchar(32) PRIMARY KEY,
  `admin_id` varchar(32) NOT NULL,
  `page_id` varchar(32) DEFAULT NULL,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) DEFAULT '',
  `phone` varchar(50) DEFAULT '',
  `role` varchar(100) DEFAULT '',
  `bio` text DEFAULT '',
  `color` varchar(7) DEFAULT '#3b82f6',
  `avatar` varchar(500) DEFAULT '',
  `is_active` tinyint DEFAULT 1,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_admin` (`admin_id`),
  INDEX `idx_page` (`page_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── Staff Schedules ───────────────────────────────────────
CREATE TABLE IF NOT EXISTS `staff_schedules` (
  `id` varchar(32) PRIMARY KEY,
  `staff_id` varchar(32) NOT NULL,
  `day_of_week` tinyint NOT NULL COMMENT '0=Mon, 6=Sun',
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `is_available` tinyint DEFAULT 1,
  `break_start` time DEFAULT NULL,
  `break_end` time DEFAULT NULL,
  INDEX `idx_staff` (`staff_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── Time Slots ────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `time_slots` (
  `id` varchar(32) PRIMARY KEY,
  `admin_id` varchar(32) NOT NULL,
  `service_id` varchar(32) DEFAULT NULL,
  `staff_id` varchar(32) DEFAULT NULL,
  `date` date NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `is_booked` tinyint DEFAULT 0,
  `max_attendees` int DEFAULT 1,
  `current_attendees` int DEFAULT 0,
  `is_blocked` tinyint DEFAULT 0,
  INDEX `idx_admin` (`admin_id`),
  INDEX `idx_date` (`date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── Bookings ──────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `bookings` (
  `id` varchar(32) PRIMARY KEY,
  `admin_id` varchar(32) NOT NULL,
  `page_id` varchar(32) DEFAULT NULL,
  `service_id` varchar(32) DEFAULT NULL,
  `staff_id` varchar(32) DEFAULT NULL,
  `visitor_name` varchar(255) NOT NULL,
  `visitor_email` varchar(255) NOT NULL,
  `visitor_phone` varchar(50) DEFAULT '',
  `date` date NOT NULL,
  `time_slot` varchar(50) NOT NULL,
  `duration` int DEFAULT 30,
  `notes` text DEFAULT '',
  `status` enum('pending','confirmed','cancelled','completed','no_show') DEFAULT 'pending',
  `cancellation_reason` text DEFAULT '',
  `manage_token` varchar(64) NOT NULL,
  `zoom_link` varchar(500) DEFAULT '',
  `google_event_id` varchar(255) DEFAULT '',
  `cancelled_at` datetime DEFAULT NULL,
  `confirmed_at` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_admin` (`admin_id`),
  INDEX `idx_date` (`date`),
  INDEX `idx_status` (`status`),
  INDEX `idx_manage` (`manage_token`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── Contacts ──────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `contacts` (
  `id` varchar(32) PRIMARY KEY,
  `admin_id` varchar(32) NOT NULL,
  `first_name` varchar(255) DEFAULT '',
  `last_name` varchar(255) DEFAULT '',
  `email` varchar(255) DEFAULT '',
  `phone` varchar(50) DEFAULT '',
  `company` varchar(255) DEFAULT '',
  `job_title` varchar(255) DEFAULT '',
  `address` text DEFAULT '',
  `city` varchar(100) DEFAULT '',
  `country` varchar(100) DEFAULT '',
  `source` varchar(50) DEFAULT 'manual',
  `notes` text DEFAULT '',
  `lead_score` int DEFAULT 0,
  `lifecycle_stage` varchar(50) DEFAULT 'qualification',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` datetime DEFAULT NULL,
  INDEX `idx_admin` (`admin_id`),
  INDEX `idx_email` (`email`),
  INDEX `idx_source` (`source`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── CRM Deals ─────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `crm_deals` (
  `id` varchar(32) PRIMARY KEY,
  `admin_id` varchar(32) NOT NULL,
  `contact_id` varchar(32) DEFAULT NULL,
  `title` varchar(255) NOT NULL,
  `value` decimal(12,2) DEFAULT 0.00,
  `currency` varchar(3) DEFAULT 'USD',
  `stage` enum('qualification','proposal','negotiation','won','lost') DEFAULT 'qualification',
  `probability` int DEFAULT 50,
  `notes` text DEFAULT '',
  `expected_close` date DEFAULT NULL,
  `closed_at` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_admin` (`admin_id`),
  INDEX `idx_stage` (`stage`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── Notifications ─────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `notifications` (
  `id` varchar(32) PRIMARY KEY,
  `admin_id` varchar(32) NOT NULL,
  `type` enum('booking','contact','form','campaign','system') DEFAULT 'system',
  `title` varchar(255) NOT NULL,
  `message` text DEFAULT '',
  `link` varchar(500) DEFAULT '',
  `is_read` tinyint DEFAULT 0,
  `read_at` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_admin` (`admin_id`),
  INDEX `idx_is_read` (`is_read`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── Campaigns ─────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `campaigns` (
  `id` varchar(32) PRIMARY KEY,
  `admin_id` varchar(32) NOT NULL,
  `name` varchar(255) NOT NULL,
  `type` enum('drip','broadcast','triggered','ab_test') DEFAULT 'broadcast',
  `trigger_type` enum('manual','booking','form','webhook','schedule') DEFAULT 'manual',
  `trigger_event` varchar(255) DEFAULT '',
  `status` enum('draft','scheduled','sending','sent','paused') DEFAULT 'draft',
  `subject` varchar(500) DEFAULT '',
  `body` longtext DEFAULT '',
  `audience` longtext DEFAULT '[]',
  `sent_count` int DEFAULT 0,
  `open_count` int DEFAULT 0,
  `click_count` int DEFAULT 0,
  `scheduled_at` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_admin` (`admin_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── Email Templates ───────────────────────────────────────
CREATE TABLE IF NOT EXISTS `email_templates` (
  `id` varchar(32) PRIMARY KEY,
  `admin_id` varchar(32) NOT NULL,
  `name` varchar(255) NOT NULL,
  `subject` varchar(500) DEFAULT '',
  `body` longtext DEFAULT '',
  `category` varchar(50) DEFAULT 'custom',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── Media ─────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `media` (
  `id` varchar(32) PRIMARY KEY,
  `admin_id` varchar(32) NOT NULL,
  `filename` varchar(500) NOT NULL,
  `original_name` varchar(255) DEFAULT '',
  `mime_type` varchar(100) DEFAULT '',
  `size` int DEFAULT 0,
  `url` varchar(500) NOT NULL,
  `folder` varchar(100) DEFAULT '',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_admin` (`admin_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── Webhooks ──────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `webhooks` (
  `id` varchar(32) PRIMARY KEY,
  `admin_id` varchar(32) NOT NULL,
  `url` varchar(500) NOT NULL,
  `events` longtext DEFAULT '[]',
  `secret` varchar(255) DEFAULT '',
  `is_active` tinyint DEFAULT 1,
  `last_triggered` datetime DEFAULT NULL,
  `failure_count` int DEFAULT 0,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_admin` (`admin_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── Workflows ─────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `workflows` (
  `id` varchar(32) PRIMARY KEY,
  `admin_id` varchar(32) NOT NULL,
  `name` varchar(255) NOT NULL,
  `trigger_type` varchar(100) NOT NULL,
  `trigger_config` longtext DEFAULT '{}',
  `steps` longtext DEFAULT '[]',
  `is_active` tinyint DEFAULT 1,
  `run_count` int DEFAULT 0,
  `last_triggered` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_admin` (`admin_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── Invoices ──────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `invoices` (
  `id` varchar(32) PRIMARY KEY,
  `admin_id` varchar(32) NOT NULL,
  `contact_id` varchar(32) DEFAULT NULL,
  `invoice_number` varchar(100) UNIQUE NOT NULL,
  `items` longtext DEFAULT '[]',
  `subtotal` decimal(12,2) DEFAULT 0.00,
  `tax_rate` decimal(5,2) DEFAULT 0.00,
  `tax_amount` decimal(12,2) DEFAULT 0.00,
  `total` decimal(12,2) DEFAULT 0.00,
  `currency` varchar(3) DEFAULT 'USD',
  `status` enum('draft','sent','paid','overdue','cancelled') DEFAULT 'draft',
  `due_date` date DEFAULT NULL,
  `paid_at` datetime DEFAULT NULL,
  `notes` text DEFAULT '',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_admin` (`admin_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── Products ──────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `products` (
  `id` varchar(32) PRIMARY KEY,
  `admin_id` varchar(32) NOT NULL,
  `name` varchar(255) NOT NULL,
  `description` text DEFAULT '',
  `price` decimal(10,2) DEFAULT 0.00,
  `compare_price` decimal(10,2) DEFAULT 0.00,
  `sku` varchar(100) DEFAULT '',
  `category` varchar(100) DEFAULT '',
  `stock` int DEFAULT 0,
  `image` varchar(500) DEFAULT '',
  `is_active` tinyint DEFAULT 1,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_admin` (`admin_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── Orders ────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `orders` (
  `id` varchar(32) PRIMARY KEY,
  `admin_id` varchar(32) NOT NULL,
  `order_number` varchar(100) UNIQUE NOT NULL,
  `customer_name` varchar(255) NOT NULL,
  `customer_email` varchar(255) DEFAULT '',
  `items` longtext DEFAULT '[]',
  `total` decimal(12,2) DEFAULT 0.00,
  `currency` varchar(3) DEFAULT 'USD',
  `status` enum('pending','processing','completed','cancelled','refunded') DEFAULT 'pending',
  `payment_method` varchar(50) DEFAULT '',
  `payment_id` varchar(255) DEFAULT '',
  `notes` text DEFAULT '',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_admin` (`admin_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── Forms ─────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `forms` (
  `id` varchar(32) PRIMARY KEY,
  `admin_id` varchar(32) NOT NULL,
  `page_id` varchar(32) DEFAULT NULL,
  `name` varchar(255) NOT NULL,
  `description` text DEFAULT '',
  `fields` longtext DEFAULT '[]',
  `settings` longtext DEFAULT '{}',
  `submit_action` varchar(255) DEFAULT '',
  `success_message` text DEFAULT '',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_admin` (`admin_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── Surveys ───────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `surveys` (
  `id` varchar(32) PRIMARY KEY,
  `admin_id` varchar(32) NOT NULL,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT '',
  `questions` longtext DEFAULT '[]',
  `settings` longtext DEFAULT '{}',
  `is_active` tinyint DEFAULT 1,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_admin` (`admin_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── Integration Configs ───────────────────────────────────
CREATE TABLE IF NOT EXISTS `integration_configs` (
  `id` varchar(32) PRIMARY KEY,
  `admin_id` varchar(32) NOT NULL,
  `service` varchar(100) NOT NULL,
  `config` longtext DEFAULT '{}',
  `is_active` tinyint DEFAULT 0,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_admin` (`admin_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── Activity Logs ─────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `activity_logs` (
  `id` varchar(32) PRIMARY KEY,
  `admin_id` varchar(32) NOT NULL,
  `action` varchar(100) NOT NULL,
  `resource_type` varchar(50) DEFAULT '',
  `resource_id` varchar(32) DEFAULT '',
  `details` longtext DEFAULT '{}',
  `ip_address` varchar(45) DEFAULT '',
  `user_agent` text DEFAULT '',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_admin` (`admin_id`),
  INDEX `idx_action` (`action`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── Automation Logs ───────────────────────────────────────
CREATE TABLE IF NOT EXISTS `automation_logs` (
  `id` varchar(32) PRIMARY KEY,
  `admin_id` varchar(32) NOT NULL,
  `workflow_id` varchar(32) DEFAULT NULL,
  `trigger_type` varchar(100) DEFAULT '',
  `resource_type` varchar(50) DEFAULT '',
  `resource_id` varchar(32) DEFAULT '',
  `status` enum('success','failed','pending') DEFAULT 'pending',
  `error` text DEFAULT '',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_admin` (`admin_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── Chat Messages ─────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `chat_messages` (
  `id` varchar(32) PRIMARY KEY,
  `admin_id` varchar(32) NOT NULL,
  `page_id` varchar(32) DEFAULT NULL,
  `visitor_name` varchar(255) DEFAULT '',
  `visitor_email` varchar(255) DEFAULT '',
  `visitor_session` varchar(64) DEFAULT '',
  `message` text NOT NULL,
  `sender` enum('visitor','admin') DEFAULT 'visitor',
  `is_read` tinyint DEFAULT 0,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_admin` (`admin_id`),
  INDEX `idx_session` (`visitor_session`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── Backup Logs ───────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `backup_logs` (
  `id` varchar(32) PRIMARY KEY,
  `admin_id` varchar(32) NOT NULL,
  `filename` varchar(255) NOT NULL,
  `size` int DEFAULT 0,
  `status` enum('success','failed') DEFAULT 'success',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

SET FOREIGN_KEY_CHECKS = 1;

-- ── Insert default admin triggers ─────────────────────────
-- INSERT INTO admins (id, email, password, name, role, plan)
-- VALUES ('admin_id_here', 'admin@example.com', 'hashed_password', 'Admin', 'super_admin', 'enterprise')
-- ON DUPLICATE KEY UPDATE email = email;

-- ── API Tokens (per-admin) ──────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `api_tokens` (
  `id` varchar(32) PRIMARY KEY,
  `admin_id` varchar(32) NOT NULL,
  `token` varchar(64) NOT NULL UNIQUE,
  `name` varchar(100) DEFAULT '',
  `last_used` datetime DEFAULT NULL,
  `expires_at` datetime NOT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_token` (`token`),
  INDEX `idx_admin_token` (`admin_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── Meetings ────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `meetings` (
  `id` varchar(32) PRIMARY KEY,
  `organizer_id` varchar(32) NOT NULL,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT '',
  `meeting_type` varchar(50) DEFAULT 'google_meet',
  `start_time` datetime NOT NULL,
  `end_time` datetime NOT NULL,
  `participants` text DEFAULT '',
  `meet_link` varchar(500) DEFAULT '',
  `status` enum('scheduled','completed','cancelled') DEFAULT 'scheduled',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_organizer` (`organizer_id`),
  INDEX `idx_start` (`start_time`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── Scheduled Notifications ─────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `scheduled_notifications` (
  `id` varchar(32) PRIMARY KEY,
  `admin_id` varchar(32) NOT NULL,
  `booking_id` varchar(32) DEFAULT NULL,
  `type` varchar(50) DEFAULT 'reminder',
  `send_at` datetime NOT NULL,
  `status` enum('pending','sent','failed','cancelled') DEFAULT 'pending',
  `data` text DEFAULT NULL,
  `sent_at` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_status_send` (`status`, `send_at`),
  INDEX `idx_admin` (`admin_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


-- Landing pages table (was missing)
CREATE TABLE IF NOT EXISTS `landing_pages` (
  `id` VARCHAR(32) PRIMARY KEY,
  `title` VARCHAR(255) NOT NULL,
  `slug` VARCHAR(255) NOT NULL UNIQUE,
  `description` TEXT,
  `blocks` LONGTEXT,
  `custom_css` LONGTEXT,
  `theme` TEXT,
  `seo_title` VARCHAR(255),
  `seo_description` TEXT,
  `og_image` VARCHAR(500),
  `status` VARCHAR(20) DEFAULT 'draft',
  `is_published` TINYINT(1) DEFAULT 0,
  `published_at` DATETIME,
  `admin_id` VARCHAR(32),
  `view_count` INT DEFAULT 0,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` DATETIME,
  INDEX `idx_slug` (`slug`),
  INDEX `idx_admin` (`admin_id`),
  INDEX `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Chat sessions (was missing)
CREATE TABLE IF NOT EXISTS `chat_sessions` (
  `id` VARCHAR(32) PRIMARY KEY,
  `admin_id` VARCHAR(32),
  `visitor_name` VARCHAR(255),
  `visitor_email` VARCHAR(255),
  `visitor_phone` VARCHAR(50),
  `source` VARCHAR(50),
  `status` VARCHAR(20) DEFAULT 'open',
  `message_count` INT DEFAULT 0,
  `last_message_at` DATETIME,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_admin` (`admin_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Chat rules (was missing)
CREATE TABLE IF NOT EXISTS `chat_rules` (
  `id` VARCHAR(32) PRIMARY KEY,
  `admin_id` VARCHAR(32),
  `name` VARCHAR(255) NOT NULL,
  `trigger_type` VARCHAR(50) NOT NULL,
  `trigger_value` VARCHAR(255),
  `response` TEXT,
  `is_active` TINYINT(1) DEFAULT 1,
  `sort_order` INT DEFAULT 0,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_admin` (`admin_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Customers (was missing)
CREATE TABLE IF NOT EXISTS `customers` (
  `id` VARCHAR(32) PRIMARY KEY,
  `name` VARCHAR(255) NOT NULL,
  `email` VARCHAR(255),
  `phone` VARCHAR(50),
  `address` TEXT,
  `notes` TEXT,
  `total_bookings` INT DEFAULT 0,
  `total_spent` DECIMAL(10,2) DEFAULT 0,
  `tags` VARCHAR(255),
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_email` (`email`),
  INDEX `idx_phone` (`phone`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Inventory items
CREATE TABLE IF NOT EXISTS `inventory_items` (
  `id` VARCHAR(32) PRIMARY KEY,
  `name` VARCHAR(255) NOT NULL,
  `sku` VARCHAR(100),
  `category` VARCHAR(100),
  `quantity` INT DEFAULT 0,
  `min_quantity` INT DEFAULT 0,
  `price` DECIMAL(10,2) DEFAULT 0,
  `cost` DECIMAL(10,2) DEFAULT 0,
  `description` TEXT,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_sku` (`sku`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Team members
CREATE TABLE IF NOT EXISTS `team_members` (
  `id` VARCHAR(32) PRIMARY KEY,
  `admin_id` VARCHAR(32),
  `name` VARCHAR(255) NOT NULL,
  `email` VARCHAR(255),
  `role` VARCHAR(100),
  `color` VARCHAR(20) DEFAULT '#3b82f6',
  `is_active` TINYINT(1) DEFAULT 1,
  `avatar` VARCHAR(500),
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_admin` (`admin_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Payment gateways (per admin)
CREATE TABLE IF NOT EXISTS `payment_gateways` (
  `id` VARCHAR(32) PRIMARY KEY,
  `admin_id` VARCHAR(32),
  `gateway` VARCHAR(50) NOT NULL,
  `is_active` TINYINT(1) DEFAULT 1,
  `config` TEXT,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_admin` (`admin_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Shipments
CREATE TABLE IF NOT EXISTS `shipments` (
  `id` VARCHAR(32) PRIMARY KEY,
  `admin_id` VARCHAR(32),
  `order_id` VARCHAR(32),
  `carrier` VARCHAR(100),
  `tracking_number` VARCHAR(255),
  `status` VARCHAR(50) DEFAULT 'pending',
  `shipped_at` DATETIME,
  `delivered_at` DATETIME,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_order` (`order_id`),
  INDEX `idx_tracking` (`tracking_number`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Landing page themes
CREATE TABLE IF NOT EXISTS `landing_page_themes` (
  `id` VARCHAR(32) PRIMARY KEY,
  `admin_id` VARCHAR(32),
  `name` VARCHAR(255) NOT NULL,
  `slug` VARCHAR(100) NOT NULL,
  `blocks` LONGTEXT,
  `theme` TEXT,
  `is_active` TINYINT(1) DEFAULT 1,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Form builder definitions
CREATE TABLE IF NOT EXISTS `form_builders` (
  `id` VARCHAR(32) PRIMARY KEY,
  `admin_id` VARCHAR(32),
  `name` VARCHAR(255) NOT NULL,
  `fields` LONGTEXT,
  `settings` TEXT,
  `is_active` TINYINT(1) DEFAULT 1,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_admin` (`admin_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Form submissions
CREATE TABLE IF NOT EXISTS `form_submissions` (
  `id` VARCHAR(32) PRIMARY KEY,
  `form_id` VARCHAR(32),
  `admin_id` VARCHAR(32),
  `data` LONGTEXT,
  `ip` VARCHAR(50),
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_form` (`form_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
