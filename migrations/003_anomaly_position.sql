-- Anomalies sit on a position inside a solar system (x:y:position). Older entries may not have one.

ALTER TABLE anomalies ADD COLUMN position SMALLINT UNSIGNED NULL AFTER sys_y;
