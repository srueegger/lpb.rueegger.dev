-- Research branch of a player: trader (Geologie above 5) or warrior (Ökologie above 5).
-- Taken from the newest spy report that shows one of them; a player can only follow one branch.

ALTER TABLE players ADD COLUMN branch ENUM('trader', 'warrior') NULL AFTER status;

UPDATE players p SET branch = (
    SELECT CASE v.item_key WHEN 'Geologie' THEN 'trader' ELSE 'warrior' END
    FROM report_values v
    JOIN spy_reports r ON r.id = v.report_id
    WHERE r.player_id = p.id AND v.section = 'research' AND v.item_key IN ('Geologie', 'Ökologie') AND v.value_num > 5
    ORDER BY r.reported_at DESC, v.value_num DESC
    LIMIT 1
);
