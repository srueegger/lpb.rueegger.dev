<?php

declare(strict_types=1);

namespace App\Controller;

use App\Core\Request;
use App\Core\Response;
use App\Repository\SystemScanRepository;
use App\Support\CoordinateQuery;

final class MapController extends Controller
{
    /** Systems run from 01:01 to 99:99. */
    public const MIN_COORD = 1;
    public const MAX_COORD = 99;
    public const POSITIONS = 16;

    public function show(Request $request): Response
    {
        $galaxies = $this->app->map->galaxies();
        $default = $this->app->config->defaultGalaxy();
        $galaxy = (int) $request->query('g', (string) $default);
        if (!in_array($default, $galaxies, true)) {
            $galaxies[] = $default;
            sort($galaxies);
        }

        $systems = $this->app->map->systems($galaxy, $this->app->auth->user()['player_name'] ?? null);
        foreach ($this->app->scans->summaries($galaxy) as $key => $scan) {
            $systems[$key] ??= [
                'sys_x' => $scan['sys_x'], 'sys_y' => $scan['sys_y'], 'planet_count' => 0, 'players' => null,
                'alliances' => null, 'has_enemy' => 0, 'has_own' => 0, 'has_me' => 0, 'has_protected' => 0, 'has_inactive' => 0,
                'last_report_at' => null, 'anomalies' => [],
            ];
            $scan['npc_active'] = (int) $scan['npc_count'] > 0
                && SystemScanRepository::npcMayBePresent((string) $scan['scanned_at']);
            $systems[$key]['scan'] = $scan;
        }
        $systems = array_filter($systems, static fn (array $s): bool => self::inRange((int) $s['sys_x'], (int) $s['sys_y']));

        $open = CoordinateQuery::parse($request->query('system'))[0] ?? null;

        return $this->render('map', [
            'title' => 'Galaxiekarte',
            'galaxy' => $galaxy,
            'galaxies' => $galaxies,
            'systems' => $systems,
            'min' => self::MIN_COORD,
            'max' => self::MAX_COORD,
            'openSystem' => $open === null ? null : $open->x . ':' . $open->y,
        ]);
    }

    /** HTML fragment with the 16 positions of one solar system, loaded into the map dialog. */
    public function system(Request $request): Response
    {
        $galaxy = (int) $request->query('g', (string) $this->app->config->defaultGalaxy());
        $x = (int) $request->query('x', '-1');
        $y = (int) $request->query('y', '-1');
        if (!self::inRange($x, $y)) {
            return new Response('Ungültiges System.', 422, ['Content-Type' => 'text/plain; charset=utf-8']);
        }

        $planets = $this->app->planets->findByCoordinateQuery($galaxy, $x, $y, null);
        $scan = $this->app->scans->latest($galaxy, $x, $y);
        $anomalies = $this->app->anomalies->activeInSystem($galaxy, $x, $y);
        $rows = array_fill(1, self::POSITIONS, ['planet' => null, 'anomalies' => []]);
        $extraPlanets = [];
        foreach ($planets as $planet) {
            $pos = (int) $planet['position'];
            if (isset($rows[$pos])) {
                $rows[$pos]['planet'] = $planet;
            } else {
                $extraPlanets[] = $planet;
            }
        }
        $unplaced = [];
        foreach ($anomalies as $anomaly) {
            $pos = $anomaly['position'] === null ? null : (int) $anomaly['position'];
            if ($pos !== null && isset($rows[$pos])) {
                $rows[$pos]['anomalies'][] = $anomaly;
            } else {
                $unplaced[] = $anomaly;
            }
        }

        $html = $this->app->view->partial('map_system', [
            'galaxy' => $galaxy,
            'x' => $x,
            'y' => $y,
            'rows' => $rows,
            'extraPlanets' => $extraPlanets,
            'unplacedAnomalies' => $unplaced,
            'scan' => $scan,
        ]);
        return new Response($html, 200, ['Content-Type' => 'text/html; charset=utf-8']);
    }

    public static function inRange(int $x, int $y): bool
    {
        return $x >= self::MIN_COORD && $y >= self::MIN_COORD && $x <= self::MAX_COORD && $y <= self::MAX_COORD;
    }
}
