<?php

declare(strict_types=1);

namespace App\Controller;

use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Repository\AnomalyRepository;
use App\Support\CoordinateQuery;

final class AnomalyController extends Controller
{
    public function index(Request $request): Response
    {
        $old = Session::get('anomaly_form');
        Session::remove('anomaly_form');
        $prefill = trim($request->query('system', ''));
        if (!is_array($old) && preg_match('/^\d+:\d+:\d+$/', $prefill) === 1) {
            $old = ['system' => $prefill];
        }
        return $this->render('anomalies/index', [
            'title' => 'Anomalien',
            'anomalies' => $this->app->anomalies->all(),
            'knownTypes' => AnomalyRepository::KNOWN_TYPES,
            'old' => is_array($old) ? $old : [],
        ]);
    }

    public function store(Request $request): Response
    {
        $userId = $this->app->userId();
        $form = [
            'system' => trim($request->input('system')),
            'type' => self::clean($request->input('type'), 100) ?? '',
            'note' => self::clean($request->input('note')),
            'valid_until' => trim($request->input('valid_until')),
        ];

        $coords = CoordinateQuery::parse($form['system'])[0] ?? null;
        $error = match (true) {
            $coords === null => 'Bitte die Koordinaten als X:Y:Position angeben, z.B. 66:29:6.',
            $coords->position !== null && ($coords->position < 1 || $coords->position > 16) => 'Die Position muss zwischen 1 und 16 liegen.',
            $form['type'] === '' => 'Bitte einen Typ angeben, z.B. Void-Riss.',
            default => null,
        };

        $validUntil = null;
        if ($error === null && $form['valid_until'] !== '') {
            $local = \DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $form['valid_until'], new \DateTimeZone('Europe/Zurich'));
            if ($local === false) {
                $error = 'Das Ablaufdatum ist ungültig.';
            } else {
                $validUntil = $local->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d H:i:s');
            }
        }
        if ($error !== null || $coords === null) {
            Session::set('anomaly_form', $form);
            return $this->redirect('/anomalies', $error ?? 'Ungültige Eingabe.', 'error');
        }

        $galaxy = $coords->galaxy ?? $this->app->config->defaultGalaxy();
        $id = $this->app->anomalies->create(
            $galaxy, $coords->x, $coords->y, $coords->position, $form['type'], $form['note'], $validUntil, $userId
        );
        $this->app->audit->record($userId, 'create', 'anomaly', $id, [
            'coords' => "{$coords->x}:{$coords->y}" . ($coords->position === null ? '' : ":{$coords->position}"),
            'type' => $form['type'],
            'valid_until' => $validUntil,
        ]);
        return $this->redirect('/anomalies', 'Anomalie gespeichert.');
    }

    public function delete(Request $request, string $id): Response
    {
        $userId = $this->app->userId();
        $anomaly = $this->orNotFound($this->app->anomalies->find((int) $id), 'Anomalie nicht gefunden.');
        if (!$this->app->auth->isAdmin() && (int) $anomaly['created_by'] !== $userId) {
            throw HttpException::forbidden('Nur wer die Anomalie erfasst hat oder ein Admin kann sie löschen.');
        }
        $this->app->anomalies->delete((int) $anomaly['id']);
        $this->app->audit->record($userId, 'delete', 'anomaly', (int) $anomaly['id'], [
            'coords' => anomaly_coords($anomaly),
            'type' => $anomaly['type'],
        ]);
        return $this->redirect('/anomalies', 'Anomalie gelöscht.');
    }
}
