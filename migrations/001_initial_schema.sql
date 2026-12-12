-- Initial schema. All timestamps are stored in UTC.

CREATE TABLE users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    discord_id VARCHAR(32) NOT NULL,
    username VARCHAR(100) NOT NULL,
    display_name VARCHAR(100) NULL,
    avatar VARCHAR(100) NULL,
    is_admin TINYINT(1) NOT NULL DEFAULT 0,
    is_banned TINYINT(1) NOT NULL DEFAULT 0,
    access_token_enc TEXT NULL,
    refresh_token_enc TEXT NULL,
    token_expires_at DATETIME NULL,
    roles_checked_at DATETIME NULL,
    last_login_at DATETIME NULL,
    created_at DATETIME NOT NULL,
    UNIQUE KEY uq_users_discord_id (discord_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE alliances (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    tag VARCHAR(20) NOT NULL,
    name VARCHAR(100) NULL,
    diplomacy ENUM('neutral', 'ally', 'nap', 'enemy') NOT NULL DEFAULT 'neutral',
    note TEXT NULL,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL,
    updated_by INT UNSIGNED NULL,
    UNIQUE KEY uq_alliances_tag (tag),
    CONSTRAINT fk_alliances_updated_by FOREIGN KEY (updated_by) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE players (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    alliance_id INT UNSIGNED NULL,
    status ENUM('active', 'inactive', 'vacation', 'newbie', 'farmed') NULL,
    note TEXT NULL,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL,
    updated_by INT UNSIGNED NULL,
    UNIQUE KEY uq_players_name (name),
    KEY idx_players_alliance (alliance_id),
    CONSTRAINT fk_players_alliance FOREIGN KEY (alliance_id) REFERENCES alliances (id) ON DELETE SET NULL,
    CONSTRAINT fk_players_updated_by FOREIGN KEY (updated_by) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- A planet is identified by galaxy, solar system (x:y) and position within the system.
CREATE TABLE planets (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    galaxy SMALLINT UNSIGNED NOT NULL,
    sys_x SMALLINT UNSIGNED NOT NULL,
    sys_y SMALLINT UNSIGNED NOT NULL,
    position SMALLINT UNSIGNED NOT NULL,
    player_id INT UNSIGNED NULL,
    name VARCHAR(100) NULL,
    note TEXT NULL,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL,
    updated_by INT UNSIGNED NULL,
    UNIQUE KEY uq_planets_coords (galaxy, sys_x, sys_y, position),
    KEY idx_planets_system (sys_x, sys_y),
    KEY idx_planets_player (player_id),
    CONSTRAINT fk_planets_player FOREIGN KEY (player_id) REFERENCES players (id) ON DELETE SET NULL,
    CONSTRAINT fk_planets_updated_by FOREIGN KEY (updated_by) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE spy_reports (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    planet_id INT UNSIGNED NOT NULL,
    player_id INT UNSIGNED NULL,
    player_name VARCHAR(100) NOT NULL,
    reported_at DATETIME NOT NULL,
    uploaded_by INT UNSIGNED NULL,
    uploaded_at DATETIME NOT NULL,
    defense_percent TINYINT UNSIGNED NULL,
    spy_tech_own SMALLINT UNSIGNED NULL,
    spy_tech_target SMALLINT UNSIGNED NULL,
    raw_text MEDIUMTEXT NOT NULL,
    UNIQUE KEY uq_spy_reports_planet_time (planet_id, reported_at),
    KEY idx_spy_reports_reported_at (reported_at),
    KEY idx_spy_reports_player (player_id),
    CONSTRAINT fk_spy_reports_planet FOREIGN KEY (planet_id) REFERENCES planets (id) ON DELETE CASCADE,
    CONSTRAINT fk_spy_reports_player FOREIGN KEY (player_id) REFERENCES players (id) ON DELETE SET NULL,
    CONSTRAINT fk_spy_reports_uploaded_by FOREIGN KEY (uploaded_by) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Per report and section: was it visible, empty ("—") or not spied ("Nicht sichtbar")?
CREATE TABLE report_sections (
    report_id INT UNSIGNED NOT NULL,
    section VARCHAR(32) NOT NULL,
    state ENUM('visible', 'empty', 'not_visible') NOT NULL,
    PRIMARY KEY (report_id, section),
    CONSTRAINT fk_report_sections_report FOREIGN KEY (report_id) REFERENCES spy_reports (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Generic key/value storage so new buildings or ships in the game do not break anything.
CREATE TABLE report_values (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    report_id INT UNSIGNED NOT NULL,
    section VARCHAR(32) NOT NULL,
    sort_order SMALLINT UNSIGNED NOT NULL,
    item_key VARCHAR(150) NOT NULL,
    value_raw VARCHAR(255) NULL,
    value_num BIGINT NULL,
    value_kind ENUM('amount', 'level', 'text', 'none') NOT NULL,
    is_known TINYINT(1) NOT NULL DEFAULT 1,
    KEY idx_report_values_report (report_id, section),
    CONSTRAINT fk_report_values_report FOREIGN KEY (report_id) REFERENCES spy_reports (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE anomalies (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    galaxy SMALLINT UNSIGNED NOT NULL,
    sys_x SMALLINT UNSIGNED NOT NULL,
    sys_y SMALLINT UNSIGNED NOT NULL,
    type VARCHAR(100) NOT NULL,
    note TEXT NULL,
    valid_until DATETIME NULL,
    created_at DATETIME NOT NULL,
    created_by INT UNSIGNED NULL,
    KEY idx_anomalies_system (galaxy, sys_x, sys_y),
    CONSTRAINT fk_anomalies_created_by FOREIGN KEY (created_by) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE audit_log (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NULL,
    action VARCHAR(50) NOT NULL,
    entity_type VARCHAR(50) NOT NULL,
    entity_id INT UNSIGNED NULL,
    details TEXT NULL,
    created_at DATETIME NOT NULL,
    KEY idx_audit_log_created (created_at),
    KEY idx_audit_log_entity (entity_type, entity_id),
    CONSTRAINT fk_audit_log_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE rate_limits (
    bucket VARCHAR(190) NOT NULL PRIMARY KEY,
    window_start DATETIME NOT NULL,
    hits INT UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
