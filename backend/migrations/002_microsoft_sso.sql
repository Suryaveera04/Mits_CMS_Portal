-- ============================================================
-- Migration: Microsoft Entra ID (Azure AD) SSO & Account Linking
-- Run this once on your database (local + production)
-- ============================================================

-- 1. Add microsoft_id and microsoft_email to admin_login
ALTER TABLE `admin_login`
  ADD COLUMN IF NOT EXISTS `microsoft_id`    VARCHAR(255) NULL,
  ADD COLUMN IF NOT EXISTS `microsoft_email` VARCHAR(255) NULL;

-- 2. Add microsoft_id and microsoft_email to hod_login
ALTER TABLE `hod_login`
  ADD COLUMN IF NOT EXISTS `microsoft_id`    VARCHAR(255) NULL,
  ADD COLUMN IF NOT EXISTS `microsoft_email` VARCHAR(255) NULL;

-- 3. Add microsoft_id and microsoft_email to faculty_login
ALTER TABLE `faculty_login`
  ADD COLUMN IF NOT EXISTS `microsoft_id`    VARCHAR(255) NULL,
  ADD COLUMN IF NOT EXISTS `microsoft_email` VARCHAR(255) NULL;

-- Backfill or index hints:
-- Queries in microsoft_login.php look up by microsoft_id, microsoft_email, or email.
