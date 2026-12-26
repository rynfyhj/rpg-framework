CREATE TABLE IF NOT EXISTS sessions (
  session   VARCHAR(128) PRIMARY KEY,
  "user"    VARCHAR(64) NOT NULL DEFAULT '0',
  ip        VARCHAR(45),
  timestamp TIMESTAMP NULL,
  browser   VARCHAR(256)
);
