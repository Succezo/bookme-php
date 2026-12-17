-- ============================================================
-- BookMe Landing Platform Database Schema
-- MySQL 8.0+ / MariaDB 10.5+
-- ============================================================

-- ── Admins ──────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS admins (
    id CHAR(32) PRIMARY KEY,
    email VARCHAR(255) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    name VARCHAR(255),
    role ENUM('owner','admin','editor','viewer') DEFAULT 'owner',
    avatar VARCHAR(500),
    plan ENUM('free','starter','pro','enterprise') DEFAULT 'free',
    last_login_at DATETIME,
    last_login_ip VARCHAR(45),
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    deleted_at DATETIME NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── Password Resets ─────────────────────────────────────────
CREATE TABLE IF NOT EXISTS password_resets (
    id CHAR(32) PRIMARY KEY,
    admin_id CHAR(32) NOT NULL,
    token VARCHAR(255) UNIQUE NOT NULL,
    used TINYINT(1) DEFAULT 0,
    expires_at DATETIME NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (admin_id) REFERENCES admins(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── Pages ───────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS pages (
    id CHAR(32) PRIMARY KEY,
    admin_id CHAR(32) NOT NULL,
    title VARCHAR(255) NOT NULL,
    slug VARCHAR(255) UNIQUE NOT NULL,
    description TEXT,
    content JSON DEFAULT '{}',
    settings JSON DEFAULT '{}',
    theme JSON DEFAULT '{}',
    seo JSON DEFAULT '{}',
    custom_css TEXT,
    custom_header TEXT,
    custom_footer TEXT,
    views INT DEFAULT 0,
    conversions INT DEFAULT 0,
    is_published TINYINT(1) DEFAULT 0,
    published_at DATETIME NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at DATETIME NULL,
    FOREIGN KEY (admin_id) REFERENCES admins(id) ON DELETE CASCADE,
    INDEX idx_slug (slug),
    INDEX idx_admin (admin_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── Sections (replaces inline content) ──────────────────────
CREATE TABLE IF NOT EXISTS sections (
    id CHAR(32) PRIMARY KEY,
    page_id CHAR(32) NOT NULL,
    type VARCHAR(64) NOT NULL,
    content JSON DEFAULT '{}',
    styles JSON DEFAULT '{}',
    settings JSON DEFAULT '{}',
    sort_order INT DEFAULT 0,
    is_visible TINYINT(1) DEFAULT 1,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (page_id) REFERENCES pages(id) ON DELETE CASCADE,
    INDEX idx_page (page_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── Services ────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS services (
    id CHAR(32) PRIMARY KEY,
    admin_id CHAR(32) NOT NULL,
    page_id CHAR(32) NOT NULL,
    name VARCHAR(255) NOT NULL,
    description TEXT,
    duration INT DEFAULT 30 COMMENT 'minutes',
    buffer_time INT DEFAULT 0 COMMENT 'minutes',
    price DECIMAL(10,2) DEFAULT 0,
    currency VARCHAR(3) DEFAULT 'USD',
    max_attendees INT DEFAULT 1,
    color VARCHAR(7) DEFAULT '#3b82f6',
    sort_order INT DEFAULT 0,
    is_active TINYINT(1) DEFAULT 1,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (page_id) REFERENCES pages(id) ON DELETE CASCADE,
    FOREIGN KEY (admin_id) REFERENCES admins(id) ON DELETE CASCADE,
    INDEX idx_page (page_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── Staff ───────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS staff (
    id CHAR(32) PRIMARY KEY,
    admin_id CHAR(32) NOT NULL,
    page_id CHAR(32) NOT NULL,
    name VARCHAR(255) NOT NULL,
    email VARCHAR(255),
    phone VARCHAR(50),
    role VARCHAR(255),
    bio TEXT,
    color VARCHAR(7) DEFAULT '#3b82f6',
    avatar VARCHAR(500),
    is_active TINYINT(1) DEFAULT 1,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (page_id) REFERENCES pages(id) ON DELETE CASCADE,
    FOREIGN KEY (admin_id) REFERENCES admins(id) ON DELETE CASCADE,
    INDEX idx_page (page_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS staff_schedules (
    id CHAR(32) PRIMARY KEY,
    staff_id CHAR(32) NOT NULL,
    day_of_week TINYINT NOT NULL COMMENT '0=Sunday, 6=Saturday',
    start_time TIME NOT NULL,
    end_time TIME NOT NULL,
    is_available TINYINT(1) DEFAULT 1,
    FOREIGN KEY (staff_id) REFERENCES staff(id) ON DELETE CASCADE,
    INDEX idx_staff (staff_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS staff_time_off (
    id CHAR(32) PRIMARY KEY,
    staff_id CHAR(32) NOT NULL,
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    reason VARCHAR(255),
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (staff_id) REFERENCES staff(id) ON DELETE CASCADE,
    INDEX idx_staff (staff_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── Bookings ────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS bookings (
    id CHAR(32) PRIMARY KEY,
    page_id CHAR(32) NOT NULL,
    admin_id CHAR(32) NOT NULL,
    service_id CHAR(32),
    staff_id CHAR(32),
    visitor_name VARCHAR(255) NOT NULL,
    visitor_email VARCHAR(255) NOT NULL,
    visitor_phone VARCHAR(50),
    date DATE NOT NULL,
    time_slot TIME NOT NULL,
    end_time TIME,
    notes TEXT,
    status ENUM('pending','confirmed','cancelled','completed','no_show') DEFAULT 'pending',
    cancellation_reason TEXT,
    cancelled_at DATETIME,
    manage_token VARCHAR(128) UNIQUE NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (service_id) REFERENCES services(id) ON DELETE SET NULL,
    FOREIGN KEY (staff_id) REFERENCES staff(id) ON DELETE SET NULL,
    FOREIGN KEY (page_id) REFERENCES pages(id) ON DELETE CASCADE,
    FOREIGN KEY (admin_id) REFERENCES admins(id) ON DELETE CASCADE,
    INDEX idx_admin_date (admin_id, date),
    INDEX idx_token (manage_token),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── Contacts / CRM ──────────────────────────────────────────
CREATE TABLE IF NOT EXISTS contacts (
    id CHAR(32) PRIMARY KEY,
    admin_id CHAR(32) NOT NULL,
    first_name VARCHAR(255),
    last_name VARCHAR(255),
    email VARCHAR(255),
    phone VARCHAR(50),
    company VARCHAR(255),
    job_title VARCHAR(255),
    address TEXT,
    city VARCHAR(100),
    country VARCHAR(100),
    source ENUM('manual','website','booking','campaign','referral','whatsapp','chat') DEFAULT 'manual',
    tags JSON DEFAULT '[]',
    lead_score INT DEFAULT 0,
    lifecycle_stage ENUM('subscriber','lead','marketing_qualified','sales_qualified','opportunity','customer','advocate') DEFAULT 'lead',
    notes TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at DATETIME NULL,
    FOREIGN KEY (admin_id) REFERENCES admins(id) ON DELETE CASCADE,
    INDEX idx_admin (admin_id),
    INDEX idx_email (email),
    INDEX idx_source (source)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS crm_activities (
    id CHAR(32) PRIMARY KEY,
    admin_id CHAR(32) NOT NULL,
    contact_id CHAR(32) NOT NULL,
    type ENUM('note','call','email','meeting','task','booking') DEFAULT 'note',
    title VARCHAR(255) NOT NULL,
    description TEXT,
    due_at DATETIME,
    is_done TINYINT(1) DEFAULT 0,
    done_at DATETIME,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (admin_id) REFERENCES admins(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS crm_deals (
    id CHAR(32) PRIMARY KEY,
    admin_id CHAR(32) NOT NULL,
    contact_id CHAR(32),
    title VARCHAR(255) NOT NULL,
    value DECIMAL(12,2) DEFAULT 0,
    currency VARCHAR(3) DEFAULT 'USD',
    stage ENUM('qualification','proposal','negotiation','won','lost') DEFAULT 'qualification',
    probability INT DEFAULT 0,
    expected_close_date DATE,
    notes TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (admin_id) REFERENCES admins(id) ON DELETE CASCADE,
    INDEX idx_stage (stage)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── Notifications ────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS notifications (
    id CHAR(32) PRIMARY KEY,
    admin_id CHAR(32) NOT NULL,
    type ENUM('booking','contact','form','system','campaign','payment') DEFAULT 'system',
    title VARCHAR(255) NOT NULL,
    message TEXT,
    link VARCHAR(500),
    is_read TINYINT(1) DEFAULT 0,
    read_at DATETIME,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (admin_id) REFERENCES admins(id) ON DELETE CASCADE,
    INDEX idx_admin (admin_id),
    INDEX idx_unread (admin_id, is_read)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── Campaigns ───────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS campaigns (
    id CHAR(32) PRIMARY KEY,
    admin_id CHAR(32) NOT NULL,
    name VARCHAR(255) NOT NULL,
    type ENUM('drip','broadcast','triggered','ab_test') DEFAULT 'drip',
    trigger_type ENUM('manual','booking','form','date','webhook') DEFAULT 'manual',
    trigger_event VARCHAR(255),
    status ENUM('draft','scheduled','sending','sent','paused') DEFAULT 'draft',
    subject VARCHAR(255),
    body TEXT,
    audience JSON DEFAULT '[]',
    start_date DATETIME,
    end_date DATETIME,
    sent_count INT DEFAULT 0,
    open_count INT DEFAULT 0,
    click_count INT DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (admin_id) REFERENCES admins(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── Integrations ────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS integration_configs (
    id CHAR(32) PRIMARY KEY,
    admin_id CHAR(32) NOT NULL,
    integration VARCHAR(64) NOT NULL,
    config JSON DEFAULT '{}',
    enabled TINYINT(1) DEFAULT 0,
    UNIQUE KEY uniq_admin_integration (admin_id, integration),
    FOREIGN KEY (admin_id) REFERENCES admins(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── Team Invitations ────────────────────────────────────────
CREATE TABLE IF NOT EXISTS team_invitations (
    id CHAR(32) PRIMARY KEY,
    invited_by CHAR(32) NOT NULL,
    email VARCHAR(255) NOT NULL,
    name VARCHAR(255),
    role ENUM('admin','editor','viewer') DEFAULT 'viewer',
    token VARCHAR(128) UNIQUE NOT NULL,
    accepted TINYINT(1) DEFAULT 0,
    accepted_at DATETIME,
    user_id CHAR(32),
    expires_at DATETIME NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (invited_by) REFERENCES admins(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── Webhooks ────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS webhooks (
    id CHAR(32) PRIMARY KEY,
    admin_id CHAR(32) NOT NULL,
    url VARCHAR(500) NOT NULL,
    events JSON DEFAULT '[]',
    secret VARCHAR(255),
    is_active TINYINT(1) DEFAULT 1,
    last_triggered_at DATETIME,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (admin_id) REFERENCES admins(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── Workflows ───────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS workflows (
    id CHAR(32) PRIMARY KEY,
    admin_id CHAR(32) NOT NULL,
    name VARCHAR(255) NOT NULL,
    trigger_type ENUM('manual','booking','form','schedule') DEFAULT 'manual',
    trigger_config JSON DEFAULT '{}',
    steps JSON DEFAULT '[]',
    is_active TINYINT(1) DEFAULT 1,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (admin_id) REFERENCES admins(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── Invoices ────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS invoices (
    id CHAR(32) PRIMARY KEY,
    admin_id CHAR(32) NOT NULL,
    contact_id CHAR(32),
    invoice_number VARCHAR(64) UNIQUE NOT NULL,
    subtotal DECIMAL(10,2) DEFAULT 0,
    tax_rate DECIMAL(5,2) DEFAULT 0,
    tax_amount DECIMAL(10,2) DEFAULT 0,
    total DECIMAL(10,2) DEFAULT 0,
    currency VARCHAR(3) DEFAULT 'USD',
    status ENUM('draft','sent','paid','overdue','cancelled') DEFAULT 'draft',
    due_date DATE,
    paid_at DATETIME,
    notes TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (admin_id) REFERENCES admins(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── Products ────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS products (
    id CHAR(32) PRIMARY KEY,
    admin_id CHAR(32) NOT NULL,
    name VARCHAR(255) NOT NULL,
    description TEXT,
    price DECIMAL(10,2) DEFAULT 0,
    compare_price DECIMAL(10,2),
    sku VARCHAR(128),
    category VARCHAR(255),
    tags JSON DEFAULT '[]',
    images JSON DEFAULT '[]',
    stock INT DEFAULT 0,
    is_active TINYINT(1) DEFAULT 1,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (admin_id) REFERENCES admins(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── Orders ──────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS orders (
    id CHAR(32) PRIMARY KEY,
    admin_id CHAR(32) NOT NULL,
    order_number VARCHAR(64) UNIQUE NOT NULL,
    customer_name VARCHAR(255) NOT NULL,
    customer_email VARCHAR(255) NOT NULL,
    customer_phone VARCHAR(50),
    items JSON DEFAULT '[]',
    subtotal DECIMAL(10,2) DEFAULT 0,
    tax DECIMAL(10,2) DEFAULT 0,
    total DECIMAL(10,2) DEFAULT 0,
    status ENUM('pending','confirmed','shipped','delivered','cancelled','refunded') DEFAULT 'pending',
    payment_method VARCHAR(64),
    payment_status ENUM('pending','paid','failed','refunded') DEFAULT 'pending',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (admin_id) REFERENCES admins(id) ON DELETE CASCADE,
    INDEX idx_admin (admin_id),
    INDEX idx_number (order_number)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── Forms ───────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS forms (
    id CHAR(32) PRIMARY KEY,
    admin_id CHAR(32) NOT NULL,
    page_id CHAR(32),
    name VARCHAR(255) NOT NULL,
    description TEXT,
    fields JSON DEFAULT '[]',
    settings JSON DEFAULT '{}',
    success_message TEXT DEFAULT 'Thank you!',
    redirect_url VARCHAR(500),
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (admin_id) REFERENCES admins(id) ON DELETE CASCADE,
    FOREIGN KEY (page_id) REFERENCES pages(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS form_submissions (
    id CHAR(32) PRIMARY KEY,
    page_id CHAR(32),
    form_id CHAR(32),
    form_type VARCHAR(64) NOT NULL,
    data JSON DEFAULT '{}',
    ip_address VARCHAR(45),
    user_agent TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (page_id) REFERENCES pages(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── Surveys ─────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS surveys (
    id CHAR(32) PRIMARY KEY,
    admin_id CHAR(32) NOT NULL,
    name VARCHAR(255) NOT NULL,
    type ENUM('nps','csat','ces','custom') DEFAULT 'custom',
    questions JSON DEFAULT '[]',
    settings JSON DEFAULT '{}',
    response_count INT DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (admin_id) REFERENCES admins(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── Media ───────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS media (
    id CHAR(32) PRIMARY KEY,
    admin_id CHAR(32) NOT NULL,
    filename VARCHAR(500) NOT NULL,
    original_name VARCHAR(500),
    mime_type VARCHAR(128),
    size INT DEFAULT 0,
    url VARCHAR(500) NOT NULL,
    folder VARCHAR(255) DEFAULT '/',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (admin_id) REFERENCES admins(id) ON DELETE CASCADE,
    INDEX idx_admin (admin_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── Templates ───────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS templates (
    id CHAR(32) PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    category VARCHAR(128),
    thumbnail VARCHAR(500),
    sections JSON DEFAULT '[]',
    styles JSON DEFAULT '{}',
    is_premium TINYINT(1) DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── Blog ────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS blog_posts (
    id CHAR(32) PRIMARY KEY,
    admin_id CHAR(32) NOT NULL,
    title VARCHAR(255) NOT NULL,
    slug VARCHAR(255) NOT NULL,
    excerpt TEXT,
    content LONGTEXT,
    featured_image VARCHAR(500),
    author VARCHAR(255),
    status ENUM('draft','published','archived') DEFAULT 'draft',
    published_at DATETIME,
    meta JSON DEFAULT '{}',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (admin_id) REFERENCES admins(id) ON DELETE CASCADE,
    INDEX idx_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── Chat ────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS chat_messages (
    id CHAR(32) PRIMARY KEY,
    admin_id CHAR(32) NOT NULL,
    page_id CHAR(32),
    visitor_name VARCHAR(255),
    visitor_email VARCHAR(255),
    message TEXT NOT NULL,
    sender ENUM('visitor','admin','system') DEFAULT 'visitor',
    is_read TINYINT(1) DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (admin_id) REFERENCES admins(id) ON DELETE CASCADE,
    INDEX idx_admin (admin_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── Settings ────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS settings (
    id CHAR(32) PRIMARY KEY,
    admin_id CHAR(32),
    key_name VARCHAR(255) NOT NULL,
    value TEXT,
    type ENUM('text','textarea','number','boolean','json','color','select') DEFAULT 'text',
    group_name VARCHAR(128) DEFAULT 'general',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_key (key_name, admin_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── Audit Log ───────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS audit_log (
    id CHAR(32) PRIMARY KEY,
    admin_id CHAR(32),
    action VARCHAR(128) NOT NULL,
    entity VARCHAR(64),
    entity_id VARCHAR(128),
    ip_address VARCHAR(45),
    user_agent TEXT,
    metadata JSON,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_admin (admin_id),
    INDEX idx_action (action),
    INDEX idx_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── Backups ─────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS backups (
    id CHAR(32) PRIMARY KEY,
    filename VARCHAR(500) NOT NULL,
    size BIGINT DEFAULT 0,
    sha256 VARCHAR(64),
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── Maintenance ─────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS maintenance_mode (
    id CHAR(32) PRIMARY KEY,
    enabled TINYINT(1) DEFAULT 0,
    message TEXT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── Insert global settings ──────────────────────────────────
INSERT IGNORE INTO settings (id, key_name, value, type, group_name) VALUES
(generate_token(16), 'site_name', 'My Business', 'text', 'general'),
(generate_token(16), 'site_tagline', '', 'text', 'general'),
(generate_token(16), 'timezone', 'UTC', 'select', 'general'),
(generate_token(16), 'currency', 'USD', 'text', 'general'),
(generate_token(16), 'primary_color', '#3b82f6', 'color', 'appearance'),
(generate_token(16), 'smtp_host', '', 'text', 'email'),
(generate_token(16), 'smtp_port', '587', 'number', 'email'),
(generate_token(16), 'smtp_user', '', 'text', 'email'),
(generate_token(16), 'smtp_pass', '', 'text', 'email'),
(generate_token(16), 'smtp_from', 'noreply@yourdomain.com', 'text', 'email'),
(generate_token(16), 'smtp_secure', 'tls', 'text', 'email'),
(generate_token(16), 'whatsapp_number', '', 'text', 'whatsapp'),
(generate_token(16), 'whatsapp_message', 'Hello! How can I help you?', 'textarea', 'whatsapp'),
(generate_token(16), 'whatsapp_enabled', '0', 'boolean', 'whatsapp'),
(generate_token(16), 'whatsapp_position', 'right', 'text', 'whatsapp'),
(generate_token(16), 'whatsapp_api_token', '', 'text', 'whatsapp'),
(generate_token(16), 'chat_enabled', '0', 'boolean', 'chat'),
(generate_token(16), 'chat_title', 'Chat with us', 'text', 'chat'),
(generate_token(16), 'chat_welcome', 'Hi there!', 'textarea', 'chat'),
(generate_token(16), 'chat_color', '#3b82f6', 'color', 'chat'),
(generate_token(16), 'chat_position', 'right', 'text', 'chat'),
(generate_token(16), 'logo_url', '', 'text', 'appearance'),
(generate_token(16), 'favicon_url', '', 'text', 'appearance'),
(generate_token(16), 'custom_header', '', 'textarea', 'appearance'),
(generate_token(16), 'custom_footer', '', 'textarea', 'appearance'),
(generate_token(16), 'dark_mode_default', 'light', 'text', 'appearance'),
(generate_token(16), 'two_factor_enabled', '0', 'boolean', 'security'),
(generate_token(16), 'session_lifetime', '86400', 'number', 'security'),
(generate_token(16), 'max_login_attempts', '5', 'number', 'security'),
(generate_token(16), 'allowed_ips', '', 'text', 'security');

-- ── Maintenance ─────────────────────────────────────────────
INSERT IGNORE INTO maintenance_mode (id, enabled, message) VALUES (generate_token(16), 0, 'We are performing maintenance. Please check back soon.');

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
