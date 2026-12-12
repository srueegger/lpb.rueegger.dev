-- Preferred loot share per member (e.g. 50 or 60 percent), preselected in the freighter calculator.

ALTER TABLE user_research ADD COLUMN loot_percent TINYINT UNSIGNED NULL AFTER hyperspace;
