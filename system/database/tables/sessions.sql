--
-- Table structure for table `sessions` (MySQL / MariaDB)
--

DROP TABLE IF EXISTS `sessions`;

CREATE TABLE `sessions` (
  `session` varchar(32) NOT NULL,
  `user` varchar(64) NOT NULL,
  `ip` varchar(45) DEFAULT NULL,
  `timestamp` datetime DEFAULT NULL,
  `browser` varchar(256) DEFAULT NULL,
  PRIMARY KEY (`session`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
