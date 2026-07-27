-- ============================================================
-- Migration: Dynamic Departments
-- Run this once on your database (local + production)
-- ============================================================

-- 1. Create departments table
CREATE TABLE IF NOT EXISTS `departments` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `code`       VARCHAR(20)  NOT NULL,
  `name`       VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_dept_code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 2. Seed existing departments (INSERT IGNORE skips duplicates)
INSERT IGNORE INTO `departments` (`code`, `name`) VALUES
  ('AIML',  'Computer Science & Engineering (AIML)'),
  ('AI',    'Computer Science & Engineering (AI)'),
  ('CSE',   'Computer Science & Engineering'),
  ('DS',    'Computer Science & Engineering (Data Science)'),
  ('CS',    'Computer Science & Engineering (Cyber Security)'),
  ('CIVIL', 'Civil Engineering'),
  ('EEE',   'Electrical & Electronics Engineering'),
  ('ECE',   'Electronics & Communication Engineering'),
  ('MECH',  'Mechanical Engineering');

-- 3. Add department_id and email columns to hod_login if missing
ALTER TABLE `hod_login`
  ADD COLUMN IF NOT EXISTS `department_id` INT UNSIGNED NULL,
  ADD COLUMN IF NOT EXISTS `email`         VARCHAR(255) NULL;

-- 4. Back-fill department_id for existing HOD rows
UPDATE `hod_login` h
JOIN   `departments` d ON (h.department = d.name OR h.department = d.code)
SET    h.department_id = d.id
WHERE  h.department_id IS NULL;
