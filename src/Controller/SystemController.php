<?php

declare(strict_types=1);

namespace App\Controller;

use App\Core\Request;
use App\Core\Response;
use App\Report\ParseException;

final class SystemController extends Controller
{
    private const MAX_LENGTH = 50_000;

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
