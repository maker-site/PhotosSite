CREATE DATABASE IF NOT EXISTS rakurs_studio
    CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE rakurs_studio;

CREATE TABLE room_types (
    id SMALLINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(32) NOT NULL UNIQUE,
    name VARCHAR(100) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE rooms (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    room_type_id SMALLINT UNSIGNED NOT NULL,
    slug VARCHAR(64) NOT NULL UNIQUE,
    name VARCHAR(100) NOT NULL,
    description TEXT NOT NULL,
    area_m2 DECIMAL(6,2) UNSIGNED NOT NULL,
    capacity SMALLINT UNSIGNED NOT NULL,
    hourly_rate DECIMAL(10,2) UNSIGNED NOT NULL,
    is_published TINYINT UNSIGNED NOT NULL DEFAULT 0,
    CONSTRAINT fk_rooms_type FOREIGN KEY (room_type_id) REFERENCES room_types (id),
    CONSTRAINT chk_rooms_area CHECK (area_m2 > 0),
    CONSTRAINT chk_rooms_capacity CHECK (capacity > 0),
    CONSTRAINT chk_rooms_rate CHECK (hourly_rate > 0),
    CONSTRAINT chk_rooms_published CHECK (is_published IN (0, 1))
) ENGINE=InnoDB;

CREATE TABLE room_photos (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    room_id INT UNSIGNED NOT NULL,
    relative_path VARCHAR(255) NOT NULL,
    alt_text VARCHAR(200) NOT NULL,
    sort_order SMALLINT UNSIGNED NOT NULL,
    CONSTRAINT uq_room_photos_order UNIQUE (room_id, sort_order),
    CONSTRAINT fk_room_photos_room FOREIGN KEY (room_id) REFERENCES rooms (id)
        ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE clients (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    phone VARCHAR(16) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE booking_statuses (
    code VARCHAR(20) PRIMARY KEY,
    name VARCHAR(100) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE bookings (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    room_id INT UNSIGNED NOT NULL,
    client_id INT UNSIGNED NOT NULL,
    status_code VARCHAR(20) NOT NULL DEFAULT 'pending',
    channel VARCHAR(12) NOT NULL DEFAULT 'website',
    starts_at DATETIME NOT NULL,
    ends_at DATETIME NOT NULL,
    hourly_rate_snapshot DECIMAL(10,2) UNSIGNED NOT NULL,
    created_at_utc TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT uq_bookings_id_room UNIQUE (id, room_id),
    INDEX ix_bookings_room_start (room_id, starts_at),
    INDEX ix_bookings_status_start (status_code, starts_at),
    CONSTRAINT fk_bookings_room FOREIGN KEY (room_id) REFERENCES rooms (id),
    CONSTRAINT fk_bookings_client FOREIGN KEY (client_id) REFERENCES clients (id),
    CONSTRAINT fk_bookings_status FOREIGN KEY (status_code) REFERENCES booking_statuses (code),
    CONSTRAINT chk_bookings_channel CHECK (channel IN ('website', 'phone')),
    CONSTRAINT chk_bookings_interval CHECK (
        ends_at > starts_at
        AND DATE(starts_at) = DATE(ends_at)
        AND TIME(starts_at) >= '09:00:00'
        AND TIME(ends_at) <= '21:00:00'
        AND MINUTE(starts_at) = 0 AND SECOND(starts_at) = 0
        AND MINUTE(ends_at) = 0 AND SECOND(ends_at) = 0
    ),
    CONSTRAINT chk_bookings_rate CHECK (hourly_rate_snapshot > 0)
) ENGINE=InnoDB;

CREATE TABLE booking_slots (
    room_id INT UNSIGNED NOT NULL,
    slot_start DATETIME NOT NULL,
    booking_id INT UNSIGNED NOT NULL,
    PRIMARY KEY (room_id, slot_start),
    CONSTRAINT fk_slots_booking_room FOREIGN KEY (booking_id, room_id)
        REFERENCES bookings (id, room_id) ON DELETE CASCADE,
    CONSTRAINT chk_slots_on_hour CHECK (
        TIME(slot_start) >= '09:00:00' AND TIME(slot_start) < '21:00:00'
        AND MINUTE(slot_start) = 0 AND SECOND(slot_start) = 0
    )
) ENGINE=InnoDB;

CREATE OR REPLACE SQL SECURITY INVOKER VIEW v_room_catalog AS
SELECT r.id, r.slug, r.name, t.code AS type_code, t.name AS type_name,
       r.description, r.area_m2, r.capacity, r.hourly_rate,
       p.relative_path AS cover_path, p.alt_text AS cover_alt
FROM rooms AS r
JOIN room_types AS t ON t.id = r.room_type_id
LEFT JOIN room_photos AS p
    ON p.room_id = r.id AND p.sort_order = 1
WHERE r.is_published = 1;

CREATE OR REPLACE SQL SECURITY INVOKER VIEW v_booking_summary AS
SELECT b.id, r.name AS room_name, c.name AS client_name, b.channel,
       b.status_code, s.name AS status_name, b.starts_at, b.ends_at,
       b.hourly_rate_snapshot,
       TIMESTAMPDIFF(HOUR, b.starts_at, b.ends_at) AS duration_hours,
       TIMESTAMPDIFF(HOUR, b.starts_at, b.ends_at) * b.hourly_rate_snapshot AS total_rub
FROM bookings AS b
JOIN rooms AS r ON r.id = b.room_id
JOIN clients AS c ON c.id = b.client_id
JOIN booking_statuses AS s ON s.code = b.status_code;
