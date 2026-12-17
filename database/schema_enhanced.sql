-- BookMe Enhanced Schema v2.0 — Shared Hosting Optimized
-- =========================================================

-- Admin users table
CREATE TABLE IF NOT EXISTS admins (
    id VARCHAR(24) PRIMARY KEY,
    email VARCHAR(255) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    name VARCHAR(100) NOT NULL,
    role ENUM('admin','editor','viewer') DEFAULT 'admin',
    avatar VARCHAR(500),
    phone VARCHAR(50),
    timezone VARCHAR(50) DEFAULT 'UTC',
    language VARCHAR(10) DEFAULT 'en',
    email_notifications TINYINT(1) DEFAULT 1,
    two_factor TINYINT(1) DEFAULT 0,
    last_login DATETIME,
    deleted_at DATETIME NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Pages table
CREATE TABLE IF NOT EXISTS pages (
    id VARCHAR(24) PRIMARY KEY,
    admin_id VARCHAR(24) NOT NULL,
    title VARCHAR(255) NOT NULL,
    slug VARCHAR(255) UNIQUE NOT NULL,
    content JSON DEFAULT NULL,
    meta_title VARCHAR(255),
    meta_description TEXT,
    custom_css TEXT,
    custom_js TEXT,
    settings JSON DEFAULT NULL,
    status ENUM('draft','published','archived') DEFAULT 'published',
    views INT DEFAULT 0,
    deleted_at DATETIME NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Services table
CREATE TABLE IF NOT EXISTS services (
    id VARCHAR(24) PRIMARY KEY,
    admin_id VARCHAR(24) NOT NULL,
    name VARCHAR(255) NOT NULL,
    description TEXT,
    price DECIMAL(10,2) DEFAULT 0,
    currency VARCHAR(3) DEFAULT 'USD',
    duration INT DEFAULT 30,
    color VARCHAR(7) DEFAULT '#3b82f6',
    icon VARCHAR(50) DEFAULT 'fas fa-check',
    active TINYINT(1) DEFAULT 1,
    position INT DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Staff table
CREATE TABLE IF NOT EXISTS staff (
    id VARCHAR(24) PRIMARY KEY,
    admin_id VARCHAR(24) NOT NULL,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(255),
    phone VARCHAR(50),
    role VARCHAR(100),
    bio TEXT,
    photo VARCHAR(500),
    color VARCHAR(7) DEFAULT '#3b82f6',
    active TINYINT(1) DEFAULT 1,
    position INT DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Staff schedules table
CREATE TABLE IF NOT EXISTS staff_schedules (
    id VARCHAR(24) PRIMARY KEY,
    staff_id VARCHAR(24) NOT NULL,
    admin_id VARCHAR(24) NOT NULL,
    day_of_week TINYINT DEFAULT 0,
    start_time TIME DEFAULT '09:00:00',
    end_time TIME DEFAULT '17:00:00',
    break_start TIME,
    break_end TIME,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Bookings table
CREATE TABLE IF NOT EXISTS bookings (
    id VARCHAR(24) PRIMARY KEY,
    admin_id VARCHAR(24) NOT NULL,
    page_id VARCHAR(24),
    service_id VARCHAR(24) NOT NULL,
    staff_id VARCHAR(24),
    visitor_name VARCHAR(100) NOT NULL,
    visitor_email VARCHAR(255) NOT NULL,
    visitor_phone VARCHAR(50),
    date DATE NOT NULL,
    time_slot VARCHAR(10) NOT NULL,
    notes TEXT,
    status ENUM('pending','confirmed','completed','cancelled','no_show') DEFAULT 'pending',
    manage_token VARCHAR(64) UNIQUE NOT NULL,
    zoom_meeting_id VARCHAR(50),
    zoom_join_url TEXT,
    zoom_start_url TEXT,
    cancelled_at DATETIME,
    completed_at DATETIME,
    confirmed_at DATETIME,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at DATETIME NULL,
    INDEX idx_admin_date (admin_id, date),
    INDEX idx_status (status),
    INDEX idx_token (manage_token)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Booking reminders table
CREATE TABLE IF NOT EXISTS booking_reminders (
    id VARCHAR(24) PRIMARY KEY,
    booking_id VARCHAR(24) NOT NULL,
    admin_id VARCHAR(24) NOT NULL,
    type ENUM('reminder','followup','feedback') DEFAULT 'reminder',
    send_at DATETIME NOT NULL,
    channel ENUM('email','whatsapp','both') DEFAULT 'email',
    sent TINYINT(1) DEFAULT 0,
    sent_at DATETIME,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_send_at (send_at, sent)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Contacts / CRM table
CREATE TABLE IF NOT EXISTS contacts (
    id VARCHAR(24) PRIMARY KEY,
    admin_id VARCHAR(24) NOT NULL,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(255),
    phone VARCHAR(50),
    source VARCHAR(50) DEFAULT 'website',
    pipeline_stage ENUM('lead','contact','prospect','negotiation','won','lost') DEFAULT 'lead',
    tags JSON DEFAULT NULL,
    notes TEXT,
    last_contact_at DATETIME,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Contact interactions
CREATE TABLE IF NOT EXISTS contact_interactions (
    id VARCHAR(24) PRIMARY KEY,
    contact_id VARCHAR(24) NOT NULL,
    admin_id VARCHAR(24) NOT NULL,
    type ENUM('email','call','meeting','message','note') DEFAULT 'note',
    subject VARCHAR(255),
    notes TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Campaigns / Email Marketing table
CREATE TABLE IF NOT EXISTS campaigns (
    id VARCHAR(24) PRIMARY KEY,
    admin_id VARCHAR(24) NOT NULL,
    name VARCHAR(255) NOT NULL,
    subject VARCHAR(255) NOT NULL,
    body TEXT NOT NULL,
    body_html TEXT,
    status ENUM('draft','sending','sent','scheduled','paused') DEFAULT 'draft',
    type ENUM('broadcast','drip') DEFAULT 'broadcast',
    drip_steps JSON DEFAULT NULL,
    scheduled_at DATETIME,
    sent_at DATETIME,
    recipients_count INT DEFAULT 0,
    opens_count INT DEFAULT 0,
    clicks_count INT DEFAULT 0,
    bounces_count INT DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Campaign recipients
CREATE TABLE IF NOT EXISTS campaign_recipients (
    id VARCHAR(24) PRIMARY KEY,
    campaign_id VARCHAR(24) NOT NULL,
    contact_id VARCHAR(24),
    email VARCHAR(255) NOT NULL,
    name VARCHAR(100),
    opened TINYINT(1) DEFAULT 0,
    clicked TINYINT(1) DEFAULT 0,
    bounced TINYINT(1) DEFAULT 0,
    unsubscribed TINYINT(1) DEFAULT 0,
    sent_at DATETIME,
    opened_at DATETIME,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_campaign (campaign_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Automation workflows table
CREATE TABLE IF NOT EXISTS automations (
    id VARCHAR(24) PRIMARY KEY,
    admin_id VARCHAR(24) NOT NULL,
    name VARCHAR(255) NOT NULL,
    trigger_type ENUM('booking_created','booking_confirmed','booking_cancelled','contact_created','form_submitted') DEFAULT 'booking_created',
    conditions JSON DEFAULT NULL,
    actions JSON DEFAULT NULL,
    active TINYINT(1) DEFAULT 1,
    runs_count INT DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Webhooks table
CREATE TABLE IF NOT EXISTS webhooks (
    id VARCHAR(24) PRIMARY KEY,
    admin_id VARCHAR(24) NOT NULL,
    name VARCHAR(255) NOT NULL,
    url TEXT NOT NULL,
    events JSON DEFAULT NULL,
    secret VARCHAR(100),
    active TINYINT(1) DEFAULT 1,
    last_triggered DATETIME,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Notification templates table
CREATE TABLE IF NOT EXISTS notification_templates (
    id VARCHAR(24) PRIMARY KEY,
    admin_id VARCHAR(24) NOT NULL,
    type ENUM('booking_confirmed','booking_reminder','booking_cancelled','booking_followup','form_submitted','custom') DEFAULT 'booking_confirmed',
    channel ENUM('email','whatsapp','both') DEFAULT 'email',
    subject VARCHAR(255),
    body TEXT,
    body_html TEXT,
    wa_template VARCHAR(500),
    active TINYINT(1) DEFAULT 1,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Notification log
CREATE TABLE IF NOT EXISTS notification_log (
    id VARCHAR(24) PRIMARY KEY,
    admin_id VARCHAR(24) NOT NULL,
    template_id VARCHAR(24),
    type VARCHAR(50),
    channel ENUM('email','whatsapp','in_app') DEFAULT 'email',
    recipient VARCHAR(255) NOT NULL,
    subject VARCHAR(255),
    status ENUM('pending','sent','failed','delivered') DEFAULT 'pending',
    error TEXT,
    sent_at DATETIME,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_admin (admin_id),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Invoices table
CREATE TABLE IF NOT EXISTS invoices (
    id VARCHAR(24) PRIMARY KEY,
    admin_id VARCHAR(24) NOT NULL,
    booking_id VARCHAR(24),
    contact_id VARCHAR(24),
    number VARCHAR(50) NOT NULL,
    items JSON DEFAULT NULL,
    subtotal DECIMAL(10,2) DEFAULT 0,
    tax_rate DECIMAL(5,2) DEFAULT 0,
    tax_amount DECIMAL(10,2) DEFAULT 0,
    discount DECIMAL(10,2) DEFAULT 0,
    total DECIMAL(10,2) DEFAULT 0,
    currency VARCHAR(3) DEFAULT 'USD',
    status ENUM('draft','sent','paid','overdue','cancelled') DEFAULT 'draft',
    due_date DATE,
    paid_at DATETIME,
    notes TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Products table
CREATE TABLE IF NOT EXISTS products (
    id VARCHAR(24) PRIMARY KEY,
    admin_id VARCHAR(24) NOT NULL,
    name VARCHAR(255) NOT NULL,
    description TEXT,
    price DECIMAL(10,2) DEFAULT 0,
    currency VARCHAR(3) DEFAULT 'USD',
    image VARCHAR(500),
    category VARCHAR(100),
    active TINYINT(1) DEFAULT 1,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Orders table
CREATE TABLE IF NOT EXISTS orders (
    id VARCHAR(24) PRIMARY KEY,
    admin_id VARCHAR(24) NOT NULL,
    contact_id VARCHAR(24),
    items JSON DEFAULT NULL,
    total DECIMAL(10,2) DEFAULT 0,
    status ENUM('pending','paid','processing','shipped','completed','cancelled','refunded') DEFAULT 'pending',
    payment_method VARCHAR(50),
    payment_id VARCHAR(255),
    shipping_address JSON,
    notes TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_admin (admin_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Custom forms table
CREATE TABLE IF NOT EXISTS forms (
    id VARCHAR(24) PRIMARY KEY,
    admin_id VARCHAR(24) NOT NULL,
    name VARCHAR(255) NOT NULL,
    fields JSON NOT NULL,
    settings JSON DEFAULT NULL,
    submissions_count INT DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Form submissions
CREATE TABLE IF NOT EXISTS form_submissions (
    id VARCHAR(24) PRIMARY KEY,
    form_id VARCHAR(24) NOT NULL,
    admin_id VARCHAR(24) NOT NULL,
    data JSON DEFAULT NULL,
    ip_address VARCHAR(45),
    user_agent TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_form (form_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Media files table
CREATE TABLE IF NOT EXISTS media (
    id VARCHAR(24) PRIMARY KEY,
    admin_id VARCHAR(24) NOT NULL,
    filename VARCHAR(255) NOT NULL,
    path VARCHAR(500) NOT NULL,
    url VARCHAR(500) NOT NULL,
    type VARCHAR(50),
    size INT DEFAULT 0,
    mime VARCHAR(100),
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Chat conversations table
CREATE TABLE IF NOT EXISTS chat_conversations (
    id VARCHAR(24) PRIMARY KEY,
    admin_id VARCHAR(24) NOT NULL,
    visitor_id VARCHAR(64),
    visitor_name VARCHAR(100),
    visitor_email VARCHAR(255),
    messages JSON DEFAULT NULL,
    status ENUM('open','closed','archived') DEFAULT 'open',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Audit log
CREATE TABLE IF NOT EXISTS audit_log (
    id VARCHAR(24) PRIMARY KEY,
    admin_id VARCHAR(24) NOT NULL,
    action VARCHAR(100) NOT NULL,
    entity_type VARCHAR(50),
    entity_id VARCHAR(24),
    old_values JSON,
    new_values JSON,
    ip_address VARCHAR(45),
    user_agent TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_admin_action (admin_id, action)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Settings table (global per admin)
CREATE TABLE IF NOT EXISTS settings (
    id VARCHAR(24) PRIMARY KEY,
    admin_id VARCHAR(24) NOT NULL,
    key_name VARCHAR(100) NOT NULL,
    value TEXT,
    type VARCHAR(20) DEFAULT 'string',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uk_admin_key (admin_id, key_name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- API tokens table
CREATE TABLE IF NOT EXISTS api_tokens (
    id VARCHAR(24) PRIMARY KEY,
    admin_id VARCHAR(24) NOT NULL,
    token VARCHAR(64) UNIQUE NOT NULL,
    name VARCHAR(100),
    last_used DATETIME,
    expires_at DATETIME,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Team members table
CREATE TABLE IF NOT EXISTS team_members (
    id VARCHAR(24) PRIMARY KEY,
    admin_id VARCHAR(24) NOT NULL,
    email VARCHAR(255) NOT NULL,
    name VARCHAR(100) NOT NULL,
    role ENUM('admin','editor','viewer') DEFAULT 'viewer',
    permissions JSON DEFAULT NULL,
    invited TINYINT(1) DEFAULT 0,
    accepted TINYINT(1) DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Sessions (for PHP file-based session fallback)
CREATE TABLE IF NOT EXISTS sessions (
    id VARCHAR(128) PRIMARY KEY,
    admin_id VARCHAR(24),
    data TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Default admin user (password: admin123 — change after login!)
INSERT IGNORE INTO admins (id, email, password, name, role) VALUES
('admin_001', 'admin@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Administrator', 'admin');

-- Meetings table
CREATE TABLE IF NOT EXISTS meetings (
    id VARCHAR(64) PRIMARY KEY,
    booking_id VARCHAR(64),
    staff_id VARCHAR(64),
    meet_type ENUM('video_call','google_meet','phone','in_person') DEFAULT 'video_call',
    meeting_url TEXT,
    status ENUM('scheduled','active','completed','cancelled') DEFAULT 'scheduled',
    scheduled_at DATETIME,
    started_at DATETIME NULL,
    ended_at DATETIME NULL,
    duration_minutes INT DEFAULT 60,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS form_submissions (
    id VARCHAR(64) PRIMARY KEY,
    form_id VARCHAR(100) NOT NULL,
    name VARCHAR(200),
    email VARCHAR(200),
    phone VARCHAR(50),
    message TEXT,
    meta JSON,
    submitted_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_form (form_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS chat_messages (
    id VARCHAR(64) PRIMARY KEY,
    phone VARCHAR(50),
    direction ENUM('inbound','outbound') DEFAULT 'inbound',
    body JSON,
    status VARCHAR(50),
    meta JSON,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_phone (phone)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS notifications (
    id VARCHAR(64) PRIMARY KEY,
    recipient_id VARCHAR(64),
    type ENUM('booking','meeting','form','system','payment') DEFAULT 'system',
    title VARCHAR(200),
    message TEXT,
    meta JSON,
    is_read TINYINT DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_recipient (recipient_id, is_read)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS meeting_reminders (
    id VARCHAR(64) PRIMARY KEY,
    meeting_id VARCHAR(64) NOT NULL,
    type ENUM('email','whatsapp','sms') DEFAULT 'email',
    scheduled_for DATETIME,
    sent_at DATETIME,
    status ENUM('pending','sent','failed') DEFAULT 'pending',
    INDEX idx_meeting (meeting_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
