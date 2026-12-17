-- Embassy hubs are stations of the game, not players: own slot kind, no player or planets.
ALTER TABLE system_slots MODIFY kind ENUM('empty', 'free', 'player', 'npc', 'hub', 'anomaly', 'none') NOT NULL;

UPDATE system_slots SET kind = 'hub' WHERE kind = 'player' AND player_name = 'Embassy';

UPDATE system_latest l
SET player_count = (SELECT COALESCE(SUM(sl.kind = 'player'), 0) FROM system_slots sl WHERE sl.scan_id = l.scan_id);

DELETE pl FROM planets pl JOIN players p ON p.id = pl.player_id
WHERE p.name = 'Embassy'
  AND NOT EXISTS (SELECT 1 FROM spy_reports r WHERE r.planet_id = pl.id);

DELETE p FROM players p
WHERE p.name = 'Embassy'
  AND NOT EXISTS (SELECT 1 FROM planets pl WHERE pl.player_id = p.id)
  AND NOT EXISTS (SELECT 1 FROM spy_reports r WHERE r.player_id = p.id);
