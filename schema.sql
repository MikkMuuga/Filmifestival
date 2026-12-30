SET NAMES utf8mb4;

CREATE TABLE genres (
  id   INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL UNIQUE
) DEFAULT CHARSET = utf8mb4;

CREATE TABLE films (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  title       VARCHAR(255) NOT NULL,
  author      TEXT,
  school      VARCHAR(255),
  description TEXT,
  year        INT NOT NULL,
  campus      VARCHAR(100),
  genre_id    INT,
  video_path  VARCHAR(255) NOT NULL,
  poster_path VARCHAR(255),
  contact_name  VARCHAR(255),
  contact_email VARCHAR(255),
  source_link   VARCHAR(500),
  token_hash    CHAR(64) UNIQUE,
  status      VARCHAR(20) NOT NULL DEFAULT 'submitted',
  created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (genre_id) REFERENCES genres(id),
  CHECK (status IN ('submitted', 'under_evaluation', 'published'))
) DEFAULT CHARSET = utf8mb4;

INSERT INTO genres (name) VALUES
  ('Animafilm'),
  ('Dokumentaalfilm'),
  ('Mängufilmid'),
  ('Sketši'),
  ('Muusikavideot'),
  ('Tudengifilmi'),
  ('Seriaal'),
  ('Oskuste aasta tööd');

CREATE TABLE users (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  email         VARCHAR(255) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role          VARCHAR(20) NOT NULL DEFAULT 'admin'
) DEFAULT CHARSET = utf8mb4;
