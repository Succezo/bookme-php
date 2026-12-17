-- BookMe Database Schema
-- Run this on MySQL/MariaDB

CREATE TABLE IF NOT EXISTS users (
    id VARCHAR(64) PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin','staff','user') DEFAULT 'user',
    phone VARCHAR(20),
    avatar VARCHAR(255),
    last_login DATETIME,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS admins (
    id VARCHAR(64) PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role VARCHAR(20) DEFAULT 'admin',
    avatar VARCHAR(255),
    api_token VARCHAR(64),
    last_login DATETIME,
    deleted_at DATETIME,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS customers (
    id VARCHAR(64) PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150),
    phone VARCHAR(20) NOT NULL,
    address TEXT,
    city VARCHAR(100),
    country VARCHAR(100) DEFAULT 'IN',
    gstin VARCHAR(20),
    notes TEXT,
    tags JSON,
    loyalty_points INT DEFAULT 0,
    is_active TINYINT(1) DEFAULT 1,
    created_by VARCHAR(64),
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS categories (
    id VARCHAR(64) PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    color VARCHAR(20) DEFAULT '#3b82f6',
    parent_id VARCHAR(64),
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS suppliers (
    id VARCHAR(64) PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    contact_person VARCHAR(100),
    email VARCHAR(150),
    phone VARCHAR(20),
    address TEXT,
    gstin VARCHAR(20),
    notes TEXT,
    is_active TINYINT(1) DEFAULT 1,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS products (
    id VARCHAR(64) PRIMARY KEY,
    name VARCHAR(200) NOT NULL,
    sku VARCHAR(50),
    barcode VARCHAR(50),
    description TEXT,
    category_id VARCHAR(64),
    supplier_id VARCHAR(64),
    cost_price DECIMAL(10,2) DEFAULT 0,
    selling_price DECIMAL(10,2) NOT NULL,
    tax_rate DECIMAL(5,2) DEFAULT 0,
    discount_percent DECIMAL(5,2) DEFAULT 0,
    stock_quantity INT DEFAULT 0,
    reorder_level INT DEFAULT 10,
    unit VARCHAR(20) DEFAULT 'pcs',
    weight DECIMAL(10,3),
    images JSON,
    expiry_date DATE,
    batch_number VARCHAR(50),
    hsn_code VARCHAR(20),
    is_active TINYINT(1) DEFAULT 1,
    created_by VARCHAR(64),
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_sku (sku),
    INDEX idx_barcode (barcode),
    INDEX idx_category (category_id),
    FULLTEXT idx_name (name) WITH PARSER ngram
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS inventory_movements (
    id VARCHAR(64) PRIMARY KEY,
    product_id VARCHAR(64) NOT NULL,
    type ENUM('purchase','sale','adjustment','return','transfer') NOT NULL,
    quantity INT NOT NULL,
    notes TEXT,
    reference_type VARCHAR(50),
    reference_id VARCHAR(64),
    created_by VARCHAR(64),
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_product (product_id, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS purchases (
    id VARCHAR(64) PRIMARY KEY,
    supplier_id VARCHAR(64),
    reference_number VARCHAR(50),
    items JSON,
    subtotal DECIMAL(10,2) DEFAULT 0,
    tax_amount DECIMAL(10,2) DEFAULT 0,
    discount_amount DECIMAL(10,2) DEFAULT 0,
    total_amount DECIMAL(10,2) NOT NULL,
    paid_amount DECIMAL(10,2) DEFAULT 0,
    payment_status ENUM('pending','partial','paid') DEFAULT 'pending',
    notes TEXT,
    created_by VARCHAR(64),
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS services (
    id VARCHAR(64) PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    duration INT DEFAULT 60,
    price DECIMAL(10,2) DEFAULT 0,
    color VARCHAR(20) DEFAULT '#3b82f6',
    is_active TINYINT(1) DEFAULT 1,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS staff (
    id VARCHAR(64) PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150),
    phone VARCHAR(20),
    role VARCHAR(50) DEFAULT 'Staff',
    color VARCHAR(20) DEFAULT '#10b981',
    available TINYINT(1) DEFAULT 1,
    working_hours JSON,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS staff_schedules (
    id VARCHAR(64) PRIMARY KEY,
    staff_id VARCHAR(64) NOT NULL,
    day_of_week TINYINT(1),
    start_time TIME,
    end_time TIME,
    break_start TIME,
    break_end TIME,
    is_available TINYINT(1) DEFAULT 1,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_staff (staff_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS staff_time_off (
    id VARCHAR(64) PRIMARY KEY,
    staff_id VARCHAR(64) NOT NULL,
    start_date DATETIME NOT NULL,
    end_date DATETIME NOT NULL,
    reason VARCHAR(255),
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_staff (staff_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS bookings (
    id VARCHAR(64) PRIMARY KEY,
    customer_id VARCHAR(64),
    customer_name VARCHAR(100) NOT NULL,
    customer_email VARCHAR(150),
    customer_phone VARCHAR(20),
    service_id VARCHAR(64),
    service_name VARCHAR(100),
    staff_id VARCHAR(64),
    date DATE NOT NULL,
    time TIME NOT NULL,
    duration INT DEFAULT 60,
    status ENUM('confirmed','pending','completed','cancelled') DEFAULT 'confirmed',
    notes TEXT,
    color VARCHAR(20) DEFAULT '#3b82f6',
    reminders_sent JSON,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_date (date),
    INDEX idx_status (status),
    INDEX idx_staff (staff_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS meetings (
    id VARCHAR(64) PRIMARY KEY,
    title VARCHAR(200) NOT NULL,
    description TEXT,
    meeting_type ENUM('video','phone','inperson') DEFAULT 'video',
    start_time DATETIME NOT NULL,
    end_time DATETIME,
    participants JSON,
    organizer_id VARCHAR(64),
    meet_link VARCHAR(500),
    meet_platform VARCHAR(50),
    status ENUM('scheduled','in_progress','completed','cancelled') DEFAULT 'scheduled',
    reminders_sent JSON,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS invoices (
    id VARCHAR(64) PRIMARY KEY,
    invoice_number VARCHAR(50) UNIQUE NOT NULL,
    customer_id VARCHAR(64),
    customer_name VARCHAR(100) NOT NULL,
    customer_phone VARCHAR(20),
    customer_address TEXT,
    customer_gstin VARCHAR(20),
    items JSON NOT NULL,
    subtotal DECIMAL(10,2) DEFAULT 0,
    tax_amount DECIMAL(10,2) DEFAULT 0,
    discount_amount DECIMAL(10,2) DEFAULT 0,
    round_off DECIMAL(10,2) DEFAULT 0,
    total_amount DECIMAL(10,2) NOT NULL,
    paid_amount DECIMAL(10,2) DEFAULT 0,
    balance_amount DECIMAL(10,2) DEFAULT 0,
    payment_status ENUM('pending','partial','paid','overdue','cancelled') DEFAULT 'pending',
    payment_method ENUM('cash','upi','card','bank_transfer','cheque','other') DEFAULT 'cash',
    payment_details JSON,
    terms_conditions TEXT,
    notes TEXT,
    qr_code_data TEXT,
    created_by VARCHAR(64),
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    due_date DATE,
    paid_at DATETIME,
    INDEX idx_invoice_number (invoice_number),
    INDEX idx_customer (customer_id),
    INDEX idx_status (payment_status),
    INDEX idx_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS payments (
    id VARCHAR(64) PRIMARY KEY,
    invoice_id VARCHAR(64) NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    method ENUM('cash','upi','card','bank_transfer','cheque','other') DEFAULT 'cash',
    reference VARCHAR(100),
    notes TEXT,
    created_by VARCHAR(64),
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_invoice (invoice_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS sales (
    id VARCHAR(64) PRIMARY KEY,
    invoice_number VARCHAR(50),
    items JSON,
    subtotal DECIMAL(10,2) DEFAULT 0,
    tax_amount DECIMAL(10,2) DEFAULT 0,
    discount_amount DECIMAL(10,2) DEFAULT 0,
    total_amount DECIMAL(10,2) NOT NULL,
    payment_method ENUM('cash','upi','card','bank_transfer','other') DEFAULT 'cash',
    customer_id VARCHAR(64),
    created_by VARCHAR(64),
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS pages (
    id VARCHAR(64) PRIMARY KEY,
    admin_id VARCHAR(64) NOT NULL,
    title VARCHAR(200) NOT NULL,
    slug VARCHAR(100) NOT NULL,
    content JSON DEFAULT '[]',
    seo JSON DEFAULT '{}',
    status ENUM('draft','published') DEFAULT 'draft',
    is_published TINYINT DEFAULT 0,
    published_at DATETIME NULL,
    theme JSON DEFAULT '{}',
    custom_css TEXT,
    views INT DEFAULT 0,
    deleted_at DATETIME NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_slug_admin (slug, admin_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS landing_pages (
    id VARCHAR(64) PRIMARY KEY,
    title VARCHAR(200) NOT NULL,
    slug VARCHAR(100) UNIQUE NOT NULL,
    description TEXT,
    blocks JSON DEFAULT '[]',
    status ENUM('draft','published') DEFAULT 'draft',
    seo_title VARCHAR(200),
    seo_description TEXT,
    og_image VARCHAR(500),
    views INT DEFAULT 0,
    is_published TINYINT DEFAULT 0,
    published_at DATETIME NULL,
    admin_id VARCHAR(64),
    theme JSON,
    custom_css TEXT,
    created_by VARCHAR(64),
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS contact_forms (
    id VARCHAR(64) PRIMARY KEY,
    form_name VARCHAR(100) NOT NULL,
    landing_page_id VARCHAR(64),
    fields JSON DEFAULT '[]',
    settings JSON,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS form_submissions (
    id VARCHAR(64) PRIMARY KEY,
    form_id VARCHAR(64) NOT NULL,
    data JSON NOT NULL,
    ip_address VARCHAR(45),
    user_agent TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_form (form_id, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS reminders (
    id VARCHAR(64) PRIMARY KEY,
    related_type ENUM('booking','meeting','invoice') NOT NULL,
    related_id VARCHAR(64) NOT NULL,
    reminder_type ENUM('email','whatsapp','sms','push') NOT NULL,
    send_at DATETIME NOT NULL,
    sent_at DATETIME,
    status ENUM('pending','sent','failed','cancelled') DEFAULT 'pending',
    message TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_reminder (status, send_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS audit_log (
    id VARCHAR(64) PRIMARY KEY,
    admin_id VARCHAR(64),
    action VARCHAR(100) NOT NULL,
    entity_type VARCHAR(50),
    entity_id VARCHAR(64),
    ip_address VARCHAR(45),
    user_agent VARCHAR(255),
    details JSON,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_admin (admin_id),
    INDEX idx_action (action)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS settings (
    key_name VARCHAR(100) PRIMARY KEY,
    value TEXT,
    admin_id VARCHAR(64) DEFAULT 'global',
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ═══════════════════════════════════════════════════════════
-- INDIAN PAYMENT GATEWAY TABLES
-- ═══════════════════════════════════════════════════════════

CREATE TABLE IF NOT EXISTS payment_transactions (
    id VARCHAR(64) PRIMARY KEY,
    invoice_id VARCHAR(64) NOT NULL,
    gateway VARCHAR(50) NOT NULL,
    gateway_txn_id VARCHAR(255),
    amount DECIMAL(12,2) NOT NULL,
    currency VARCHAR(10) DEFAULT 'INR',
    status ENUM('pending','processing','completed','failed','cancelled','refunded') DEFAULT 'pending',
    payment_method VARCHAR(50) DEFAULT '',
    customer_id VARCHAR(64),
    gateway_response JSON,
    verified_at DATETIME,
    paid_at DATETIME,
    admin_id VARCHAR(64) NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_invoice (invoice_id),
    INDEX idx_gateway (gateway),
    INDEX idx_status (status),
    INDEX idx_created (created_at)
);

CREATE TABLE IF NOT EXISTS payment_refunds (
    id VARCHAR(64) PRIMARY KEY,
    invoice_id VARCHAR(64) NOT NULL,
    transaction_id VARCHAR(64),
    amount DECIMAL(12,2) NOT NULL,
    gateway VARCHAR(50) NOT NULL,
    gateway_refund_id VARCHAR(255),
    reason TEXT,
    status ENUM('pending','processing','completed','failed') DEFAULT 'pending',
    admin_id VARCHAR(64) NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_invoice (invoice_id),
    INDEX idx_status (status)
);

CREATE TABLE IF NOT EXISTS shipment_settings (
    id VARCHAR(64) PRIMARY KEY,
    admin_id VARCHAR(64) NOT NULL,
    courier VARCHAR(50) NOT NULL,
    is_enabled TINYINT(1) DEFAULT 1,
    is_default TINYINT(1) DEFAULT 0,
    config JSON,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_admin (admin_id)
);

CREATE TABLE IF NOT EXISTS shipments (
    id VARCHAR(64) PRIMARY KEY,
    admin_id VARCHAR(64) NOT NULL,
    order_id VARCHAR(100),
    invoice_id VARCHAR(64),
    customer_id VARCHAR(64),
    courier VARCHAR(50) NOT NULL,
    tracking_id VARCHAR(100),
    awb_number VARCHAR(100),
    origin_pincode VARCHAR(10),
    destination_pincode VARCHAR(10),
    weight DECIMAL(8,2),
    dimensions JSON,
    declared_value DECIMAL(12,2) DEFAULT 0,
    cod_amount DECIMAL(12,2) DEFAULT 0,
    status ENUM('pending','picked','in_transit','out_for_delivery','delivered','cancelled','returned','failed') DEFAULT 'pending',
    tracking_url TEXT,
    estimated_delivery DATE,
    last_tracked_at DATETIME,
    cancelled_at DATETIME,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_tracking (tracking_id),
    INDEX idx_courier (courier),
    INDEX idx_status (status),
    INDEX idx_customer (customer_id)
);

CREATE TABLE IF NOT EXISTS shipment_tracking_events (
    id VARCHAR(64) PRIMARY KEY,
    shipment_id VARCHAR(64) NOT NULL,
    status VARCHAR(100),
    description TEXT,
    location VARCHAR(255),
    event_time DATETIME,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_shipment (shipment_id)
);

-- ═══════════════════════════════════════════════════════════
-- DEFAULT SETTINGS FOR INDIAN GATEWAYS
-- ═══════════════════════════════════════════════════════════

INSERT IGNORE INTO settings (key_name, value, group_name, description)
VALUES
    ('business_gstin', '', 'business', 'Business GSTIN number'),
    ('business_pan', '', 'business', 'Business PAN number'),
    ('business_upi_id', '', 'payments', 'Business UPI ID (e.g. name@ybl)'),
    ('razorpay_key_id', '', 'payments', 'Razorpay Key ID'),
    ('razorpay_key_secret', '', 'payments', 'Razorpay Key Secret'),
    ('razorpay_webhook_secret', '', 'payments', 'Razorpay Webhook Secret'),
    ('razorpay_env', 'sandbox', 'payments', 'Razorpay Environment (sandbox/production)'),
    ('phonepe_client_id', '', 'payments', 'PhonePe Client ID'),
    ('phonepe_client_version', '1', 'payments', 'PhonePe Client Version'),
    ('phonepe_client_secret', '', 'payments', 'PhonePe Client Secret'),
    ('phonepe_env', 'sandbox', 'payments', 'PhonePe Environment (sandbox/production)'),
    ('paytm_merchant_id', '', 'payments', 'Paytm Merchant ID'),
    ('paytm_merchant_key', '', 'payments', 'Paytm Merchant Key'),
    ('paytm_merchant_website', 'DEFAULT', 'payments', 'Paytm Merchant Website'),
    ('paytm_env', 'sandbox', 'payments', 'Paytm Environment (sandbox/production)'),
    ('delhivery_api_key', '', 'shipments', 'Delhivery API Key'),
    ('delhivery_env', 'testing', 'shipments', 'Delhivery Environment (testing/production)'),
    ('shiprocket_email', '', 'shipments', 'Shiprocket Email'),
    ('shiprocket_password', '', 'shipments', 'Shiprocket Password'),
    ('bluedart_api_key', '', 'shipments', 'BlueDart API Key'),
    ('bluedart_license_key', '', 'shipments', 'BlueDart License Key'),
    ('bluedart_login_id', '', 'shipments', 'BlueDart Login ID'),
    ('bluedart_env', 'testing', 'shipments', 'BlueDart Environment (testing/production)'),
    ('indiapost_api_key', '', 'shipments', 'India Post API Key'),
    ('default_courier', 'delhivery', 'shipments', 'Default courier for shipments'),
    ('auto_assign_courier', '1', 'shipments', 'Auto-assign courier based on serviceability'),
    ('sms_provider', '', 'notifications', 'SMS Provider (twilio/msg91/textlocal/vonage)'),
    ('sms_api_key', '', 'notifications', 'SMS API Key'),
    ('sms_api_secret', '', 'notifications', 'SMS API Secret'),
    ('sms_sender_id', '', 'notifications', 'SMS Sender ID (6 chars, e.g. TXTMSG)');

-- ═══════════════════════════════════════════════════════════
-- GOOGLE WORKSPACE & GMB TABLES
-- ═══════════════════════════════════════════════════════════

CREATE TABLE IF NOT EXISTS gmail_contacts (
    id VARCHAR(32) PRIMARY KEY,
    admin_id VARCHAR(32),
    name VARCHAR(255),
    email VARCHAR(255),
    phone VARCHAR(20),
    company VARCHAR(255),
    google_id VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_admin (admin_id),
    INDEX idx_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS gmb_reviews (
    id VARCHAR(32) PRIMARY KEY,
    admin_id VARCHAR(32),
    review_id VARCHAR(255),
    location_name VARCHAR(255),
    reviewer_name VARCHAR(255),
    rating INT DEFAULT 0,
    comment TEXT,
    reply TEXT,
    replied_at TIMESTAMP NULL,
    review_time TIMESTAMP NULL,
    source VARCHAR(50) DEFAULT 'google_my_business',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_admin (admin_id),
    INDEX idx_rating (rating)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS gmb_settings (
    id VARCHAR(32) PRIMARY KEY,
    admin_id VARCHAR(32),
    location_name VARCHAR(255),
    account_id VARCHAR(255),
    access_token TEXT,
    last_sync TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_admin (admin_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS external_events (
    id VARCHAR(32) PRIMARY KEY,
    admin_id VARCHAR(32),
    source VARCHAR(50),
    external_id VARCHAR(255),
    title VARCHAR(255),
    start_time DATETIME,
    end_time DATETIME,
    metadata TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_admin (admin_id),
    INDEX idx_source (source)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ═══════════════════════════════════════════════════════════
-- MICROSOFT 365 TABLES
-- ═══════════════════════════════════════════════════════════

CREATE TABLE IF NOT EXISTS outlook_contacts (
    id VARCHAR(32) PRIMARY KEY,
    admin_id VARCHAR(32),
    first_name VARCHAR(255),
    last_name VARCHAR(255),
    email VARCHAR(255),
    phone VARCHAR(20),
    company VARCHAR(255),
    title VARCHAR(255),
    outlook_id VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_admin (admin_id),
    INDEX idx_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ═══════════════════════════════════════════════════════════
-- ROLES & PERMISSIONS TABLES
-- ═══════════════════════════════════════════════════════════

CREATE TABLE IF NOT EXISTS roles (
    id VARCHAR(32) PRIMARY KEY,
    admin_id VARCHAR(32),
    name VARCHAR(100) NOT NULL,
    description TEXT,
    permissions JSON,
    is_system TINYINT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL,
    INDEX idx_admin (admin_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS role_assignments (
    id VARCHAR(32) PRIMARY KEY,
    user_id VARCHAR(32),
    role_id VARCHAR(32),
    admin_id VARCHAR(32),
    assigned_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL,
    UNIQUE KEY uniq_assignment (user_id, role_id),
    INDEX idx_user (user_id),
    INDEX idx_role (role_id),
    INDEX idx_admin (admin_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ═══════════════════════════════════════════════════════════
-- ROLE PERMISSIONS
-- Add google/microsoft/roles to settings default
INSERT IGNORE INTO settings (id, admin_id, \`key\`, value, group_key, created_at) VALUES
(UUID(), 'system', 'google_client_id', '', 'google', NOW()),
(UUID(), 'system', 'google_client_secret', '', 'google', NOW()),
(UUID(), 'system', 'gmb_access_token', '', 'google', NOW()),
(UUID(), 'system', 'ms_client_id', '', 'microsoft', NOW()),
(UUID(), 'system', 'ms_client_secret', '', 'microsoft', NOW()),
(UUID(), 'system', 'ms_tenant_id', '', 'microsoft', NOW()),
(UUID(), 'system', 'ms_access_token', '', 'microsoft', NOW());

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

-- Form submissions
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

-- Chat messages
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

-- Notifications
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

-- Meeting reminders
CREATE TABLE IF NOT EXISTS meeting_reminders (
    id VARCHAR(64) PRIMARY KEY,
    meeting_id VARCHAR(64) NOT NULL,
    type ENUM('email','whatsapp','sms') DEFAULT 'email',
    scheduled_for DATETIME,
    sent_at DATETIME,
    status ENUM('pending','sent','failed') DEFAULT 'pending',
    INDEX idx_meeting (meeting_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Chatbot conversations
CREATE TABLE IF NOT EXISTS chat_conversations (
    id VARCHAR(64) PRIMARY KEY,
    session_id VARCHAR(64),
    phone VARCHAR(50),
    messages JSON DEFAULT '[]',
    status VARCHAR(50) DEFAULT 'open',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Admin panel settings
CREATE TABLE IF NOT EXISTS admin_settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    admin_id VARCHAR(64),
    setting_key VARCHAR(100),
    setting_value TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_admin_setting (admin_id, setting_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Landing page blocks (legacy/compatibility)
CREATE TABLE IF NOT EXISTS landing_blocks (
    id VARCHAR(64) PRIMARY KEY,
    landing_page_id VARCHAR(64),
    admin_id VARCHAR(64) NOT NULL,
    type VARCHAR(100),
    content JSON DEFAULT '{}',
    styles JSON DEFAULT '{}',
    settings JSON DEFAULT '{}',
    sort_order INT DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_page (landing_page_id, sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
