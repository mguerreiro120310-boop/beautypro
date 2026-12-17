-- BeautyPro - Schema multi-salão (multi-tenant)
-- Cada registro pertence a um salão via salon_id.

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS appointments;
DROP TABLE IF EXISTS professional_services;
DROP TABLE IF EXISTS services;
DROP TABLE IF EXISTS professionals;
DROP TABLE IF EXISTS clients;
DROP TABLE IF EXISTS salon_photos;
DROP TABLE IF EXISTS users;
DROP TABLE IF EXISTS salons;

SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE salons (
  id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  slug            VARCHAR(60)  NOT NULL UNIQUE,
  name            VARCHAR(120) NOT NULL,
  slogan          VARCHAR(160) DEFAULT NULL,
  subtitle        VARCHAR(255) DEFAULT NULL,
  about           TEXT,
  phone           VARCHAR(30)  DEFAULT NULL,
  whatsapp        VARCHAR(30)  DEFAULT NULL,
  email           VARCHAR(120) DEFAULT NULL,
  address         VARCHAR(255) DEFAULT NULL,
  instagram       VARCHAR(80)  DEFAULT NULL,
  primary_color   VARCHAR(7)   NOT NULL DEFAULT '#b76e79',
  secondary_color VARCHAR(7)   NOT NULL DEFAULT '#2b2024',
  logo            VARCHAR(255) DEFAULT NULL,
  hero_image      VARCHAR(255) DEFAULT NULL,
  open_time       TIME NOT NULL DEFAULT '09:00:00',
  close_time      TIME NOT NULL DEFAULT '19:00:00',
  open_days       VARCHAR(20)  NOT NULL DEFAULT '1,2,3,4,5,6', -- 0=Dom ... 6=Sáb
  slot_interval   SMALLINT UNSIGNED NOT NULL DEFAULT 30,        -- minutos
  active          TINYINT(1) NOT NULL DEFAULT 1,
  created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE salon_photos (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  salon_id   INT UNSIGNED NOT NULL,
  path       VARCHAR(255) NOT NULL,
  caption    VARCHAR(120) DEFAULT NULL,
  sort_order INT NOT NULL DEFAULT 0,
  FOREIGN KEY (salon_id) REFERENCES salons(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Usuários do painel: superadmin (salon_id NULL) e administradores de salão
CREATE TABLE users (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  salon_id      INT UNSIGNED DEFAULT NULL,
  name          VARCHAR(120) NOT NULL,
  email         VARCHAR(120) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  role          ENUM('superadmin','admin','recepcao') NOT NULL DEFAULT 'admin',
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_user_email (salon_id, email),
  FOREIGN KEY (salon_id) REFERENCES salons(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE professionals (
  id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  salon_id       INT UNSIGNED NOT NULL,
  name           VARCHAR(120) NOT NULL,
  email          VARCHAR(80)  DEFAULT NULL,
  password_hash  VARCHAR(255) DEFAULT NULL,
  role_title     VARCHAR(120) DEFAULT NULL,
  specialties    VARCHAR(255) DEFAULT NULL,
  bio            TEXT,
  photo          VARCHAR(255) DEFAULT NULL,
  phone          VARCHAR(30)  DEFAULT NULL,
  instagram      VARCHAR(80)  DEFAULT NULL,
  work_location  VARCHAR(255) DEFAULT NULL,
  location_city  VARCHAR(120) DEFAULT NULL,
  location_notes VARCHAR(255) DEFAULT NULL,
  commission     DECIMAL(5,2) NOT NULL DEFAULT 0,  -- % de comissão
  start_time     TIME NOT NULL DEFAULT '09:00:00',
  end_time       TIME NOT NULL DEFAULT '19:00:00',
  break_start    TIME DEFAULT NULL,
  break_end      TIME DEFAULT NULL,
  work_days        VARCHAR(20) NOT NULL DEFAULT '1,2,3,4,5,6',
  theme_preference VARCHAR(30) DEFAULT NULL,
  active           TINYINT(1) NOT NULL DEFAULT 1,
  created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_pro_email (salon_id, email),
  FOREIGN KEY (salon_id) REFERENCES salons(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE services (
  id                INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  salon_id          INT UNSIGNED NOT NULL,
  created_by_pro_id INT UNSIGNED DEFAULT NULL,
  category          VARCHAR(60)  NOT NULL DEFAULT 'Cabelo',
  name              VARCHAR(120) NOT NULL,
  description       VARCHAR(255) DEFAULT NULL,
  price             DECIMAL(10,2) NOT NULL DEFAULT 0,
  duration_min      SMALLINT UNSIGNED NOT NULL DEFAULT 60,
  active            TINYINT(1) NOT NULL DEFAULT 1,
  FOREIGN KEY (salon_id) REFERENCES salons(id) ON DELETE CASCADE,
  FOREIGN KEY (created_by_pro_id) REFERENCES professionals(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE professional_services (
  professional_id INT UNSIGNED NOT NULL,
  service_id      INT UNSIGNED NOT NULL,
  PRIMARY KEY (professional_id, service_id),
  FOREIGN KEY (professional_id) REFERENCES professionals(id) ON DELETE CASCADE,
  FOREIGN KEY (service_id)      REFERENCES services(id)      ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE clients (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  salon_id         INT UNSIGNED NOT NULL,
  name             VARCHAR(120) NOT NULL,
  email            VARCHAR(120) DEFAULT NULL,
  phone            VARCHAR(30)  DEFAULT NULL,
  birthdate        DATE DEFAULT NULL,
  photo            VARCHAR(255) DEFAULT NULL,
  theme_preference VARCHAR(30)  DEFAULT NULL,
  password_hash    VARCHAR(255) DEFAULT NULL, -- NULL = cliente cadastrado pelo salão, sem acesso online
  notes            TEXT,
  created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_client_email (salon_id, email),
  FOREIGN KEY (salon_id) REFERENCES salons(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE appointments (
  id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  salon_id        INT UNSIGNED NOT NULL,
  client_id       INT UNSIGNED NOT NULL,
  professional_id INT UNSIGNED NOT NULL,
  service_id      INT UNSIGNED NOT NULL,
  start_at        DATETIME NOT NULL,
  end_at          DATETIME NOT NULL,
  price           DECIMAL(10,2) NOT NULL DEFAULT 0,
  status          ENUM('agendado','confirmado','concluido','cancelado','faltou') NOT NULL DEFAULT 'agendado',
  payment_method  VARCHAR(30) DEFAULT NULL,
  notes           VARCHAR(255) DEFAULT NULL,
  created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_appt_salon_date (salon_id, start_at),
  INDEX idx_appt_pro_date (professional_id, start_at),
  FOREIGN KEY (salon_id)        REFERENCES salons(id)        ON DELETE CASCADE,
  FOREIGN KEY (client_id)       REFERENCES clients(id)       ON DELETE CASCADE,
  FOREIGN KEY (professional_id) REFERENCES professionals(id) ON DELETE CASCADE,
  FOREIGN KEY (service_id)      REFERENCES services(id)      ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
