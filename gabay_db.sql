-- ============================================================
-- GABAY / ALAGA
-- Postnatal Care Management Information System
-- Complete MySQL Database for XAMPP / phpMyAdmin
-- ============================================================

DROP DATABASE IF EXISTS gabay_db;

CREATE DATABASE gabay_db
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE gabay_db;

-- ============================================================
-- 1. HEALTH CENTERS
-- ============================================================

CREATE TABLE health_centers (
    health_center_id INT AUTO_INCREMENT PRIMARY KEY,
    health_center_name VARCHAR(150) NOT NULL UNIQUE,
    barangay VARCHAR(100) NOT NULL,
    address VARCHAR(255) NULL,
    contact_number VARCHAR(30) NULL,
    status ENUM('active','inactive') NOT NULL DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

INSERT INTO health_centers
    (health_center_name, barangay, address)
VALUES
    ('Barangay 1 Health Center', 'Barangay 1', NULL),
    ('Barangay 2 Health Center', 'Barangay 2', NULL),
    ('Barangay 3 Health Center', 'Barangay 3', NULL);


-- ============================================================
-- 2. USERS / HEALTHCARE WORKERS
--
-- Registration does NOT ask for a role.
-- role is assigned later by an administrator.
-- Newly registered accounts start as pending.
-- ============================================================

CREATE TABLE users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,

    worker_id VARCHAR(30) NULL UNIQUE,

    fname VARCHAR(100) NOT NULL,
    lname VARCHAR(150) NULL,

    prc_id VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(150) NOT NULL UNIQUE,

    area VARCHAR(150) NOT NULL,

    password_hash VARCHAR(255) NOT NULL,

    role ENUM(
        'administrator',
        'midwife_nurse',
        'bhw'
    ) NULL DEFAULT NULL,

    status ENUM(
        'pending',
        'active',
        'inactive'
    ) NOT NULL DEFAULT 'pending',

    terms_agreed TINYINT(1) NOT NULL DEFAULT 0,

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    INDEX idx_users_email (email),
    INDEX idx_users_worker_id (worker_id),
    INDEX idx_users_prc_id (prc_id),
    INDEX idx_users_role (role),
    INDEX idx_users_status (status)
) ENGINE=InnoDB;


-- ============================================================
-- 3. MOTHERS / POSTPARTUM MATERNAL CARE RECIPIENTS
-- ============================================================

CREATE TABLE mothers (
    mother_id INT AUTO_INCREMENT PRIMARY KEY,

    patient_id VARCHAR(30) NOT NULL UNIQUE,

    fname VARCHAR(100) NOT NULL,
    mname VARCHAR(100) NULL,
    lname VARCHAR(150) NOT NULL,

    birth_date DATE NOT NULL,
    age INT NULL,

    contact_number VARCHAR(30) NULL,
    philhealth_id VARCHAR(50) NULL,
    prenatal_visits INT NOT NULL DEFAULT 0,
    email VARCHAR(150) NULL,

    address VARCHAR(255) NULL,
    barangay VARCHAR(100) NULL,

    emergency_contact_name VARCHAR(200) NULL,
    emergency_contact_number VARCHAR(30) NULL,

    health_center_id INT NULL,

    status ENUM(
        'active',
        'inactive',
        'transferred'
    ) NOT NULL DEFAULT 'active',

    registered_by INT NULL,

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    CONSTRAINT fk_mother_health_center
        FOREIGN KEY (health_center_id)
        REFERENCES health_centers(health_center_id)
        ON DELETE SET NULL
        ON UPDATE CASCADE,

    CONSTRAINT fk_mother_registered_by
        FOREIGN KEY (registered_by)
        REFERENCES users(user_id)
        ON DELETE SET NULL
        ON UPDATE CASCADE,

    INDEX idx_mothers_patient_id (patient_id),
    INDEX idx_mothers_lname (lname),
    INDEX idx_mothers_barangay (barangay)
) ENGINE=InnoDB;


-- ============================================================
-- 4. DELIVERY RECORDS
-- ============================================================

