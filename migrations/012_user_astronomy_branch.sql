-- Astronomy level (sight range on the galaxy map) and research branch per member, used by the planet planner.

ALTER TABLE user_research ADD COLUMN astronomy TINYINT UNSIGNED NOT NULL DEFAULT 0 AFTER hyperspace;
ALTER TABLE user_research ADD COLUMN branch ENUM('trader', 'warrior') NULL AFTER loot_percent;
