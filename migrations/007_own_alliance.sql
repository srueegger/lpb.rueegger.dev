-- "Eigene Allianz" as diplomacy state, and the game name of each member to mark their own planets.

ALTER TABLE alliances MODIFY diplomacy ENUM('own', 'neutral', 'ally', 'nap', 'enemy') NOT NULL DEFAULT 'neutral';
UPDATE alliances SET diplomacy = 'own' WHERE tag = 'LPB';

ALTER TABLE users ADD COLUMN player_name VARCHAR(100) NULL AFTER display_name;
-- Start with the Discord display name where a player of that name is known; members can change it in their profile.
UPDATE users u JOIN players p ON p.name = u.display_name SET u.player_name = p.name WHERE u.player_name IS NULL;
