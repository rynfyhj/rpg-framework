--
-- PostgreSQL: users
--

CREATE TABLE IF NOT EXISTS "users" (
  "id" BIGSERIAL PRIMARY KEY,
  "username" VARCHAR(50) NOT NULL,
  "email" VARCHAR(100) NOT NULL UNIQUE,
  "password" VARCHAR(128) NOT NULL,
  "register_date" DATE DEFAULT NULL
);
