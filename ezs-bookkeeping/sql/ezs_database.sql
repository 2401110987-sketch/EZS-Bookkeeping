-- ============================================================
-- EZS Bookkeeping Services — Database Schema (Revised)
-- ============================================================

CREATE DATABASE IF NOT EXISTS ezs_bookkeeping
  DEFAULT CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE ezs_bookkeeping;

-- ============================================================
-- TABLE: users
-- Stores login credentials and role for every system user.
-- role = 'admin' (staff) or 'client' (business owner)
-- ============================================================
CREATE TABLE IF NOT EXISTS users (
    id          INT UNSIGNED    AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(100)    NOT NULL,
    email       VARCHAR(150)    NOT NULL UNIQUE,
    password    VARCHAR(255)    NOT NULL,
    role        ENUM('admin','client') NOT NULL DEFAULT 'client',
    is_active   TINYINT(1)      NOT NULL DEFAULT 1,
    created_at  DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at  DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_email (email),
    INDEX idx_role  (role)
) ENGINE=InnoDB;

-- ============================================================
-- TABLE: clients
-- Extended business profile linked 1-to-1 with a user account.
-- ============================================================
CREATE TABLE IF NOT EXISTS clients (
    id          INT UNSIGNED    AUTO_INCREMENT PRIMARY KEY,
    user_id     INT UNSIGNED    NOT NULL UNIQUE,
    company     VARCHAR(150),
    phone       VARCHAR(30),
    address     TEXT,
    tin_number  VARCHAR(50),
    status      ENUM('active','inactive','suspended') NOT NULL DEFAULT 'active',
    notes       TEXT,
    created_at  DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at  DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_status (status)
) ENGINE=InnoDB;

-- ============================================================
-- TABLE: services
-- ============================================================
CREATE TABLE IF NOT EXISTS services (
    id          INT UNSIGNED    AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(100)    NOT NULL,
    system_key  VARCHAR(50)     NOT NULL UNIQUE,
    description TEXT,
    is_active   TINYINT(1)      NOT NULL DEFAULT 1
) ENGINE=InnoDB;

-- ============================================================
-- TABLE: service_requests
-- Each transaction/job submitted by a client.
-- ============================================================
CREATE TABLE IF NOT EXISTS service_requests (
    id              INT UNSIGNED    AUTO_INCREMENT PRIMARY KEY,
    client_id       INT UNSIGNED    NOT NULL,
    title           VARCHAR(200)    NOT NULL,
    service_id      INT UNSIGNED    NOT NULL,
    description     TEXT,
    priority        ENUM('low','normal','high','urgent') NOT NULL DEFAULT 'normal',
    status          ENUM('pending','under_review','approved','rejected','processing','completed') NOT NULL DEFAULT 'pending',
    rejection_reason TEXT,
    processing_date  DATETIME       DEFAULT NULL,
    processing_type  ENUM('online_orus','bir_visit') DEFAULT NULL,
    admin_notes     TEXT,
    reviewer_id     INT UNSIGNED    DEFAULT NULL,
    reviewed_at     DATETIME        DEFAULT NULL,
    due_date        DATE            DEFAULT NULL,
    created_at      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (client_id)  REFERENCES clients(id) ON DELETE CASCADE,
    FOREIGN KEY (service_id) REFERENCES services(id) ON DELETE CASCADE,
    FOREIGN KEY (reviewer_id) REFERENCES users(id)  ON DELETE SET NULL,
    INDEX idx_client_id      (client_id),
    INDEX idx_status         (status),
    INDEX idx_service        (service_id),
    INDEX idx_created        (created_at)
) ENGINE=InnoDB;



-- ============================================================
-- TABLE: files
-- Uploaded documents linked to requests or standalone.
-- ============================================================
CREATE TABLE IF NOT EXISTS files (
    id              INT UNSIGNED    AUTO_INCREMENT PRIMARY KEY,
    request_id      INT UNSIGNED    DEFAULT NULL,
    uploaded_by     INT UNSIGNED    NOT NULL,
    original_name   VARCHAR(255)    NOT NULL,
    stored_name     VARCHAR(255)    NOT NULL,
    file_path       VARCHAR(500)    NOT NULL,
    file_type       VARCHAR(100),
    file_size       INT UNSIGNED,
    category        VARCHAR(50)     NOT NULL DEFAULT 'client_document',
    is_verified     TINYINT(1)      NOT NULL DEFAULT 0,
    created_at      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (request_id)  REFERENCES service_requests(id) ON DELETE SET NULL,
    FOREIGN KEY (uploaded_by) REFERENCES users(id)            ON DELETE CASCADE,
    INDEX idx_request_id  (request_id),
    INDEX idx_uploaded_by (uploaded_by)
) ENGINE=InnoDB;