CREATE TABLE deliveries (
    delivery_id INT AUTO_INCREMENT PRIMARY KEY,

    mother_id INT NOT NULL,

    delivery_date DATE NOT NULL,
    delivery_time TIME NULL,

    delivery_type ENUM(
        'normal_vaginal',
        'cesarean',
        'other'
    ) NOT NULL DEFAULT 'normal_vaginal',

    delivery_location VARCHAR(200) NULL,

    birth_attendant VARCHAR(200) NULL,

    pregnancy_weeks INT NULL,

    complications TEXT NULL,

    notes TEXT NULL,

    recorded_by INT NULL,

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_delivery_mother
        FOREIGN KEY (mother_id)
        REFERENCES mothers(mother_id)
        ON DELETE CASCADE
        ON UPDATE CASCADE,

    CONSTRAINT fk_delivery_recorded_by
        FOREIGN KEY (recorded_by)
        REFERENCES users(user_id)
        ON DELETE SET NULL
        ON UPDATE CASCADE,

    INDEX idx_delivery_mother (mother_id),
    INDEX idx_delivery_date (delivery_date)
) ENGINE=InnoDB;


-- ============================================================
-- 5. NEWBORN RECORDS
-- ============================================================

CREATE TABLE newborns (
    newborn_id INT AUTO_INCREMENT PRIMARY KEY,

    mother_id INT NOT NULL,
    delivery_id INT NULL,

    fname VARCHAR(100) NULL,
    sex ENUM('male','female','unknown') NULL,

    birth_date DATE NULL,
    birth_time TIME NULL,

    birth_weight DECIMAL(5,2) NULL,
    birth_length DECIMAL(5,2) NULL,

    feeding_method VARCHAR(100) NULL,
    care_status ENUM('pending','completed') NOT NULL DEFAULT 'pending',

    notes TEXT NULL,

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_newborn_mother
        FOREIGN KEY (mother_id)
        REFERENCES mothers(mother_id)
        ON DELETE CASCADE
        ON UPDATE CASCADE,

    CONSTRAINT fk_newborn_delivery
        FOREIGN KEY (delivery_id)
        REFERENCES deliveries(delivery_id)
        ON DELETE SET NULL
        ON UPDATE CASCADE,

    INDEX idx_newborn_mother (mother_id)
) ENGINE=InnoDB;


-- ============================================================
-- 6. POSTNATAL VISITS / CONSULTATION RECORDS
-- ============================================================

CREATE TABLE postnatal_visits (
    visit_id INT AUTO_INCREMENT PRIMARY KEY,

    mother_id INT NOT NULL,

    visit_date DATE NOT NULL,
    visit_time TIME NULL,

    visit_type ENUM(
        'day_1',
        'day_3',
        'day_7_14',
        'week_6',
        'follow_up',
        'other'
    ) NOT NULL DEFAULT 'follow_up',

    provider_id INT NULL,

    blood_pressure VARCHAR(20) NULL,
    temperature DECIMAL(4,1) NULL,
    pulse_rate INT NULL,
    respiratory_rate INT NULL,
    weight DECIMAL(5,2) NULL,

    lochia VARCHAR(100) NULL,
    breastfeeding_status VARCHAR(150) NULL,

    maternal_condition TEXT NULL,
    counseling_provided TEXT NULL,

    assessment TEXT NULL,
    treatment TEXT NULL,

    next_visit_date DATE NULL,

    notes TEXT NULL,

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    CONSTRAINT fk_visit_mother
        FOREIGN KEY (mother_id)
        REFERENCES mothers(mother_id)
        ON DELETE CASCADE
        ON UPDATE CASCADE,

    CONSTRAINT fk_visit_provider
        FOREIGN KEY (provider_id)
        REFERENCES users(user_id)
        ON DELETE SET NULL
        ON UPDATE CASCADE,

    INDEX idx_visit_mother (mother_id),
    INDEX idx_visit_date (visit_date),
    INDEX idx_visit_type (visit_type)
) ENGINE=InnoDB;


-- ============================================================
-- 7. REFERRALS
-- ============================================================

