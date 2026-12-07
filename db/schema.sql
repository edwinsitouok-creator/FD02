-- TaxiP Yaoundé: database schema (MySQL 8 / MariaDB 10.2+; CHECK constraints are enforced from these versions)
-- Import in phpMyAdmin (select your database first), then import db/seed.sql.

DROP TABLE IF EXISTS fare_reports;
DROP TABLE IF EXISTS places;

CREATE TABLE places (
    id            INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    name          VARCHAR(100)  NOT NULL,
    neighbourhood VARCHAR(100)  NOT NULL,
    latitude      DECIMAL(9,6)  NOT NULL,
    longitude     DECIMAL(9,6)  NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_places_name (name),
    CONSTRAINT chk_places_latitude  CHECK (latitude  BETWEEN -90  AND 90),
    CONSTRAINT chk_places_longitude CHECK (longitude BETWEEN -180 AND 180)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE fare_reports (
    id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
    origin_id      INT UNSIGNED NOT NULL,
    destination_id INT UNSIGNED NOT NULL,
    price          INT UNSIGNED NOT NULL,                      -- FCFA
    ride_type      VARCHAR(10)  NOT NULL,                      -- 'place' (shared seat) | 'course' (private ride)
    period         VARCHAR(10)  NOT NULL,                      -- 'day' | 'night'
    reported_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    client_hash    CHAR(64)     NULL,                          -- SHA-256 of IP + salt (rate limiting), never the raw IP
    PRIMARY KEY (id),
    KEY idx_reports_lookup (origin_id, destination_id, ride_type, period, reported_at),
    KEY idx_reports_client (client_hash, reported_at),
    CONSTRAINT fk_reports_origin      FOREIGN KEY (origin_id)      REFERENCES places (id),
    CONSTRAINT fk_reports_destination FOREIGN KEY (destination_id) REFERENCES places (id),
    -- Business rules
    CONSTRAINT chk_reports_price    CHECK (price BETWEEN 100 AND 10000),
    CONSTRAINT chk_reports_type     CHECK (ride_type IN ('place', 'course')),
    CONSTRAINT chk_reports_period   CHECK (period IN ('day', 'night')),
    CONSTRAINT chk_reports_distinct CHECK (origin_id <> destination_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
