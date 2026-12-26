CREATE TABLE IF NOT EXISTS sessions (
  session   TEXT PRIMARY KEY,
  user      TEXT NOT NULL DEFAULT '0',
  ip        TEXT,
  timestamp TEXT,
  browser   TEXT
);
