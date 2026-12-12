<?php

declare(strict_types=1);

namespace App\Service;

use App\Report\Section;
use App\Repository\ReportRepository;

/**
 * Combines the reports of planets into "last known" information per section.
 *
 * If a section was not visible in the newest report, the newest older report in which
 * it was visible (or empty) is used instead, and its own timestamp is shown.
 * Fleet activity is a short-lived snapshot and is only taken from the newest report.
 */
final class PlanetIntel
{
    public function __construct(private readonly ReportRepository $reports)
    {
    }

    /**
     * @param list<int> $planetIds
     * @return array<int, array{latest: ?array<string, mixed>, history: list<array<string, mixed>>,
     *     sections: array<string, array{state: ?string, report: ?array<string, mixed>, values: list<array<string, mixed>>,
     *     from_older: bool}>}>
     */
    public function forPlanets(array $planetIds): array
    {
        $reportsByPlanet = $this->reports->forPlanets($planetIds);
        $reportIds = [];
        foreach ($reportsByPlanet as $list) {
            foreach ($list as $report) {
                $reportIds[] = (int) $report['id'];
            }
        }
        $sections = $this->reports->sections($reportIds);

        // First pass: decide which report supplies each section.
        $chosen = [];
        $needed = [];
        foreach ($reportsByPlanet as $planetId => $list) {
            foreach (Section::reportSections() as $section) {
                $chosen[$planetId][$section->value] = null;
                $candidates = $section === Section::Activity ? array_slice($list, 0, 1) : $list;
                foreach ($candidates as $report) {
                    $state = $sections[(int) $report['id']][$section->value] ?? null;
                    if ($state === 'visible' || $state === 'empty') {
                        $chosen[$planetId][$section->value] = [$report, $state];
                        $needed[(int) $report['id']] = true;
                        break;
                    }
                }
            }
        }
        $values = $this->reports->values(array_keys($needed));

        $result = [];
        foreach ($reportsByPlanet as $planetId => $list) {
            $latest = $list[0] ?? null;
            $info = ['latest' => $latest, 'history' => $list, 'sections' => []];
            foreach (Section::reportSections() as $section) {
                $pick = $chosen[$planetId][$section->value];
                if ($pick === null) {
                    $latestState = $latest === null ? null : ($sections[(int) $latest['id']][$section->value] ?? null);
                    $info['sections'][$section->value] = [
                        'state' => $latestState, 'report' => null, 'values' => [], 'from_older' => false,
                    ];
                    continue;
                }
                [$report, $state] = $pick;
                $info['sections'][$section->value] = [
                    'state' => $state,
                    'report' => $report,
                    'values' => $values[(int) $report['id']][$section->value] ?? [],
                    'from_older' => $latest !== null && (int) $report['id'] !== (int) $latest['id'],
                ];
            }
            $result[$planetId] = $info;
        }
        return $result;
    }
}
