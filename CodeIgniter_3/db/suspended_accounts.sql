-- Run once against vivid_space_db, after backing it up.
-- Lets admins suspend accounts. Nobody is suspended by it. Safe to run again.
USE `vivid_space_db`;

ALTER TABLE `users`
  ADD COLUMN IF NOT EXISTS `is_suspended` tinyint(1) NOT NULL DEFAULT 0,
  ADD KEY IF NOT EXISTS `is_suspended` (`is_suspended`);
