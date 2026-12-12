<?php

declare(strict_types=1);

namespace App\Controller;

use App\Core\Request;
use App\Core\Response;

final class MapController extends Controller
{
    /** The map shows at least systems 0..99 on both axes. */
    private const MIN_SIZE = 100;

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

        return $this->render('map', [
            'title' => 'Galaxiekarte',
            'galaxy' => $galaxy,
            'galaxies' => $galaxies,
            'systems' => $systems,
            'size' => (int) (ceil($size / 10) * 10),
        ]);
    }
}
