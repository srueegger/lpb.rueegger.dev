<?php

declare(strict_types=1);

namespace App\Service;

use App\Core\Config;
use App\Core\Database;
use App\Report\ParsedSystem;
use App\Report\SlotKind;
use App\Report\SystemViewParser;
use App\Report\SystemSlot;
use App\Repository\AllianceRepository;
use App\Repository\AnomalyRepository;
use App\Repository\AuditLog;
use App\Repository\PlanetRepository;
use App\Repository\PlayerRepository;
use App\Repository\ReportRepository;
use App\Repository\SystemScanRepository;

/**
 * Stores a parsed solar system view and brings players, alliances and planets up to date.
 *
 * The same code runs for the preview (nothing is written, only the changes are listed)
 * and for saving, so the preview always shows exactly what will happen.
 */
final class SystemImporter
{
    public function __construct(
        private readonly Database $db,
        private readonly Config $config,
        private readonly PlayerRepository $players,
        private readonly PlanetRepository $planets,
        private readonly AllianceRepository $alliances,
        private readonly ReportRepository $reports,
        private readonly AnomalyRepository $anomalies,
        private readonly SystemScanRepository $scans,
        private readonly AuditLog $audit,
    ) {
    }

    public function galaxyOf(ParsedSystem $system): int
    {
        return $system->galaxy ?? $this->config->defaultGalaxy();
    }

    /**
     * @return array{duplicate: ?array<string, mixed>, outdated: bool, changes: list<string>,
     *               known_anomalies: array<int, list<array<string, mixed>>>}
     */
    public function inspect(ParsedSystem $system): array
    {
        $galaxy = $this->galaxyOf($system);
        $scannedAt = ReportImporter::utc($system->observedAt);
        $latest = $this->scans->latestTime($galaxy, $system->sysX, $system->sysY);
        $outdated = $latest !== null && $latest > $scannedAt;

        $known = [];
        foreach ($this->anomalies->activeInSystem($galaxy, $system->sysX, $system->sysY) as $anomaly) {
            if ($anomaly['position'] !== null) {
                $known[(int) $anomaly['position']][] = $anomaly;
            }
        }

        return [
            'duplicate' => $this->scans->findByTime($galaxy, $system->sysX, $system->sysY, $scannedAt),
            'outdated' => $outdated,
            'changes' => $outdated ? [] : $this->process($system, null),
            'known_anomalies' => $known,
        ];
    }

    /**
     * @return array{scan_id: int, duplicate: bool, changes: list<string>}
     */
    public function save(ParsedSystem $system, int $userId): array
    {
        return $this->db->transaction(function () use ($system, $userId): array {
            $galaxy = $this->galaxyOf($system);
            $scannedAt = ReportImporter::utc($system->observedAt);

            $existing = $this->scans->findByTime($galaxy, $system->sysX, $system->sysY, $scannedAt);
            if ($existing !== null) {
                return ['scan_id' => (int) $existing['id'], 'duplicate' => true, 'changes' => []];
            }
            $latest = $this->scans->latestTime($galaxy, $system->sysX, $system->sysY);
            // An older view goes into the history but does not overwrite newer knowledge.
            $changes = $latest !== null && $latest > $scannedAt ? [] : $this->process($system, $userId);

            $scanId = $this->scans->create($galaxy, $system->sysX, $system->sysY, $scannedAt, $userId);
            foreach ($system->slots as $slot) {
                $this->scans->addSlot(
                    $scanId, $slot->position, $slot->kind->value, $slot->allianceTag, $slot->planetName,
                    $slot->playerName, $slot->statusCode, $slot->debris
                );
            }
            $this->scans->refreshLatest($scanId);
            $this->scans->countContribution($userId, false);
            $this->audit->record($userId, 'create', 'system_scan', $scanId, [
                'system' => "{$galaxy}:{$system->sysX}:{$system->sysY}",
                'scanned_at' => $scannedAt,
                'changes' => count($changes),
            ]);

            return ['scan_id' => $scanId, 'duplicate' => false, 'changes' => $changes];
        });
    }

