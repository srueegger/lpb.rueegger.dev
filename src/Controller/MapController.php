<?php

declare(strict_types=1);

namespace App\Controller;

use App\Core\Request;
use App\Core\Response;
use App\Game\PlanetPlanner;
use App\Repository\ResearchRepository;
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

    /**
     * Planet planner: own planets, their sight range and where the next planets give the most
     * additional sight. Uses astronomy level and branch from the profile.
     */
    public function planner(Request $request): Response
    {
        $galaxy = (int) $request->query('g', (string) $this->app->config->defaultGalaxy());
        $json = static fn (array $body): Response => new Response(
            (string) json_encode($body, JSON_UNESCAPED_UNICODE),
            200,
            ['Content-Type' => 'application/json; charset=utf-8']
        );

        $playerName = $this->app->auth->user()['player_name'] ?? null;
        $stored = $this->app->research->forUser($this->app->userId());
        $missing = [];
        if ($playerName === null || $playerName === '') {
            $missing[] = 'deinen Spielernamen';
        }
        if ($stored === null || $stored['branch'] === null) {
            $missing[] = 'ob du Händler oder Krieger bist';
        }
        if ($stored === null || $stored['research']->astronomy === 0) {
            $missing[] = 'deine Astronomie-Stufe';
        }
        if ($missing !== []) {
            $last = array_pop($missing);
            return $json(['ok' => false, 'message' => 'Trag dafür im Profil '
                . ($missing === [] ? $last : implode(', ', $missing) . ' und ' . $last) . ' ein.']);
        }

        $astronomy = $stored['research']->astronomy;
        $branch = (string) $stored['branch'];
        $radius = PlanetPlanner::radius($astronomy);
        $maxPlanets = (int) PlanetPlanner::maxPlanets($branch);

        $planets = $this->app->planets->ownedByName((string) $playerName);
        $own = [];
        $ownHere = [];
        foreach ($planets as $planet) {
            if ((int) $planet['galaxy'] !== $galaxy) {
                continue;
            }
            $x = (int) $planet['sys_x'];
            $y = (int) $planet['sys_y'];
            if (self::inRange($x, $y)) {
                $own[] = [$x, $y];
                $ownHere[] = ['x' => $x, 'y' => $y, 'position' => (int) $planet['position'], 'name' => $planet['name']];
            }
        }
        $slots = max(0, $maxPlanets - count($planets));

        $free = [];
        foreach ($this->app->scans->summaries($galaxy) as $key => $scan) {
            if ((int) $scan['free_count'] > 0) {
                $free[$key] = (int) $scan['free_count'];
            }
        }

        $plan = (new PlanetPlanner(self::MIN_COORD, self::MAX_COORD))->plan($radius, $own, $slots, $free);
        $percent = static fn (int $covered): float => round(100 * $covered / $plan['total'], 1);

        return $json([
            'ok' => true,
            'astronomy' => $astronomy,
            'radius' => round($radius, 2),
            'branch' => ResearchRepository::BRANCHES[$branch],
            'max_planets' => $maxPlanets,
            'planet_count' => count($planets),
            'own' => $ownHere,
            'covered' => $percent($plan['covered']),
            'suggestions' => array_map(static fn (array $s): array => [
                'x' => $s['x'], 'y' => $s['y'], 'free' => $s['free'],
                'gain' => $percent($s['gain']), 'covered' => $percent($s['covered']),
            ], $plan['suggestions']),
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
