<?php

declare(strict_types=1);

namespace App\Controller;

use App\Core\Request;
use App\Core\Response;
use App\Report\ParseException;

final class SystemController extends Controller
{
    private const MAX_LENGTH = 50_000;
    private const PER_PAGE = 100;

    /** All read-in systems, the stalest first, so members know what to refresh. */
    public function index(Request $request): Response
    {
        $page = max(1, (int) $request->query('page', '1'));
        $total = $this->app->scans->countSystems();
        $galaxy = $this->app->config->defaultGalaxy();
        $covered = $this->app->scans->summaries($galaxy);

        // Coverage per sector of 10 x 10 systems (the first row and column hold 01-09).
        $sectors = [];
        foreach (range(0, 9) as $sy) {
            foreach (range(0, 9) as $sx) {
                $xs = range(max(MapController::MIN_COORD, $sx * 10), $sx * 10 + 9);
                $ys = range(max(MapController::MIN_COORD, $sy * 10), $sy * 10 + 9);
                $missing = [];
                $done = 0;
                foreach ($ys as $y) {
                    foreach ($xs as $x) {
                        if (isset($covered["{$x}:{$y}"])) {
                            $done++;
                        } else {
                            $missing[] = [$x, $y];
                        }
                    }
                }
                $sectors["{$sx}:{$sy}"] = [
                    'sx' => $sx, 'sy' => $sy, 'xs' => $xs, 'ys' => $ys,
                    'done' => $done, 'size' => count($xs) * count($ys), 'missing' => $missing,
                ];
            }
        }
        $open = $request->query('sector');
        $openSector = $sectors[$open] ?? null;

        return $this->render('systems/index', [
            'title' => 'Eingelesene Systeme',
            'galaxy' => $galaxy,
            'sectors' => $sectors,
            'openSector' => $openSector,
            'coveredTotal' => count($covered),
            'allSystems' => (MapController::MAX_COORD - MapController::MIN_COORD + 1) ** 2,
            'systems' => $this->app->scans->stalestFirst(self::PER_PAGE, ($page - 1) * self::PER_PAGE),
            'total' => $total,
            'page' => $page,
            'pages' => max(1, (int) ceil($total / self::PER_PAGE)),
        ]);
    }

    /** One click in the map dialog: "looked at it in the game, nobody lives there". */
    public function markEmpty(Request $request): Response
    {
        $galaxy = (int) $request->input('g', (string) $this->app->config->defaultGalaxy());
        $x = (int) $request->input('x', '0');
        $y = (int) $request->input('y', '0');
        if (!MapController::inRange($x, $y)) {
            return $this->redirect('/map', 'Ungültiges System.', 'error');
        }
        $error = $this->app->systemImporter->markEmpty($galaxy, $x, $y, $this->app->userId());
        $message = $error ?? sprintf('System %02d:%02d als leer bestätigt.', $x, $y);
        if ($request->wantsJson()) {
            return new Response(
                (string) json_encode(['ok' => $error === null, 'message' => $message], JSON_UNESCAPED_UNICODE),
                $error === null ? 200 : 409,
                ['Content-Type' => 'application/json; charset=utf-8']
            );
        }
        // Without JavaScript: back to the map, dialog closed on success.
        $query = ['g' => $galaxy] + ($error === null ? [] : ['system' => "{$x}:{$y}"]);
        return $this->redirect('/map?' . http_build_query($query), $message, $error === null ? 'success' : 'error');
    }

    /** Most systems one request may confirm as empty (selected on the map). */
    public const MAX_BULK = 400;

    /** Confirms many systems as empty at once; systems with known players are skipped. JSON only. */
    public function markEmptyMany(Request $request): Response
    {
        $galaxy = (int) $request->input('g', (string) $this->app->config->defaultGalaxy());
        $cells = [];
        foreach (preg_split('/[\s,;]+/', $request->input('systems'), -1, PREG_SPLIT_NO_EMPTY) ?: [] as $item) {
            if (preg_match('/^(\d{1,3}):(\d{1,3})$/', $item, $m) === 1 && MapController::inRange((int) $m[1], (int) $m[2])) {
                $cells[(int) $m[1] . ':' . (int) $m[2]] = [(int) $m[1], (int) $m[2]];
            }
        }
        $json = static fn (array $body, int $status = 200): Response => new Response(
            (string) json_encode($body, JSON_UNESCAPED_UNICODE),
            $status,
            ['Content-Type' => 'application/json; charset=utf-8']
        );
        if ($cells === []) {
            return $json(['ok' => false, 'message' => 'Keine Systeme ausgewählt.'], 422);
        }
        if (count($cells) > self::MAX_BULK) {
            return $json(['ok' => false, 'message' => sprintf('Höchstens %d Systeme auf einmal.', self::MAX_BULK)], 422);
        }

        $confirmed = [];
        $skipped = [];
        foreach ($cells as $key => [$x, $y]) {
            $error = $this->app->systemImporter->markEmpty($galaxy, $x, $y, $this->app->userId());
            if ($error === null) {
                $confirmed[] = $key;
            } else {
                $skipped[] = $key;
            }
        }
        $message = sprintf('%d System%s als leer bestätigt.', count($confirmed), count($confirmed) === 1 ? '' : 'e');
        if ($skipped !== []) {
            $message .= sprintf(
                ' %d übersprungen, weil dort Spieler bekannt sind: %s.',
                count($skipped),
                implode(', ', array_map(static fn (string $k): string => vsprintf('%02d:%02d', explode(':', $k)), $skipped))
            );
        }
        return $json(['ok' => true, 'confirmed' => $confirmed, 'skipped' => $skipped, 'message' => $message]);
    }

    public function save(Request $request): Response
    {
        $text = $request->input('report');
        try {
            if (mb_strlen($text) > self::MAX_LENGTH) {
                throw new ParseException('Der Text ist zu lang.');
            }
            $system = $this->app->systemParser->parse($text);
        } catch (ParseException $e) {
            return $this->render('reports/new', ['title' => 'Einfügen', 'text' => $text, 'error' => $e->getMessage()], 422);
        }

        $saved = $this->app->systemImporter->save($system, $this->app->userId());
        $target = '/map?' . http_build_query([
            'g' => $this->app->systemImporter->galaxyOf($system),
            'system' => $system->sysX . ':' . $system->sysY,
        ]);
        $link = [$target, 'Auf der Karte ansehen'];
        if ($saved['duplicate']) {
            return $this->redirect('/reports/new', 'Dieses System war mit derselben Zeit schon gespeichert.', 'info', $link);
        }
        $count = count($saved['changes']);
        return $this->redirect('/reports/new', sprintf(
            'System %d:%d gespeichert. %s',
            $system->sysX,
            $system->sysY,
            match ($count) {
                0 => 'Keine Änderungen an Spielern oder Planeten.',
                1 => '1 Änderung an Spielern oder Planeten übernommen.',
                default => "{$count} Änderungen an Spielern oder Planeten übernommen.",
            }
        ), 'success', $link);
    }
}
