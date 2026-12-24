--
-- PostgreSQL: sessions
--

CREATE TABLE IF NOT EXISTS "sessions" (
  "session" VARCHAR(32) PRIMARY KEY,
  "user" VARCHAR(64) NOT NULL,
  "ip" VARCHAR(45) DEFAULT NULL,
  "timestamp" TIMESTAMP DEFAULT NULL,
  "browser" VARCHAR(256) DEFAULT NULL
);

CREATE INDEX IF NOT EXISTS "sessions_user_idx" ON "sessions" ("user");
CREATE INDEX IF NOT EXISTS "sessions_timestamp_idx" ON "sessions" ("timestamp");
