-- Missing tables for full BookMe functionality
-- Safe to run multiple times (IF NOT EXISTS)

CREATE TABLE IF NOT EXISTS landing_blocks (
    id VARCHAR(64) PRIMARY KEY,
    page_id VARCHAR(64) NOT NULL,
    type VARCHAR(50) NOT NULL,
    content JSON DEFAULT '{}',
    styles JSON DEFAULT '{}',
    settings JSON DEFAULT '{}',
    sort_order INT DEFAULT 0,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_page (page_id, sort_order)
);

CREATE TABLE IF NOT EXISTS service_workers (
    id VARCHAR(64) PRIMARY KEY,
    admin_id VARCHAR(64) NOT NULL,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100),
    phone VARCHAR(20),
    bio TEXT,
    color VARCHAR(7) DEFAULT '#3b82f6',
    skills JSON DEFAULT '[]',
    is_active TINYINT(1) DEFAULT 1,
    sort_order INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_admin_active (admin_id, is_active)
);

CREATE TABLE IF NOT EXISTS resource_rooms (
    id VARCHAR(64) PRIMARY KEY,
    admin_id VARCHAR(64) NOT NULL,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    color VARCHAR(7) DEFAULT '#10b981',
    capacity INT DEFAULT 1,
    location VARCHAR(200),
    equipment JSON DEFAULT '[]',
    is_active TINYINT(1) DEFAULT 1,
    sort_order INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_admin_active (admin_id, is_active)
);

CREATE TABLE IF NOT EXISTS resource_bookings (
    id VARCHAR(64) PRIMARY KEY,
    admin_id VARCHAR(64) NOT NULL,
    resource_id VARCHAR(64) NOT NULL,
    booking_id VARCHAR(64),
    customer_name VARCHAR(100),
    customer_email VARCHAR(100),
    booking_date DATE NOT NULL,
    start_time TIME NOT NULL,
    end_time TIME NOT NULL,
    status ENUM('pending','confirmed','cancelled','completed') DEFAULT 'pending',
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_resource_date (resource_id, booking_date)
);

CREATE TABLE IF NOT EXISTS chat_sessions (
    id VARCHAR(64) PRIMARY KEY,
    admin_id VARCHAR(64) NOT NULL,
    visitor_name VARCHAR(100),
    visitor_email VARCHAR(100),
    visitor_phone VARCHAR(20),
    visitor_ip VARCHAR(45),
    page_url VARCHAR(500),
    referrer VARCHAR(500),
    device_type VARCHAR(20),
    browser VARCHAR(50),
    status ENUM('active','closed','archived') DEFAULT 'active',
    started_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    ended_at DATETIME NULL,
    INDEX idx_admin_status (admin_id, status),
    INDEX idx_created (admin_id, started_at DESC)
);

CREATE TABLE IF NOT EXISTS chat_messages (
    id VARCHAR(64) PRIMARY KEY,
    session_id VARCHAR(64) NOT NULL,
    sender_type ENUM('visitor','admin','bot') NOT NULL,
    message TEXT NOT NULL,
    message_type ENUM('text','image','file','link') DEFAULT 'text',
    is_read TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_session (session_id, created_at)
);

CREATE TABLE IF NOT EXISTS chat_rules (
    id VARCHAR(64) PRIMARY KEY,
    admin_id VARCHAR(64) NOT NULL,
    name VARCHAR(100) NOT NULL,
    trigger_type ENUM('greeting','keyword','regex','intent') DEFAULT 'keyword',
    trigger_value TEXT,
    response TEXT NOT NULL,
    actions JSON DEFAULT '[]',
    is_active TINYINT(1) DEFAULT 1,
    sort_order INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_admin_active (admin_id, is_active)
);

CREATE TABLE IF NOT EXISTS sales_leads (
    id VARCHAR(64) PRIMARY KEY,
    admin_id VARCHAR(64) NOT NULL,
    name VARCHAR(100),
    email VARCHAR(100),
    phone VARCHAR(20),
    source VARCHAR(50),
    status ENUM('new','contacted','qualified','proposal','won','lost') DEFAULT 'new',
    score INT DEFAULT 0,
    notes TEXT,
    customer_id VARCHAR(64),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_admin_status (admin_id, status),
    INDEX idx_score (admin_id, score DESC)
);

CREATE TABLE IF NOT EXISTS email_templates (
    id VARCHAR(64) PRIMARY KEY,
    admin_id VARCHAR(64) NOT NULL,
    name VARCHAR(100) NOT NULL,
    subject VARCHAR(200) NOT NULL,
    body TEXT NOT NULL,
    category VARCHAR(50) DEFAULT 'general',
    variables JSON DEFAULT '[]',
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_admin_cat (admin_id, category)
);

