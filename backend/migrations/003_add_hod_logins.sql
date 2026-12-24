-- ============================================================
-- Migration: 003_add_hod_logins.sql
-- Setup HOD Logins & Departments:
--   13: BSH (English department to use this) -> Humanities HoD <humanitieshod@mits.ac.in>
--   14: Physics                             -> HoD-Physics Department <physicshod@mits.ac.in>
--   15: Maths                               -> HoD-Mathematics Department <mathshod@mits.ac.in>
--   16: Chemistry                           -> HoD-Chemistry Department <chemistryhod@mits.ac.in>
--    6: CST                                 -> HoD-Computer Science & Technology <csthod@mits.ac.in>
-- ============================================================

-- 1. Ensure departments table has these departments
INSERT INTO `departments` (`id`, `code`, `name`) VALUES
  (13, 'BSH', 'Basic Sciences & Humanities'),
  (14, 'PHYSICS', 'Physics'),
  (15, 'MATHS', 'Mathematics'),
  (16, 'CHEMISTRY', 'Chemistry'),
  (6, 'CST', 'Computer Science & Technology')
ON DUPLICATE KEY UPDATE
  `code` = VALUES(`code`),
  `name` = VALUES(`name`);

-- 2. Setup HOD Logins (Default password: Surya@123)
-- BSH / English (ID: 13)
INSERT INTO `hod_login` (`username`, `password`, `department`, `department_id`, `email`, `name`, `role`)
VALUES ('humanitieshod', 'Surya@123', 'BSH', 13, 'humanitieshod@mits.ac.in', 'Humanities HoD', 'HOD')
ON DUPLICATE KEY UPDATE
  `username` = 'humanitieshod',
  `department` = 'BSH',
  `department_id` = 13,
  `email` = 'humanitieshod@mits.ac.in',
  `name` = 'Humanities HoD';

-- Physics (ID: 14)
INSERT INTO `hod_login` (`username`, `password`, `department`, `department_id`, `email`, `name`, `role`)
VALUES ('physicshod', 'Surya@123', 'Physics', 14, 'physicshod@mits.ac.in', 'HoD-Physics Department', 'HOD')
ON DUPLICATE KEY UPDATE
  `username` = 'physicshod',
  `department` = 'Physics',
  `department_id` = 14,
  `email` = 'physicshod@mits.ac.in',
  `name` = 'HoD-Physics Department';

-- Maths (ID: 15)
INSERT INTO `hod_login` (`username`, `password`, `department`, `department_id`, `email`, `name`, `role`)
VALUES ('mathshod', 'Surya@123', 'Mathematics', 15, 'mathshod@mits.ac.in', 'HoD-Mathematics Department', 'HOD')
ON DUPLICATE KEY UPDATE
  `username` = 'mathshod',
  `department` = 'Mathematics',
  `department_id` = 15,
  `email` = 'mathshod@mits.ac.in',
  `name` = 'HoD-Mathematics Department';

-- Chemistry (ID: 16)
INSERT INTO `hod_login` (`username`, `password`, `department`, `department_id`, `email`, `name`, `role`)
VALUES ('chemistryhod', 'Surya@123', 'Chemistry', 16, 'chemistryhod@mits.ac.in', 'HoD-Chemistry Department', 'HOD')
ON DUPLICATE KEY UPDATE
  `username` = 'chemistryhod',
  `department` = 'Chemistry',
  `department_id` = 16,
  `email` = 'chemistryhod@mits.ac.in',
  `name` = 'HoD-Chemistry Department';

-- CST (ID: 6)
INSERT INTO `hod_login` (`username`, `password`, `department`, `department_id`, `email`, `name`, `role`)
VALUES ('csthod', 'Surya@123', 'CST', 6, 'csthod@mits.ac.in', 'HoD-Computer Science & Technology', 'HOD')
ON DUPLICATE KEY UPDATE
  `username` = 'csthod',
  `department` = 'CST',
  `department_id` = 6,
  `email` = 'csthod@mits.ac.in',
  `name` = 'HoD-Computer Science & Technology';
