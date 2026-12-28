-- Run once against vivid_space_db, after backing it up.
-- Lets notifications be about @mentions. Safe to run again.
USE `vivid_space_db`;
ALTER TABLE `notifications`
  MODIFY `type` enum('follow','like','comment','mention') NOT NULL;
