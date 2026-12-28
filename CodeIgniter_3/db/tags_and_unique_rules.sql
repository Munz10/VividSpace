-- Run once against vivid_space_db, after backing it up.
-- Moves hashtags into their own tables, and stops duplicate likes and emails.
-- Safe to run again.
USE `vivid_space_db`;

CREATE TABLE IF NOT EXISTS `tags` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `post_tags` (
  `post_id` int(11) NOT NULL,
  `tag_id` int(11) NOT NULL,
  PRIMARY KEY (`post_id`,`tag_id`),
  KEY `tag_id` (`tag_id`),
  CONSTRAINT `post_tags_post_fk` FOREIGN KEY (`post_id`) REFERENCES `posts` (`id`) ON DELETE CASCADE,
  CONSTRAINT `post_tags_tag_fk` FOREIGN KEY (`tag_id`) REFERENCES `tags` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Split the hashtags typed on existing posts, the same way hashtag_helper.php does.
DROP TEMPORARY TABLE IF EXISTS `split_tags`;
-- (REPLACE, not REGEXP_REPLACE: MariaDB's version of that turns emojis into ?.)
CREATE TEMPORARY TABLE `split_tags` AS
WITH RECURSIVE numbers AS (
  SELECT 1 AS n UNION ALL SELECT n + 1 FROM numbers WHERE n < 5000
)
SELECT p.id AS post_id,
       LEFT(LOWER(SUBSTRING_INDEX(SUBSTRING_INDEX(p.words, ' ', numbers.n), ' ', -1)), 100) COLLATE utf8mb4_bin AS name
FROM (
  SELECT id, REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(
    hashtags, '#', ' '), ',', ' '), '\t', ' '), '\r', ' '), '\n', ' ') AS words
  FROM posts
) AS p
JOIN numbers ON numbers.n <= 1 + CHAR_LENGTH(p.words) - CHAR_LENGTH(REPLACE(p.words, ' ', ''))
HAVING name <> '';

INSERT IGNORE INTO `tags` (`name`) SELECT DISTINCT name FROM `split_tags`;
INSERT IGNORE INTO `post_tags` (`post_id`, `tag_id`)
  SELECT s.post_id, t.id FROM `split_tags` AS s JOIN `tags` AS t ON t.name = s.name;
DROP TEMPORARY TABLE `split_tags`;

-- One like per user and post: keep the oldest.
DELETE extra FROM `likes` AS extra
  JOIN `likes` AS kept ON kept.post_id = extra.post_id AND kept.user_id = extra.user_id AND kept.id < extra.id;
CREATE UNIQUE INDEX IF NOT EXISTS `unique_like` ON `likes` (`post_id`, `user_id`);

-- Stops with an error if two accounts share an email. Fix those by hand, then run again.
CREATE UNIQUE INDEX IF NOT EXISTS `email` ON `users` (`email`);
