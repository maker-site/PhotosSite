USE rakurs_studio;

CREATE TABLE accounts (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    phone VARCHAR(16) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    recovery_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    role VARCHAR(12) NOT NULL DEFAULT 'client',
    auth_version INT UNSIGNED NOT NULL DEFAULT 1,
    created_at_utc TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT chk_accounts_role CHECK (role IN ('client', 'admin'))
) ENGINE=InnoDB;

ALTER TABLE bookings
    ADD COLUMN reviewed_by INT UNSIGNED NULL,
    ADD CONSTRAINT fk_booking_reviewer FOREIGN KEY (reviewed_by) REFERENCES accounts (id);
