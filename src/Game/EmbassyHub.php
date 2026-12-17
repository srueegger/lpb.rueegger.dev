<?php

declare(strict_types=1);

namespace App\Game;

/**
 * Embassy hubs: fixed stations of the game where resources and ships for embassy services,
 * ship trades and the alliance treasury are delivered. In the system view they show up as
 * a planet of the "player" Embassy, but nobody plays them.
 */
final class EmbassyHub
{
    /** Owner name in the system view. */
    public const OWNER = 'Embassy';

    /** System X:Y => hub name, from the wiki page "Services". */
    public const HUBS = [
        '17:17' => 'Hub North West',
        '17:50' => 'Hub West',
        '17:83' => 'Hub South West',
        '50:17' => 'Hub North',
        '50:50' => 'Hub Central',
        '50:83' => 'Hub South',
        '83:17' => 'Hub North East',
        '83:50' => 'Hub East',
        '83:83' => 'Hub South East',
    ];

    public static function isOwner(?string $name): bool
    {
        return $name !== null && strcasecmp(trim($name), self::OWNER) === 0;
    }

    public static function at(int $x, int $y): ?string
    {
        return self::HUBS["{$x}:{$y}"] ?? null;
    }
}