    /**
     * Records that a member looked at the system in the game and found no players, without pasting it.
     *
     * Refused while players are known there: then the system must be pasted, so that the
     * database learns where they went.
     *
     * @return string|null an error message, or null when the system was recorded as empty
     */
    public function markEmpty(int $galaxy, int $x, int $y, int $userId): ?string
    {
        return $this->db->transaction(function () use ($galaxy, $x, $y, $userId): ?string {
            if (\App\Game\EmbassyHub::at($x, $y) !== null) {
                return sprintf('In System %d:%d liegt ein Embassy Hub. Bitte füge das System ein.', $x, $y);
            }
            $owners = array_filter(
                $this->planets->findByCoordinateQuery($galaxy, $x, $y, null),
                static fn (array $p): bool => $p['player_id'] !== null
            );
            if ($owners !== []) {
                return sprintf(
                    'In System %d:%d sind Spieler bekannt. Bitte füge das System ein, damit die Datenbank sieht, was sich geändert hat.',
                    $x, $y
                );
            }
            $now = Database::now();
            if ($this->scans->findByTime($galaxy, $x, $y, $now) !== null) {
                return null;
            }
            $scanId = $this->scans->create($galaxy, $x, $y, $now, $userId, true);
            foreach (range(1, SystemViewParser::POSITIONS) as $position) {
                $this->scans->addSlot($scanId, $position, SlotKind::None->value, null, null, null, null, false);
            }
            $this->scans->refreshLatest($scanId);
            $this->scans->countContribution($userId, true);
            $this->audit->record($userId, 'create', 'system_scan', $scanId, [
                'system' => "{$galaxy}:{$x}:{$y}", 'manual' => 'leer bestätigt',
            ]);
            return null;
        });
    }

    /**
     * Walks all positions. With $userId null nothing is written (preview).
     *
     * @return list<string> human readable changes
     */
    private function process(ParsedSystem $system, ?int $userId): array
    {
        $galaxy = $this->galaxyOf($system);
        $scannedAt = ReportImporter::utc($system->observedAt);
        $apply = $userId !== null;
        $changes = [];
        /** @var array<string, true> $newPlayers lower-case names created during this run */
        $newPlayers = [];
        /** @var array<string, true> $handledPlayers */
        $handledPlayers = [];

        foreach ($system->slots as $slot) {
            $coords = "{$system->sysX}:{$system->sysY}:{$slot->position}";
            $planet = $this->planets->findByCoords($galaxy, $system->sysX, $system->sysY, $slot->position);

            if ($slot->kind === SlotKind::Free || $slot->kind === SlotKind::Empty) {
                if ($planet !== null && $planet['player_id'] !== null && !$this->hasNewerReport($planet, $scannedAt)) {
                    $changes[] = sprintf(
                        '%s: %s wohnt hier nicht mehr, der Planet wird keinem Spieler mehr zugeordnet.',
                        $coords,
                        $planet['player_name']
                    );
                    if ($apply) {
                        $this->planets->setOwner((int) $planet['id'], null, $userId);
                        $this->audit->record($userId, 'owner_changed', 'planet', (int) $planet['id'], [
                            'from' => $planet['player_name'], 'to' => null, 'source' => 'system',
                        ]);
                    }
                }
                continue;
            }
            if ($slot->kind !== SlotKind::Player || $slot->playerName === null) {
                continue;
            }

            $playerId = $this->syncPlayer($slot, $userId, $changes, $newPlayers, $handledPlayers);

            if ($planet === null) {
                $changes[] = sprintf('%s: Planet%s von %s wird neu angelegt.', $coords, $this->quoted($slot->planetName), $slot->playerName);
                if ($apply) {
                    $planetId = $this->planets->create(
                        $galaxy, $system->sysX, $system->sysY, $slot->position, $playerId, $userId, $slot->planetName
                    );
                    $this->audit->record($userId, 'create', 'planet', $planetId, [
                        'coords' => "{$galaxy}:{$coords}", 'source' => 'system',
                    ]);
                }
                continue;
            }

            $planetId = (int) $planet['id'];
            $owner = $planet['player_id'] === null ? null : (int) $planet['player_id'];
            if ($owner !== $playerId && !$this->hasNewerReport($planet, $scannedAt)) {
                $changes[] = $planet['player_name'] === null
                    ? sprintf('%s: Planet wird %s zugeordnet.', $coords, $slot->playerName)
                    : sprintf('%s: Planet wechselt von %s zu %s.', $coords, $planet['player_name'], $slot->playerName);
                if ($apply) {
                    $this->planets->setOwner($planetId, $playerId, $userId);
                    $this->audit->record($userId, 'owner_changed', 'planet', $planetId, [
                        'from' => $planet['player_name'], 'to' => $slot->playerName, 'source' => 'system',
                    ]);
                }
            }
            if ($slot->planetName !== null && $slot->planetName !== $planet['name']) {
                $changes[] = $planet['name'] === null || $planet['name'] === ''
                    ? sprintf('%s: Planetenname «%s».', $coords, $slot->planetName)
                    : sprintf('%s: Planetenname von «%s» zu «%s».', $coords, $planet['name'], $slot->planetName);
                if ($apply) {
                    $this->planets->setName($planetId, $slot->planetName, $userId);
                }
            }
        }

        return $changes;
    }

