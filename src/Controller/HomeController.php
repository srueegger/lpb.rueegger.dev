<?php

declare(strict_types=1);

namespace App\Controller;

use App\Core\Request;
use App\Core\Response;
use App\Support\CoordinateQuery;

final class HomeController extends Controller
{
    public function index(Request $request): Response
    {
        return $this->render('home', [
            'title' => 'Übersicht',
            'reports' => $this->app->reports->latest(15),
        ]);
    }

    public function search(Request $request): Response
    {
        $query = mb_substr($request->query('q'), 0, 100);
        if ($query === '') {
            return $this->redirect('/');
        }

        $coordinateResults = [];
        foreach (CoordinateQuery::parse($query) as $interpretation) {
            $coordinateResults[] = [
                'label' => $interpretation->describe(),
                'anomalies' => $interpretation->position === null
                    ? $this->app->anomalies->inSystem($interpretation->galaxy, $interpretation->x, $interpretation->y)
                    : [],
                'planets' => $this->app->planets->findByCoordinateQuery(
                    $interpretation->galaxy,
                    $interpretation->x,
                    $interpretation->y,
                    $interpretation->position
                ),
            ];
        }

        $players = $coordinateResults === [] ? $this->app->players->search($query) : [];
        $alliances = $coordinateResults === [] ? $this->app->alliances->search($query) : [];

        // A single exact hit goes straight to the page.
        if (count($players) === 1 && $alliances === [] && mb_strtolower((string) $players[0]['name']) === mb_strtolower($query)) {
            return $this->redirect('/players/' . $players[0]['id']);
        }

        return $this->render('search', [
            'title' => 'Suche: ' . $query,
            'query' => $query,
            'coordinateResults' => $coordinateResults,
            'players' => $players,
            'alliances' => $alliances,
        ]);
    }
}
