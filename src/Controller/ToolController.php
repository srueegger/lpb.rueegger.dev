<?php

declare(strict_types=1);

namespace App\Controller;

use App\Core\Request;
use App\Core\Response;
use App\Game\CombatSimulator;
use App\Game\Research;
use App\Report\Section;

final class ToolController extends Controller
{
    private const MAX_COUNT = 10_000_000;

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

    public function combat(Request $request): Response
    {
        $own = $this->ownResearch();
        $planet = null;
        $intel = null;
        $defender = [];
        $defenderResearch = new Research();
        $notes = [];
        $unknownUnits = [];
        $loot = null;

        $planetId = (int) $request->query('planet', '0');
        if ($planetId > 0) {
            $planet = $this->app->planets->find($planetId);
        }
        if ($planet !== null) {
            $intel = $this->app->intel->forPlanets([(int) $planet['id']])[(int) $planet['id']];
            foreach ([Section::Fleet, Section::Defense] as $section) {
                $info = $intel['sections'][$section->value];
                if ($info['report'] === null) {
                    $notes[] = sprintf('%s des Ziels ist unbekannt (nie sichtbar). Bitte bei Bedarf von Hand ergänzen.', $section->label());
                    continue;
                }
                foreach ($info['values'] as $value) {
                    $unit = $this->app->units->findByName((string) $value['item_key']);
                    if ($unit === null) {
                        $unknownUnits[] = (string) $value['item_key'];
                        continue;
                    }
                    $defender[$unit->key] = (int) $value['value_num'];
                }
            }
            $research = $intel['sections'][Section::Research->value];
            if ($research['report'] !== null) {
                $levels = [];
                foreach ($research['values'] as $value) {
                    $levels[(string) $value['item_key']] = (int) $value['value_num'];
                }
                $defenderResearch = Research::fromReportLevels($levels);
            } else {
                $notes[] = 'Die Forschung des Ziels ist unbekannt. Es wird mit Stufe 0 gerechnet, das Ergebnis ist deshalb zu optimistisch.';
            }
            $resources = $intel['sections'][Section::Resources->value];
            if ($resources['report'] !== null) {
                $percent = $this->app->research->forUser($this->app->userId())['loot_percent'] ?? $this->app->freighters->lootPercent;
                $loot = $this->app->freighters->loot(lootable_total($resources['values']), $percent);
            }
        }

        // Values from the form override the prefilled ones.
        $submitted = $request->query('run') === '1';
        $attacker = [];
        foreach ($this->app->units->attackShips() as $unit) {
            $attacker[$unit->key] = $this->count($request->query('a_' . $unit->key));
        }
        if ($submitted && $request->query('target_form') === '1') {
            $defender = [];
            foreach ([...$this->app->units->ships(), ...$this->app->units->defenses()] as $unit) {
                $count = $this->count($request->query('d_' . $unit->key));
                if ($count > 0) {
                    $defender[$unit->key] = $count;
                }
            }
            $values = [];
            foreach (array_keys(Research::FIELDS) as $field) {
                $values[$field] = (int) $request->query('dr_' . $field, (string) $defenderResearch->toArray()[$field]);
            }
            $defenderResearch = Research::fromArray($values);
            $lootInput = $request->query('loot');
            if ($lootInput !== '') {
                $loot = $this->count($lootInput);
            }
        }

        $result = null;
        if ($submitted && array_sum($attacker) > 0) {
            $result = (new CombatSimulator($this->app->units))->simulate(
                array_filter($attacker),
                $own ?? new Research(),
                $defender,
                $defenderResearch
            );
        }

        return $this->render('tools/combat', [
            'title' => 'Kampf schätzen',
            'planet' => $planet,
            'intel' => $intel,
            'units' => $this->app->units,
            'attacker' => $attacker,
            'defender' => $defender,
            'defenderResearch' => $defenderResearch,
            'ownResearch' => $own ?? new Research(),
            'hasResearch' => $own !== null,
            'notes' => $notes,
            'unknownUnits' => array_values(array_unique($unknownUnits)),
            'loot' => $loot,
            'result' => $result,
        ]);
    }

    private function count(string $value): int
    {
        $value = str_replace(['.', "'", ' '], '', $value);
        return ctype_digit($value) ? min(self::MAX_COUNT, (int) $value) : 0;
    }
}
