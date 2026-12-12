<?php

declare(strict_types=1);

namespace App\Controller;

use App\Auth\AuthDenied;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;

final class AuthController extends Controller
{
    private const LOGIN_LIMIT = 20;
    private const LOGIN_WINDOW = 900;

    public function loginPage(Request $request): Response
    {
        if ($this->app->auth->user() !== null) {
            return $this->redirect('/');
        }
        return $this->render('login', [
            'title' => 'Anmelden',
            'devLogin' => $this->app->auth->devLoginEnabled(),
        ]);
    }

    public function redirectToDiscord(Request $request): Response
    {
        if (!$this->app->rateLimiter->attempt('login:' . $request->ip(), self::LOGIN_LIMIT, self::LOGIN_WINDOW)) {
            return $this->redirect('/login', 'Zu viele Anmeldeversuche. Bitte warte ein paar Minuten.', 'error');
        }
        return $this->redirect($this->app->auth->beginLogin());
    }

    public function callback(Request $request): Response
    {
        if ($request->query('error') !== '') {
            return $this->redirect('/login', 'Die Anmeldung bei Discord wurde abgebrochen.', 'error');
        }
        try {
            $this->app->auth->completeLogin($request->query('code'), $request->query('state'));
        } catch (AuthDenied $e) {
            return $this->redirect('/login', $e->getMessage(), 'error');
        }
        $target = Session::get('after_login');
        Session::remove('after_login');
        if ($this->app->research->forUser((int) $this->app->auth->id()) === null) {
            return $this->redirect('/me');
        }
        return $this->redirect(is_string($target) && str_starts_with($target, '/') ? $target : '/');
    }

    public function devLogin(Request $request): Response
    {
        try {
            $userId = $this->app->auth->devLogin();
        } catch (AuthDenied $e) {
            return $this->redirect('/login', $e->getMessage(), 'error');
        }
        if ($this->app->research->forUser($userId) === null) {
            return $this->redirect('/me');
        }
        return $this->redirect('/', 'Lokal als Entwickler angemeldet.');
    }

    public function logout(Request $request): Response
    {
        $this->app->auth->logout();
        return $this->redirect('/login', 'Du bist abgemeldet.');
    }
}
