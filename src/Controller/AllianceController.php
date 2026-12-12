<?php

declare(strict_types=1);

namespace App\Controller;

use App\Core\Request;
use App\Core\Response;
use App\Repository\AllianceRepository;

final class AllianceController extends Controller
{
    public function index(Request $request): Response
    {
        return $this->render('alliances/index', [
            'title' => 'Allianzen',
            'alliances' => $this->app->alliances->allWithCounts(),
        ]);
    }

    public function show(Request $request, string $id): Response
    {
        $alliance = $this->orNotFound($this->app->alliances->find((int) $id), 'Allianz nicht gefunden.');
        return $this->render('alliances/show', [
            'title' => 'Allianz ' . $alliance['tag'],
            'alliance' => $alliance,
            'players' => $this->app->players->byAlliance((int) $alliance['id']),
            'planets' => $this->app->planets->byAlliance((int) $alliance['id']),
        ]);
    }

    public function update(Request $request, string $id): Response
    {
        $userId = $this->app->userId();
        $alliance = $this->orNotFound($this->app->alliances->find((int) $id), 'Allianz nicht gefunden.');
        $name = self::clean($request->input('name'), 100);
        $note = self::clean($request->input('note'));
        $diplomacy = $request->input('diplomacy');
        $diplomacy = array_key_exists($diplomacy, AllianceRepository::DIPLOMACY) ? $diplomacy : 'neutral';
        $this->app->alliances->update((int) $alliance['id'], $name, $diplomacy, $note, $userId);
        $this->app->audit->record($userId, 'update', 'alliance', (int) $alliance['id'], array_filter([
            'name' => $name !== $alliance['name'] ? ['from' => $alliance['name'], 'to' => $name] : null,
            'diplomacy' => $diplomacy !== $alliance['diplomacy'] ? ['from' => $alliance['diplomacy'], 'to' => $diplomacy] : null,
            'note' => $note !== $alliance['note'] ? ['from' => $alliance['note'], 'to' => $note] : null,
        ]));
        return $this->redirect('/alliances/' . $alliance['id'], 'Allianz gespeichert.');
    }
}