    /**
     * Creates the player or updates alliance and status.
     *
     * @param list<string> $changes
     * @param array<string, true> $newPlayers
     * @param array<string, true> $handledPlayers
     * @return int|null the player id, null in the preview for a player that does not exist yet
     */
    private function syncPlayer(SystemSlot $slot, ?int $userId, array &$changes, array &$newPlayers, array &$handledPlayers): ?int
    {
        $name = (string) $slot->playerName;
        $key = mb_strtolower($name);
        $apply = $userId !== null;
        $player = $this->players->findByName($name);

        if ($player === null) {
            if (isset($newPlayers[$key])) {
                return null;
            }
            $newPlayers[$key] = true;
            $changes[] = sprintf(
                'Spieler %s%s wird neu angelegt%s.',
                $name,
                $slot->statusCode === null ? '' : " ({$slot->statusCode})",
                $slot->allianceTag === null ? '' : ", Allianz [{$slot->allianceTag}]"
            );
            if (!$apply) {
                return null;
            }
            $allianceId = $slot->allianceTag === null ? null : $this->alliances->findOrCreate($slot->allianceTag, $userId);
            $playerId = $this->players->create($name, $allianceId, $userId);
            if ($slot->playerStatus !== null) {
                $this->players->setStatus($playerId, $slot->playerStatus, $userId);
            }
            $this->audit->record($userId, 'create', 'player', $playerId, ['name' => $name, 'source' => 'system']);
            return $playerId;
        }

        $playerId = (int) $player['id'];
        if (isset($handledPlayers[$key])) {
            return $playerId;
        }
        $handledPlayers[$key] = true;

        $currentTag = $player['alliance_tag'];
        if (mb_strtolower((string) $currentTag) !== mb_strtolower((string) $slot->allianceTag)) {
            $changes[] = match (true) {
                $slot->allianceTag === null => sprintf('%s hat die Allianz [%s] verlassen.', $name, $currentTag),
                $currentTag === null => sprintf('%s ist in der Allianz [%s].', $name, $slot->allianceTag),
                default => sprintf('%s wechselt von [%s] zu [%s].', $name, $currentTag, $slot->allianceTag),
            };
            if ($apply) {
                $allianceId = $slot->allianceTag === null ? null : $this->alliances->findOrCreate($slot->allianceTag, $userId);
                $this->players->setAlliance($playerId, $allianceId, $userId);
                $this->audit->record($userId, 'update', 'player', $playerId, [
                    'alliance' => ['from' => $currentTag, 'to' => $slot->allianceTag], 'source' => 'system',
                ]);
            }
        }

        $newStatus = self::statusAfterScan($player['status'], $slot->playerStatus);
        if ($newStatus !== $player['status']) {
            $changes[] = sprintf(
                'Status von %s: %s statt %s.',
                $name,
                player_status_label($newStatus),
                player_status_label($player['status'])
            );
            if ($apply) {
                $this->players->setStatus($playerId, $newStatus, $userId);
                $this->audit->record($userId, 'update', 'player', $playerId, [
                    'status' => ['from' => $player['status'], 'to' => $newStatus], 'source' => 'system',
                ]);
            }
        }

        return $playerId;
    }

    /**
     * The status shown in the system view wins, with two exceptions: "abgefarmt" is set by
     * members and always stays, and an unknown status is not turned into "aktiv" just because no
     * suffix is shown.
     */
    public static function statusAfterScan(?string $current, ?string $fromScan): ?string
    {
        if ($current === 'farmed') {
            return $current;
        }
        if ($fromScan !== null) {
            return $fromScan;
        }
        return in_array($current, ['inactive', 'vacation', 'newbie'], true) ? 'active' : $current;
    }

    /** @param array<string, mixed> $planet */
    private function hasNewerReport(array $planet, string $scannedAtUtc): bool
    {
        $latest = $this->reports->latestTimeForPlanet((int) $planet['id']);
        return $latest !== null && $latest > $scannedAtUtc;
    }

    private function quoted(?string $name): string
    {
        return $name === null ? '' : " «{$name}»";
    }
}