-- ============================================================
-- TABLE: notifications
-- In-app alerts for admins and clients.
-- Changes:
--   • type → status  ENUM('approved','pending','rejected','info')
--     Reflects actual bookkeeping workflow statuses instead of
--     generic UI alert types.
-- ============================================================
CREATE TABLE IF NOT EXISTS notifications (
    id          INT UNSIGNED    AUTO_INCREMENT PRIMARY KEY,
    user_id     INT UNSIGNED    NOT NULL,
    title       VARCHAR(200)    NOT NULL,
    message     TEXT            NOT NULL,
    status      ENUM('approved','pending','rejected','info') NOT NULL DEFAULT 'info',
    is_read     TINYINT(1)      NOT NULL DEFAULT 0,
    link        VARCHAR(500)    DEFAULT NULL,
    created_at  DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_read (user_id, is_read)
) ENGINE=InnoDB;

-- ============================================================
-- TABLE: reports
-- Saved report records generated by admin.
-- ============================================================
CREATE TABLE IF NOT EXISTS reports (
    id              INT UNSIGNED    AUTO_INCREMENT PRIMARY KEY,
    generated_by    INT UNSIGNED    NOT NULL,
    title           VARCHAR(200)    NOT NULL,
    report_type     ENUM('summary','client_list','request_status','financial','custom') NOT NULL,
    parameters      JSON,
    file_path       VARCHAR(500)    DEFAULT NULL,
    created_at      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (generated_by) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- TABLE: audit_log
-- Security trail of every important system action.
-- Changes:
--   • REMOVED ip_address  (privacy concern, not needed)
--   • user_id  NOT NULL   (every action must have an actor;
--                          system actions use the admin user_id)
--   • entity   renamed to action_target VARCHAR(100)
--     e.g. 'service_requests', 'files', 'clients'
--   • entity_id renamed to target_id  INT UNSIGNED
--     (the ID of the affected record — keeps it clear,
--      no longer redundant with user_id)
-- ============================================================
CREATE TABLE IF NOT EXISTS audit_log (
    id              INT UNSIGNED    AUTO_INCREMENT PRIMARY KEY,
    user_id         INT UNSIGNED    NOT NULL,
    action          VARCHAR(100)    NOT NULL,
    action_target   VARCHAR(100)    DEFAULT NULL,
    target_id       INT UNSIGNED    DEFAULT NULL,
    details         TEXT            DEFAULT NULL,
    created_at      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_id     (user_id),
    INDEX idx_action      (action),
    INDEX idx_target      (action_target),
    INDEX idx_created     (created_at)
) ENGINE=InnoDB;

-- ============================================================
-- TABLE: password_resets
-- Temporary 6-digit codes for the forgot-password flow.
-- ============================================================
CREATE TABLE IF NOT EXISTS password_resets (
    id          INT UNSIGNED    AUTO_INCREMENT PRIMARY KEY,
    email       VARCHAR(150)    NOT NULL,
    token       VARCHAR(6)      NOT NULL,
    expires_at  DATETIME        NOT NULL,
    used        TINYINT(1)      NOT NULL DEFAULT 0,
    created_at  DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_email (email),
    INDEX idx_token (token)
) ENGINE=InnoDB;

-- ============================================================
-- TABLE: deadlines
-- Calendar events / reminders created by admin.
-- ============================================================
CREATE TABLE IF NOT EXISTS deadlines (
    id          INT UNSIGNED    AUTO_INCREMENT PRIMARY KEY,
    request_id  INT UNSIGNED    DEFAULT NULL,
    created_by  INT UNSIGNED    NOT NULL,
    client_id   INT UNSIGNED    DEFAULT NULL,
    title       VARCHAR(200)    NOT NULL,
    description TEXT,
    due_date    DATE            NOT NULL,
    due_time    TIME            DEFAULT NULL,
    type        ENUM('deadline','reminder','meeting','tax','other') NOT NULL DEFAULT 'deadline',
    priority    ENUM('low','normal','high','urgent') NOT NULL DEFAULT 'normal',
    is_global   TINYINT(1)      NOT NULL DEFAULT 0,
    created_at  DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (request_id) REFERENCES service_requests(id) ON DELETE SET NULL,
    FOREIGN KEY (created_by) REFERENCES users(id)            ON DELETE CASCADE,
    FOREIGN KEY (client_id)  REFERENCES clients(id)          ON DELETE CASCADE,
    INDEX idx_due_date  (due_date),
    INDEX idx_client_id (client_id)
) ENGINE=InnoDB;

-- ============================================================
-- TABLE: messages
-- Chat messages between admin and clients.
-- Changes:
--   • REMOVED request_id — messages are direct conversations,
--     not tied to a specific request. Removing it eliminates
--     the confusing NOT NULL / NULL issue you noticed.
-- ============================================================
CREATE TABLE IF NOT EXISTS messages (
    id          INT UNSIGNED    AUTO_INCREMENT PRIMARY KEY,
    sender_id   INT UNSIGNED    NOT NULL,
    receiver_id INT UNSIGNED    NOT NULL,
    message     TEXT            NOT NULL,
    is_read     TINYINT(1)      NOT NULL DEFAULT 0,
    created_at  DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (sender_id)   REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (receiver_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_sender   (sender_id),
    INDEX idx_receiver (receiver_id),
    INDEX idx_created  (created_at)
) ENGINE=InnoDB;

-- ============================================================
-- Run setup.php AFTER importing this file.
-- ============================================================