CREATE TABLE referrals (
    referral_id INT AUTO_INCREMENT PRIMARY KEY,

    mother_id INT NOT NULL,
    visit_id INT NULL,

    referral_date DATE NOT NULL,

    referred_to VARCHAR(200) NOT NULL,
    reason TEXT NOT NULL,

    urgency ENUM(
        'routine',
        'urgent',
        'emergency'
    ) NOT NULL DEFAULT 'routine',

    status ENUM(
        'pending',
        'referred',
        'completed',
        'cancelled'
    ) NOT NULL DEFAULT 'pending',

    referral_notes TEXT NULL,

    referred_by INT NULL,

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    CONSTRAINT fk_referral_mother
        FOREIGN KEY (mother_id)
        REFERENCES mothers(mother_id)
        ON DELETE CASCADE
        ON UPDATE CASCADE,

    CONSTRAINT fk_referral_visit
        FOREIGN KEY (visit_id)
        REFERENCES postnatal_visits(visit_id)
        ON DELETE SET NULL
        ON UPDATE CASCADE,

    CONSTRAINT fk_referral_user
        FOREIGN KEY (referred_by)
        REFERENCES users(user_id)
        ON DELETE SET NULL
        ON UPDATE CASCADE,

    INDEX idx_referral_mother (mother_id),
    INDEX idx_referral_status (status)
) ENGINE=InnoDB;


-- ============================================================
-- 8. MOTHER MOBILE ACCOUNTS
--
-- The mother should already have a Patient ID in mothers.
-- This account links her mobile login to that existing record.
-- ============================================================

CREATE TABLE mother_accounts (
    mother_account_id INT AUTO_INCREMENT PRIMARY KEY,

    mother_id INT NOT NULL UNIQUE,

    email VARCHAR(150) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,

    status ENUM(
        'active',
        'inactive'
    ) NOT NULL DEFAULT 'active',

    last_login DATETIME NULL,

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    CONSTRAINT fk_mother_account_mother
        FOREIGN KEY (mother_id)
        REFERENCES mothers(mother_id)
        ON DELETE CASCADE
        ON UPDATE CASCADE
) ENGINE=InnoDB;


-- ============================================================
-- 9. NOTIFICATIONS
-- ============================================================

CREATE TABLE notifications (
    notification_id INT AUTO_INCREMENT PRIMARY KEY,

    user_id INT NULL,
    mother_id INT NULL,

    title VARCHAR(200) NOT NULL,
    message TEXT NOT NULL,

    notification_type ENUM(
        'appointment',
        'follow_up',
        'referral',
        'system',
        'registration'
    ) NOT NULL DEFAULT 'system',

    is_read TINYINT(1) NOT NULL DEFAULT 0,

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_notification_user
        FOREIGN KEY (user_id)
        REFERENCES users(user_id)
        ON DELETE CASCADE
        ON UPDATE CASCADE,

    CONSTRAINT fk_notification_mother
        FOREIGN KEY (mother_id)
        REFERENCES mothers(mother_id)
        ON DELETE CASCADE
        ON UPDATE CASCADE,

    INDEX idx_notification_user (user_id),
    INDEX idx_notification_mother (mother_id),
    INDEX idx_notification_read (is_read)
) ENGINE=InnoDB;


-- ============================================================
-- 10. AUDIT LOGS
-- ============================================================

CREATE TABLE audit_logs (
    audit_id BIGINT AUTO_INCREMENT PRIMARY KEY,

    user_id INT NULL,

    action VARCHAR(100) NOT NULL,
    table_name VARCHAR(100) NULL,
    record_id INT NULL,

    description TEXT NULL,

    ip_address VARCHAR(45) NULL,

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_audit_user
        FOREIGN KEY (user_id)
        REFERENCES users(user_id)
        ON DELETE SET NULL
        ON UPDATE CASCADE,

    INDEX idx_audit_user (user_id),
    INDEX idx_audit_action (action),
    INDEX idx_audit_created (created_at)
) ENGINE=InnoDB;


-- ============================================================
-- 11. APPOINTMENTS
-- ============================================================

