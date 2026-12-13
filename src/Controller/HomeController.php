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
            'systems' => $this->app->scans->latestUploads(10),
            'incomplete' => $this->app->reports->incomplete(8),
            'incompleteTotal' => $this->app->reports->countIncomplete(),
            'stats' => $this->app->stats->overview(),
            'systemTotal' => (MapController::MAX_COORD - MapController::MIN_COORD + 1) ** 2,
        ]);
    }

    /** JSON suggestions for player and alliance names (not for coordinates). */
    public function suggest(Request $request): Response
    {
        $query = mb_substr($request->query('q'), 0, 100);
        $items = [];
        if (mb_strlen($query) >= 2 && CoordinateQuery::parse($query) === [] && preg_match('/^[\d\s:.\/()]+$/', $query) !== 1) {
            foreach ($this->app->players->suggest($query) as $p) {
                $items[] = [
                    'type' => 'Spieler',
                    'label' => $p['name'] . (player_status_short($p['status']) === null ? '' : ' (' . player_status_short($p['status']) . ')'),
                    'detail' => trim(($p['alliance_tag'] ?? '') . ' · ' . ($p['status'] === null ? '' : player_status_label($p['status'])), ' ·'),
                    'diplomacy' => $p['diplomacy'],
                    'url' => '/players/' . $p['id'],
                ];
            }
            foreach ($this->app->alliances->suggest($query) as $a) {
                $items[] = [
                    'type' => 'Allianz',
                    'label' => $a['tag'],
                    'detail' => (string) ($a['name'] ?? ''),
                    'diplomacy' => $a['diplomacy'],
                    'url' => '/alliances/' . $a['id'],
                ];
            }
        }
        return new Response(
            json_encode($items, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            200,
            ['Content-Type' => 'application/json; charset=utf-8']
        );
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
