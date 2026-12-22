-- Email Verification Migration
-- Run this in phpMyAdmin or via MySQL CLI

USE u590230877_gabay_v2_db;

-- Add email verification columns to users table
ALTER TABLE users
    ADD COLUMN email_verified TINYINT(1) NOT NULL DEFAULT 0 AFTER terms_agreed,
    ADD COLUMN verification_token VARCHAR(64) NULL AFTER email_verified,
    ADD COLUMN verification_token_expires DATETIME NULL AFTER verification_token,
    ADD INDEX idx_users_verification_token (verification_token);

-- Update existing users as verified (they were manually approved)
UPDATE users SET email_verified = 1 WHERE email_verified = 0;