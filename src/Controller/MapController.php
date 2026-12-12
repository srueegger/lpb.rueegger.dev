<?php

declare(strict_types=1);

namespace App\Controller;

use App\Core\Request;
use App\Core\Response;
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

        $systems = $this->app->map->systems($galaxy);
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
        ]);
        return new Response($html, 200, ['Content-Type' => 'text/html; charset=utf-8']);
    }
}