CREATE TABLE IF NOT EXISTS notes (
    id VARCHAR(64) PRIMARY KEY,
    admin_id VARCHAR(64) NOT NULL,
    title VARCHAR(200),
    content TEXT,
    note_type ENUM('general','booking','customer','followup') DEFAULT 'general',
    related_type VARCHAR(50),
    related_id VARCHAR(64),
    is_pinned TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_admin (admin_id, created_at DESC)
);

CREATE TABLE IF NOT EXISTS media_files (
    id VARCHAR(64) PRIMARY KEY,
    admin_id VARCHAR(64) NOT NULL,
    file_name VARCHAR(255) NOT NULL,
    original_name VARCHAR(255),
    file_path VARCHAR(500) NOT NULL,
    file_size INT DEFAULT 0,
    mime_type VARCHAR(100),
    file_type ENUM('image','video','document','other') DEFAULT 'other',
    width INT,
    height INT,
    folder VARCHAR(100) DEFAULT 'general',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_admin_folder (admin_id, folder)
);

CREATE TABLE IF NOT EXISTS notification_history (
    id VARCHAR(64) PRIMARY KEY,
    admin_id VARCHAR(64) NOT NULL,
    channel VARCHAR(20) NOT NULL,
    recipient VARCHAR(255) NOT NULL,
    subject VARCHAR(200),
    body TEXT,
    template_id VARCHAR(64),
    related_type VARCHAR(50),
    related_id VARCHAR(64),
    status ENUM('queued','sent','failed','delivered','bounced') DEFAULT 'queued',
    error_message TEXT,
    sent_at DATETIME,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_admin_created (admin_id, created_at DESC),
    INDEX idx_status (status)
);

CREATE TABLE IF NOT EXISTS automation_rules (
    id VARCHAR(64) PRIMARY KEY,
    admin_id VARCHAR(64) NOT NULL,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    trigger_event VARCHAR(50) NOT NULL,
    trigger_conditions JSON DEFAULT '{}',
    actions JSON DEFAULT '[]',
    is_active TINYINT(1) DEFAULT 1,
    execution_count INT DEFAULT 0,
    last_executed DATETIME,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_admin_active (admin_id, is_active)
);

CREATE TABLE IF NOT EXISTS workflow_templates (
    id VARCHAR(64) PRIMARY KEY,
    admin_id VARCHAR(64) NOT NULL,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    trigger_event VARCHAR(50) NOT NULL,
    steps JSON NOT NULL,
    is_active TINYINT(1) DEFAULT 1,
    usage_count INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_admin_active (admin_id, is_active)
);

CREATE TABLE IF NOT EXISTS video_widgets (
    id VARCHAR(64) PRIMARY KEY,
    admin_id VARCHAR(64) NOT NULL,
    title VARCHAR(200),
    platform ENUM('youtube','vimeo','custom') DEFAULT 'youtube',
    video_url VARCHAR(500) NOT NULL,
    embed_code TEXT,
    autoplay TINYINT(1) DEFAULT 0,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_admin_active (admin_id, is_active)
);

CREATE TABLE IF NOT EXISTS page_visits (
    id VARCHAR(64) PRIMARY KEY,
    admin_id VARCHAR(64) NOT NULL,
    page_slug VARCHAR(100),
    page_url VARCHAR(500),
    visitor_ip VARCHAR(45),
    visitor_email VARCHAR(100),
    referrer VARCHAR(500),
    device_type VARCHAR(20),
    browser VARCHAR(50),
    country VARCHAR(50),
    city VARCHAR(50),
    visited_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_admin_page (admin_id, page_slug, visited_at DESC),
    INDEX idx_visitor (visitor_ip, visited_at DESC)
);

CREATE TABLE IF NOT EXISTS wa_queue (
    id VARCHAR(64) PRIMARY KEY,
    admin_id VARCHAR(64) NOT NULL,
    phone VARCHAR(20) NOT NULL,
    message TEXT NOT NULL,
    media_url VARCHAR(500),
    status ENUM('pending','sent','failed','delivered') DEFAULT 'pending',
    error_message TEXT,
    scheduled_at DATETIME,
    sent_at DATETIME,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_status_created (status, created_at)
);

