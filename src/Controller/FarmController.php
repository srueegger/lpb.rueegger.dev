<?php

declare(strict_types=1);

namespace App\Controller;

use App\Core\Request;
use App\Core\Response;

/** Inactive players as loot targets ("Farmen"). */
final class FarmController extends Controller
{
    public const SORTS = [
        'loot' => 'meiste Beute',
        'age' => 'neuster Bericht',
        'coords' => 'Koordinaten',
    ];

    public function index(Request $request): Response
    {
        $sort = $request->query('sort', 'loot');
        $sort = array_key_exists($sort, self::SORTS) ? $sort : 'loot';
        $safeOnly = $request->query('safe') === '1';

        $targets = $this->app->farm->targets();
        $total = count($targets);
        if ($safeOnly) {
            $targets = array_values(array_filter($targets, static fn (array $t): bool => self::isSafe($t)));
        }
        usort($targets, match ($sort) {
            'age' => static fn (array $a, array $b): int => [$b['reported_at'] !== null, $b['reported_at']] <=> [$a['reported_at'] !== null, $a['reported_at']],
            'coords' => static fn (array $a, array $b): int => [$a['galaxy'], $a['sys_x'], $a['sys_y'], $a['position']] <=> [$b['galaxy'], $b['sys_x'], $b['sys_y'], $b['position']],
            default => static fn (array $a, array $b): int => ($b['resources'] ?? -1) <=> ($a['resources'] ?? -1),
        });

        return $this->render('farm/index', [
            'title' => 'Inaktive',
            'targets' => $targets,
            'total' => $total,
            'sort' => $sort,
            'safeOnly' => $safeOnly,
        ]);
    }

    /** No fleet and no defense according to the newest reports that showed them. */
    public static function isSafe(array $target): bool
    {
        return $target['fleet'] !== null && $target['fleet']['units'] === 0
            && $target['defense'] !== null && $target['defense']['units'] === 0;
    }
}
