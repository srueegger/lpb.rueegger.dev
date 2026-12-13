-- Solar system views pasted by members: who sits where, which positions are free,
-- NPCs (Marauder) and anomalies. All timestamps in UTC.

CREATE TABLE system_scans (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    galaxy SMALLINT UNSIGNED NOT NULL,
    sys_x SMALLINT UNSIGNED NOT NULL,
    sys_y SMALLINT UNSIGNED NOT NULL,
    scanned_at DATETIME NOT NULL,
    uploaded_by INT UNSIGNED NULL,
    uploaded_at DATETIME NOT NULL,
    UNIQUE KEY uq_system_scans_time (galaxy, sys_x, sys_y, scanned_at),
    KEY idx_system_scans_scanned (scanned_at),
    CONSTRAINT fk_system_scans_uploaded_by FOREIGN KEY (uploaded_by) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE system_slots (
    scan_id INT UNSIGNED NOT NULL,
    position SMALLINT UNSIGNED NOT NULL,
    kind ENUM('empty', 'free', 'player', 'npc', 'anomaly') NOT NULL,
    alliance_tag VARCHAR(20) NULL,
    planet_name VARCHAR(100) NULL,
    player_name VARCHAR(100) NULL,
    status_code VARCHAR(10) NULL,
    debris TINYINT(1) NOT NULL DEFAULT 0,
    PRIMARY KEY (scan_id, position),
    KEY idx_system_slots_kind (kind),
    CONSTRAINT fk_system_slots_scan FOREIGN KEY (scan_id) REFERENCES system_scans (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
