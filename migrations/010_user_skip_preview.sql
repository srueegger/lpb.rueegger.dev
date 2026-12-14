-- Members can choose to save pasted reports and systems directly, without the preview step.

ALTER TABLE users ADD COLUMN skip_preview TINYINT(1) NOT NULL DEFAULT 0 AFTER player_name;
