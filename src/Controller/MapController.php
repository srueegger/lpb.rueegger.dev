<?php

declare(strict_types=1);

namespace App\Controller;

use App\Core\Request;
use App\Core\Response;
use App\Repository\SystemScanRepository;
use App\Support\CoordinateQuery;

final class MapController extends Controller
{
    /** The map shows at least systems 0..99 on both axes. */
    private const MIN_SIZE = 100;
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
        $size = self::MIN_SIZE;
        foreach ($systems as $s) {
            $size = max($size, (int) $s['sys_x'] + 1, (int) $s['sys_y'] + 1);
        }

        $open = CoordinateQuery::parse($request->query('system'))[0] ?? null;

        return $this->render('map', [
            'title' => 'Galaxiekarte',
            'galaxy' => $galaxy,
            'galaxies' => $galaxies,
            'systems' => $systems,
            'size' => (int) (ceil($size / 10) * 10),
            'openSystem' => $open === null ? null : $open->x . ':' . $open->y,
        ]);
    }

    /** HTML fragment with the 16 positions of one solar system, loaded into the map dialog. */
    public function system(Request $request): Response
    {
        $galaxy = (int) $request->query('g', (string) $this->app->config->defaultGalaxy());
        $x = (int) $request->query('x', '-1');
        $y = (int) $request->query('y', '-1');
        if ($x < 0 || $y < 0 || $x > 999 || $y > 999) {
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
}
