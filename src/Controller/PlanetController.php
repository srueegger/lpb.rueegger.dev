<?php

declare(strict_types=1);

namespace App\Controller;

use App\Core\Request;
use App\Core\Response;

final class PlanetController extends Controller
{
    public function show(Request $request, string $id): Response
    {
        $planet = $this->orNotFound($this->app->planets->find((int) $id), 'Planet nicht gefunden.');
        return $this->render('planets/show', [
            'title' => 'Planet ' . coords($planet),
            'planet' => $planet,
            'intel' => $this->app->intel->forPlanets([(int) $planet['id']])[(int) $planet['id']],
        ]);
    }

    public function update(Request $request, string $id): Response
    {
        $userId = $this->app->userId();
        $planet = $this->orNotFound($this->app->planets->find((int) $id), 'Planet nicht gefunden.');
        $name = self::clean($request->input('name'), 100);
        $note = self::clean($request->input('note'));
        $this->app->planets->update((int) $planet['id'], $name, $note, $userId);
        $this->app->audit->record($userId, 'update', 'planet', (int) $planet['id'], array_filter([
            'name' => $name !== $planet['name'] ? ['from' => $planet['name'], 'to' => $name] : null,
            'note' => $note !== $planet['note'] ? ['from' => $planet['note'], 'to' => $note] : null,
        ]));
        $back = $request->input('back');
        $target = preg_match('#^/(players|planets)/\d+$#', $back) === 1 ? $back : '/planets/' . $planet['id'];
        return $this->redirect($target . '#planet-' . $planet['id'], 'Planet gespeichert.');
    }

    public function delete(Request $request, string $id): Response
    {
        $userId = $this->app->requireAdmin();
        $planet = $this->orNotFound($this->app->planets->find((int) $id), 'Planet nicht gefunden.');
        $this->app->planets->delete((int) $planet['id']);
        $this->app->audit->record($userId, 'delete', 'planet', (int) $planet['id'], [
            'coords' => coords($planet, true),
            'player' => $planet['player_name'],
        ]);
        $target = $planet['player_id'] !== null ? '/players/' . $planet['player_id'] : '/';
        return $this->redirect($target, 'Planet und zugehörige Berichte gelöscht.');
    }
}
