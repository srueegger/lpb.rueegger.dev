-- Performance for many read-in systems.
-- 1. system_latest: the newest view of each system with ready-made counts, so map, coverage and
--    the "stalest first" list read at most one row per system instead of the whole history.
-- 2. Index on uploaded_at for "recently read in" on the dashboard.
-- 3. Contribution counters on users, so they stay right when old history is pruned.

CREATE TABLE system_latest (
    galaxy SMALLINT UNSIGNED NOT NULL,
    sys_x SMALLINT UNSIGNED NOT NULL,
    sys_y SMALLINT UNSIGNED NOT NULL,
    scan_id INT UNSIGNED NOT NULL,
    scanned_at DATETIME NOT NULL,
    uploaded_by INT UNSIGNED NULL,
    uploaded_at DATETIME NOT NULL,
    manual TINYINT(1) NOT NULL DEFAULT 0,
    player_count SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    free_count SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    empty_count SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    npc_count SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    anomaly_count SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    debris_count SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (galaxy, sys_x, sys_y),
    UNIQUE KEY uq_system_latest_scan (scan_id),
    KEY idx_system_latest_scanned (scanned_at),
    CONSTRAINT fk_system_latest_scan FOREIGN KEY (scan_id) REFERENCES system_scans (id) ON DELETE CASCADE,
    CONSTRAINT fk_system_latest_uploaded_by FOREIGN KEY (uploaded_by) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO system_latest (galaxy, sys_x, sys_y, scan_id, scanned_at, uploaded_by, uploaded_at, manual,
    player_count, free_count, empty_count, npc_count, anomaly_count, debris_count)
SELECT s.galaxy, s.sys_x, s.sys_y, s.id, s.scanned_at, s.uploaded_by, s.uploaded_at, s.manual,
    SUM(sl.kind = 'player'), SUM(sl.kind = 'free'), SUM(sl.kind = 'empty'), SUM(sl.kind = 'npc'),
    SUM(sl.kind = 'anomaly'), SUM(sl.debris)
FROM system_scans s
JOIN (SELECT galaxy, sys_x, sys_y, MAX(scanned_at) AS newest FROM system_scans GROUP BY galaxy, sys_x, sys_y) n
    ON n.galaxy = s.galaxy AND n.sys_x = s.sys_x AND n.sys_y = s.sys_y AND n.newest = s.scanned_at
JOIN system_slots sl ON sl.scan_id = s.id
GROUP BY s.id;

ALTER TABLE system_scans ADD KEY idx_system_scans_uploaded (uploaded_at);

ALTER TABLE users
    ADD COLUMN system_count INT UNSIGNED NOT NULL DEFAULT 0,
    ADD COLUMN system_manual_count INT UNSIGNED NOT NULL DEFAULT 0;
UPDATE users u SET
    system_count = (SELECT COUNT(*) FROM system_scans s WHERE s.uploaded_by = u.id),
    system_manual_count = (SELECT COUNT(*) FROM system_scans s WHERE s.uploaded_by = u.id AND s.manual = 1);
