<?php

declare(strict_types=1);

namespace App\Service;

use App\Core\Config;
use App\Core\Database;
use App\Report\ParsedReport;
use App\Repository\AllianceRepository;
use App\Repository\AuditLog;
use App\Repository\PlanetRepository;
use App\Repository\PlayerRepository;
use App\Repository\ReportRepository;

/**
 * Stores a parsed spy report, creating player, planet and alliance as needed.
 */
final class ReportImporter
{
    public function __construct(
        private readonly Database $db,
        private readonly Config $config,
        private readonly PlayerRepository $players,
        private readonly PlanetRepository $planets,
        private readonly AllianceRepository $alliances,
        private readonly ReportRepository $reports,
        private readonly AuditLog $audit,
    ) {
    }

    public function galaxyOf(ParsedReport $report): int
    {
        return $report->galaxy ?? $this->config->defaultGalaxy();
    }

    public static function utc(\DateTimeImmutable $time): string
    {
        return $time->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d H:i:s');
    }

    /**
     * Information for the preview: what exists already and what would be created.
     *
     * @return array{player: ?array<string, mixed>, planet: ?array<string, mixed>, duplicate: ?array<string, mixed>,
     *               owner_changes: bool, older_than_latest: bool}
     */
    public function inspect(ParsedReport $report): array
    {
        $player = $this->players->findByName($report->playerName);
        $planet = $this->planets->findByCoords($this->galaxyOf($report), $report->sysX, $report->sysY, $report->position);
        $duplicate = null;
        $olderThanLatest = false;
        if ($planet !== null) {
            $reportedAt = self::utc($report->reportedAt);
            $duplicate = $this->reports->findByPlanetAndTime((int) $planet['id'], $reportedAt);
            $latest = $this->reports->latestTimeForPlanet((int) $planet['id']);
            $olderThanLatest = $latest !== null && $latest > $reportedAt;
        }
        $ownerChanges = $planet !== null && $planet['player_id'] !== null
            && ($player === null || (int) $planet['player_id'] !== (int) $player['id']);

        return [
            'player' => $player,
            'planet' => $planet,
            'duplicate' => $duplicate,
            'owner_changes' => $ownerChanges,
            'older_than_latest' => $olderThanLatest,
        ];
    }

    /**
     * @return array{report_id: int, duplicate: bool}
     */
    public function save(ParsedReport $report, string $rawText, ?string $allianceTag, int $userId): array
    {
        return $this->db->transaction(function () use ($report, $rawText, $allianceTag, $userId): array {
            $reportedAt = self::utc($report->reportedAt);
            $galaxy = $this->galaxyOf($report);

            $allianceId = null;
            if ($allianceTag !== null && $allianceTag !== '') {
                $allianceId = $this->alliances->findOrCreate($allianceTag, $userId);
            }

            $player = $this->players->findByName($report->playerName);
            if ($player === null) {
                $playerId = $this->players->create($report->playerName, $allianceId, $userId);
                $this->audit->record($userId, 'create', 'player', $playerId, ['name' => $report->playerName, 'source' => 'report']);
            } else {
                $playerId = (int) $player['id'];
                $currentAlliance = $player['alliance_id'] === null ? null : (int) $player['alliance_id'];
                if ($allianceId !== null && $allianceId !== $currentAlliance) {
                    $this->players->setAlliance($playerId, $allianceId, $userId);
                    $this->audit->record($userId, 'update', 'player', $playerId, [
                        'alliance' => ['from' => $player['alliance_tag'], 'to' => $allianceTag],
                    ]);
                }
            }

            $planet = $this->planets->findByCoords($galaxy, $report->sysX, $report->sysY, $report->position);
            if ($planet === null) {
                $planetId = $this->planets->create($galaxy, $report->sysX, $report->sysY, $report->position, $playerId, $userId);
                $this->audit->record($userId, 'create', 'planet', $planetId, [
                    'coords' => "{$galaxy}:{$report->sysX}:{$report->sysY}:{$report->position}",
                ]);
            } else {
                $planetId = (int) $planet['id'];
                $duplicate = $this->reports->findByPlanetAndTime($planetId, $reportedAt);
                if ($duplicate !== null) {
                    return ['report_id' => (int) $duplicate['id'], 'duplicate' => true];
                }
                // Only a newer report may change who owns the planet.
                $latest = $this->reports->latestTimeForPlanet($planetId);
                $owner = $planet['player_id'] === null ? null : (int) $planet['player_id'];
                if ($owner !== $playerId && ($latest === null || $latest < $reportedAt)) {
                    $this->planets->setOwner($planetId, $playerId, $userId);
                    $this->audit->record($userId, 'owner_changed', 'planet', $planetId, [
                        'from' => $planet['player_name'],
                        'to' => $report->playerName,
                    ]);
                }
            }

            try {
                $reportId = $this->db->insert(
                    'INSERT INTO spy_reports (planet_id, player_id, player_name, reported_at, uploaded_by, uploaded_at,
                        defense_percent, probes_sent, probes_lost, spy_tech_own, spy_tech_target, raw_text)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                    [$planetId, $playerId, $report->playerName, $reportedAt, $userId, Database::now(),
                        $report->defensePercent, $report->probesSent, $report->probesLost,
                        $report->spyTechOwn, $report->spyTechTarget, $rawText]
                );
            } catch (\PDOException $e) {
                if ($e->getCode() === '23000') {
                    $existing = $this->reports->findByPlanetAndTime($planetId, $reportedAt);
                    if ($existing !== null) {
                        return ['report_id' => (int) $existing['id'], 'duplicate' => true];
                    }
                }
                throw $e;
            }

            foreach ($report->sections as $section => $state) {
                $this->db->run(
                    'INSERT INTO report_sections (report_id, section, state) VALUES (?, ?, ?)',
                    [$reportId, $section, $state->value]
                );
            }
            foreach ($report->values as $index => $value) {
                $this->db->run(
                    'INSERT INTO report_values (report_id, section, sort_order, item_key, value_raw, value_num, value_kind, is_known)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
                    [$reportId, $value->section->value, $index, mb_substr($value->key, 0, 150),
                        $value->raw === null ? null : mb_substr($value->raw, 0, 255), $value->number,
                        $value->kind->value, (int) $value->known]
                );
            }

            $this->players->refreshBranch($playerId);

            $this->audit->record($userId, 'create', 'report', $reportId, [
                'player' => $report->playerName,
                'coords' => "{$report->sysX}:{$report->sysY}:{$report->position}",
                'reported_at' => $reportedAt,
            ]);

            return ['report_id' => $reportId, 'duplicate' => false];
        });
    }
}
