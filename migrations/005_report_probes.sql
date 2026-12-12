-- Probes sent and shot down, from "Abwehr: 96% • 10 von 32 Sonden abgeschossen".

ALTER TABLE spy_reports ADD COLUMN probes_sent INT UNSIGNED NULL AFTER defense_percent;
ALTER TABLE spy_reports ADD COLUMN probes_lost INT UNSIGNED NULL AFTER probes_sent;
