<?php

declare(strict_types=1);

namespace App\Controller;

use App\Core\Request;
use App\Core\Response;
use App\Game\Research;
use App\Repository\ResearchRepository;

final class ProfileController extends Controller
{
    public function show(Request $request): Response
    {
        $stored = $this->app->research->forUser($this->app->userId());
        $playerName = $this->app->auth->user()['player_name'] ?? null;
        $branch = $stored['branch'] ?? null;
        if ($branch === null && $playerName !== null) {
            // Not chosen yet: suggest what the spy reports say about the own player.
            $branch = $this->app->players->findByName($playerName)['branch'] ?? null;
        }
        return $this->render('profile', [
            'title' => 'Mein Profil',
            'research' => $stored['research'] ?? new Research(),
            'lootPercent' => $stored['loot_percent'] ?? $this->app->freighters->lootPercent,
            'lootChoices' => ResearchRepository::LOOT_CHOICES,
            'branch' => $branch,
            'branches' => ResearchRepository::BRANCHES,
            'updatedAt' => $stored['updated_at'] ?? null,
            'welcome' => $stored === null,
            'playerName' => $this->app->auth->user()['player_name'] ?? null,
            'skipPreview' => (int) ($this->app->auth->user()['skip_preview'] ?? 0) === 1,
        ]);
    }

    public function update(Request $request): Response
    {
        $userId = $this->app->userId();
        $values = [];
        foreach (array_keys(Research::FIELDS) as $field) {
            $values[$field] = (int) $request->input($field, '0');
        }
        $research = Research::fromArray($values);
        $loot = (int) $request->input('loot_percent', '0');
        $loot = in_array($loot, ResearchRepository::LOOT_CHOICES, true) ? $loot : null;
        $branch = (string) $request->input('branch', '');
        $branch = isset(ResearchRepository::BRANCHES[$branch]) ? $branch : null;
        $this->app->research->save($userId, $research, $loot, $branch);
        $playerName = self::clean($request->input('player_name'), 100);
        $this->app->users->setPlayerName($userId, $playerName);
        $skipPreview = $request->input('skip_preview') === '1';
        $this->app->users->setSkipPreview($userId, $skipPreview);
        $this->app->audit->record($userId, 'update', 'profile', $userId, $research->toArray() + [
            'loot_percent' => $loot, 'branch' => $branch, 'player_name' => $playerName, 'skip_preview' => $skipPreview,
        ]);
        return $this->redirect('/me', 'Dein Profil ist gespeichert. Die Rechner verwenden jetzt diese Werte.');
    }
}
