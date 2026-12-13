<?php

declare(strict_types=1);

namespace App\Controller;

use App\Core\Request;
use App\Core\Response;
use App\Game\Research;

final class ToolController extends Controller
{
    private function ownResearch(): ?Research
    {
        return $this->app->research->forUser($this->app->userId())['research'] ?? null;
    }

    public function ships(Request $request): Response
    {
        return $this->render('tools/ships', [
            'title' => 'Schiffe',
            'research' => $this->ownResearch() ?? new Research(),
            'hasResearch' => $this->ownResearch() !== null,
            'ships' => $this->app->units->ships(),
            'defenses' => $this->app->units->defenses(),
        ]);
    }
}