CREATE TABLE IF NOT EXISTS email_queue (
    id VARCHAR(64) PRIMARY KEY,
    admin_id VARCHAR(64) NOT NULL,
    to_email VARCHAR(255) NOT NULL,
    to_name VARCHAR(100),
    subject VARCHAR(200),
    body TEXT NOT NULL,
    from_email VARCHAR(255),
    template_id VARCHAR(64),
    status ENUM('queued','sending','sent','failed','bounced') DEFAULT 'queued',
    error_message TEXT,
    priority INT DEFAULT 0,
    attempts INT DEFAULT 0,
    sent_at DATETIME,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_status_priority (status, priority DESC, created_at)
);

CREATE TABLE IF NOT EXISTS ticket_replies (
    id VARCHAR(64) PRIMARY KEY,
    ticket_id VARCHAR(64) NOT NULL,
    admin_id VARCHAR(64) NOT NULL,
    sender_type ENUM('customer','support','system') DEFAULT 'support',
    message TEXT NOT NULL,
    attachment_url VARCHAR(500),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_ticket (ticket_id, created_at)
);

CREATE TABLE IF NOT EXISTS notification_templates (
    id VARCHAR(64) PRIMARY KEY,
    admin_id VARCHAR(64) NOT NULL,
    name VARCHAR(100) NOT NULL,
    channel VARCHAR(20) NOT NULL,
    subject VARCHAR(200),
    body TEXT NOT NULL,
    variables JSON DEFAULT '[]',
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_admin_channel (admin_id, channel)
);

CREATE TABLE IF NOT EXISTS file_uploads (
    id VARCHAR(64) PRIMARY KEY,
    admin_id VARCHAR(64) NOT NULL,
    file_name VARCHAR(255) NOT NULL,
    original_name VARCHAR(255),
    file_path VARCHAR(500) NOT NULL,
    file_size INT DEFAULT 0,
    mime_type VARCHAR(100),
    related_type VARCHAR(50),
    related_id VARCHAR(64),
    uploaded_by VARCHAR(64),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_admin_related (admin_id, related_type, related_id)
);

CREATE TABLE IF NOT EXISTS worker_schedules (
    id VARCHAR(64) PRIMARY KEY,
    worker_id VARCHAR(64) NOT NULL,
    admin_id VARCHAR(64) NOT NULL,
    day_of_week INT NOT NULL,
    start_time TIME NOT NULL,
    end_time TIME NOT NULL,
    is_available TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_worker (worker_id, day_of_week)
);

CREATE TABLE IF NOT EXISTS worker_time_off (
    id VARCHAR(64) PRIMARY KEY,
    worker_id VARCHAR(64) NOT NULL,
    admin_id VARCHAR(64) NOT NULL,
    reason VARCHAR(200),
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    is_approved TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_worker_dates (worker_id, start_date, end_date)
);

CREATE TABLE IF NOT EXISTS support_tickets (
    id VARCHAR(64) PRIMARY KEY,
    admin_id VARCHAR(64) NOT NULL,
    ticket_number VARCHAR(50) UNIQUE,
    customer_name VARCHAR(100),
    customer_email VARCHAR(100),
    customer_phone VARCHAR(20),
    subject VARCHAR(200) NOT NULL,
    priority ENUM('low','medium','high','urgent') DEFAULT 'medium',
    status ENUM('open','in_progress','resolved','closed') DEFAULT 'open',
    reply_count INT DEFAULT 0,
    last_reply_at DATETIME,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_admin_status (admin_id, status),
    INDEX idx_number (ticket_number)
);

CREATE TABLE IF NOT EXISTS meeting_records (
    id VARCHAR(64) PRIMARY KEY,
    admin_id VARCHAR(64) NOT NULL,
    booking_id VARCHAR(64),
    title VARCHAR(200) NOT NULL,
    platform ENUM('jitsi','google_meet','zoom','custom') DEFAULT 'jitsi',
    meeting_url VARCHAR(500),
    meeting_id VARCHAR(100),
    start_time DATETIME NOT NULL,
    end_time DATETIME,
    status ENUM('scheduled','started','ended','cancelled') DEFAULT 'scheduled',
    recording_url VARCHAR(500),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_admin_booking (admin_id, booking_id)
);

INSERT IGNORE INTO settings (id, admin_id, key_name, key_value, type) VALUES
('default-chat-title', 'system', 'chat_title', 'Chat with us', 'string'),
('default-chat-welcome', 'system', 'chat_welcome', 'Hi! How can I help you today?', 'text'),
('default-chat-color', 'system', 'chat_color', '#2563eb', 'string'),
('default-whatsapp', 'system', 'whatsapp_number', '', 'string'),
('default-whatsapp-msg', 'system', 'whatsapp_message', 'Hi! I have a question.', 'text');
