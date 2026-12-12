<?php

declare(strict_types=1);

namespace App\Controller;

use App\Core\Request;
use App\Core\Response;

final class AdminController extends Controller
{
    private const PER_PAGE = 100;

    public function users(Request $request): Response
    {
        $this->app->requireAdmin();
        return $this->render('admin/users', [
            'title' => 'Benutzer',
            'users' => $this->app->users->all(),
        ]);
    }

    public function ban(Request $request, string $id): Response
    {
        $adminId = $this->app->requireAdmin();
        $user = $this->orNotFound($this->app->users->find((int) $id), 'Benutzer nicht gefunden.');
        if ((int) $user['id'] === $adminId) {
            return $this->redirect('/admin/users', 'Du kannst dich nicht selbst sperren.', 'error');
        }
        $ban = $request->input('banned') === '1';
        $this->app->users->setBanned((int) $user['id'], $ban);
        $this->app->audit->record($adminId, $ban ? 'ban' : 'unban', 'user', (int) $user['id'], [
            'username' => $user['username'],
        ]);
        return $this->redirect('/admin/users', $ban ? 'Benutzer gesperrt.' : 'Sperre aufgehoben.');
    }

    public function audit(Request $request): Response
    {
        $this->app->requireAdmin();
        $page = max(1, (int) $request->query('page', '1'));
        $total = $this->app->audit->count();
        return $this->render('admin/audit', [
            'title' => 'Audit-Log',
            'entries' => $this->app->audit->latest(self::PER_PAGE, ($page - 1) * self::PER_PAGE),
            'page' => $page,
            'pages' => max(1, (int) ceil($total / self::PER_PAGE)),
        ]);
    }
}
