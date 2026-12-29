-- Run once against vivid_space_db, after backing it up.
-- Adds email verification and password reset links. Existing accounts count
-- as verified. Safe to run again.
USE `vivid_space_db`;

ALTER TABLE `users` ADD COLUMN IF NOT EXISTS `email_verified` tinyint(1) NOT NULL DEFAULT 1;
ALTER TABLE `users` ALTER COLUMN `email_verified` SET DEFAULT 0;

CREATE TABLE IF NOT EXISTS `email_tokens` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `type` enum('verify','reset') NOT NULL,
  `token_hash` char(64) NOT NULL,
  `expires_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `token_hash` (`token_hash`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `email_tokens_user_fk` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