CREATE TABLE appointments (
    appointment_id INT AUTO_INCREMENT PRIMARY KEY,

    mother_id INT NOT NULL,
    provider_id INT NULL,

    appointment_date DATE NOT NULL,
    appointment_time TIME NOT NULL,

    appointment_type ENUM(
        'postnatal_visit',
        'follow_up',
        'consultation',
        'other'
    ) NOT NULL DEFAULT 'postnatal_visit',

    reason VARCHAR(255) NULL,

    status ENUM(
        'scheduled',
        'completed',
        'cancelled',
        'missed'
    ) NOT NULL DEFAULT 'scheduled',

    notes TEXT NULL,

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    CONSTRAINT fk_appointment_mother
        FOREIGN KEY (mother_id)
        REFERENCES mothers(mother_id)
        ON DELETE CASCADE
        ON UPDATE CASCADE,

    CONSTRAINT fk_appointment_provider
        FOREIGN KEY (provider_id)
        REFERENCES users(user_id)
        ON DELETE SET NULL
        ON UPDATE CASCADE,

    INDEX idx_appointment_mother (mother_id),
    INDEX idx_appointment_provider (provider_id),
    INDEX idx_appointment_date (appointment_date),
    INDEX idx_appointment_status (status)
) ENGINE=InnoDB;


-- ============================================================
-- 12. PATIENT TRANSFERS
-- ============================================================

CREATE TABLE patient_transfers (
    transfer_id INT AUTO_INCREMENT PRIMARY KEY,

    mother_id INT NOT NULL,

    from_health_center_id INT NULL,
    to_health_center_id INT NOT NULL,

    transfer_date DATE NOT NULL,

    reason TEXT NULL,

    status ENUM(
        'pending',
        'approved',
        'completed',
        'cancelled'
    ) NOT NULL DEFAULT 'pending',

    requested_by INT NULL,
    approved_by INT NULL,

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    CONSTRAINT fk_transfer_mother
        FOREIGN KEY (mother_id)
        REFERENCES mothers(mother_id)
        ON DELETE CASCADE
        ON UPDATE CASCADE,

    CONSTRAINT fk_transfer_from_center
        FOREIGN KEY (from_health_center_id)
        REFERENCES health_centers(health_center_id)
        ON DELETE SET NULL
        ON UPDATE CASCADE,

    CONSTRAINT fk_transfer_to_center
        FOREIGN KEY (to_health_center_id)
        REFERENCES health_centers(health_center_id)
        ON DELETE RESTRICT
        ON UPDATE CASCADE,

    CONSTRAINT fk_transfer_requested_by
        FOREIGN KEY (requested_by)
        REFERENCES users(user_id)
        ON DELETE SET NULL
        ON UPDATE CASCADE,

    CONSTRAINT fk_transfer_approved_by
        FOREIGN KEY (approved_by)
        REFERENCES users(user_id)
        ON DELETE SET NULL
        ON UPDATE CASCADE,

    INDEX idx_transfer_mother (mother_id),
    INDEX idx_transfer_status (status)
) ENGINE=InnoDB;


-- ============================================================
-- 13. ADMIN DEMO ACCOUNT
--
-- Login:
-- Worker ID: ADM001
-- Email: admin@gabay.local
-- Password: password
--
-- This is only for local development/testing.
-- ============================================================


-- ============================================================
-- 14. USEFUL VIEWS
-- ============================================================

CREATE VIEW vw_mother_summary AS
SELECT
    m.mother_id,
    m.patient_id,
    CONCAT(
        m.fname,
        CASE
            WHEN m.mname IS NOT NULL AND m.mname <> ''
            THEN CONCAT(' ', m.mname)
            ELSE ''
        END,
        CASE
            WHEN m.lname IS NOT NULL AND m.lname <> ''
            THEN CONCAT(' ', m.lname)
            ELSE ''
        END
    ) AS mother_name,
    m.birth_date,
    m.contact_number,
    m.barangay,
    hc.health_center_name,
    m.status
FROM mothers m
LEFT JOIN health_centers hc
    ON m.health_center_id = hc.health_center_id;


CREATE VIEW vw_visit_summary AS
SELECT
    pv.visit_id,
    pv.visit_date,
    pv.visit_type,
    m.patient_id,
    CONCAT(m.fname, ' ', m.lname) AS mother_name,
    u.worker_id,
    CONCAT(u.fname, ' ', u.lname) AS provider_name,
    pv.assessment,
    pv.next_visit_date
FROM postnatal_visits pv
INNER JOIN mothers m
    ON pv.mother_id = m.mother_id
LEFT JOIN users u
    ON pv.provider_id = u.user_id;


-- ============================================================
-- 15. VERIFY DATABASE
-- ============================================================