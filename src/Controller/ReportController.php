<?php

declare(strict_types=1);

namespace App\Controller;

use App\Core\Request;
use App\Core\Response;
use App\Report\ParseException;
use App\Report\ParsedReport;
use App\Report\Section;
use App\Report\SystemViewParser;

final class ReportController extends Controller
{
    private const MAX_LENGTH = 50_000;
    /** Only a brake against runaway scripts: pasting systems by hand is fast mass work. */
    private const PASTE_LIMIT = 1000;
    private const PASTE_WINDOW = 600;
    private const PER_PAGE = 50;

    public function index(Request $request): Response
    {
        $page = max(1, (int) $request->query('page', '1'));
        $total = $this->app->reports->count();
        return $this->render('reports/index', [
            'title' => 'Neueste Berichte',
            'reports' => $this->app->reports->latest(self::PER_PAGE, ($page - 1) * self::PER_PAGE),
            'page' => $page,
            'pages' => max(1, (int) ceil($total / self::PER_PAGE)),
            'total' => $total,
        ]);
    }

    public function incomplete(Request $request): Response
    {
        $page = max(1, (int) $request->query('page', '1'));
        $total = $this->app->reports->countIncomplete();
        return $this->render('reports/incomplete', [
            'title' => 'Unvollständige Berichte',
            'incomplete' => $this->app->reports->incomplete(self::PER_PAGE, ($page - 1) * self::PER_PAGE),
            'total' => $total,
            'page' => $page,
            'pages' => max(1, (int) ceil($total / self::PER_PAGE)),
        ]);
    }

    public function create(Request $request): Response
    {
        return $this->render('reports/new', ['title' => 'Einfügen', 'text' => '', 'error' => null]);
    }

    public function preview(Request $request): Response
    {
        $text = $request->input('report');
        $userId = $this->app->userId();
        if (!$this->app->rateLimiter->attempt('paste:' . $userId, self::PASTE_LIMIT, self::PASTE_WINDOW)) {
            return $this->render('reports/new', [
                'title' => 'Einfügen',
                'text' => $text,
                'error' => 'Mehr als 1000 Vorschauen in 10 Minuten. Bitte warte kurz.',
            ], 429);
        }
        $direct = (int) ($this->app->auth->user()['skip_preview'] ?? 0) === 1;
        if (SystemViewParser::looksLikeSystem($text)) {
            return $direct ? (new SystemController($this->app))->save($request) : $this->previewSystem($text);
        }
        if ($direct) {
            return $this->save($request);
        }
        $result = $this->parse($text);
        if (is_string($result)) {
            return $this->render('reports/new', ['title' => 'Einfügen', 'text' => $text, 'error' => $result], 422);
        }

        $inspection = $this->app->importer->inspect($result);
        return $this->render('reports/preview', [
            'title' => 'Vorschau',
            'report' => $result,
            'text' => $text,
            'galaxy' => $this->app->importer->galaxyOf($result),
            'inspection' => $inspection,
            'allianceTags' => $this->app->alliances->allTags(),
        ]);
    }

    public function save(Request $request): Response
    {
        $text = $request->input('report');
        $result = $this->parse($text);
        if (is_string($result)) {
            return $this->render('reports/new', ['title' => 'Einfügen', 'text' => $text, 'error' => $result], 422);
        }
        $tag = self::clean($request->input('alliance_tag'), 20);
        $saved = $this->app->importer->save($result, $text, $tag, $this->app->userId());

        $link = ['/reports/' . $saved['report_id'], 'Bericht ansehen'];
        if ($saved['duplicate']) {
            return $this->redirect(
                '/reports/new',
                'Dieser Bericht war schon gespeichert (gleicher Planet und gleiche Zeit). Er wurde nicht doppelt angelegt.',
                'info',
                $link
            );
        }
        $stored = $this->app->reports->find($saved['report_id']);
        if ($stored !== null) {
            $this->app->webhook->reportSaved($stored, lootable_total($result->valuesFor(Section::Resources)));
        }
        return $this->redirect('/reports/new', sprintf(
            'Bericht %s (%d:%d:%d) gespeichert. Du kannst gleich den nächsten einfügen.',
            $result->playerName, $result->sysX, $result->sysY, $result->position
        ), 'success', $link);
    }

    public function show(Request $request, string $id): Response
    {
        $report = $this->orNotFound($this->app->reports->find((int) $id), 'Bericht nicht gefunden.');
        $reportId = (int) $report['id'];
        return $this->render('reports/show', [
            'title' => 'Bericht ' . $report['player_name'],
            'report' => $report,
            'sections' => $this->app->reports->sections([$reportId])[$reportId],
            'values' => $this->app->reports->values([$reportId])[$reportId],
        ]);
    }

    public function delete(Request $request, string $id): Response
    {
        $userId = $this->app->requireAdmin();
        $report = $this->orNotFound($this->app->reports->find((int) $id), 'Bericht nicht gefunden.');
        $this->app->reports->delete((int) $report['id']);
        if ($report['player_id'] !== null) {
            $this->app->players->refreshBranch((int) $report['player_id']);
        }
        $this->app->audit->record($userId, 'delete', 'report', (int) $report['id'], [
            'player' => $report['player_name'],
            'coords' => coords($report),
            'reported_at' => $report['reported_at'],
        ]);
        return $this->redirect('/planets/' . $report['planet_id'], 'Bericht gelöscht.');
    }

    private function previewSystem(string $text): Response
    {
        if (mb_strlen($text) > self::MAX_LENGTH) {
            return $this->render('reports/new', [
                'title' => 'Einfügen', 'text' => $text, 'error' => 'Der Text ist zu lang.',
            ], 422);
        }
        try {
            $system = $this->app->systemParser->parse($text);
        } catch (ParseException $e) {
            return $this->render('reports/new', ['title' => 'Einfügen', 'text' => $text, 'error' => $e->getMessage()], 422);
        }
        return $this->render('systems/preview', [
            'title' => 'Vorschau System',
            'system' => $system,
            'text' => $text,
            'galaxy' => $this->app->systemImporter->galaxyOf($system),
            'inspection' => $this->app->systemImporter->inspect($system),
            'ownTags' => $this->app->alliances->ownTags(),
        ]);
    }

    /** @return ParsedReport|string the parsed report or an error message */
    private function parse(string $text): ParsedReport|string
    {
        if (mb_strlen($text) > self::MAX_LENGTH) {
            return 'Der Text ist zu lang. Bitte füge nur einen einzelnen Bericht ein.';
        }
        try {
            return $this->app->parser->parse($text);
        } catch (ParseException $e) {
            return $e->getMessage();
        }
    }
}
