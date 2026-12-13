-- Members can confirm with one click that a system has no players, without pasting it.
-- Such a view only knows "no player" per position, not whether a planet could be colonised.

ALTER TABLE system_scans ADD COLUMN manual TINYINT(1) NOT NULL DEFAULT 0 AFTER uploaded_at;
ALTER TABLE system_slots MODIFY kind ENUM('empty', 'free', 'player', 'npc', 'anomaly', 'none') NOT NULL;
