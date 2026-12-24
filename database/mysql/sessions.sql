--
-- MySQL / MariaDB: sessions (InnoDB, utf8mb4)
--

CREATE TABLE IF NOT EXISTS `sessions` (
  `session` VARCHAR(32) NOT NULL,
  `user` VARCHAR(64) NOT NULL,
  `ip` VARCHAR(45) DEFAULT NULL,
  `timestamp` DATETIME DEFAULT NULL,
  `browser` VARCHAR(256) DEFAULT NULL,
  PRIMARY KEY (`session`),
  KEY `sessions_user_idx` (`user`),
  KEY `sessions_timestamp_idx` (`timestamp`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
