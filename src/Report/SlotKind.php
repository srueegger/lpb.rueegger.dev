<?php

declare(strict_types=1);

namespace App\Report;

/** What a position of a solar system holds according to the system view. */
enum SlotKind: string
{
    /** Nothing at all: a planet must first be created with a Voyager. */
    case Empty = 'empty';
    /** "Unbewohnt": a planet that can be colonised. */
    case Free = 'free';
    case Player = 'player';
    /** NPC such as Marauder; disappears again after 48 to 72 hours. */
    case Npc = 'npc';
    /** Embassy hub: a station of the game, owner "Embassy", not a player. */
    case Hub = 'hub';
    case Anomaly = 'anomaly';
    /** No player, confirmed by hand without pasting: free or empty is not known. */
    case None = 'none';

    public function label(): string
    {
        return match ($this) {
            self::Empty => 'leer, Planet mit Voyager erschaffen',
            self::Free => 'unbewohnt, kolonisierbar',
            self::Player => 'Spieler',
            self::Npc => 'NPC',
            self::Hub => 'Embassy Hub',
            self::Anomaly => 'Anomalie',
            self::None => 'kein Spieler',
        };
    }
}
