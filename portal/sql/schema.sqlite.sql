-- Nextway student portal — SQLite schema, generated from schema.mysql.sql by tests/portal/make-sqlite-schema.py. Used by the automated tests only.


CREATE TABLE students (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(190) NOT NULL,
  phone VARCHAR(30) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  email_verified_at DATETIME NULL,
  created_at DATETIME NOT NULL,
  last_login_at DATETIME NULL,
  UNIQUE (email)
);

CREATE TABLE staff (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(190) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  role VARCHAR(20) NOT NULL DEFAULT 'counsellor',
  office VARCHAR(40) NOT NULL DEFAULT '',
  active INTEGER NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL,
  last_login_at DATETIME NULL,
  UNIQUE (email)
);

CREATE TABLE applications (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  ref VARCHAR(20) NULL,
  student_id INTEGER NOT NULL,
  counsellor_id INTEGER NULL,
  stage VARCHAR(30) NOT NULL DEFAULT 'draft',
  level VARCHAR(40) NOT NULL DEFAULT '',
  countries VARCHAR(255) NOT NULL DEFAULT '',
  intake VARCHAR(20) NOT NULL DEFAULT '',
  office VARCHAR(40) NOT NULL DEFAULT '',
  form_data TEXT NOT NULL,
  submitted_at DATETIME NULL,
  closed_at DATETIME NULL,
  files_purged_at DATETIME NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  UNIQUE (ref),
  FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
  FOREIGN KEY (counsellor_id) REFERENCES staff(id) ON DELETE SET NULL
);

CREATE TABLE documents (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  application_id INTEGER NOT NULL,
  doc_type VARCHAR(40) NOT NULL,
  label VARCHAR(100) NOT NULL DEFAULT '',
  original_name VARCHAR(255) NOT NULL,
  stored_name VARCHAR(120) NOT NULL,
  mime VARCHAR(60) NOT NULL,
  size_bytes INTEGER NOT NULL,
  status VARCHAR(20) NOT NULL DEFAULT 'uploaded',
  review_note VARCHAR(500) NOT NULL DEFAULT '',
  reviewed_by INTEGER NULL,
  reviewed_at DATETIME NULL,
  uploaded_at DATETIME NOT NULL,
  removed_at DATETIME NULL,
  FOREIGN KEY (application_id) REFERENCES applications(id) ON DELETE CASCADE
);

CREATE TABLE notes (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  application_id INTEGER NOT NULL,
  staff_id INTEGER NULL,
  body TEXT NOT NULL,
  created_at DATETIME NOT NULL,
  FOREIGN KEY (application_id) REFERENCES applications(id) ON DELETE CASCADE,
  FOREIGN KEY (staff_id) REFERENCES staff(id) ON DELETE SET NULL
);

CREATE TABLE messages (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  application_id INTEGER NOT NULL,
  sender_type VARCHAR(10) NOT NULL,
  staff_id INTEGER NULL,
  body TEXT NOT NULL,
  read_at DATETIME NULL,
  created_at DATETIME NOT NULL,
  FOREIGN KEY (application_id) REFERENCES applications(id) ON DELETE CASCADE,
  FOREIGN KEY (staff_id) REFERENCES staff(id) ON DELETE SET NULL
);

CREATE TABLE stage_history (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  application_id INTEGER NOT NULL,
  stage VARCHAR(30) NOT NULL,
  message TEXT NOT NULL,
  staff_id INTEGER NULL,
  created_at DATETIME NOT NULL,
  FOREIGN KEY (application_id) REFERENCES applications(id) ON DELETE CASCADE,
  FOREIGN KEY (staff_id) REFERENCES staff(id) ON DELETE SET NULL
);

CREATE TABLE audit_log (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  actor_type VARCHAR(10) NOT NULL,
  actor_id INTEGER NULL,
  action VARCHAR(40) NOT NULL,
  application_id INTEGER NULL,
  detail VARCHAR(255) NOT NULL DEFAULT '',
  ip VARCHAR(45) NOT NULL DEFAULT '',
  created_at DATETIME NOT NULL
);

CREATE TABLE tokens (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  user_type VARCHAR(10) NOT NULL,
  user_id INTEGER NOT NULL,
  purpose VARCHAR(20) NOT NULL,
  token_hash CHAR(64) NOT NULL,
  expires_at DATETIME NOT NULL,
  used_at DATETIME NULL,
  created_at DATETIME NOT NULL,
  UNIQUE (token_hash)
);

CREATE TABLE login_throttle (
  throttle_key CHAR(64) NOT NULL PRIMARY KEY,
  failures INTEGER NOT NULL DEFAULT 0,
  locked_until DATETIME NULL,
  updated_at DATETIME NOT NULL
);
