<?php

declare(strict_types=1);

namespace App\Controller;

use App\Core\Request;
use App\Core\Response;
use App\Game\Research;

final class ProfileController extends Controller
{
    public function show(Request $request): Response
    {
        $stored = $this->app->research->forUser($this->app->userId());
        return $this->render('profile', [
            'title' => 'Meine Forschung',
            'research' => $stored['research'] ?? new Research(),
            'updatedAt' => $stored['updated_at'] ?? null,
            'welcome' => $stored === null,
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
        $this->app->research->save($userId, $research);
        $this->app->audit->record($userId, 'update', 'research', $userId, $research->toArray());
        return $this->redirect('/me', 'Deine Forschung ist gespeichert. Die Rechner verwenden jetzt diese Stufen.');
    }
}
