<?php

declare(strict_types=1);

namespace App\Controller;

use App\Core\Request;
use App\Core\Response;
use App\Repository\PlayerRepository;

final class PlayerController extends Controller
{
    public function show(Request $request, string $id): Response
    {
        $player = $this->orNotFound($this->app->players->find((int) $id), 'Spieler nicht gefunden.');
        $planets = $this->app->planets->byPlayer((int) $player['id']);
        return $this->render('players/show', [
            'title' => $player['name'],
            'player' => $player,
            'planets' => $planets,
            'intel' => $this->app->intel->forPlanets(array_map(static fn (array $p): int => (int) $p['id'], $planets)),
            'allianceTags' => $this->app->alliances->allTags(),
        ]);
    }

    public function update(Request $request, string $id): Response
    {
        $userId = $this->app->userId();
        $player = $this->orNotFound($this->app->players->find((int) $id), 'Spieler nicht gefunden.');

        $status = $request->input('status');
        $status = array_key_exists($status, PlayerRepository::STATUSES) ? $status : null;
        $note = self::clean($request->input('note'));
        $tag = self::clean($request->input('alliance_tag'), 20);
        $allianceId = $tag === null ? null : $this->app->alliances->findOrCreate($tag, $userId);

        $this->app->players->update((int) $player['id'], $status, $note, $allianceId, $userId);
        $this->app->audit->record($userId, 'update', 'player', (int) $player['id'], array_filter([
            'status' => $status !== $player['status'] ? ['from' => $player['status'], 'to' => $status] : null,
            'note' => $note !== $player['note'] ? ['from' => $player['note'], 'to' => $note] : null,
            'alliance' => $tag !== $player['alliance_tag'] ? ['from' => $player['alliance_tag'], 'to' => $tag] : null,
        ]));
        return $this->redirect('/players/' . $player['id'], 'Spieler gespeichert.');
    }

    public function delete(Request $request, string $id): Response
    {
        $userId = $this->app->requireAdmin();
        $player = $this->orNotFound($this->app->players->find((int) $id), 'Spieler nicht gefunden.');
        $this->app->players->delete((int) $player['id']);
        $this->app->audit->record($userId, 'delete', 'player', (int) $player['id'], ['name' => $player['name']]);
        return $this->redirect('/', 'Spieler gelöscht. Seine Planeten und Berichte bleiben ohne Besitzer erhalten.');
    }
}
